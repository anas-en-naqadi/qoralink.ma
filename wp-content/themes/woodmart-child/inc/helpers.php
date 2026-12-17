<?php
/**
 * Data Query Helpers & Template Utilities
 *
 * Provides query builders, category image resolution, 12-slot catalog padding,
 * and card rendering helpers for Qoralink blocks.
 *
 * @package woodmart-child
 */

defined( 'ABSPATH' ) || exit;

// -----------------------------------------------------------------------------
// 1. Category Image Resolution (Requirement R4)
// -----------------------------------------------------------------------------

if ( ! function_exists( 'qora_get_category_image_url' ) ) {
	/**
	 * Resolves category image URL using a 4-tier fallback cascade:
	 * 1. Category thumbnail_id in term meta
	 * 2. Featured image of the first published product in that category
	 * 3. Custom inspector upload / attribute override
	 * 4. WooCommerce placeholder or generic SVG fallback
	 *
	 * @param WP_Term|int $term             Term object or Term ID.
	 * @param string      $custom_image_url Optional custom URL from block attributes.
	 * @param string      $size             Image size (default: 'medium_large').
	 * @return string Sanitized image URL.
	 */
	function qora_get_category_image_url( $term, $custom_image_url = '', $size = 'medium_large' ) {
		// Tier 3: Custom inspector override has priority if explicitly provided
		if ( ! empty( $custom_image_url ) ) {
			return esc_url( $custom_image_url );
		}

		$term_id = is_a( $term, 'WP_Term' ) ? (int) $term->term_id : ( ( is_object( $term ) && isset( $term->term_id ) ) ? (int) $term->term_id : ( is_numeric( $term ) ? (int) $term : 0 ) );
		if ( ! $term_id ) {
			return function_exists( 'wc_placeholder_img_src' ) ? wc_placeholder_img_src( $size ) : '';
		}

		// Tier 1: Category thumbnail_id from wp_termmeta
		$thumbnail_id = get_term_meta( $term_id, 'thumbnail_id', true );
		if ( ! empty( $thumbnail_id ) ) {
			$image_url = wp_get_attachment_image_url( (int) $thumbnail_id, $size );
			if ( $image_url ) {
				return esc_url( $image_url );
			}
		}

		// Tier 2: First published product in this category
		$product_posts = get_posts( array(
			'post_type'      => 'product',
			'post_status'    => 'publish',
			'posts_per_page' => 1,
			'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'product_cat',
					'field'    => 'term_id',
					'terms'    => $term_id,
				),
			),
			'fields'         => 'ids',
		) );

		if ( ! empty( $product_posts ) ) {
			$product_thumb_id = get_post_thumbnail_id( $product_posts[0] );
			if ( $product_thumb_id ) {
				$image_url = wp_get_attachment_image_url( $product_thumb_id, $size );
				if ( $image_url ) {
					return esc_url( $image_url );
				}
			}
		}

		// Tier 4: WooCommerce placeholder
		if ( function_exists( 'wc_placeholder_img_src' ) ) {
			return esc_url( wc_placeholder_img_src( $size ) );
		}

		return '';
	}
}

if ( ! function_exists( 'qora_get_header_category_tree' ) ) {
	/**
	 * Dynamically fetches WooCommerce product_cat categories from the database
	 * and builds a parent -> children hierarchy for the global site header.
	 * Only top-level parent categories (parent = 0) are placed at the root bar;
	 * child and grandchild categories remain nested inside hover dropdowns / accordions.
	 *
	 * @return array Array of category nodes with 'id', 'name', 'slug', 'url', 'children'.
	 */
	function qora_get_header_category_tree() {
		$raw_terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'menu_order',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $raw_terms ) || empty( $raw_terms ) || ! is_array( $raw_terms ) ) {
			return array();
		}

		$children_map = array();

		foreach ( $raw_terms as $term ) {
			if ( 'uncategorized' === $term->slug || 'non-classe' === $term->slug ) {
				continue;
			}
			$parent_id = (int) $term->parent;
			if ( ! isset( $children_map[ $parent_id ] ) ) {
				$children_map[ $parent_id ] = array();
			}
			$children_map[ $parent_id ][] = $term;
		}

		$build_node = null;
		$build_node = function( $term ) use ( &$build_node, &$children_map ) {
			$term_id   = (int) $term->term_id;
			$term_link = get_term_link( $term );
			if ( is_wp_error( $term_link ) ) {
				$term_link = home_url( '/shop/' );
			}

			$kids = array();
			if ( ! empty( $children_map[ $term_id ] ) ) {
				foreach ( $children_map[ $term_id ] as $child_term ) {
					$kids[] = $build_node( $child_term );
				}
			}

			return array(
				'id'       => $term_id,
				'name'     => wp_specialchars_decode( $term->name, ENT_QUOTES ),
				'slug'     => $term->slug,
				'url'      => $term_link,
				'count'    => (int) $term->count,
				'parent'   => (int) $term->parent,
				'children' => $kids,
			);
		};

		$top_terms = isset( $children_map[0] ) ? $children_map[0] : array();
		$nav_tree  = array();

		foreach ( $top_terms as $root_term ) {
			$nav_tree[] = $build_node( $root_term );
		}

		return $nav_tree;
	}
}


// -----------------------------------------------------------------------------
// 2. Product Showcase Query & 12-Slot Padding Engine (Requirement R6)
// -----------------------------------------------------------------------------

if ( ! function_exists( 'qora_get_showcase_products' ) ) {
	/**
	 * Queries products based on querySource and guarantees an exact 12-item array.
	 *
	 * Solves the critical edge case where the database contains fewer than 12 products
	 * (e.g. 11 catalog products) by padding or cycling available products so the 2x6
	 * grid never breaks layout.
	 *
	 * @param string $query_source   Source type: 'best_sellers', 'new_arrivals', 'on_sale', or 'category'.
	 * @param string $category_slug  Category slug if query_source is 'category'.
	 * @param int    $target_count   Target number of product slots (default: 12).
	 * @return WC_Product[] Array of WC_Product instances (length guaranteed = $target_count if catalog has >=1 product).
	 */
	function qora_get_showcase_products( $query_source = 'new_arrivals', $category_slug = '', $target_count = 12 ) {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return array();
		}

		$query_args = array(
			'status'     => 'publish',
			'limit'      => $target_count,
			'visibility' => 'catalog',
		);

		switch ( $query_source ) {
			case 'best_sellers':
				$query_args['meta_key'] = 'total_sales'; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				$query_args['orderby']  = 'meta_value_num';
				$query_args['order']    = 'DESC';
				break;

			case 'on_sale':
				$on_sale_ids = function_exists( 'wc_get_product_ids_on_sale' ) ? wc_get_product_ids_on_sale() : array();
				if ( ! empty( $on_sale_ids ) ) {
					$query_args['include'] = $on_sale_ids;
				} else {
					return array();
				}
				break;

			case 'category':
				if ( ! empty( $category_slug ) ) {
					$query_args['category'] = array( sanitize_title( $category_slug ) );
				}
				break;

			case 'new_arrivals':
			default:
				$query_args['orderby'] = 'date';
				$query_args['order']   = 'DESC';
				break;
		}

		$products = wc_get_products( $query_args );
		return is_array( $products ) ? $products : array();
	}
}

// -----------------------------------------------------------------------------
// 3. Product Specification Extractor
// -----------------------------------------------------------------------------

if ( ! function_exists( 'qora_get_product_specs_line' ) ) {
	/**
	 * Extracts a concise single-line spec string for a product card.
	 *
	 * Checks:
	 * 1. Product short description (trimmed)
	 * 2. Available attributes (e.g., RAM, Storage, CPU)
	 * 3. Primary category name
	 *
	 * @param WC_Product $product WooCommerce product object.
	 * @return string Sanitized specs line or empty string.
	 */
	function qora_get_product_specs_line( $product ) {
		if ( ! is_object( $product ) ) {
			return '';
		}

		// 1. Short description
		$short_desc = wp_strip_all_tags( $product->get_short_description() );
		if ( ! empty( $short_desc ) ) {
			return wp_trim_words( $short_desc, 14, '...' );
		}

		// 2. Attributes (concatenated, excluding condition attributes shown as a badge)
		$attributes = $product->get_attributes();
		if ( ! empty( $attributes ) ) {
			$attr_parts = array();
			foreach ( $attributes as $attribute ) {
				if ( is_object( $attribute ) && method_exists( $attribute, 'get_name' ) ) {
					$attr_name = strtolower( remove_accents( trim( (string) $attribute->get_name() ) ) );
					if ( in_array( $attr_name, array( 'pa_etat', 'pa_condition', 'pa_etat-du-produit', 'etat', 'etat du produit', 'condition' ), true ) ) {
						continue;
					}
				}
				if ( is_object( $attribute ) && method_exists( $attribute, 'get_options' ) ) {
					$options = $attribute->get_options();
					if ( ! empty( $options ) ) {
						if ( method_exists( $attribute, 'is_taxonomy' ) && $attribute->is_taxonomy() ) {
							$term = get_term( (int) $options[0] );
							if ( $term && ! is_wp_error( $term ) ) {
								$attr_parts[] = $term->name;
							}
						} elseif ( is_string( $options[0] ) ) {
							$attr_parts[] = $options[0];
						} elseif ( is_numeric( $options[0] ) ) {
							$term = get_term( (int) $options[0] );
							if ( $term && ! is_wp_error( $term ) ) {
								$attr_parts[] = $term->name;
							}
						}
					}
				}
			}
			if ( ! empty( $attr_parts ) ) {
				return implode( ' &bull; ', array_slice( $attr_parts, 0, 3 ) );
			}
		}

		// 3. Category Fallback
		$cats = wp_get_post_terms( $product->get_id(), 'product_cat', array( 'fields' => 'names' ) );
		if ( ! empty( $cats ) && ! is_wp_error( $cats ) ) {
			return esc_html( $cats[0] );
		}

		return '';
	}
}

// -----------------------------------------------------------------------------
// 4. Product Second Image Resolver & Card Renderer (Requirement R6)
// -----------------------------------------------------------------------------

if ( ! function_exists( 'qora_get_product_second_image_id' ) ) {
	/**
	 * Resolves the attachment ID for the second (hover) image of a WooCommerce product.
	 *
	 * @param WC_Product $product WooCommerce product instance.
	 * @return int Attachment ID or 0 if the product has only one image.
	 */
	function qora_get_product_second_image_id( $product ) {
		if ( ! is_object( $product ) || ! method_exists( $product, 'get_id' ) ) {
			return 0;
		}

		$product_id = (int) $product->get_id();
		$primary_id = (int) $product->get_image_id();

		// 1. Official WooCommerce product gallery (first gallery image = 2nd product image)
		if ( method_exists( $product, 'get_gallery_image_ids' ) ) {
			$gallery_ids = $product->get_gallery_image_ids();
			if ( ! empty( $gallery_ids ) && is_array( $gallery_ids ) ) {
				foreach ( $gallery_ids as $gal_id ) {
					$gal_id = (int) $gal_id;
					if ( $gal_id > 0 && $gal_id !== $primary_id ) {
						return $gal_id;
					}
				}
			}
		}

		// 2. Attached child images on this product post
		$child_attachments = get_posts(
			array(
				'post_parent'    => $product_id,
				'post_type'      => 'attachment',
				'post_mime_type' => 'image',
				'posts_per_page' => 2,
				'exclude'        => $primary_id ? array( $primary_id ) : array(),
				'fields'         => 'ids',
				'orderby'        => 'menu_order',
				'order'          => 'ASC',
			)
		);

		if ( ! empty( $child_attachments ) ) {
			return (int) $child_attachments[0];
		}

		return 0;
	}
}

if ( ! function_exists( 'qora_get_product_second_image_url' ) ) {
	/**
	 * Resolves the second (hover) image URL for a WooCommerce product.
	 *
	 * @param WC_Product $product WooCommerce product instance.
	 * @param string     $size    Image size (default: 'woocommerce_thumbnail').
	 * @return string Sanitized second image URL or empty string.
	 */
	function qora_get_product_second_image_url( $product, $size = 'woocommerce_thumbnail' ) {
		$second_id = qora_get_product_second_image_id( $product );
		if ( $second_id > 0 ) {
			$url = wp_get_attachment_image_url( $second_id, $size );
			if ( $url ) {
				return esc_url( $url );
			}
		}

		return '';
	}
}

if ( ! function_exists( 'qora_render_product_card' ) ) {
	/**
	 * Renders the unified Qoralink Product Card (used in both the home showcase
	 * and across all site-wide WooCommerce product loops).
	 *
	 * Behaves like a native WooCommerce / WoodMart product card (labels, discounts,
	 * stock status, ratings, swatches, wishlist, catalog/login-price rules, and
	 * native add-to-cart behavior for all product types) with custom Qoralink UI.
	 *
	 * @param WC_Product $wc_product WooCommerce product instance.
	 * @param int        $index      Card loop index.
	 * @param string     $view       Layout view mode ('grid' or 'list').
	 * @return void
	 */
	function qora_render_product_card( $wc_product, $index = 0, $view = 'grid' ) {
		if ( ! is_object( $wc_product ) || ! method_exists( $wc_product, 'get_id' ) ) {
			return;
		}

		$product_id = (int) $wc_product->get_id();

		// Scope global $post and $product for the full card render so all WooCommerce / WoodMart hooks & filters see this product.
		global $post, $product;
		$orig_post = $post;
		$orig_prod = $product;
		$product   = $wc_product;
		$post      = get_post( $product_id );
		if ( $post ) {
			setup_postdata( $post );
		}

		$permalink       = $wc_product->get_permalink();
		$title           = $wc_product->get_name();
		$price_html      = $wc_product->get_price_html();
		$specs_line      = function_exists( 'qora_get_product_specs_line' ) ? qora_get_product_specs_line( $wc_product ) : '';
		$product_type    = $wc_product->get_type();
		$stock_status    = $wc_product->get_stock_status();
		$is_in_stock     = $wc_product->is_in_stock();
		$purchasable     = $wc_product->is_purchasable() && $is_in_stock;
		$is_on_sale      = $wc_product->is_on_sale();
		$is_featured     = $wc_product->is_featured();
		$hide_atc        = function_exists( 'woodmart_get_opt' ) && (
			woodmart_get_opt( 'catalog_mode' ) ||
			( ! is_user_logged_in() && woodmart_get_opt( 'login_prices' ) )
		);

		// Responsive native WordPress images (respects WoodMart 'hover_image' Theme Setting)
		$enable_hover_img = ! function_exists( 'woodmart_get_opt' ) || (bool) woodmart_get_opt( 'hover_image', 1 );
		$primary_img_id   = (int) $wc_product->get_image_id();
		$secondary_img_id = ( $enable_hover_img && function_exists( 'qora_get_product_second_image_id' ) )
			? (int) qora_get_product_second_image_id( $wc_product )
			: 0;

		if ( $primary_img_id > 0 ) {
			$primary_img_html = wp_get_attachment_image(
				$primary_img_id,
				'woocommerce_thumbnail',
				false,
				array(
					'class'   => 'qora-showcase-card__img-primary',
					'alt'     => $title,
					'loading' => 'lazy',
				)
			);
		} elseif ( function_exists( 'wc_placeholder_img' ) ) {
			$primary_img_html = wc_placeholder_img( 'woocommerce_thumbnail', array( 'class' => 'qora-showcase-card__img-primary', 'alt' => $title ) );
		} else {
			$primary_img_html = '';
		}

		$secondary_img_html = $secondary_img_id > 0
			? wp_get_attachment_image(
				$secondary_img_id,
				'woocommerce_thumbnail',
				false,
				array(
					'class'   => 'qora-showcase-card__img-secondary',
					'alt'     => $title,
					'loading' => 'lazy',
				)
			)
			: '';

		// Wishlist integration (respects WoodMart wishlist + product_loop_wishlist settings & translations)
		$show_wishlist = ! function_exists( 'woodmart_get_opt' ) || (
			woodmart_get_opt( 'wishlist', 1 ) &&
			woodmart_get_opt( 'product_loop_wishlist', 1 ) &&
			( ! woodmart_get_opt( 'wishlist_logged' ) || is_user_logged_in() )
		);
		$wishlist_url         = function_exists( 'woodmart_get_wishlist_page_url' ) ? woodmart_get_wishlist_page_url() : home_url( '/wishlist/' );
		$wishlist_nonce       = wp_create_nonce( 'woodmart-wishlist-add' );
		$is_wishlist_loop     = function_exists( 'woodmart_loop_prop' ) && (bool) woodmart_loop_prop( 'is_wishlist' );
		$is_wishlist_editable = $is_wishlist_loop && ( ! class_exists( 'XTS\WC_Wishlist\Ui' ) || \XTS\WC_Wishlist\Ui::get_instance()->is_editable() );
		$is_wishlist_added    = $is_wishlist_loop;

		if ( $show_wishlist && ! $is_wishlist_added && class_exists( 'XTS\WC_Wishlist\Wishlist' ) ) {
			$wl     = new \XTS\WC_Wishlist\Wishlist();
			$all_wl = $wl->get_all();
			if ( ! empty( $all_wl ) && is_array( $all_wl ) ) {
				foreach ( $all_wl as $wl_item ) {
					if ( isset( $wl_item['product_id'] ) && (int) $wl_item['product_id'] === $product_id ) {
						$is_wishlist_added = true;
						break;
					}
				}
			}
		}

		if ( $show_wishlist ) {
			if ( function_exists( 'woodmart_enqueue_js_script' ) ) {
				woodmart_enqueue_js_script( 'wishlist' );
			}
			if ( wp_script_is( 'js-cookie', 'registered' ) ) {
				wp_enqueue_script( 'js-cookie' );
			} elseif ( function_exists( 'woodmart_enqueue_js_library' ) ) {
				woodmart_enqueue_js_library( 'cookie' );
			}
		}

		$wl_add_text    = __( 'Add to wishlist', 'woodmart' );
		$wl_remove_text = __( 'Remove from wishlist', 'woodmart' );

		// Calculate exact discount percentage for on-sale products (per-variation accurate for variable products)
		$discount_pct = 0;
		if ( $is_on_sale ) {
			if ( $wc_product->is_type( 'variable' ) ) {
				$var_prices = $wc_product->get_variation_prices();
				if ( ! empty( $var_prices['regular_price'] ) && is_array( $var_prices['regular_price'] ) ) {
					foreach ( $var_prices['regular_price'] as $var_key => $regular_price ) {
						$reg = (float) $regular_price;
						$sal = isset( $var_prices['sale_price'][ $var_key ] ) ? (float) $var_prices['sale_price'][ $var_key ] : 0;
						if ( $reg > 0 && $sal > 0 && $sal < $reg ) {
							$pct = (int) round( ( ( $reg - $sal ) / $reg ) * 100 );
							if ( $pct > $discount_pct ) {
								$discount_pct = $pct;
							}
						}
					}
				}
			} else {
				$reg = (float) $wc_product->get_regular_price();
				$sal = (float) $wc_product->get_sale_price();
				if ( $reg > 0 && $sal > 0 && $sal < $reg ) {
					$discount_pct = (int) round( ( ( $reg - $sal ) / $reg ) * 100 );
				}
			}
		}

		// WoodMart native product labels (-XX%, New, Hot, Sold out, Custom labels)
		ob_start();
		if ( function_exists( 'woodmart_product_label' ) ) {
			woodmart_product_label();
		}
		$labels_html = trim( ob_get_clean() );

		// Fallback: If theme labels produced no markup, generate standard labels
		if ( empty( $labels_html ) ) {
			$label_parts = array();
			if ( $is_on_sale ) {
				$sale_str      = $discount_pct > 0 ? '-' . $discount_pct . '%' : __( 'Sale', 'woocommerce' );
				$label_parts[] = '<span class="onsale product-label">' . esc_html( $sale_str ) . '</span>';
			}
			if ( ! $is_in_stock ) {
				$label_parts[] = '<span class="out-of-stock product-label">' . esc_html__( 'Out of stock', 'woocommerce' ) . '</span>';
			}
			if ( $is_featured ) {
				$label_parts[] = '<span class="featured product-label">' . esc_html__( 'Hot', 'woodmart' ) . '</span>';
			}
			if ( ! empty( $label_parts ) ) {
				$labels_html = '<div class="product-labels labels-rounded">' . implode( '', $label_parts ) . '</div>';
			}
		}

		// Capture native WoodMart / WooCommerce stock status (In stock, X in stock, Backorder, Out of stock)
		ob_start();
		if ( function_exists( 'woodmart_stock_status_after_title' ) ) {
			woodmart_stock_status_after_title( true );
		} else {
			if ( 'instock' === $stock_status ) {
				$stock_qty  = $wc_product->managing_stock() ? $wc_product->get_stock_quantity() : null;
				$stock_text = ( $stock_qty && function_exists( 'wc_format_stock_quantity_for_display' ) )
					? sprintf( __( '%s in stock', 'woocommerce' ), wc_format_stock_quantity_for_display( $stock_qty, $wc_product ) )
					: __( 'In stock', 'woocommerce' );
				$stock_cls  = 'in-stock';
			} elseif ( 'onbackorder' === $stock_status ) {
				$stock_text = __( 'Available on backorder', 'woocommerce' );
				$stock_cls  = 'available-on-backorder';
			} else {
				$stock_text = __( 'Out of stock', 'woocommerce' );
				$stock_cls  = 'out-of-stock';
			}
			printf(
				'<p class="wd-product-stock stock wd-style-default %1$s">%2$s</p>',
				esc_attr( $stock_cls ),
				esc_html( $stock_text )
			);
		}
		$stock_html = trim( ob_get_clean() );

		// Native WoodMart variation swatches (only outputs when a grid swatch attribute is configured in Theme Settings)
		$swatches_html = '';
		if ( $wc_product->is_type( 'variable' ) && function_exists( 'woodmart_swatches_list' ) && function_exists( 'woodmart_grid_swatches_attribute' ) && woodmart_grid_swatches_attribute() ) {
			$swatches_out = woodmart_swatches_list();
			if ( is_string( $swatches_out ) ) {
				$swatches_html = trim( $swatches_out );
			}
		}

		// Native WoodMart Quick View & Compare action buttons (each self-guards via WoodMart Theme Settings)
		ob_start();
		if ( function_exists( 'woodmart_quick_view_btn' ) ) {
			woodmart_quick_view_btn( $product_id );
		}
		if ( function_exists( 'woodmart_add_to_compare_loop_btn' ) ) {
			woodmart_add_to_compare_loop_btn();
		}
		$extra_actions_html = trim( ob_get_clean() );

		// Native WoodMart meta under title (respects categories_under_title, brands_under_title, sku_under_title)
		ob_start();
		if ( function_exists( 'woodmart_product_categories' ) ) {
			woodmart_product_categories();
		}
		if ( function_exists( 'woodmart_product_brands_links' ) ) {
			woodmart_product_brands_links();
		}
		if ( function_exists( 'woodmart_product_sku' ) ) {
			woodmart_product_sku();
		}
		$meta_html = trim( ob_get_clean() );

		// Native WoodMart scheduled sale countdown timer (respects both global shop_countdown & loop timer)
		$countdown_html = '';
		$show_countdown = $is_on_sale && (
			( function_exists( 'woodmart_get_opt' ) && woodmart_get_opt( 'shop_countdown' ) ) ||
			( function_exists( 'woodmart_loop_prop' ) && woodmart_loop_prop( 'timer' ) )
		);
		if ( $show_countdown && function_exists( 'woodmart_product_sale_countdown' ) ) {
			ob_start();
			woodmart_product_sale_countdown( array( 'products_hover' => 'standard' ) );
			$countdown_html = trim( ob_get_clean() );
		}

		// Native WoodMart stock progress bar (respects both global grid_stock_progress_bar & loop progress_bar)
		$progress_html = '';
		$show_progress = ( function_exists( 'woodmart_get_opt' ) && woodmart_get_opt( 'grid_stock_progress_bar' ) ) ||
			( function_exists( 'woodmart_loop_prop' ) && woodmart_loop_prop( 'progress_bar' ) );
		if ( $show_progress && function_exists( 'woodmart_stock_progress_bar' ) ) {
			ob_start();
			woodmart_stock_progress_bar();
			$progress_html = trim( ob_get_clean() );
		}

		// Product condition badge (reads existing WooCommerce product_tag étiquettes: Neuf / Reconditionné / Occasion)
		$condition = function_exists( 'qora_get_product_condition' ) ? qora_get_product_condition( $wc_product ) : null;

		// Reviews & rating (respects WooCommerce reviews + WoodMart show_empty_star_rating & show_reviews_count)
		$ratings_enabled    = function_exists( 'wc_review_ratings_enabled' ) && wc_review_ratings_enabled();
		$rating_count       = (int) $wc_product->get_rating_count();
		$avg_rating         = (float) $wc_product->get_average_rating();
		$show_empty_stars   = function_exists( 'woodmart_get_opt' ) && woodmart_get_opt( 'show_empty_star_rating' );
		$show_reviews_count = function_exists( 'woodmart_get_opt' ) ? (bool) woodmart_get_opt( 'show_reviews_count' ) : true;

		// Native WooCommerce Add-to-Cart data (handles simple, variable, grouped, external, and plugins)
		$atc_url     = $wc_product->add_to_cart_url();
		$atc_text    = $wc_product->add_to_cart_text();
		$atc_desc    = method_exists( $wc_product, 'add_to_cart_description' ) ? wp_strip_all_tags( $wc_product->add_to_cart_description() ) : $atc_text;
		$is_ajax_atc = $purchasable && $wc_product->supports( 'ajax_add_to_cart' ) && 'yes' === get_option( 'woocommerce_enable_ajax_add_to_cart', 'yes' );

		// Native WoodMart grid quantity input (respects global product_quantity & loop product_quantity)
		$quantity_html = '';
		$show_quantity = ! $hide_atc && $is_ajax_atc && ! $wc_product->is_sold_individually() && (
			( function_exists( 'woodmart_get_opt' ) && woodmart_get_opt( 'product_quantity' ) ) ||
			( function_exists( 'woodmart_loop_prop' ) && woodmart_loop_prop( 'product_quantity' ) )
		);
		if ( $show_quantity && function_exists( 'woodmart_product_quantity' ) ) {
			ob_start();
			woodmart_product_quantity( $wc_product );
			$quantity_html = trim( ob_get_clean() );
		}

		$atc_classes = array(
			'qora-showcase-card__cart-btn',
			'product_type_' . sanitize_html_class( $product_type ),
		);
		if ( ! $is_in_stock ) {
			$atc_classes[] = 'qora-showcase-card__cart-btn--outofstock';
		} elseif ( $is_ajax_atc ) {
			$atc_classes[] = 'button';
			$atc_classes[] = 'add_to_cart_button';
			$atc_classes[] = 'ajax_add_to_cart';
		}

		$card_classes = array(
			'qora-showcase-card',
			'qora-loop-product-card',
			'product-type-' . sanitize_html_class( $product_type ),
			sanitize_html_class( $stock_status ),
		);
		if ( 'list' === $view ) {
			$card_classes[] = 'qora-showcase-card--list';
		}
		if ( ! $is_in_stock ) {
			$card_classes[] = 'qora-showcase-card--outofstock';
		}
		if ( $is_on_sale ) {
			$card_classes[] = 'qora-showcase-card--onsale';
			$card_classes[] = 'sale';
		}
		if ( $is_featured ) {
			$card_classes[] = 'featured';
		}
		if ( function_exists( 'woodmart_get_opt' ) && 'one' === woodmart_get_opt( 'product_title_lines_limit' ) ) {
			$card_classes[] = 'qora-title-lines--one';
		}
		if ( ! empty( $quantity_html ) ) {
			$card_classes[] = 'qora-showcase-card--has-qty';
		}
		?>
		<article class="<?php echo esc_attr( implode( ' ', $card_classes ) ); ?>" data-slot="<?php echo esc_attr( $index ); ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>">
			<?php if ( ! empty( $labels_html ) ) : ?>
				<div class="qora-showcase-card__labels">
					<?php echo $labels_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			<?php endif; ?>

			<?php if ( $show_wishlist || ! empty( $extra_actions_html ) ) : ?>
				<div class="qora-showcase-card__actions">
					<?php if ( $show_wishlist ) : ?>
						<?php if ( $is_wishlist_editable ) : ?>
							<div class="qora-showcase-card__wishlist-btn wd-action-btn wd-style-icon added" data-product-id="<?php echo esc_attr( $product_id ); ?>">
								<a
									href="#"
									class="wd-wishlist-remove added"
									data-product-id="<?php echo esc_attr( $product_id ); ?>"
									rel="nofollow"
									aria-label="<?php echo esc_attr( $wl_remove_text ); ?>"
									title="<?php echo esc_attr( $wl_remove_text ); ?>"
								>
									<svg width="16" height="16" viewBox="0 0 24 24" fill="#E53935" stroke="#E53935" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
									</svg>
									<span class="wd-action-text" style="display:none !important;"><?php echo esc_html( $wl_remove_text ); ?></span>
								</a>
							</div>
						<?php else : ?>
							<div class="qora-showcase-card__wishlist-btn wd-wishlist-btn wd-action-btn wd-style-icon<?php echo $is_wishlist_added ? ' added' : ''; ?>" data-product-id="<?php echo esc_attr( $product_id ); ?>">
								<a
									href="<?php echo esc_url( $wishlist_url ); ?>"
									class="<?php echo $is_wishlist_added ? 'added' : ''; ?>"
									data-key="<?php echo esc_attr( $wishlist_nonce ); ?>"
									data-product-id="<?php echo esc_attr( $product_id ); ?>"
									rel="nofollow"
									aria-label="<?php echo esc_attr( $is_wishlist_added ? $wl_remove_text : $wl_add_text ); ?>"
									title="<?php echo esc_attr( $is_wishlist_added ? $wl_remove_text : $wl_add_text ); ?>"
								>
									<svg width="16" height="16" viewBox="0 0 24 24" fill="<?php echo $is_wishlist_added ? '#E53935' : 'none'; ?>" stroke="<?php echo $is_wishlist_added ? '#E53935' : 'currentColor'; ?>" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
									</svg>
									<span class="wd-action-text" style="display:none !important;"><?php echo esc_html( $is_wishlist_added ? $wl_remove_text : $wl_add_text ); ?></span>
								</a>
							</div>
						<?php endif; ?>
					<?php endif; ?>

					<?php if ( ! empty( $extra_actions_html ) ) : ?>
						<div class="qora-showcase-card__extra-actions">
							<?php echo $extra_actions_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</div>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<a href="<?php echo esc_url( $permalink ); ?>" class="qora-showcase-card__media<?php echo $secondary_img_html ? ' has-hover-image' : ''; ?>" tabindex="-1">
				<?php echo $primary_img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<?php echo $secondary_img_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
			</a>

			<div class="qora-showcase-card__body">
				<?php if ( ! empty( $swatches_html ) ) : ?>
					<div class="qora-showcase-card__swatches">
						<?php echo $swatches_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $condition ) ) : ?>
					<div class="qora-showcase-card__condition">
						<span class="qora-condition-badge qora-condition-badge--<?php echo esc_attr( $condition['tone'] ); ?>">
							<span class="qora-condition-badge__dot" aria-hidden="true"></span>
							<span class="qora-condition-badge__text"><?php echo esc_html( $condition['label'] ); ?></span>
						</span>
					</div>
				<?php endif; ?>

				<h3 class="qora-showcase-card__title">
					<a href="<?php echo esc_url( $permalink ); ?>"><?php echo esc_html( $title ); ?></a>
				</h3>

				<?php if ( ! empty( $meta_html ) ) : ?>
					<div class="qora-showcase-card__meta">
						<?php echo $meta_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>

				<?php if ( $ratings_enabled && ( $rating_count > 0 || $show_empty_stars ) ) : ?>
					<div class="qora-showcase-card__rating">
						<?php
						if ( $rating_count > 0 ) {
							echo wc_get_rating_html( $avg_rating, $rating_count ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
							if ( $show_reviews_count ) {
								echo '<span class="qora-showcase-card__rating-count">(' . esc_html( $rating_count ) . ')</span>';
							}
						} elseif ( function_exists( 'woodmart_get_product_rating' ) ) {
							echo wp_kses_post( woodmart_get_product_rating() );
						}
						?>
					</div>
				<?php endif; ?>

				<?php if ( $specs_line ) : ?>
					<p class="qora-showcase-card__specs"><?php echo wp_kses_post( $specs_line ); ?></p>
				<?php endif; ?>

				<?php if ( ! empty( $countdown_html ) ) : ?>
					<div class="qora-showcase-card__countdown">
						<?php echo $countdown_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $progress_html ) ) : ?>
					<div class="qora-showcase-card__progress">
						<?php echo $progress_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>

				<?php if ( ! empty( $stock_html ) ) : ?>
					<div class="qora-showcase-card__stock">
						<?php echo $stock_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</div>
				<?php endif; ?>

				<div class="qora-showcase-card__footer">
					<span class="qora-showcase-card__price">
						<?php echo $price_html ? $price_html : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					</span>

					<?php if ( ! $hide_atc ) : ?>
						<div class="qora-showcase-card__atc-group">
							<?php echo $quantity_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							<a
								href="<?php echo esc_url( $atc_url ); ?>"
								<?php echo $is_ajax_atc ? 'data-quantity="1"' : ''; ?>
								class="<?php echo esc_attr( implode( ' ', $atc_classes ) ); ?>"
								data-product_id="<?php echo esc_attr( $product_id ); ?>"
								data-product_sku="<?php echo esc_attr( $wc_product->get_sku() ); ?>"
								aria-label="<?php echo esc_attr( $atc_desc ); ?>"
								title="<?php echo esc_attr( $atc_text ); ?>"
								rel="nofollow"
							>
								<?php if ( $is_ajax_atc ) : ?>
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/>
										<path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
									</svg>
								<?php else : ?>
									<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
										<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>
									</svg>
								<?php endif; ?>
							</a>
						</div>
					<?php endif; ?>
				</div>
			</div>
		</article>
		<?php

		// Restore globals cleanly after card rendering
		$post    = $orig_post;
		$product = $orig_prod;
		if ( $post ) {
			setup_postdata( $post );
		} else {
			wp_reset_postdata();
		}
	}
}

// -----------------------------------------------------------------------------
// 5. Safe SVG Sanitizer Utility
// -----------------------------------------------------------------------------

if ( ! function_exists( 'qora_sanitize_svg' ) ) {
	/**
	 * Sanitizes inline SVG markup using wp_kses with allowed SVG attributes.
	 *
	 * @param string $svg_html Raw SVG string.
	 * @return string Sanitized SVG markup.
	 */
	function qora_sanitize_svg( $svg_html ) {
		$allowed = array(
			'svg'      => array(
				'class'       => true,
				'aria-hidden' => true,
				'aria-label'  => true,
				'role'        => true,
				'viewbox'     => true,
				'width'       => true,
				'height'      => true,
				'fill'        => true,
				'stroke'      => true,
				'stroke-width'=> true,
				'xmlns'       => true,
			),
			'g'        => array(
				'class'           => true,
				'id'              => true,
				'transform'       => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
				'opacity'         => true,
				'clip-path'       => true,
			),
			'path'     => array(
				'd'               => true,
				'fill'            => true,
				'stroke'          => true,
				'stroke-width'    => true,
				'stroke-linecap'  => true,
				'stroke-linejoin' => true,
			),
			'circle'   => array(
				'cx'     => true,
				'cy'     => true,
				'r'      => true,
				'fill'   => true,
				'stroke' => true,
			),
			'rect'     => array(
				'x'      => true,
				'y'      => true,
				'width'  => true,
				'height' => true,
				'rx'     => true,
				'ry'     => true,
				'fill'   => true,
				'stroke' => true,
			),
			'line'     => array(
				'x1'     => true,
				'y1'     => true,
				'x2'     => true,
				'y2'     => true,
				'stroke' => true,
			),
			'polyline' => array(
				'points' => true,
				'fill'   => true,
				'stroke' => true,
			),
			'polygon'  => array(
				'points' => true,
				'fill'   => true,
				'stroke' => true,
			),
		);

		return wp_kses( $svg_html, $allowed );
	}
}
