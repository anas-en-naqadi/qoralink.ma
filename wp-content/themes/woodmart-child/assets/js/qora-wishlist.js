/**
 * Qoralink Frontend Wishlist Handler
 *
 * Keeps card heart SVGs and active states in sync with WoodMart's native
 * cookie (guest) and AJAX (logged-in) wishlist handlers without fighting
 * WoodMart's click lifecycle or blocking unwish/remove actions.
 *
 * @package woodmart-child
 */
(function($) {
	'use strict';

	var HEART_SVG = '<svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>';

	function isLoggedIn() {
		return $('body').hasClass('logged-in');
	}

	function getWishlistCookieName() {
		var name = 'woodmart_wishlist_products';
		if (typeof woodmart_settings !== 'undefined' && woodmart_settings.is_multisite) {
			name += '_' + woodmart_settings.current_blog_id;
		}
		return name;
	}

	function getGuestWishlistIds() {
		var ids = [];
		if (typeof Cookies === 'undefined') {
			return ids;
		}
		var cookie = Cookies.get(getWishlistCookieName());
		if (cookie) {
			try {
				var parsed = JSON.parse(cookie);
				if (parsed && typeof parsed === 'object') {
					ids = Object.keys(parsed).map(function(k) {
						return parseInt(k, 10);
					});
				}
			} catch (e) {
				// Ignore malformed cookie JSON
			}
		}
		return ids;
	}

	function syncCardWishlistState($button, isAdded) {
		var $wrap = $button.closest('.qora-showcase-card__wishlist-btn');
		var i18n = window.qoraWishlistI18n || {};
		var addLabel = i18n.add || 'Add to wishlist';
		var removeLabel = i18n.remove || 'Remove from wishlist';

		if (isAdded) {
			$button.addClass('added');
			$wrap.addClass('added');
			$button.attr('title', removeLabel);
			$button.attr('aria-label', removeLabel);
		} else {
			$button.removeClass('added');
			$wrap.removeClass('added');
			$button.attr('title', addLabel);
			$button.attr('aria-label', addLabel);
		}

		var $svg = $button.find('svg');
		if (!$svg.length) {
			$button.prepend(HEART_SVG);
			$svg = $button.find('svg');
		}

		if (isAdded) {
			$svg.attr('fill', '#E53935').attr('stroke', '#E53935');
			$svg.find('path').attr('fill', '#E53935').attr('stroke', '#E53935');
		} else {
			$svg.attr('fill', 'none').attr('stroke', 'currentColor');
			$svg.find('path').attr('fill', 'none').attr('stroke', 'currentColor');
		}

		var $textSpan = $button.find('.wd-action-text');
		if (!$textSpan.length) {
			$button.append('<span class="wd-action-text" style="display:none !important;">' + (isAdded ? removeLabel : addLabel) + '</span>');
		} else {
			$textSpan.text(isAdded ? removeLabel : addLabel).hide().css('display', 'none');
		}
	}

	function initCardWishlistStates() {
		var guestMode = !isLoggedIn() && typeof Cookies !== 'undefined';
		var guestIds = guestMode ? getGuestWishlistIds() : [];

		$('.qora-showcase-card__wishlist-btn.wd-wishlist-btn a').each(function() {
			var $btn = $(this);
			var pid = parseInt($btn.data('product-id'), 10);
			var isAdded = guestMode ? (pid > 0 && guestIds.indexOf(pid) !== -1) : $btn.hasClass('added');
			syncCardWishlistState($btn, isAdded);
		});
	}

	// Brief tactile loading feedback for guest toggle clicks (WoodMart updates cookies synchronously on body)
	$(document).on('click', '.qora-showcase-card__wishlist-btn.wd-wishlist-btn a', function() {
		if (isLoggedIn()) {
			return;
		}
		var $btn = $(this);
		$btn.addClass('loading');
		setTimeout(function() {
			$btn.removeClass('loading');
			initCardWishlistStates();
		}, 220);
	});

	// Sync whenever WoodMart updates wishlist state (add, remove, fragments, pagination)
	$(document).on('added_to_wishlist wdUpdateWishlist wdWishlistSaveFragments wdUpdateWishlistFragments', function() {
		initCardWishlistStates();
	});

	// Sync grid quantity input with card AJAX add-to-cart button (works on both Homepage showcases and Shop loops)
	$(document).on('change input', '.qora-showcase-card__atc-group .quantity .qty', function() {
		var $qty = $(this);
		var val = Math.max(1, parseInt($qty.val(), 10) || 1);
		var $btn = $qty.closest('.qora-showcase-card__atc-group').find('.add_to_cart_button');
		if ($btn.length) {
			$btn.attr('data-quantity', val);
			var pid = $btn.attr('data-product_id');
			if (pid) {
				$btn.attr('href', '?add-to-cart=' + pid + '&quantity=' + val);
			}
		}
	});

	$(document).ready(function() {
		initCardWishlistStates();
	});

})(jQuery);
