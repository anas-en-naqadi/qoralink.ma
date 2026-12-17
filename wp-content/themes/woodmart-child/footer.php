<?php
/**
 * WoodMart Child Theme - Global Footer Template Override
 *
 * Implements modern, responsive, high-aesthetic Qoralink footer
 * keeping the top trust bar and replacing the widget links with clean,
 * brand-aligned sections that can also be customized via WoodMart Layouts.
 *
 * @package woodmart-child
 * @version 1.1.0
 */

defined( 'ABSPATH' ) || exit;

if ( woodmart_get_opt( 'collapse_footer_widgets' ) && ( ! woodmart_get_opt( 'mobile_optimization', 0 ) || ( wp_is_mobile() && woodmart_get_opt( 'mobile_optimization' ) ) ) ) {
	woodmart_enqueue_inline_style( 'widget-collapse' );
	woodmart_enqueue_js_script( 'widget-collapse' );
}

$page_id             = woodmart_page_ID();
$disable_footer_page = woodmart_get_post_meta_value( $page_id, '_woodmart_footer_off' );
?>
<?php if ( woodmart_needs_footer() && ! woodmart_is_woo_ajax() ) : ?>
	<?php woodmart_page_bottom_part(); ?>
<?php endif; ?>

</div><!-- .main-page-wrapper -->

<?php if ( woodmart_needs_footer() && ! $disable_footer_page ) : ?>
	<?php
	if ( function_exists( 'qora_render_site_footer_block' ) ) {
		qora_render_site_footer_block();
	} else {
		$fallback = get_stylesheet_directory() . '/template-parts/footer/site-footer.php';
		if ( file_exists( $fallback ) ) {
			require $fallback;
		}
	}
	?>
<?php endif; ?>

<div class="wd-close-side wd-fill"></div>
<?php do_action( 'woodmart_before_wp_footer' ); ?>
<?php wp_footer(); ?>
</body>
</html>
