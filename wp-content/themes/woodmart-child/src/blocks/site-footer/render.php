<?php
/**
 * Server-side render for qora/site-footer block
 *
 * @package woodmart-child
 */

defined( 'ABSPATH' ) || exit;

$home_url = rtrim( home_url(), '/' );
$year     = function_exists( 'wp_date' ) ? wp_date( 'Y' ) : gmdate( 'Y' );

// Extract attributes with robust fallbacks
$show_trust_bar    = isset( $attributes['showTrustBar'] ) ? (bool) $attributes['showTrustBar'] : true;
$default_trust_items = array(
	array( 'icon' => 'truck', 'title' => __( 'FAST DELIVERY', 'woodmart-child' ), 'subtitle' => __( 'Across Morocco', 'woodmart-child' ) ),
	array( 'icon' => 'card', 'title' => __( 'SECURE PAYMENT', 'woodmart-child' ), 'subtitle' => __( 'CMI, cards & more', 'woodmart-child' ) ),
	array( 'icon' => 'headset', 'title' => __( '24/7 SUPPORT', 'woodmart-child' ), 'subtitle' => __( "We're here to help", 'woodmart-child' ) ),
	array( 'icon' => 'warranty', 'title' => __( 'OFFICIAL WARRANTY', 'woodmart-child' ), 'subtitle' => __( 'Genuine products', 'woodmart-child' ) ),
);
$raw_trust_items   = isset( $attributes['trustItems'] ) && is_array( $attributes['trustItems'] ) ? $attributes['trustItems'] : $default_trust_items;
$trust_items       = array();
foreach ( $raw_trust_items as $t_item ) {
	if ( ! is_array( $t_item ) ) {
		continue;
	}
	$t_title    = isset( $t_item['title'] ) ? sanitize_text_field( $t_item['title'] ) : '';
	$t_subtitle = isset( $t_item['subtitle'] ) ? sanitize_text_field( $t_item['subtitle'] ) : '';
	if ( '' === $t_title && '' === $t_subtitle ) {
		continue;
	}
	$trust_items[] = array(
		'icon'     => isset( $t_item['icon'] ) ? sanitize_key( $t_item['icon'] ) : 'check',
		'title'    => $t_title,
		'subtitle' => $t_subtitle,
	);
}
$logo_url_raw      = isset( $attributes['logoUrl'] ) ? trim( (string) $attributes['logoUrl'] ) : '';
$logo_alt          = isset( $attributes['logoAlt'] ) && '' !== trim( (string) $attributes['logoAlt'] ) ? sanitize_text_field( $attributes['logoAlt'] ) : get_bloginfo( 'name' );
$brand_desc        = isset( $attributes['brandDescription'] ) ? $attributes['brandDescription'] : 'Premium tech, certified refurbished computers, and smart accessories engineered for performance, reliability, and everyday life in Morocco.';
$contact_address   = isset( $attributes['contactAddress'] ) ? $attributes['contactAddress'] : 'Morocco • Nationwide Express Delivery';
$contact_phone     = isset( $attributes['contactPhone'] ) ? $attributes['contactPhone'] : '+212 6 00 00 00 00';
$contact_email     = isset( $attributes['contactEmail'] ) ? $attributes['contactEmail'] : 'contact@qoralink.com';
$show_socials      = isset( $attributes['showSocials'] ) ? (bool) $attributes['showSocials'] : true;
$social_fb         = isset( $attributes['socialFacebook'] ) ? $attributes['socialFacebook'] : '#';
$social_ig         = isset( $attributes['socialInstagram'] ) ? $attributes['socialInstagram'] : '#';
$social_wa         = isset( $attributes['socialWhatsapp'] ) ? $attributes['socialWhatsapp'] : '#';
$social_li         = isset( $attributes['socialLinkedin'] ) ? $attributes['socialLinkedin'] : '#';
$categories_title  = isset( $attributes['categoriesTitle'] ) ? $attributes['categoriesTitle'] : 'CATEGORIES';
$show_deals_badge  = isset( $attributes['showDealsBadge'] ) ? (bool) $attributes['showDealsBadge'] : true;
$deals_badge_text  = isset( $attributes['dealsBadgeText'] ) ? $attributes['dealsBadgeText'] : 'Special Deals';
$deals_badge_url   = isset( $attributes['dealsBadgeUrl'] ) ? $attributes['dealsBadgeUrl'] : '/shop/?on_sale=1';
$promise_trust_title = isset( $attributes['promiseTrustTitle'] ) ? $attributes['promiseTrustTitle'] : 'OUR PROMISE & TRUST';
$promise_trust_links = isset( $attributes['promiseTrustLinks'] ) && is_array( $attributes['promiseTrustLinks'] ) ? $attributes['promiseTrustLinks'] : array(
	array( 'title' => 'Certified Quality Standard', 'url' => '/about-us/' ),
	array( 'title' => '1-Year Official Warranty', 'url' => '/faqs/' ),
	array( 'title' => 'Cash on Delivery & Payment', 'url' => '/shipping/' ),
	array( 'title' => '7-Day Easy Returns', 'url' => '/faqs/' ),
);
$help_orders_title = isset( $attributes['helpOrdersTitle'] ) ? $attributes['helpOrdersTitle'] : 'HELP & ORDERS';
$help_orders_links = isset( $attributes['helpOrdersLinks'] ) && is_array( $attributes['helpOrdersLinks'] ) ? $attributes['helpOrdersLinks'] : array(
	array( 'title' => 'Track Your Order', 'url' => '/track-order/' ),
	array( 'title' => 'Delivery & Shipping', 'url' => '/shipping/' ),
	array( 'title' => 'Frequently Asked Questions', 'url' => '/faqs/' ),
	array( 'title' => 'My Account & Orders', 'url' => '/my-account/' ),
);
$about_legal_title = isset( $attributes['aboutLegalTitle'] ) ? $attributes['aboutLegalTitle'] : 'ABOUT & LEGAL';
$about_legal_links = isset( $attributes['aboutLegalLinks'] ) && is_array( $attributes['aboutLegalLinks'] ) ? $attributes['aboutLegalLinks'] : array(
	array( 'title' => 'About Qoralink', 'url' => '/about-us/' ),
	array( 'title' => 'Contact & Support', 'url' => '/contact-us/' ),
	array( 'title' => 'Privacy Policy', 'url' => '/privacy-policy-2/' ),
	array( 'title' => 'Terms & Conditions', 'url' => '/privacy-policy-2/' ),
);
$copyright_brand   = isset( $attributes['copyrightBrand'] ) ? sanitize_text_field( $attributes['copyrightBrand'] ) : 'Qoralink';
$copyright_text    = isset( $attributes['copyrightText'] ) ? sanitize_text_field( $attributes['copyrightText'] ) : 'All rights reserved. High-performance technology delivered across Morocco.';

// Clean URLs
$clean_url = function( $url ) use ( $home_url ) {
	if ( empty( $url ) ) {
		return $home_url . '/';
	}
	if ( strpos( $url, 'http://' ) === 0 || strpos( $url, 'https://' ) === 0 || strpos( $url, 'tel:' ) === 0 || strpos( $url, 'mailto:' ) === 0 || $url === '#' ) {
		return $url;
	}
	return $home_url . '/' . ltrim( $url, '/' );
};

$logo_url = ! empty( $logo_url_raw ) ? $clean_url( $logo_url_raw ) : '';

$render_trust_icon = function( $icon ) {
	switch ( $icon ) {
		case 'truck':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="1" y="3" width="15" height="13" rx="1"></rect><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"></polygon><circle cx="5.5" cy="18.5" r="2.5"></circle><circle cx="18.5" cy="18.5" r="2.5"></circle></svg>';
		case 'card':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line><line x1="6" y1="15" x2="10" y2="15"></line></svg>';
		case 'headset':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 18v-6a9 9 0 0 1 18 0v6"></path><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path></svg>';
		case 'warranty':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="7"></circle><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline><polyline points="9 8 11 10 15 6"></polyline></svg>';
		case 'shield':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><polyline points="9 12 11 14 15 10"></polyline></svg>';
		case 'return':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"></polyline><path d="M3.51 15a9 9 0 1 0 2.13-9.36L1 10"></path></svg>';
		case 'lock':
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>';
		case 'check':
		default:
			return '<svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"></circle><polyline points="9 12 11 14 15 10"></polyline></svg>';
	}
};

// Dynamically fetch parent WooCommerce categories from DB
$parent_categories = get_terms(
	array(
		'taxonomy'   => 'product_cat',
		'parent'     => 0,
		'hide_empty' => false,
		'orderby'    => 'count',
		'order'      => 'DESC',
	)
);
?>
<footer class="qora-site-footer qora-site-footer--light" role="contentinfo" aria-label="<?php esc_attr_e( 'Site Footer', 'woodmart-child' ); ?>">

	<?php if ( $show_trust_bar && ! empty( $trust_items ) ) :
		$trust_cols = max( 1, min( 6, count( $trust_items ) ) );
		?>
		<!-- ===================================================================== -->
		<!-- 1. Top Trust & Guarantees Bar                                         -->
		<!-- ===================================================================== -->
		<div class="qora-footer__trust-bar">
			<div class="qora-footer__container">
				<div class="qora-footer__trust-grid" style="--qora-trust-cols: <?php echo (int) $trust_cols; ?>;">
					<?php foreach ( $trust_items as $t_item ) : ?>
						<div class="qora-footer__trust-item">
							<div class="qora-footer__trust-icon-box">
								<?php echo $render_trust_icon( $t_item['icon'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
							</div>
							<div class="qora-footer__trust-content">
								<?php if ( '' !== $t_item['title'] ) : ?>
									<h4 class="qora-footer__trust-title"><?php echo esc_html( $t_item['title'] ); ?></h4>
								<?php endif; ?>
								<?php if ( '' !== $t_item['subtitle'] ) : ?>
									<p class="qora-footer__trust-subtitle"><?php echo esc_html( $t_item['subtitle'] ); ?></p>
								<?php endif; ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
		</div>
	<?php endif; ?>

	<!-- ===================================================================== -->
	<!-- 2. Main Footer Body: Brand Column, Categories, Customer Service       -->
	<!-- ===================================================================== -->
	<div class="qora-footer__main">
		<div class="qora-footer__container">
			<div class="qora-footer__grid qora-footer__grid--5col">
				
				<!-- Column 1: Brand & Contact -->
				<div class="qora-footer__col qora-footer__col--brand">
					<a href="<?php echo esc_url( $home_url ); ?>/" class="qora-footer__logo" aria-label="<?php echo esc_attr( $logo_alt ); ?>">
						<?php if ( ! empty( $logo_url ) ) : ?>
							<img src="<?php echo esc_url( $logo_url ); ?>" alt="<?php echo esc_attr( $logo_alt ); ?>" class="qora-footer__logo-img qora-logo-img" />
						<?php else : ?>
							<span class="qora-logo-wrap">
								<svg class="qora-logo-emblem" width="34" height="34" viewBox="0 0 233 239" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
									<path d="M113.413 0H117.393L123.364 0.56865L129.051 1.70595L134.737 3.4119L141.277 6.25515L145.826 8.81408L150.375 11.9417L154.071 15.0692L156.63 17.3438L158.62 19.6184L161.748 23.3147L165.16 28.4325L168.003 33.5504L171.415 42.0801L179.661 43.7861L186.484 46.0607L192.171 48.6196L197.004 51.4628L200.985 54.3061L204.965 57.718L208.093 60.8456L211.221 64.8261L214.064 69.091L216.338 73.6402L218.044 77.9051L219.466 83.3073L220.035 86.7192L220.319 89.8467V94.6803L219.75 99.7981L218.613 104.916L216.907 109.749L214.348 115.152L211.505 119.417L208.377 123.397L202.975 128.799L198.426 132.211L193.877 135.054L189.328 137.329L185.347 139.035L179.092 141.025L176.533 141.594H174.543L172.268 139.604L151.797 119.132V118.564L150.659 117.995L148.385 115.436L148.953 114.014L151.512 110.034L153.787 105.485L155.209 101.22L156.062 97.8078L156.63 93.8273V85.0132L155.493 78.758L153.787 73.6402L151.512 69.091L149.806 66.2477L147.247 62.8358L144.12 59.4239L140.139 56.012L135.59 53.1688L131.61 51.1785L125.639 49.1882L121.374 48.3353L119.384 48.0509H110.854L105.736 48.9039L100.049 50.6099L94.0787 53.4531L90.6668 55.7277L87.8235 58.0023L84.6959 60.8456L82.137 63.9731L79.5781 67.6694L76.7348 73.0715L74.7445 79.0424L73.8916 83.3073L73.6072 85.5819V92.9743L74.4602 98.6608L75.8818 103.779L78.1564 108.897L80.7154 113.161L83.8429 117.142L88.3922 121.691L93.2257 125.103L97.4906 127.378L101.755 129.084L105.167 130.221L107.442 132.211L144.12 168.889L143.836 169.742L138.433 172.017L133.316 173.723L126.776 175.144L119.384 175.997H110.57L103.461 175.144L96.0689 173.438L90.9511 171.732L85.8332 169.458L80.9997 166.899L76.7348 164.056L73.6072 161.497L70.764 158.938L67.9207 156.094L64.7932 152.114L61.3813 146.712L59.6753 143.3V142.447L53.9888 141.594L47.4493 139.888L41.7628 137.613L37.2136 135.339L32.0958 132.211L28.3996 129.368L24.9876 126.24L21.8601 123.113L18.1638 118.279L14.7519 112.308L12.4773 106.622L11.0557 101.22L10.2027 95.2489V89.2781L11.34 82.17L13.046 76.4835L15.3206 71.3656L17.5952 67.385L20.4384 63.4045L22.9974 60.5612L24.9876 58.2866L28.1152 55.4434L32.3801 52.3158L36.9293 49.4726L41.4785 47.198L48.018 44.639L53.1358 43.2174L58.2537 42.3644L59.1067 41.5115L61.9499 34.4033L65.0775 28.4325L68.4894 23.599L70.764 20.7557L73.3229 17.9125L76.4505 14.7849L80.431 11.6573L84.4116 8.81408L90.0981 5.6865L97.2062 2.84325L103.746 1.1373L109.432 0.284325L113.413 0Z" fill="#87BFD1"></path>
									<path d="M111.991 95.8176H117.393L121.374 97.2392L123.933 99.2295L125.923 101.504L127.629 104.916L128.482 106.338L129.051 107.475L130.188 108.044L132.178 110.318L138.149 116.289L140.139 117.995L142.13 120.27L143.835 121.691L145.826 123.966L148.385 126.24L149.522 127.662L150.091 127.946V128.515H150.659L152.081 130.221L153.503 131.643L155.208 133.064L156.63 134.77L158.052 136.192L159.758 137.613L162.317 140.172V140.741L163.17 141.025V141.594H163.738L165.16 143.016L167.719 146.143L169.14 149.271L169.425 150.408V155.242L168.287 158.653L166.013 161.781L162.885 164.056L159.758 165.193L158.336 165.477H155.777L152.365 164.624L150.091 163.487L147.247 160.928L104.03 117.711L102.324 114.867L101.471 112.024V107.191L102.324 103.779L104.314 100.367L106.873 98.0922L109.148 96.6705L111.991 95.8176Z" fill="#87BFD1"></path>
								</svg>
								<span class="qora-logo-wordmark">
									<span class="qora-logo-mark">qora</span><span class="qora-logo-text">link</span>
								</span>
							</span>
						<?php endif; ?>
					</a>
					<p class="qora-footer__about-text">
						<?php echo esc_html( $brand_desc ); ?>
					</p>

					<div class="qora-footer__contact-items">
						<?php if ( ! empty( $contact_address ) ) : ?>
							<div class="qora-footer__contact-line">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"></path><circle cx="12" cy="10" r="3"></circle></svg>
								<span><?php echo esc_html( $contact_address ); ?></span>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $contact_phone ) ) : ?>
							<div class="qora-footer__contact-line">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
								<a href="tel:<?php echo esc_attr( preg_replace( '/[^\d+]/', '', $contact_phone ) ); ?>"><?php echo esc_html( $contact_phone ); ?></a>
							</div>
						<?php endif; ?>

						<?php if ( ! empty( $contact_email ) ) : ?>
							<div class="qora-footer__contact-line">
								<svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
								<a href="mailto:<?php echo esc_attr( $contact_email ); ?>"><?php echo esc_html( $contact_email ); ?></a>
							</div>
						<?php endif; ?>
					</div>

					<?php if ( $show_socials ) : ?>
						<!-- Social Icons -->
						<div class="qora-footer__socials">
							<?php if ( ! empty( $social_fb ) ) : ?>
								<a href="<?php echo esc_url( $clean_url( $social_fb ) ); ?>" class="qora-footer__social-btn" aria-label="Facebook" rel="noopener">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z"></path></svg>
								</a>
							<?php endif; ?>
							<?php if ( ! empty( $social_ig ) ) : ?>
								<a href="<?php echo esc_url( $clean_url( $social_ig ) ); ?>" class="qora-footer__social-btn" aria-label="Instagram" rel="noopener">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="5" ry="5"></rect><path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z"></path><line x1="17.5" y1="6.5" x2="17.51" y2="6.5"></line></svg>
								</a>
							<?php endif; ?>
							<?php if ( ! empty( $social_wa ) ) : ?>
								<a href="<?php echo esc_url( $clean_url( $social_wa ) ); ?>" class="qora-footer__social-btn" aria-label="WhatsApp" rel="noopener">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
								</a>
							<?php endif; ?>
							<?php if ( ! empty( $social_li ) ) : ?>
								<a href="<?php echo esc_url( $clean_url( $social_li ) ); ?>" class="qora-footer__social-btn" aria-label="LinkedIn" rel="noopener">
									<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z"></path><rect x="2" y="9" width="4" height="12"></rect><circle cx="4" cy="4" r="2"></circle></svg>
								</a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>

				<!-- Column 2: Parent Categories (Direct from DB) -->
				<div class="qora-footer__col qora-footer__col--accordion" data-accordion="categories">
					<button type="button" class="qora-footer__accordion-toggle" aria-expanded="false" aria-controls="qora-footer-categories-list">
						<h3 class="qora-footer__col-title"><?php echo esc_html( $categories_title ); ?></h3>
						<span class="qora-footer__accordion-icon" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</span>
					</button>
					<ul id="qora-footer-categories-list" class="qora-footer__nav-list qora-footer__accordion-content">
						<?php if ( ! empty( $parent_categories ) && ! is_wp_error( $parent_categories ) ) : ?>
							<?php foreach ( $parent_categories as $p_cat ) :
								if ( 'uncategorized' === $p_cat->slug || 'non-classe' === $p_cat->slug ) {
									continue;
								}
								$cat_link = get_term_link( $p_cat );
								if ( is_wp_error( $cat_link ) ) {
									$cat_link = $home_url . '/shop/';
								}
								?>
								<li>
									<a href="<?php echo esc_url( $cat_link ); ?>">
										<?php echo esc_html( wp_specialchars_decode( $p_cat->name, ENT_QUOTES ) ); ?>
									</a>
								</li>
							<?php endforeach; ?>
						<?php else : ?>
							<li><a href="<?php echo esc_url( $home_url ); ?>/product-category/computers/"><?php esc_html_e( 'Computers', 'woodmart-child' ); ?></a></li>
							<li><a href="<?php echo esc_url( $home_url ); ?>/product-category/audio/"><?php esc_html_e( 'Audio', 'woodmart-child' ); ?></a></li>
							<li><a href="<?php echo esc_url( $home_url ); ?>/product-category/telephonie/"><?php esc_html_e( 'Téléphonie', 'woodmart-child' ); ?></a></li>
						<?php endif; ?>
					</ul>
				</div>

				<!-- Column 3: Our Promise & Trust -->
				<div class="qora-footer__col qora-footer__col--accordion" data-accordion="promise-trust">
					<button type="button" class="qora-footer__accordion-toggle" aria-expanded="false" aria-controls="qora-footer-promise-list">
						<h3 class="qora-footer__col-title"><?php echo esc_html( $promise_trust_title ); ?></h3>
						<span class="qora-footer__accordion-icon" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</span>
					</button>
					<ul id="qora-footer-promise-list" class="qora-footer__nav-list qora-footer__accordion-content">
						<?php foreach ( $promise_trust_links as $item ) :
							$item_title = isset( $item['title'] ) ? $item['title'] : '';
							$item_url   = isset( $item['url'] ) ? $item['url'] : '#';
							if ( empty( $item_title ) ) {
								continue;
							}
							?>
							<li><a href="<?php echo esc_url( $clean_url( $item_url ) ); ?>"><?php echo esc_html( $item_title ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<!-- Column 4: Help & Orders -->
				<div class="qora-footer__col qora-footer__col--accordion" data-accordion="help-orders">
					<button type="button" class="qora-footer__accordion-toggle" aria-expanded="false" aria-controls="qora-footer-help-list">
						<h3 class="qora-footer__col-title"><?php echo esc_html( $help_orders_title ); ?></h3>
						<span class="qora-footer__accordion-icon" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</span>
					</button>
					<ul id="qora-footer-help-list" class="qora-footer__nav-list qora-footer__accordion-content">
						<?php foreach ( $help_orders_links as $item ) :
							$item_title = isset( $item['title'] ) ? $item['title'] : '';
							$item_url   = isset( $item['url'] ) ? $item['url'] : '#';
							if ( empty( $item_title ) ) {
								continue;
							}
							?>
							<li><a href="<?php echo esc_url( $clean_url( $item_url ) ); ?>"><?php echo esc_html( $item_title ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

				<!-- Column 4: About & Legal -->
				<div class="qora-footer__col qora-footer__col--accordion" data-accordion="about-legal">
					<button type="button" class="qora-footer__accordion-toggle" aria-expanded="false" aria-controls="qora-footer-about-list">
						<h3 class="qora-footer__col-title"><?php echo esc_html( $about_legal_title ); ?></h3>
						<span class="qora-footer__accordion-icon" aria-hidden="true">
							<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
						</span>
					</button>
					<ul id="qora-footer-about-list" class="qora-footer__nav-list qora-footer__accordion-content">
						<?php foreach ( $about_legal_links as $item ) :
							$item_title = isset( $item['title'] ) ? $item['title'] : '';
							$item_url   = isset( $item['url'] ) ? $item['url'] : '#';
							if ( empty( $item_title ) ) {
								continue;
							}
							?>
							<li><a href="<?php echo esc_url( $clean_url( $item_url ) ); ?>"><?php echo esc_html( $item_title ); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>

			</div>
		</div>
	</div>

	<!-- ===================================================================== -->
	<!-- 3. Bottom Copyrights Bar                                              -->
	<!-- ===================================================================== -->
	<div class="qora-footer__bottom">
		<div class="qora-footer__container">
			<div class="qora-footer__bottom-inner">
				<p class="qora-footer__copyright">
					&copy; <?php echo esc_html( $year ); ?><?php if ( '' !== $copyright_brand ) : ?> <strong><?php echo esc_html( $copyright_brand ); ?></strong>.<?php endif; ?><?php if ( '' !== $copyright_text ) : ?> <?php echo esc_html( $copyright_text ); ?><?php endif; ?>
				</p>
			</div>
		</div>
	</div>

	<script>
	(function() {
		function initQoraFooterAccordion() {
			var toggles = document.querySelectorAll('.qora-footer__accordion-toggle');
			toggles.forEach(function(toggle) {
				if (toggle.dataset.accordionBound === 'true') return;
				toggle.dataset.accordionBound = 'true';

				toggle.addEventListener('click', function(e) {
					if (window.innerWidth > 767.98) return;
					e.preventDefault();

					var col = toggle.closest('.qora-footer__col--accordion');
					if (!col) return;

					var isExpanded = toggle.getAttribute('aria-expanded') === 'true';

					// Close siblings
					document.querySelectorAll('.qora-footer__col--accordion').forEach(function(otherCol) {
						if (otherCol !== col) {
							otherCol.classList.remove('is-open');
							var otherBtn = otherCol.querySelector('.qora-footer__accordion-toggle');
							if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
						}
					});

					if (isExpanded) {
						col.classList.remove('is-open');
						toggle.setAttribute('aria-expanded', 'false');
					} else {
						col.classList.add('is-open');
						toggle.setAttribute('aria-expanded', 'true');
					}
				});
			});
		}

		if (document.readyState === 'loading') {
			document.addEventListener('DOMContentLoaded', initQoraFooterAccordion);
		} else {
			initQoraFooterAccordion();
		}
	})();
	</script>

</footer>
