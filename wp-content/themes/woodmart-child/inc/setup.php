<?php
/**
 * Theme Setup, Block Category & Asset Enqueueing
 *
 * @package woodmart-child
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'qora_register_block_category' ) ) {
	/**
	 * Register 'Qoralink' custom block category at the top of the block inserter.
	 *
	 * @param array                   $categories Array of block categories.
	 * @param WP_Block_Editor_Context $context    Current block editor context.
	 * @return array Modified array of block categories.
	 */
	function qora_register_block_category( $categories, $context ) {
		if ( ! is_array( $categories ) ) {
			$categories = array();
		}

		$qora_category = array(
			'slug'  => 'qoralink',
			'title' => esc_html__( 'Qoralink', 'woodmart-child' ),
			'icon'  => null,
		);

		// Prepend so Qoralink blocks are prominently displayed at the top.
		return array_merge( array( $qora_category ), $categories );
	}
	add_filter( 'block_categories_all', 'qora_register_block_category', 10, 2 );
}

if ( ! function_exists( 'qora_theme_setup_supports' ) ) {
	/**
	 * Declare theme supports required for full-bleed and aligned Gutenberg blocks.
	 *
	 * @return void
	 */
	function qora_theme_setup_supports() {
		add_theme_support( 'align-wide' );
		add_theme_support( 'editor-styles' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'responsive-embeds' );
		add_editor_style( array(
			'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
			'assets/css/tokens.css',
			'assets/css/qora-blocks.css',
			'style.css'
		) );
	}
	add_action( 'after_setup_theme', 'qora_theme_setup_supports', 20 );
}

if ( ! function_exists( 'qora_enqueue_frontend_assets' ) ) {
	/**
	 * Enqueue design tokens, child theme stylesheet, and global assets.
	 * Typography is handled natively by WoodMart's built-in font loader.
	 *
	 * @return void
	 */
	function qora_enqueue_frontend_assets() {
		// 0. Enqueue Google Fonts: Plus Jakarta Sans for complete Prototype typography fidelity
		wp_enqueue_style(
			'qora-google-fonts',
			'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);

		// 1. Qoralink Design Tokens CSS (Check assets/css/tokens.css then css/tokens.css)
		$token_rel_path = file_exists( QORA_THEME_DIR . '/assets/css/tokens.css' )
			? '/assets/css/tokens.css'
			: ( file_exists( QORA_THEME_DIR . '/css/tokens.css' ) ? '/css/tokens.css' : '' );

		if ( ! empty( $token_rel_path ) ) {
			wp_enqueue_style(
				'qora-design-tokens',
				QORA_THEME_URI . $token_rel_path,
				array(),
				QORA_THEME_VERSION
			);
		}

		// 2. Child Theme Stylesheet (dependent on WoodMart parent style)
		wp_enqueue_style(
			'child-style',
			QORA_THEME_URI . '/style.css',
			array( 'woodmart-style' ),
			filemtime( QORA_THEME_DIR . '/style.css' )
		);

		// 3. Pre-register / enqueue Site Header block assets globally for header.php
		$header_style_path = QORA_THEME_DIR . '/build/blocks/site-header/style-index.css';
		if ( file_exists( $header_style_path ) ) {
			wp_enqueue_style(
				'qora-site-header-style',
				QORA_THEME_URI . '/build/blocks/site-header/style-index.css',
				array( 'child-style' ),
				QORA_THEME_VERSION
			);
		}

		// 4. Enqueue consolidated flat CSS for all 7 Qora blocks
		if ( file_exists( QORA_THEME_DIR . '/assets/css/qora-blocks.css' ) ) {
			wp_enqueue_style(
				'qora-blocks-consolidated',
				QORA_THEME_URI . '/assets/css/qora-blocks.css',
				array( 'child-style' ),
				filemtime( QORA_THEME_DIR . '/assets/css/qora-blocks.css' )
			);
		}

		$header_view_path = QORA_THEME_DIR . '/build/blocks/site-header/view.js';
		$header_asset_php = QORA_THEME_DIR . '/build/blocks/site-header/view.asset.php';
		if ( file_exists( $header_view_path ) ) {
			$deps    = array();
			$version = filemtime( $header_view_path );
			if ( file_exists( $header_asset_php ) ) {
				$asset_info = require $header_asset_php;
				$deps       = isset( $asset_info['dependencies'] ) ? $asset_info['dependencies'] : array();
			}
			wp_enqueue_script(
				'qora-site-header-view',
				QORA_THEME_URI . '/build/blocks/site-header/view.js',
				$deps,
				$version,
				true
			);
			$header_search_attrs = array();
			if ( post_type_exists( 'woodmart_layout' ) && function_exists( 'parse_blocks' ) ) {
				$header_layout_post = get_page_by_path( 'qoralink-global-header', OBJECT, 'woodmart_layout' );
				if ( $header_layout_post && ! empty( $header_layout_post->post_content ) ) {
					$parsed_header_blocks = parse_blocks( $header_layout_post->post_content );
					foreach ( $parsed_header_blocks as $parsed_block ) {
						if ( isset( $parsed_block['blockName'] ) && 'qora/site-header' === $parsed_block['blockName'] && ! empty( $parsed_block['attrs'] ) && is_array( $parsed_block['attrs'] ) ) {
							$header_search_attrs = $parsed_block['attrs'];
							break;
						}
					}
				}
			}

			wp_localize_script(
				'qora-site-header-view',
				'qoraHeaderConfig',
				array(
					'restUrl'  => esc_url_raw( rest_url( 'qora/v1/search-products' ) ),
					'ajaxUrl'  => esc_url_raw( admin_url( 'admin-ajax.php' ) ),
					'wcAjax'   => class_exists( 'WC_AJAX' ) ? esc_url_raw( WC_AJAX::get_endpoint( 'qora_live_product_search' ) ) : '',
					'homeUrl'  => esc_url_raw( home_url( '/' ) ),
					'limit'    => 5,
					'minChars' => 2,
					'i18n'     => array(
						'searching'   => isset( $header_search_attrs['searchSearchingText'] ) && '' !== trim( (string) $header_search_attrs['searchSearchingText'] )
							? sanitize_text_field( $header_search_attrs['searchSearchingText'] )
							: __( 'Searching products...', 'woodmart-child' ),
						'noResults'   => isset( $header_search_attrs['searchNoResultsText'] ) && '' !== trim( (string) $header_search_attrs['searchNoResultsText'] )
							? sanitize_text_field( $header_search_attrs['searchNoResultsText'] )
							: __( 'No products found for', 'woodmart-child' ),
						'viewAll'     => isset( $header_search_attrs['searchViewAllText'] ) && '' !== trim( (string) $header_search_attrs['searchViewAllText'] )
							? sanitize_text_field( $header_search_attrs['searchViewAllText'] )
							: __( 'View all results', 'woodmart-child' ),
						'clearSearch' => isset( $header_search_attrs['searchClearLabel'] ) && '' !== trim( (string) $header_search_attrs['searchClearLabel'] )
							? sanitize_text_field( $header_search_attrs['searchClearLabel'] )
							: __( 'Clear search', 'woodmart-child' ),
						'suggestions' => isset( $header_search_attrs['searchSuggestionsText'] ) && '' !== trim( (string) $header_search_attrs['searchSuggestionsText'] )
							? sanitize_text_field( $header_search_attrs['searchSuggestionsText'] )
							: __( 'Suggested Products', 'woodmart-child' ),
					),
				)
			);
		}

		$slider_view_path = QORA_THEME_DIR . '/build/blocks/hero-slider/view.js';
		if ( file_exists( $slider_view_path ) ) {
			wp_enqueue_script(
				'qora-hero-slider-view',
				QORA_THEME_URI . '/build/blocks/hero-slider/view.js',
				array(),
				filemtime( $slider_view_path ),
				true
			);
		}

		$wishlist_script_path = QORA_THEME_DIR . '/assets/js/qora-wishlist.js';
		if ( file_exists( $wishlist_script_path ) ) {
			wp_enqueue_script(
				'qora-wishlist-handler',
				QORA_THEME_URI . '/assets/js/qora-wishlist.js',
				array( 'jquery' ),
				filemtime( $wishlist_script_path ),
				true
			);
			wp_localize_script(
				'qora-wishlist-handler',
				'qoraWishlistI18n',
				array(
					'add'    => __( 'Add to wishlist', 'woodmart' ),
					'remove' => __( 'Remove from wishlist', 'woodmart' ),
				)
			);
		}
	}
	add_action( 'wp_enqueue_scripts', 'qora_enqueue_frontend_assets', 1000 );
}

if ( ! function_exists( 'qora_enqueue_block_editor_assets' ) ) {
	/**
	 * Enqueue design tokens, consolidated block CSS, and child style.css into the Gutenberg Block Editor.
	 *
	 * @return void
	 */
	function qora_enqueue_block_editor_assets() {
		if ( ! is_admin() ) {
			return;
		}

		wp_enqueue_style(
			'qora-editor-google-fonts',
			'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap',
			array(),
			null
		);

		$token_rel_path = file_exists( QORA_THEME_DIR . '/assets/css/tokens.css' )
			? '/assets/css/tokens.css'
			: ( file_exists( QORA_THEME_DIR . '/css/tokens.css' ) ? '/css/tokens.css' : '' );

		if ( ! empty( $token_rel_path ) ) {
			wp_enqueue_style(
				'qora-editor-tokens',
				QORA_THEME_URI . $token_rel_path,
				array(),
				QORA_THEME_VERSION
			);
		}

		if ( file_exists( QORA_THEME_DIR . '/assets/css/qora-blocks.css' ) ) {
			wp_enqueue_style(
				'qora-editor-blocks-consolidated',
				QORA_THEME_URI . '/assets/css/qora-blocks.css',
				array(),
				filemtime( QORA_THEME_DIR . '/assets/css/qora-blocks.css' )
			);
		}

		if ( file_exists( QORA_THEME_DIR . '/style.css' ) ) {
			wp_enqueue_style(
				'qora-editor-child-style',
				QORA_THEME_URI . '/style.css',
				array( 'qora-editor-blocks-consolidated' ),
				filemtime( QORA_THEME_DIR . '/style.css' )
			);
		}

		$editor_fixes = '
			.editor-styles-wrapper .wp-block { max-width: 1360px !important; }
			.editor-styles-wrapper .wp-block[data-align="full"] { max-width: none !important; }
			.editor-styles-wrapper .qora-product-showcase__grid {
				display: grid !important;
				grid-template-columns: repeat(var(--qora-prod-cols, 6), minmax(0, 1fr));
				gap: 18px !important;
				width: 100% !important;
				box-sizing: border-box !important;
			}
			.editor-styles-wrapper .qora-showcase-card {
				min-width: 0 !important;
				width: 100% !important;
				box-sizing: border-box !important;
			}
			@media (max-width: 1200px) {
				.editor-styles-wrapper .qora-product-showcase__grid {
					grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
					gap: 16px !important;
				}
			}
			@media (max-width: 991.98px) {
				.editor-styles-wrapper .qora-product-showcase__grid {
					grid-template-columns: repeat(3, minmax(0, 1fr)) !important;
					gap: 14px !important;
				}
			}
			@media (max-width: 767.98px) {
				.editor-styles-wrapper .qora-product-showcase__grid {
					grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
					gap: 10px !important;
				}
				.editor-styles-wrapper .qora-showcase-card {
					min-height: 295px !important;
					padding: 10px !important;
				}
				.editor-styles-wrapper .qora-showcase-card__media {
					height: 120px !important;
				}
			}
			@media (max-width: 360px) {
				.editor-styles-wrapper .qora-product-showcase__grid {
					grid-template-columns: 1fr !important;
					gap: 10px !important;
				}
			}
			.editor-styles-wrapper .qora-showcase-card__media {
				height: 140px !important;
				max-height: 140px !important;
				display: flex !important;
				align-items: center !important;
				justify-content: center !important;
				overflow: hidden !important;
			}
			.editor-styles-wrapper .qora-showcase-card__media img {
				max-width: 92% !important;
				max-height: 126px !important;
				width: auto !important;
				height: auto !important;
				object-fit: contain !important;
			}
			.editor-styles-wrapper .qora-showcase-card__labels {
				position: absolute !important;
				top: 10px !important;
				left: 10px !important;
				right: auto !important;
				bottom: auto !important;
				z-index: 6 !important;
				pointer-events: none !important;
				margin: 0 !important;
				padding: 0 !important;
			}
			.editor-styles-wrapper .qora-showcase-card__labels .product-labels {
				position: static !important;
				top: auto !important;
				left: auto !important;
				inset: auto !important;
				transform: none !important;
				display: flex !important;
				flex-direction: column !important;
				align-items: flex-start !important;
				gap: 4px !important;
				margin: 0 !important;
				padding: 0 !important;
			}
			.editor-styles-wrapper .qora-showcase-card .product-label {
				display: inline-flex !important;
				align-items: center !important;
				justify-content: center !important;
				min-height: 0 !important;
				min-width: 0 !important;
				max-width: none !important;
				white-space: nowrap !important;
				font-size: 11px !important;
				font-weight: 700 !important;
				line-height: 1 !important;
				padding: 4px 7px !important;
				border-radius: 6px !important;
				text-transform: uppercase !important;
			}
			.editor-styles-wrapper .qora-showcase-card .product-label.onsale {
				background-color: #E53935 !important;
				color: #FFFFFF !important;
			}
			.editor-styles-wrapper .qora-showcase-card .product-label.new {
				background-color: var(--wd-primary-color, #4E92A8) !important;
				color: #FFFFFF !important;
			}
			.editor-styles-wrapper .qora-showcase-card .product-label.featured {
				background-color: #F59E0B !important;
				color: #FFFFFF !important;
			}
			.editor-styles-wrapper .qora-showcase-card .product-label.out-of-stock {
				background-color: #64748B !important;
				color: #FFFFFF !important;
			}
			.editor-styles-wrapper .qora-showcase-card__rating {
				margin: 2px 0 6px !important;
				line-height: 1 !important;
			}
			.editor-styles-wrapper .qora-showcase-card__rating .star-rating {
				font-size: 11px !important;
				color: #EAB308 !important;
				display: inline-block !important;
			}
			.editor-styles-wrapper .qora-showcase-card__price {
				display: inline-flex !important;
				align-items: baseline !important;
				flex-wrap: wrap !important;
				gap: 6px !important;
			}
			.editor-styles-wrapper .qora-showcase-card__price del {
				font-size: 11.5px !important;
				font-weight: 500 !important;
				color: #94A3B8 !important;
				text-decoration: line-through !important;
				opacity: 0.85 !important;
			}
			.editor-styles-wrapper .qora-showcase-card__price ins {
				font-size: 14.5px !important;
				font-weight: 800 !important;
				color: var(--wd-primary-color, #4E92A8) !important;
				text-decoration: none !important;
			}
		';
		wp_add_inline_style( 'qora-editor-blocks-consolidated', $editor_fixes );
	}
	add_action( 'enqueue_block_editor_assets', 'qora_enqueue_block_editor_assets' );
	add_action( 'enqueue_block_assets', 'qora_enqueue_block_editor_assets' );
}

/**
 * Definitively clean and purge qora/trust-bar from post content across the database.
 */
function qora_cleanup_trust_bar_from_posts() {
	// 1. Unregister block type if registered anywhere
	if ( function_exists( 'unregister_block_type' ) && class_exists( 'WP_Block_Type_Registry' ) ) {
		if ( WP_Block_Type_Registry::get_instance()->is_registered( 'qora/trust-bar' ) ) {
			unregister_block_type( 'qora/trust-bar' );
		}
	}

	// 2. Check front page
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id > 0 ) {
		$post = get_post( $front_id );
		if ( $post && strpos( $post->post_content, 'wp:qora/trust-bar' ) !== false ) {
			$cleaned = preg_replace( '/<!--\s*wp:qora\/trust-bar(?:\s+.*?)?\s*-->.*?<!--\s*\/wp:qora\/trust-bar\s*-->/s', '', $post->post_content );
			$cleaned = preg_replace( '/<!--\s*wp:qora\/trust-bar(?:\s+.*?)?\s*\/-->/s', '', $cleaned );
			$cleaned = trim( preg_replace( '/\n{3,}/', "\n\n", $cleaned ) );
			wp_update_post( array(
				'ID'           => $front_id,
				'post_content' => $cleaned,
			) );
		}
	}
}
add_action( 'init', 'qora_cleanup_trust_bar_from_posts', 20 );

/**
 * Filter allowed block types to ensure qora/trust-bar cannot be inserted in the Gutenberg editor.
 */
function qora_disallow_trust_bar_block( $allowed_block_types, $editor_context ) {
	if ( is_array( $allowed_block_types ) ) {
		return array_values( array_diff( $allowed_block_types, array( 'qora/trust-bar' ) ) );
	}
	return $allowed_block_types;
}
add_filter( 'allowed_block_types_all', 'qora_disallow_trust_bar_block', 99, 2 );

