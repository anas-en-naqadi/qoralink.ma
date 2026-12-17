<?php
/**
 * Product Condition Badge Resolver ("Étiquette": Neuf / Reconditionné / Occasion)
 *
 * Relies directly on existing WooCommerce Product Tags (`product_tag`), e.g.
 * "Neuf", "Reconditionné", "Occasion" (cached via get_the_terms(), zero DB writes),
 * with a read-only fallback if a global condition attribute (`pa_etat` / `pa_condition`)
 * already exists on a product.
 *
 * @package woodmart-child
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'qora_match_condition_tone' ) ) {
	/**
	 * Matches a tag/attribute slug & label to a known product condition tone.
	 * Returns null when the term is not a condition label (e.g. "Gaming", "Promo").
	 *
	 * @param string $slug  Term slug.
	 * @param string $label Term display name.
	 * @return string|null 'neuf' | 'reconditionne' | 'occasion' | null.
	 */
	function qora_match_condition_tone( $slug, $label = '' ) {
		$haystack = strtolower( remove_accents( trim( $slug . ' ' . $label ) ) );
		if ( '' === $haystack ) {
			return null;
		}

		// Check refurbished & used variants before "neuf" so "Reconditionné comme neuf"
		// and "Comme neuf" map accurately.
		if (
			false !== strpos( $haystack, 'recondition' ) ||
			false !== strpos( $haystack, 'refurb' ) ||
			false !== strpos( $haystack, 'renouv' )
		) {
			return 'reconditionne';
		}

		if (
			false !== strpos( $haystack, 'occasion' ) ||
			false !== strpos( $haystack, 'seconde main' ) ||
			false !== strpos( $haystack, 'seconde-main' ) ||
			false !== strpos( $haystack, 'comme neuf' ) ||
			false !== strpos( $haystack, 'comme-neuf' ) ||
			false !== strpos( $haystack, 'boite ouverte' ) ||
			false !== strpos( $haystack, 'boite-ouverte' ) ||
			false !== strpos( $haystack, 'open box' ) ||
			false !== strpos( $haystack, 'open-box' ) ||
			preg_match( '/\bused\b/', $haystack )
		) {
			return 'occasion';
		}

		if (
			false !== strpos( $haystack, 'neuf' ) ||
			false !== strpos( $haystack, 'scelle' ) ||
			preg_match( '/\bnew\b/', $haystack )
		) {
			return 'neuf';
		}

		return null;
	}
}

if ( ! function_exists( 'qora_get_product_condition' ) ) {
	/**
	 * Resolves the condition badge data for a product from its existing WooCommerce
	 * Product Tags (`product_tag`), or an existing condition attribute if present.
	 *
	 * @param WC_Product|int $product Product instance or ID.
	 * @return array|null { term_id: int, slug: string, label: string, tone: string } or null.
	 */
	function qora_get_product_condition( $product ) {
		if ( is_numeric( $product ) && function_exists( 'wc_get_product' ) ) {
			$product = wc_get_product( (int) $product );
		}

		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return null;
		}

		$product_id = (int) $product->get_id();
		$data       = null;

		// 1. Primary: existing WooCommerce Product Tags ("Étiquettes" / product_tag).
		$tags = get_the_terms( $product_id, 'product_tag' );
		if ( is_array( $tags ) && ! empty( $tags ) ) {
			foreach ( $tags as $tag ) {
				if ( ! is_object( $tag ) ) {
					continue;
				}
				$tone = qora_match_condition_tone( (string) $tag->slug, (string) $tag->name );
				if ( null !== $tone ) {
					$data = array(
						'term_id' => (int) $tag->term_id,
						'slug'    => (string) $tag->slug,
						'label'   => (string) $tag->name,
						'tone'    => $tone,
					);
					break;
				}
			}
		}

		// 2. Read-only fallback: existing global condition attribute if present (never creates one).
		if ( null === $data ) {
			foreach ( array( 'pa_etat', 'pa_condition', 'pa_etat-du-produit' ) as $attr_tax ) {
				if ( ! taxonomy_exists( $attr_tax ) ) {
					continue;
				}
				$terms = get_the_terms( $product_id, $attr_tax );
				if ( is_array( $terms ) && ! empty( $terms ) && is_object( $terms[0] ) ) {
					$term = $terms[0];
					$tone = qora_match_condition_tone( (string) $term->slug, (string) $term->name );
					$data = array(
						'term_id' => (int) $term->term_id,
						'slug'    => (string) $term->slug,
						'label'   => (string) $term->name,
						'tone'    => $tone ? $tone : 'custom',
					);
					break;
				}
			}
		}

		/**
		 * Filters the resolved product condition badge data before card rendering.
		 *
		 * @param array|null $data    Condition badge array or null.
		 * @param WC_Product $product Product instance.
		 */
		return apply_filters( 'qora_product_condition_badge_data', $data, $product );
	}
}
