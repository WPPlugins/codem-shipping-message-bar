/* global codemFsbAdmin, wp */
// ES5 on purpose. The admin script has no build step.
( function () {
	'use strict';

	var errors = document.getElementById( 'codem-fsb-errors' );
	if ( errors && typeof errors.focus === 'function' ) {
		errors.focus();
	}

	document.addEventListener( 'click', function ( event ) {
		var link = event.target.closest( '.codem-fsb-trash' );
		if ( ! link ) {
			return;
		}
		var message = link.getAttribute( 'data-confirm' ) || '';
		if ( message && ! window.confirm( message ) ) {
			event.preventDefault();
		}
	} );

	var form = document.getElementById( 'codem-fsb-form' );
	if ( ! form || typeof window.codemFsbAdmin === 'undefined' ) {
		return;
	}

	var config = window.codemFsbAdmin;
	var fonts = ( config.fonts && config.fonts.length ) ? config.fonts : [ 'system' ];

	function field( name ) {
		return form.elements[ name ];
	}

	function checkedValue( name, fallback ) {
		var nodes = form.querySelectorAll( 'input[name="' + name + '"]' );
		var i;
		for ( i = 0; i < nodes.length; i++ ) {
			if ( nodes[ i ].checked ) {
				return nodes[ i ].value;
			}
		}
		return fallback;
	}

	function normalizeHex( value ) {
		var hex = ( value || '' ).trim();
		if ( /^#[0-9a-fA-F]{6}$/.test( hex ) ) {
			return hex.toLowerCase();
		}
		if ( /^[0-9a-fA-F]{6}$/.test( hex ) ) {
			return '#' + hex.toLowerCase();
		}
		return '';
	}

	function formatAmount( amount ) {
		var decimals = parseInt( config.decimals, 10 );
		var value = Number( amount ) || 0;
		var negative = value < 0;
		var thousand = typeof config.thousandSeparator === 'string' ? config.thousandSeparator : ',';
		var decimal = typeof config.decimalSeparator === 'string' ? config.decimalSeparator : '.';
		var parts;
		var formatted;
		var symbol = config.symbol || '$';
		var space = '\u00a0';

		if ( isNaN( decimals ) || decimals < 0 ) {
			decimals = 2;
		}

		parts = Math.abs( value ).toFixed( decimals ).split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, thousand );
		formatted = parts.length > 1 ? parts[ 0 ] + decimal + parts[ 1 ] : parts[ 0 ];
		if ( negative ) {
			formatted = '-' + formatted;
		}

		if ( config.position === 'right' ) {
			return formatted + symbol;
		}
		if ( config.position === 'left_space' ) {
			return symbol + space + formatted;
		}
		if ( config.position === 'right_space' ) {
			return formatted + space + symbol;
		}
		return symbol + formatted;
	}

	function fill( template, values ) {
		return String( template || '' ).replace( /\{[a-z_]+\}/g, function ( token ) {
			return Object.prototype.hasOwnProperty.call( values, token ) ? values[ token ] : token;
		} );
	}

	function syncColor( pickerId, textId ) {
		var picker = document.getElementById( pickerId );
		var text = document.getElementById( textId );
		if ( ! picker || ! text ) {
			return;
		}
		picker.addEventListener( 'input', function () {
			text.value = picker.value;
			render();
		} );
		text.addEventListener( 'input', function () {
			var hex = normalizeHex( text.value );
			if ( hex ) {
				picker.value = hex;
			}
			render();
		} );
	}

	function controlValue( name ) {
		var nodes = form.querySelectorAll( '[name="' + name + '"]' );
		if ( ! nodes.length ) {
			return '';
		}
		if ( nodes[ 0 ].type === 'checkbox' ) {
			return nodes[ 0 ].checked ? nodes[ 0 ].value : '';
		}
		if ( nodes[ 0 ].type === 'radio' ) {
			return checkedValue( name, '' );
		}
		return String( nodes[ 0 ].value || '' ).trim();
	}

	function toggleDependents() {
		if ( controlValue( 'display_on' ) === 'home' && controlValue( 'exclude_page' ) === 'home' ) {
			var none = form.querySelector( 'input[name="exclude_page"][value="none"]' );
			if ( none ) {
				none.checked = true;
			}
		}
		Array.prototype.forEach.call( form.querySelectorAll( '[data-show-when]' ), function ( node ) {
			var expected = node.getAttribute( 'data-show-value' ) || '';
			var current = controlValue( node.getAttribute( 'data-show-when' ) );
			var show = expected === 'nonempty' ? current !== '' : current === expected;
			node.hidden = ! show;
		} );
	}

	function applyFont( bar ) {
		fonts.forEach( function ( name ) {
			bar.classList.remove( 'codem-fsb-font-' + name );
		} );
		var selected = field( 'font_family' ) ? field( 'font_family' ).value : 'system';
		if ( fonts.indexOf( selected ) === -1 ) {
			selected = 'system';
		}
		bar.classList.add( 'codem-fsb-font-' + selected );
	}

	function render() {
		var goal = parseFloat( field( 'goal_amount' ) ? field( 'goal_amount' ).value : '0' ) || 0;
		var secondary = parseFloat( field( 'secondary_goal_amount' ) ? field( 'secondary_goal_amount' ).value : '0' ) || 0;
		var money = function ( amount ) {
			return formatAmount( amount );
		};
		var primaryRemaining = Math.max( 0, goal - ( goal * 0.75 ) );
		var secondaryMid = secondary > goal ? ( goal + secondary ) / 2 : goal;
		var samples = {
			initial: { total: 0, which: 'primary', width: '0%' },
			progress: { total: goal * 0.75, which: 'primary', width: '75%' },
			achieved: { total: goal, which: 'primary', width: '100%' },
			'secondary-progress': { total: secondaryMid, which: 'secondary', width: '60%' },
			'secondary-achieved': { total: secondary, which: 'secondary', width: '100%' }
		};
		var messages = {
			initial: field( 'message_initial' ) ? field( 'message_initial' ).value : '',
			progress: field( 'message_progress' ) ? field( 'message_progress' ).value : '',
			achieved: field( 'message_achieved' ) ? field( 'message_achieved' ).value : '',
			'secondary-progress': field( 'message_secondary_progress' ) ? field( 'message_secondary_progress' ).value : '',
			'secondary-achieved': field( 'message_secondary_achieved' ) ? field( 'message_secondary_achieved' ).value : ''
		};
		var bg = normalizeHex( field( 'background_color' ) ? field( 'background_color' ).value : '' ) || '#1e3a5f';
		var text = normalizeHex( field( 'text_color' ) ? field( 'text_color' ).value : '' ) || '#ffffff';
		var size = parseInt( field( 'font_size' ) ? field( 'font_size' ).value : '16', 10 );
		if ( isNaN( size ) ) {
			size = 16;
		}
		var backgroundType = checkedValue( 'background_type', 'none' );
		var preset = checkedValue( 'background_preset', 'festive' );
		var image = '';
		if ( backgroundType === 'preset' && config.presets[ preset ] ) {
			image = config.presets[ preset ];
		}
		if ( backgroundType === 'custom' ) {
			var previewImg = document.getElementById( 'codem-fsb-image-preview' );
			if ( previewImg && previewImg.getAttribute( 'src' ) ) {
				image = previewImg.getAttribute( 'src' );
			}
		}
		var linked = field( 'link_url' ) && field( 'link_url' ).value.trim() !== '';

		Array.prototype.forEach.call( form.querySelectorAll( '[data-preview]' ), function ( bar ) {
			var key = bar.getAttribute( 'data-preview' );
			var sample = samples[ key ];
			var activeGoal = sample.which === 'secondary' ? secondary : goal;
			var activeRemaining = sample.which === 'secondary' ? Math.max( 0, secondary - sample.total ) : primaryRemaining;
			if ( key === 'initial' ) {
				activeRemaining = goal;
			}
			if ( key === 'achieved' || key === 'secondary-achieved' ) {
				activeRemaining = 0;
			}
			var values = {
				'{remaining}': money( activeRemaining ),
				'{goal}': money( activeGoal ),
				'{cart_total}': money( sample.total ),
				'{primary_goal}': money( goal ),
				'{secondary_goal}': money( secondary ),
				'{primary_remaining}': money( Math.max( 0, goal - sample.total ) ),
				'{secondary_remaining}': money( Math.max( 0, secondary - sample.total ) )
			};
			var message = bar.querySelector( '.codem-fsb-bar__message' );
			var fillBar = bar.querySelector( '.codem-fsb-bar__fill' );
			if ( message ) {
				message.textContent = fill( messages[ key ], values );
			}
			if ( fillBar ) {
				fillBar.style.width = sample.width;
			}
			bar.style.backgroundColor = bg;
			bar.style.color = text;
			bar.style.fontSize = size + 'px';
			if ( image ) {
				bar.style.backgroundImage = 'url("' + image.replace( /"/g, '' ) + '")';
				bar.style.backgroundRepeat = backgroundType === 'custom' ? 'no-repeat' : 'repeat';
				bar.style.backgroundSize = backgroundType === 'custom' ? 'cover' : '180px auto';
				bar.style.backgroundPosition = 'center';
				bar.classList.add( 'codem-fsb-bar--image' );
			} else {
				bar.style.backgroundImage = 'none';
				bar.classList.remove( 'codem-fsb-bar--image' );
			}
			bar.classList.toggle( 'is-linked', linked );
			applyFont( bar );
		} );
	}

	var filter = document.getElementById( 'codem-fsb-country-filter' );
	var countrySelect = document.getElementById( 'codem-fsb-countries' );
	if ( filter && countrySelect ) {
		filter.addEventListener( 'input', function () {
			var query = filter.value.toLowerCase();
			Array.prototype.forEach.call( countrySelect.options, function ( option ) {
				var show = option.selected || option.text.toLowerCase().indexOf( query ) !== -1;
				option.hidden = ! show;
			} );
		} );
	}

	var choose = document.getElementById( 'codem-fsb-image-choose' );
	var clear = document.getElementById( 'codem-fsb-image-clear' );
	var imageId = document.getElementById( 'codem-fsb-image-id' );
	var imagePreview = document.getElementById( 'codem-fsb-image-preview' );
	var frame = null;

	if ( choose ) {
		choose.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( ! window.wp || ! window.wp.media ) {
				return;
			}
			if ( frame ) {
				frame.open();
				return;
			}
			frame = window.wp.media( {
				title: config.mediaTitle,
				button: { text: config.mediaButton },
				multiple: false,
				library: { type: 'image' }
			} );
			frame.on( 'select', function () {
				var attachment = frame.state().get( 'selection' ).first().toJSON();
				if ( imageId ) {
					imageId.value = attachment.id || '';
				}
				if ( imagePreview ) {
					imagePreview.src = attachment.url || '';
					imagePreview.hidden = ! attachment.url;
				}
				var custom = form.querySelector( 'input[name="background_type"][value="custom"]' );
				if ( custom ) {
					custom.checked = true;
				}
				toggleDependents();
				render();
			} );
			frame.open();
		} );
	}

	if ( clear ) {
		clear.addEventListener( 'click', function ( event ) {
			event.preventDefault();
			if ( imageId ) {
				imageId.value = '';
			}
			if ( imagePreview ) {
				imagePreview.removeAttribute( 'src' );
				imagePreview.hidden = true;
			}
			render();
		} );
	}

	form.addEventListener( 'input', function () {
		toggleDependents();
		render();
	} );
	form.addEventListener( 'change', function () {
		toggleDependents();
		render();
	} );
	syncColor( 'codem-fsb-bg-color', 'codem-fsb-bg-hex' );
	syncColor( 'codem-fsb-text-color', 'codem-fsb-text-hex' );
	toggleDependents();
	render();
}() );
