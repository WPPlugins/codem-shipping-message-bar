/* global codemFsbFront, jQuery, wp */
// ES5 on purpose. The storefront script has no build step.
( function () {
	'use strict';

	/**
	 * Measure a sticky header and the fixed bar, then pad the page.
	 */
	function adjust() {
		var top = document.querySelector( '.codem-fsb-bar--top' );
		var bottom = document.querySelector( '.codem-fsb-bar--bottom' );
		document.body.classList.remove( 'codem-fsb-offset-top', 'codem-fsb-offset-bottom' );
		document.body.style.removeProperty( '--codem-fsb-offset-top' );
		document.body.style.removeProperty( '--codem-fsb-offset-bottom' );
		if ( top ) {
			document.body.classList.add( 'codem-fsb-offset-top' );
			document.body.style.setProperty( '--codem-fsb-offset-top', top.offsetHeight + 'px' );
		}
		if ( bottom ) {
			document.body.classList.add( 'codem-fsb-offset-bottom' );
			document.body.style.setProperty( '--codem-fsb-offset-bottom', bottom.offsetHeight + 'px' );
		}
		placeBelowStickyHeader();
	}

	/**
	 * Sit a top bar under the element named by codem_fsb_offset_selector.
	 */
	function placeBelowStickyHeader() {
		var selector = ( window.codemFsbFront && window.codemFsbFront.offsetSelector ) ? String( window.codemFsbFront.offsetSelector ) : '';
		var header = null;
		var bottomEdge;

		if ( ! selector ) {
			document.documentElement.style.removeProperty( '--codem-fsb-sticky-offset' );
			return;
		}

		try {
			header = document.querySelector( selector );
		} catch ( error ) {
			header = null;
		}

		if ( ! header ) {
			document.documentElement.style.removeProperty( '--codem-fsb-sticky-offset' );
			return;
		}

		bottomEdge = header.getBoundingClientRect().bottom;
		if ( bottomEdge < 0 ) {
			bottomEdge = 0;
		}
		document.documentElement.style.setProperty( '--codem-fsb-sticky-offset', Math.round( bottomEdge ) + 'px' );
	}

	function slotNodes( slot, barId ) {
		var selector = '[data-codem-fsb-slot="' + slot + '"]';
		if ( barId ) {
			selector += '[data-bar-id="' + barId + '"]';
		}
		return document.querySelectorAll( selector );
	}

	function copyAttributes( target, source ) {
		var names = [];
		var index;

		for ( index = 0; index < target.attributes.length; index++ ) {
			names.push( target.attributes[ index ].name );
		}

		for ( index = 0; index < names.length; index++ ) {
			target.removeAttribute( names[ index ] );
		}

		for ( index = 0; index < source.attributes.length; index++ ) {
			target.setAttribute( source.attributes[ index ].name, source.attributes[ index ].value );
		}
	}

	function replaceNodes( currents, html ) {
		var holder;
		var next;

		if ( ! currents.length || typeof html !== 'string' || html === '' ) {
			return;
		}

		holder = document.createElement( 'div' );
		holder.innerHTML = html.trim();
		next = holder.firstElementChild;

		if ( ! next ) {
			return;
		}

		Array.prototype.forEach.call( currents, function ( current ) {
			var currentBar = current.querySelector( '.codem-fsb-bar' );
			var nextBar = next.querySelector( '.codem-fsb-bar' );
			var currentMessage = current.querySelector( '.codem-fsb-bar__message' );
			var nextMessage = next.querySelector( '.codem-fsb-bar__message' );
			var currentFill;
			var nextFill;

			if ( currentBar && nextBar && currentMessage && nextMessage && currentBar.tagName === nextBar.tagName ) {
				copyAttributes( currentBar, nextBar );
				currentMessage.textContent = nextMessage.textContent;
				currentFill = current.querySelector( '.codem-fsb-bar__fill' );
				nextFill = next.querySelector( '.codem-fsb-bar__fill' );
				if ( currentFill && nextFill ) {
					currentFill.setAttribute( 'style', nextFill.getAttribute( 'style' ) || '' );
				}
				var currentTrack = current.querySelector( '.codem-fsb-bar__track' );
				var nextTrack = next.querySelector( '.codem-fsb-bar__track' );
				if ( currentTrack && nextTrack ) {
					currentTrack.setAttribute( 'aria-valuenow', nextTrack.getAttribute( 'aria-valuenow' ) || '0' );
					currentTrack.setAttribute( 'aria-valuetext', nextTrack.getAttribute( 'aria-valuetext' ) || '' );
				}
				if ( next.hasAttribute( 'hidden' ) ) {
					current.setAttribute( 'hidden', 'hidden' );
				} else {
					current.removeAttribute( 'hidden' );
				}
				return;
			}

			current.replaceWith( next.cloneNode( true ) );
		} );
	}

	var refreshRunning = false;
	var refreshQueued = false;

	function finishRefresh() {
		refreshRunning = false;
		if ( refreshQueued || cartRequests > 0 ) {
			refreshQueued = false;
			schedule();
		}
	}

	/**
	 * Ask the server for the current bar and update every matching slot.
	 */
	function refresh() {
		if ( cartRequests > 0 ) {
			refreshQueued = true;
			schedule();
			return;
		}

		if ( refreshRunning ) {
			refreshQueued = true;
			return;
		}

		if ( typeof window.codemFsbFront === 'undefined' ) {
			adjust();
			return;
		}

		var roots = slotNodes( 'auto' );
		var generics = slotNodes( 'generic' );
		var manuals = slotNodes( 'manual' );
		if ( ! roots.length && ! generics.length && ! manuals.length ) {
			return;
		}

		refreshRunning = true;
		refreshQueued = false;

		var ids = [];
		var seen = {};
		Array.prototype.forEach.call( manuals, function ( node ) {
			var id = node.getAttribute( 'data-bar-id' );
			if ( id && ! seen[ id ] ) {
				seen[ id ] = true;
				ids.push( id );
			}
		} );

		var body = new window.URLSearchParams();
		body.set( 'nonce', window.codemFsbFront.nonce );
		body.set( 'contexts', window.codemFsbFront.contexts );
		body.set( 'manual_ids', ids.join( ',' ) );
		body.set( 'generic', generics.length ? '1' : '0' );

		window.fetch( window.codemFsbFront.ajaxUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8'
			},
			body: body.toString()
		} ).then( function ( response ) {
			return response.json();
		} ).then( function ( payload ) {
			if ( ! payload || ! payload.success || ! payload.data ) {
				adjust();
				return;
			}
			if ( roots.length ) {
				replaceNodes( roots, payload.data.auto );
			}
			if ( generics.length ) {
				replaceNodes( generics, payload.data.generic );
			}
			if ( payload.data.manual ) {
				Object.keys( payload.data.manual ).forEach( function ( id ) {
					replaceNodes( slotNodes( 'manual', id ), payload.data.manual[ id ] );
				} );
			}
			adjust();
		} ).catch( function () {
			adjust();
		} ).then( finishRefresh );
	}

	var timer = null;
	var cartRequests = 0;
	var cartSignature = '';

	function requestBlob( settings ) {
		var url = settings && settings.url ? String( settings.url ) : '';
		var data = settings && settings.data ? String( settings.data ) : '';
		return url + '&' + data;
	}

	function isBarRequest( settings ) {
		return requestBlob( settings ).indexOf( 'codem_fsb_refresh' ) !== -1;
	}

	function isCartRequest( settings ) {
		if ( ! settings || isBarRequest( settings ) ) {
			return false;
		}
		var pattern = ( window.codemFsbFront && window.codemFsbFront.cartPattern ) ? window.codemFsbFront.cartPattern : '';
		if ( ! pattern ) {
			return false;
		}
		return new RegExp( pattern ).test( requestBlob( settings ) );
	}

	function currentCartSignature() {
		var nodes = document.querySelectorAll( '.cart_totals, .woocommerce-checkout-review-order-table, .widget_shopping_cart_content, .wc-block-cart-item__total, .wc-block-components-totals-footer-item, .wc-block-components-totals-coupon, .wc-block-mini-cart__footer' );
		var text = '';
		Array.prototype.forEach.call( nodes, function ( node ) {
			text += node.textContent;
		} );
		return text.replace( /\s+/g, ' ' ).trim();
	}

	function isStoreCartChange( url, method ) {
		if ( String( method || 'GET' ).toUpperCase() === 'GET' ) {
			return false;
		}
		return /\/wc\/store\/(?:v1\/)?(?:cart|batch)\b/.test( String( url ) );
	}

	function watchStoreRequests() {
		if ( ! window.fetch || window.fetch.codemFsbPatched ) {
			return;
		}
		var nativeFetch = window.fetch;
		var patched = function ( input, init ) {
			var url = typeof input === 'string' ? input : ( input && input.url ) || '';
			var method = ( init && init.method ) || ( input && input.method ) || 'GET';
			var pending = isStoreCartChange( url, method );
			var result = nativeFetch.apply( this, arguments );
			if ( pending && result && typeof result.then === 'function' ) {
				cartRequests++;
				var done = function () {
					cartRequests = Math.max( 0, cartRequests - 1 );
					schedule();
				};
				result.then( done, done );
			}
			return result;
		};
		patched.codemFsbPatched = true;
		window.fetch = patched;
	}

	function cartStoreSignature() {
		if ( ! window.wp || ! wp.data || ! wp.data.select ) {
			return '';
		}
		var select = wp.data.select( 'wc/store/cart' );
		if ( ! select || typeof select.getCartData !== 'function' ) {
			return '';
		}
		var cart = select.getCartData();
		if ( ! cart || ! cart.totals ) {
			return '';
		}
		var items = ( cart.items || [] ).map( function ( item ) {
			return [ item.id || item.key || '', item.quantity, item.totals && item.totals.line_total ].join( ':' );
		} ).join( ',' );
		return items + '|' + cart.totals.total_items + '|' + cart.totals.total_discount;
	}

	function watchStoreCart() {
		if ( ! window.wp || ! wp.data || typeof wp.data.subscribe !== 'function' ) {
			return false;
		}
		if ( ! cartStoreSignature() && ! ( wp.data.select( 'wc/store/cart' ) && wp.data.select( 'wc/store/cart' ).getCartData ) ) {
			return false;
		}
		var last = cartStoreSignature();
		wp.data.subscribe( function () {
			var next = cartStoreSignature();
			if ( next === last || ( ! next && ! last ) ) {
				return;
			}
			last = next;
			schedule();
		} );
		return true;
	}

	function schedule() {
		window.clearTimeout( timer );
		timer = window.setTimeout( refresh, cartRequests > 0 ? 300 : 60 );
	}

	function watchCart() {
		if ( ! window.MutationObserver ) {
			return;
		}
		var nodes = document.querySelectorAll( '.cart_totals, .woocommerce-checkout-review-order-table, .widget_shopping_cart_content, .wc-block-cart-item__total, .wc-block-components-totals-footer-item, .wc-block-components-totals-coupon, .wc-block-mini-cart__footer' );
		if ( ! nodes.length ) {
			return;
		}
		cartSignature = currentCartSignature();
		var observer = new MutationObserver( function () {
			var next = currentCartSignature();
			if ( next === cartSignature || ( ! next && ! cartSignature ) ) {
				return;
			}
			cartSignature = next;
			schedule();
		} );
		Array.prototype.forEach.call( nodes, function ( node ) {
			observer.observe( node, { childList: true, subtree: true, characterData: true } );
		} );
	}

	function hasCartCookie() {
		var cookie = document.cookie || '';
		return cookie.indexOf( 'woocommerce_items_in_cart=' ) !== -1 || cookie.indexOf( 'woocommerce_cart_hash=' ) !== -1;
	}

	function bindJquery() {
		if ( ! window.jQuery || window.jQuery.codemFsbBound ) {
			return;
		}
		window.jQuery.codemFsbBound = true;
		window.jQuery( document ).ajaxSend( function ( event, xhr, settings ) {
			if ( isCartRequest( settings ) ) {
				cartRequests++;
			}
		} );
		window.jQuery( document ).ajaxComplete( function ( event, xhr, settings ) {
			if ( ! isCartRequest( settings ) ) {
				return;
			}
			cartRequests = Math.max( 0, cartRequests - 1 );
			schedule();
		} );
		window.jQuery( document.body ).on( 'added_to_cart removed_from_cart updated_cart_totals updated_wc_div wc_fragments_refreshed wc_fragments_loaded wc_fragment_refresh updated_checkout applied_coupon removed_coupon wc_cart_emptied updated_shipping_method', schedule );
	}

	function start() {
		watchStoreRequests();
		watchCart();
		bindJquery();
		if ( ! watchStoreCart() ) {
			window.addEventListener( 'load', function () {
				watchStoreCart();
				bindJquery();
			} );
		}
		if ( hasCartCookie() ) {
			schedule();
		} else {
			adjust();
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
	window.addEventListener( 'resize', adjust );
	document.body.addEventListener( 'wc_update_cart', schedule );
	document.body.addEventListener( 'wc-blocks_added_to_cart', schedule );
	document.body.addEventListener( 'wc-blocks_removed_from_cart', schedule );
	document.body.addEventListener( 'codem_fsb_refresh', schedule );
}() );
