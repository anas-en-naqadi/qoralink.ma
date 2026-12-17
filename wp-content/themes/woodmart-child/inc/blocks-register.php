<?php
/**
 * Dynamic Gutenberg Block Registration
 *
 * Scans build/blocks/ for compiled block metadata (block.json) and registers
 * each block type using WordPress core register_block_type().
 *
 * @package woodmart-child
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'qora_register_custom_blocks' ) ) {
	/**
	 * Automatically register all compiled Gutenberg blocks in build/blocks/.
	 *
	 * @return void
	 */
	function qora_register_custom_blocks() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$build_dir = QORA_BLOCKS_BUILD_DIR;

		// Expected 7 Qoralink blocks for deterministic ordering
		$expected_blocks = array(
			'site-header',
			'site-footer',
			'hero-slider',
			'category-grid',
			'feature-banner',
			'product-showcase',
			'promo-duo',
		);

		// First, register from the expected list if present
		$registered_slugs = array();
		foreach ( $expected_blocks as $slug ) {
			if ( 'trust-bar' === $slug ) {
				continue;
			}
			$block_path = $build_dir . '/' . $slug;
			if ( file_exists( $block_path . '/block.json' ) ) {
				$result = register_block_type( $block_path );
				if ( $result ) {
					$registered_slugs[] = $slug;
				}
			}
		}

		// Second, dynamically discover any additional blocks compiled into build/blocks/
		if ( is_dir( $build_dir ) ) {
			$block_dirs = glob( $build_dir . '/*', GLOB_ONLYDIR );
			if ( is_array( $block_dirs ) ) {
				foreach ( $block_dirs as $block_dir ) {
					$slug = basename( $block_dir );
					if ( 'trust-bar' === $slug || in_array( $slug, $registered_slugs, true ) ) {
						continue; // Trust-bar is permanently removed, or already registered
					}
					if ( file_exists( $block_dir . '/block.json' ) ) {
						register_block_type( $block_dir );
					}
				}
			}
		}

		// Definitively unregister qora/trust-bar if present
		if ( function_exists( 'unregister_block_type' ) && class_exists( 'WP_Block_Type_Registry' ) ) {
			if ( WP_Block_Type_Registry::get_instance()->is_registered( 'qora/trust-bar' ) ) {
				unregister_block_type( 'qora/trust-bar' );
			}
		}
	}
	add_action( 'init', 'qora_register_custom_blocks', 10 );
}

if ( ! function_exists( 'qora_register_woodmart_header_layout' ) ) {
	/**
	 * Register 'Global Header' layout type in WoodMart Layouts (woodmart_layout)
	 * and auto-provision the single 'Qoralink Global Header' layout post.
	 *
	 * @return void
	 */
	function qora_register_woodmart_header_layout() {
		if ( ! post_type_exists( 'woodmart_layout' ) ) {
			return;
		}

		// 1. Add 'header' => 'Global Header' and 'footer' => 'Global Footer' to XTS\Modules\Layouts\Admin::$layout_types
		if ( class_exists( 'XTS\Modules\Layouts\Admin' ) ) {
			try {
				$admin_instance = \XTS\Modules\Layouts\Admin::get_instance();
				$ref_prop       = new \ReflectionProperty( $admin_instance, 'layout_types' );
				$ref_prop->setAccessible( true );
				$types = $ref_prop->getValue( $admin_instance );
				if ( is_array( $types ) ) {
					$changed = false;
					if ( ! isset( $types['header'] ) ) {
						$types = array( 'header' => esc_html__( 'Global Header', 'woodmart-child' ) ) + $types;
						$changed = true;
					}
					if ( ! isset( $types['footer'] ) ) {
						$types = array( 'footer' => esc_html__( 'Global Footer', 'woodmart-child' ) ) + $types;
						$changed = true;
					}
					if ( $changed ) {
						$ref_prop->setValue( $admin_instance, $types );
					}
				}
			} catch ( \Throwable $e ) { // phpcs:ignore
				// Ignore reflection error on older PHP/WoodMart versions
			}
		}

		// 2. Ensure the single 'Qoralink Global Header' layout post exists in woodmart_layout
		$existing = get_page_by_path( 'qoralink-global-header', OBJECT, 'woodmart_layout' );
		if ( ! $existing ) {
			$post_id = wp_insert_post(
				array(
					'post_title'   => 'Qoralink Global Header',
					'post_name'    => 'qoralink-global-header',
					'post_type'    => 'woodmart_layout',
					'post_status'  => 'publish',
					'post_content' => '<!-- wp:qora/site-header /-->',
				)
			);
			if ( $post_id && ! is_wp_error( $post_id ) ) {
				update_post_meta( $post_id, 'wd_layout_type', 'header' );
			}
		} elseif ( '' === get_post_meta( $existing->ID, 'wd_layout_type', true ) ) {
			update_post_meta( $existing->ID, 'wd_layout_type', 'header' );
		}

		// 3. Ensure the single 'Qoralink Global Footer' layout post exists in woodmart_layout with editable qora/site-footer block
		$existing_footer = get_page_by_path( 'qoralink-global-footer', OBJECT, 'woodmart_layout' );
		if ( ! $existing_footer ) {
			$footer_post_id = wp_insert_post(
				array(
					'post_title'   => 'Qoralink Global Footer',
					'post_name'    => 'qoralink-global-footer',
					'post_type'    => 'woodmart_layout',
					'post_status'  => 'publish',
					'post_content' => '<!-- wp:qora/site-footer /-->',
				)
			);
			if ( $footer_post_id && ! is_wp_error( $footer_post_id ) ) {
				update_post_meta( $footer_post_id, 'wd_layout_type', 'footer' );
			}
		} else {
			if ( '' === get_post_meta( $existing_footer->ID, 'wd_layout_type', true ) ) {
				update_post_meta( $existing_footer->ID, 'wd_layout_type', 'footer' );
			}
			// If existing layout post has empty content, seed it with the editable block!
			if ( empty( trim( $existing_footer->post_content ) ) ) {
				wp_update_post(
					array(
						'ID'           => $existing_footer->ID,
						'post_content' => '<!-- wp:qora/site-footer /-->',
					)
				);
			}
		}
	}
	add_action( 'init', 'qora_register_woodmart_header_layout', 25 );
}

if ( ! function_exists( 'qora_render_site_footer_block' ) ) {
	/**
	 * Safe helper to render the custom modern Qoralink Footer.
	 *
	 * Checks for user custom layout in WoodMart Layouts ('qoralink-global-footer')
	 * or renders qora/site-footer block with fallback to template-parts.
	 *
	 * @return void
	 */
	function qora_render_site_footer_block() {
		if ( post_type_exists( 'woodmart_layout' ) ) {
			$footer_layout = get_page_by_path( 'qoralink-global-footer', OBJECT, 'woodmart_layout' );
			if ( $footer_layout && 'publish' === $footer_layout->post_status && ! empty( trim( $footer_layout->post_content ) ) ) {
				echo do_blocks( $footer_layout->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				return;
			}
		}

		if ( function_exists( 'render_block' ) && class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( 'qora/site-footer' ) ) {
			echo render_block( array( // phpcs:ignore
				'blockName' => 'qora/site-footer',
				'attrs'     => array(),
			) );
			return;
		}

		$fallback_template = QORA_THEME_DIR . '/template-parts/footer/site-footer.php';
		if ( file_exists( $fallback_template ) ) {
			require $fallback_template;
		}
	}
}

if ( ! function_exists( 'qora_render_site_header_block' ) ) {
	/**
	 * Safe helper to render the qora/site-header block in header.php.
	 *
	 * Reads the single 'Qoralink Global Header' layout from WoodMart Layouts
	 * (woodmart_layout) so it can be edited from one central place in WP Admin.
	 *
	 * @return void
	 */
	function qora_render_site_header_block() {
		// 1. Render from the single 'Qoralink Global Header' WoodMart Layout if published
		if ( post_type_exists( 'woodmart_layout' ) ) {
			$header_layout = get_page_by_path( 'qoralink-global-header', OBJECT, 'woodmart_layout' );
			if ( $header_layout && 'publish' === $header_layout->post_status && ! empty( trim( $header_layout->post_content ) ) ) {
				echo do_blocks( $header_layout->post_content ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				return;
			}
		}

		// 2. Fallback: render default qora/site-header block
		if ( function_exists( 'render_block' ) && class_exists( 'WP_Block_Type_Registry' ) && WP_Block_Type_Registry::get_instance()->is_registered( 'qora/site-header' ) ) {
			echo render_block( array( // phpcs:ignore
				'blockName' => 'qora/site-header',
				'attrs'     => array(),
			) );
		} elseif ( file_exists( QORA_BLOCKS_BUILD_DIR . '/site-header/render.php' ) ) {
			$attributes = array();
			$content    = '';
			$block      = null;
			require QORA_BLOCKS_BUILD_DIR . '/site-header/render.php';
		}
	}
}
