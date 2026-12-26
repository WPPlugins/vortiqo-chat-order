/**
 * Vortiqo Chat Order – front end.
 * Vanilla JavaScript, no dependencies. The basket lives in localStorage,
 * so it works with page caching and any theme.
 */
( function () {
	'use strict';

	var C = window.cobwConfig || {};
	var T = C.i18n || {};
	var KEY = 'cobw_basket_v1';
	var CUST_KEY = 'cobw_customer_v1';
	var memory = {};
	var lastFocus = null;
	var views = new WeakMap();

	/* ------------------------------------------------------------------
	 * Helpers
	 * ---------------------------------------------------------------- */

	function store( key, value ) {
		try {
			if ( value === undefined ) {
				var raw = window.localStorage.getItem( key );
				return raw ? JSON.parse( raw ) : null;
			}
			window.localStorage.setItem( key, JSON.stringify( value ) );
		} catch ( e ) {
			if ( value === undefined ) {
				return memory[ key ] || null;
			}
			memory[ key ] = value;
		}
		return null;
	}

	function esc( str ) {
		return String( str === null || str === undefined ? '' : str )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' )
			.replace( /'/g, '&#039;' );
	}

	function money( amount ) {
		var c = C.currency || {};
		var dec = parseInt( c.decimals, 10 ) || 0;
		var n = Math.abs( Number( amount ) || 0 ).toFixed( dec );
		var parts = n.split( '.' );
		parts[ 0 ] = parts[ 0 ].replace( /\B(?=(\d{3})+(?!\d))/g, c.thousand === undefined ? ',' : c.thousand );
		var num = ( amount < 0 ? '-' : '' ) + parts.join( c.decimal === undefined ? '.' : c.decimal );
		var sym = c.symbol || '';
		switch ( c.position ) {
			case 'after':
				return num + sym;
			case 'after_space':
				return num + ' ' + sym;
			case 'before_space':
				return sym + ' ' + num;
			default:
				return sym + num;
		}
	}

	function sprintf( str, value ) {
		return String( str ).replace( '%s', value );
	}

	/** Same rules as the PHP version: drop lines whose placeholders are all empty. */
	function fill( tpl, vars ) {
		var out = [];
		String( tpl || '' ).split( /\r\n|\r|\n/ ).forEach( function ( line ) {
			var found = line.match( /\{([a-z_]+)\}/g );
			if ( found ) {
				var has = found.some( function ( ph ) {
					var v = vars[ ph.slice( 1, -1 ) ];
					return v !== undefined && v !== null && String( v ).trim() !== '';
				} );
				if ( ! has ) {
					return;
				}
				line = line.replace( /\{([a-z_]+)\}/g, function ( m, k ) {
					return vars[ k ] !== undefined && vars[ k ] !== null ? String( vars[ k ] ) : m;
				} );
			}
			out.push( line );
		} );
		return out.join( '\n' ).replace( /\n{3,}/g, '\n\n' ).trim();
	}

	function isMobile() {
		var ua = navigator.userAgent || '';
		return /Android|iPhone|iPad|iPod|Mobile|Opera Mini|IEMobile/i.test( ua ) ||
			( /Macintosh/.test( ua ) && navigator.maxTouchPoints > 1 );
	}

	function waUrl( number, text ) {
		var t = encodeURIComponent( text );
		var type = C.linkType || 'auto';
		if ( type === 'web' || ( type === 'auto' && ! isMobile() ) ) {
			return 'https://web.whatsapp.com/send?phone=' + number + '&text=' + t;
		}
		return 'https://wa.me/' + number + '?text=' + t;
	}

	function pickAgent( index ) {
		var agents = C.agents || [];
		if ( ! agents.length ) {
			return null;
		}
		if ( C.agentMode === 'choose' && agents[ index ] ) {
			return agents[ index ];
		}
		if ( C.agentMode === 'random' ) {
			return agents[ Math.floor( Math.random() * agents.length ) ];
		}
		return agents[ 0 ];
	}

	function emit( name, detail ) {
		var ev;
		try {
			ev = new CustomEvent( 'cobw:' + name, { detail: detail } );
		} catch ( e ) {
			ev = document.createEvent( 'CustomEvent' );
			ev.initCustomEvent( 'cobw:' + name, false, false, detail );
		}
		document.dispatchEvent( ev );
	}

	function btnClass( extra ) {
		var cls = 'cobw-btn ' + extra;
		if ( C.blend ) {
			cls += ' wp-element-button button';
		}
		return cls;
	}

	function icon( name ) {
		if ( name === 'whatsapp' ) {
			return '<svg class="cobw-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.93 9.93 0 1 0 12.04 2Zm4.49 11.97c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06a6.7 6.7 0 0 1-3.32-2.9c-.25-.43.25-.4.72-1.33.08-.16.04-.3-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.41-.56-.42h-.47a.9.9 0 0 0-.66.31 2.76 2.76 0 0 0-.86 2.05 4.8 4.8 0 0 0 1 2.55 10.96 10.96 0 0 0 4.2 3.7c1.56.68 2.18.74 2.96.62.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.07.14-1.18-.06-.1-.22-.16-.47-.28Z"/></svg>';
		}
		if ( name === 'trash' ) {
			return '<svg class="cobw-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M9 3h6l1 2h4v2H4V5h4l1-2Zm-3 6h12l-1 12H7L6 9Zm4 2v8h1.5v-8H10Zm3.5 0v8H15v-8h-1.5Z"/></svg>';
		}
		return '';
	}

	/* ------------------------------------------------------------------
	 * Basket data
	 * ---------------------------------------------------------------- */

	var Basket = {
		items: [],

		load: function () {
			var data = store( KEY );
			this.items = data && Array.isArray( data.items ) ? data.items : [];
		},

		save: function () {
			store( KEY, { items: this.items, t: Date.now() } );
			refresh();
		},

		count: function () {
			return this.items.reduce( function ( s, i ) {
				return s + ( parseInt( i.qty, 10 ) || 0 );
			}, 0 );
		},

		subtotal: function () {
			return this.items.reduce( function ( s, i ) {
				return i.price === null ? s : s + i.price * i.qty;
			}, 0 );
		},

		hasUnpriced: function () {
			return this.items.some( function ( i ) {
				return i.price === null;
			} );
		},

		add: function ( product, options, extra, qty ) {
			var key = product.id + '|' + JSON.stringify( options );
			var existing = this.items.filter( function ( i ) {
				return i.key === key;
			} )[ 0 ];
			var max = parseInt( product.max, 10 ) || 0;
			var limited = false;
			if ( existing ) {
				existing.qty += qty;
				if ( max && existing.qty > max ) {
					existing.qty = max;
					limited = true;
				}
			} else {
				if ( max && qty > max ) {
					qty = max;
					limited = true;
				}
				this.items.push( {
					key: key,
					id: product.id,
					name: product.name,
					sku: product.sku || '',
					url: product.url || '',
					image: product.image || '',
					options: options,
					price: product.price === null ? null : Math.max( 0, product.price + extra ),
					qty: qty,
					min: parseInt( product.min, 10 ) || 1,
					max: max
				} );
			}
			this.save();
			return limited;
		},

		setQty: function ( key, qty ) {
			this.items = this.items.filter( function ( i ) {
				if ( i.key !== key ) {
					return true;
				}
				if ( qty < ( i.min || 1 ) ) {
					return false;
				}
				i.qty = i.max ? Math.min( i.max, qty ) : qty;
				return true;
			} );
			this.save();
		},

		remove: function ( key ) {
			this.items = this.items.filter( function ( i ) {
				return i.key !== key;
			} );
			this.save();
		},

		clear: function () {
			this.items = [];
			this.save();
		}
	};

	function deliveryFor( zoneIndex, subtotal ) {
		var fee = Number( C.deliveryFee ) || 0;
		var zones = C.zones || [];
		if ( zones.length && zones[ zoneIndex ] ) {
			fee = Number( zones[ zoneIndex ].fee ) || 0;
		}
		var freeOver = Number( C.freeOver ) || 0;
		if ( freeOver > 0 && subtotal >= freeOver && fee > 0 ) {
			return { fee: 0, label: T.free };
		}
		if ( fee > 0 ) {
			return { fee: fee, label: money( fee ) };
		}
		if ( zones.length && zoneIndex < 0 ) {
			return { fee: 0, label: '' };
		}
		return { fee: 0, label: '' };
	}

	/* ------------------------------------------------------------------
	 * Counters
	 * ---------------------------------------------------------------- */

	function refresh() {
		var count = Basket.count();
		document.querySelectorAll( '[data-cobw-count]' ).forEach( function ( el ) {
			var old = el.textContent;
			el.textContent = count;
			el.classList.toggle( 'is-empty', count === 0 );
			if ( old !== String( count ) && count > 0 ) {
				el.classList.remove( 'is-bump' );
				void el.offsetWidth; // Restart animation.
				el.classList.add( 'is-bump' );
			}
		} );
		document.querySelectorAll( '[data-cobw-total]' ).forEach( function ( el ) {
			el.textContent = count ? money( Basket.subtotal() ) : '';
		} );
		document.querySelectorAll( '[data-cobw-only-items]' ).forEach( function ( el ) {
			el.hidden = count === 0;
		} );
		document.querySelectorAll( '[data-cobw-basket]' ).forEach( function ( el ) {
			var state = views.get( el );
			if ( ! state || state.view !== 'done' ) {
				render( el );
			}
		} );
	}

	/* ------------------------------------------------------------------
	 * Toast
	 * ---------------------------------------------------------------- */

	var toastTimer;
	function toast( text, withLink ) {
		var el = document.querySelector( '[data-cobw-toast]' );
		if ( ! el ) {
			return;
		}
		el.innerHTML = '<span>' + esc( text ) + '</span>' +
			( withLink && C.basket ? ' <button type="button" class="cobw-toast__link" data-cobw-open>' + esc( T.viewBasket ) + '</button>' : '' );
		el.classList.add( 'is-visible' );
		clearTimeout( toastTimer );
		toastTimer = setTimeout( function () {
			el.classList.remove( 'is-visible' );
		}, 3800 );
	}

	/* ------------------------------------------------------------------
	 * Dialog helpers (drawer + modal)
	 * ---------------------------------------------------------------- */

	function focusables( root ) {
		return Array.prototype.filter.call(
			root.querySelectorAll( 'a[href],button:not([disabled]),input:not([disabled]):not([type="hidden"]),select:not([disabled]),textarea:not([disabled]),[tabindex]:not([tabindex="-1"])' ),
			function ( el ) {
				return el.offsetParent !== null || el === document.activeElement;
			}
		);
	}

	function lockScroll( on ) {
		document.documentElement.classList.toggle( 'cobw-lock', on );
	}

	function openDrawer() {
		var drawer = document.querySelector( '[data-cobw-drawer]' );
		var overlay = document.querySelector( '[data-cobw-overlay]' );
		if ( ! drawer ) {
			// No drawer (e.g. assets loaded late): scroll to inline basket if any.
			var inline = document.querySelector( '[data-cobw-basket="inline"]' );
			if ( inline ) {
				inline.scrollIntoView( { behavior: 'smooth' } );
			}
			return;
		}
		closeModal();
		var toastEl = document.querySelector( '[data-cobw-toast]' );
		if ( toastEl ) {
			toastEl.classList.remove( 'is-visible' );
		}
		lastFocus = document.activeElement;
		var state = views.get( drawer.querySelector( '[data-cobw-basket]' ) );
		if ( state && state.view === 'done' ) {
			state.view = 'items';
		}
		render( drawer.querySelector( '[data-cobw-basket]' ) );
		drawer.hidden = false;
		overlay.hidden = false;
		lockScroll( true );
		window.requestAnimationFrame( function () {
			drawer.classList.add( 'is-open' );
			overlay.classList.add( 'is-open' );
			var first = drawer.querySelector( '[data-cobw-close]' );
			if ( first ) {
				first.focus();
			}
		} );
		emit( 'opened', {} );
	}

	function closeDrawer() {
		var drawer = document.querySelector( '[data-cobw-drawer]' );
		var overlay = document.querySelector( '[data-cobw-overlay]' );
		if ( ! drawer || drawer.hidden ) {
			return;
		}
		drawer.classList.remove( 'is-open' );
		overlay.classList.remove( 'is-open' );
		lockScroll( false );
		setTimeout( function () {
			drawer.hidden = true;
			overlay.hidden = true;
		}, 250 );
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function openModal( product, action ) {
		var modal = document.querySelector( '[data-cobw-modal]' );
		if ( ! modal ) {
			return;
		}
		var body = modal.querySelector( '[data-cobw-modal-body]' );
		var opts = ( product.options || [] ).map( function ( g, i ) {
			var id = 'cobw-m-' + product.id + '-' + i;
			return '<div class="cobw-field"><label for="' + id + '">' + esc( g.name ) + ( g.required ? ' <span class="cobw-req" aria-hidden="true">*</span>' : '' ) + '</label>' +
				'<select id="' + id + '" data-cobw-option="' + i + '"' + ( g.required ? ' required aria-required="true"' : '' ) + '>' +
				'<option value="">' + esc( g.required ? T.selectOption : '—' ) + '</option>' +
				g.values.map( function ( v ) {
					var extra = ( v.add && product.price !== null ) ? ' (' + ( v.add > 0 ? '+' : '−' ) + money( Math.abs( v.add ) ) + ')' : '';
					return '<option value="' + esc( v.label ) + '">' + esc( v.label + extra ) + '</option>';
				} ).join( '' ) +
				'</select></div>';
		} ).join( '' );

		var isOrder = action === 'order';
		body.innerHTML =
			'<div class="cobw-modal__product">' +
				( product.image ? '<img src="' + esc( product.image ) + '" alt="" class="cobw-modal__img" />' : '' ) +
				'<div><h2 id="cobw-modal-title" class="cobw-modal__title">' + esc( product.name ) + '</h2>' +
				'<div class="cobw-modal__price" data-cobw-live-price data-base="' + esc( product.price === null ? '' : product.price ) + '">' +
				( product.price === null ? esc( T.priceRequest ) : esc( money( product.price ) ) ) + '</div></div>' +
			'</div>' +
			'<div class="cobw-buy cobw-buy--full" data-cobw-product="' + esc( JSON.stringify( product ) ) + '" data-cobw-in-modal>' +
				'<div class="cobw-options">' + opts + '</div>' +
				'<div class="cobw-buy__row">' +
					'<div class="cobw-qty" data-cobw-qty-wrap>' +
						'<button type="button" class="cobw-qty__btn" data-cobw-step="-1" aria-label="' + esc( T.decrease ) + '">−</button>' +
						'<input type="number" class="cobw-qty__input" data-cobw-qty value="' + ( product.min || 1 ) + '" min="' + ( product.min || 1 ) + '"' + ( product.max ? ' max="' + product.max + '"' : '' ) + ' step="1" inputmode="numeric" aria-label="' + esc( T.qty ) + '" />' +
						'<button type="button" class="cobw-qty__btn" data-cobw-step="1" aria-label="' + esc( T.increase ) + '">+</button>' +
					'</div>' +
					'<button type="button" class="' + btnClass( isOrder ? 'cobw-btn--wa' : 'cobw-btn--primary' ) + '" data-cobw-action="' + ( isOrder ? 'order' : 'add' ) + '">' +
						( isOrder ? icon( 'whatsapp' ) : '' ) + '<span>' + esc( isOrder ? T.orderNow : T.add ) + '</span>' +
					'</button>' +
				'</div>' +
			'</div>';

		lastFocus = document.activeElement;
		modal.hidden = false;
		lockScroll( true );
		window.requestAnimationFrame( function () {
			modal.classList.add( 'is-open' );
			var first = modal.querySelector( 'select, input' );
			if ( first ) {
				first.focus();
			}
		} );
	}

	function closeModal() {
		var modal = document.querySelector( '[data-cobw-modal]' );
		if ( ! modal || modal.hidden ) {
			return;
		}
		modal.classList.remove( 'is-open' );
		modal.hidden = true;
		var drawer = document.querySelector( '[data-cobw-drawer]' );
		if ( ! drawer || drawer.hidden ) {
			lockScroll( false );
		}
		if ( lastFocus && lastFocus.focus ) {
			lastFocus.focus();
		}
	}

	function trapFocus( e ) {
		var modal = document.querySelector( '[data-cobw-modal]' );
		var drawer = document.querySelector( '[data-cobw-drawer]' );
		var box = modal && ! modal.hidden ? modal : ( drawer && ! drawer.hidden ? drawer : null );
		if ( ! box ) {
			return;
		}
		var list = focusables( box );
		if ( ! list.length ) {
			return;
		}
		var first = list[ 0 ];
		var last = list[ list.length - 1 ];
		if ( e.shiftKey && document.activeElement === first ) {
			e.preventDefault();
			last.focus();
		} else if ( ! e.shiftKey && document.activeElement === last ) {
			e.preventDefault();
			first.focus();
		} else if ( ! box.contains( document.activeElement ) ) {
			e.preventDefault();
			first.focus();
		}
	}

	/* ------------------------------------------------------------------
	 * Product buttons
	 * ---------------------------------------------------------------- */

	function readProduct( buy ) {
		try {
			return JSON.parse( buy.getAttribute( 'data-cobw-product' ) );
		} catch ( e ) {
			return null;
		}
	}

	/** Read option selects in a buy box. Returns null when a required one is missing. */
	function readSelections( buy, product ) {
		var options = [];
		var extra = 0;
		var ok = true;
		var firstBad = null;
		( product.options || [] ).forEach( function ( group, i ) {
			var sel = buy.querySelector( '[data-cobw-option="' + i + '"]' );
			var value = sel ? sel.value : '';
			var field = sel ? sel.closest( '.cobw-field' ) : null;
			if ( field ) {
				field.classList.remove( 'has-error' );
				var oldMsg = field.querySelector( '.cobw-error' );
				if ( oldMsg ) {
					oldMsg.remove();
				}
			}
			if ( ! value ) {
				if ( group.required ) {
					ok = false;
					if ( field ) {
						field.classList.add( 'has-error' );
						field.insertAdjacentHTML( 'beforeend', '<span class="cobw-error" role="alert">' + esc( T.chooseOption + ' ' + group.name ) + '</span>' );
					}
					if ( ! firstBad && sel ) {
						firstBad = sel;
					}
				}
				return;
			}
			var match = group.values.filter( function ( v ) {
				return v.label === value;
			} )[ 0 ];
			if ( match ) {
				extra += Number( match.add ) || 0;
				options.push( { name: group.name, value: match.label } );
			}
		} );
		if ( ! ok ) {
			if ( firstBad ) {
				firstBad.focus();
			}
			return null;
		}
		return { options: options, extra: extra };
	}

	function readQty( buy, product ) {
		var input = buy.querySelector( '[data-cobw-qty]' );
		var qty = input ? parseInt( input.value, 10 ) : ( parseInt( product.min, 10 ) || 1 );
		qty = Math.max( parseInt( product.min, 10 ) || 1, qty || 1 );
		if ( product.max ) {
			qty = Math.min( product.max, qty );
		}
		return qty;
	}

	function handleAction( button ) {
		var buy = button.closest( '.cobw-buy' );
		if ( ! buy ) {
			return;
		}
		var product = readProduct( buy );
		if ( ! product ) {
			return;
		}
		var action = button.getAttribute( 'data-cobw-action' );
		var hasSelects = !! buy.querySelector( '[data-cobw-option]' );

		if ( product.options && product.options.length && ! hasSelects ) {
			openModal( product, action );
			return;
		}

		var sel = readSelections( buy, product );
		if ( ! sel ) {
			return;
		}
		var qty = readQty( buy, product );

		if ( action === 'order' ) {
			directOrder( product, sel, qty );
			if ( buy.hasAttribute( 'data-cobw-in-modal' ) ) {
				closeModal();
			}
			return;
		}

		var limited = Basket.add( product, sel.options, sel.extra, qty );
		emit( 'added', { product: product, options: sel.options, qty: qty } );

		if ( buy.hasAttribute( 'data-cobw-in-modal' ) ) {
			closeModal();
		}
		button.classList.add( 'is-added' );
		setTimeout( function () {
			button.classList.remove( 'is-added' );
		}, 1200 );

		if ( limited ) {
			toast( T.maxQty, true );
		} else if ( C.openOnAdd ) {
			openDrawer();
		} else {
			toast( T.added, true );
		}
	}

	function directOrder( product, sel, qty ) {
		var agent = pickAgent( -1 );
		if ( ! agent ) {
			toast( T.noNumber, false );
			return;
		}
		var unit = product.price === null ? null : Math.max( 0, product.price + sel.extra );
		var optText = sel.options.map( function ( o ) {
			return o.name + ': ' + o.value;
		} ).join( ', ' );
		var text = fill( C.directTpl, {
			site_name: C.siteName,
			name: product.name,
			qty: qty,
			options: optText ? ' (' + optText + ')' : '',
			sku: product.sku,
			price: unit === null ? T.priceRequest : money( unit ),
			line_total: unit === null ? T.priceRequest : money( unit * qty ),
			url: product.url
		} );
		emit( 'direct_order', { product: product, options: sel.options, qty: qty } );
		openWhatsApp( waUrl( agent.number, text ), null );
	}

	function openWhatsApp( url, preOpened ) {
		if ( preOpened && ! preOpened.closed ) {
			try {
				preOpened.opener = null;
			} catch ( e ) {}
			preOpened.location.href = url;
			return;
		}
		if ( isMobile() ) {
			window.location.href = url;
			return;
		}
		// No "noopener" feature here: with it, browsers return null and we could not detect a blocked popup.
		var w = window.open( url, '_blank' );
		if ( w ) {
			try {
				w.opener = null;
			} catch ( e ) {}
		} else {
			window.location.href = url;
		}
	}

	function updateLivePrice( select ) {
		var buy = select.closest( '.cobw-buy' );
		if ( ! buy ) {
			return;
		}
		var product = readProduct( buy );
		if ( ! product || product.price === null ) {
			return;
		}
		var extra = 0;
		( product.options || [] ).forEach( function ( g, i ) {
			var s = buy.querySelector( '[data-cobw-option="' + i + '"]' );
			var match = s && g.values.filter( function ( v ) {
				return v.label === s.value;
			} )[ 0 ];
			if ( match ) {
				extra += Number( match.add ) || 0;
			}
		} );
		var scope = buy.closest( '.cobw-single, .cobw-modal' ) || buy.parentNode;
		var target = scope.querySelector( '[data-cobw-live-price]' );
		if ( ! target ) {
			return;
		}
		if ( ! target.hasAttribute( 'data-original' ) ) {
			target.setAttribute( 'data-original', target.innerHTML );
		}
		if ( extra === 0 ) {
			target.innerHTML = target.getAttribute( 'data-original' );
		} else {
			target.innerHTML = '<span class="cobw-price"><span class="cobw-price__now">' + esc( money( Math.max( 0, product.price + extra ) ) ) + '</span></span>';
		}
	}

	/* ------------------------------------------------------------------
	 * Basket views
	 * ---------------------------------------------------------------- */

	function state( el ) {
		var s = views.get( el );
		if ( ! s ) {
			s = { view: 'items', zone: -1, agent: 0, error: '', url: '' };
			views.set( el, s );
		}
		return s;
	}

	function needsForm() {
		return ( C.fields && C.fields.length ) || ( C.zones && C.zones.length ) || ( C.agentMode === 'choose' && C.agents && C.agents.length > 1 );
	}

	function render( el ) {
		if ( ! el ) {
			return;
		}
		var s = state( el );
		if ( ! Basket.items.length && s.view !== 'done' ) {
			s.view = 'items';
		}
		if ( s.view === 'form' ) {
			el.innerHTML = renderForm( s );
		} else if ( s.view === 'done' ) {
			el.innerHTML = renderDone( s );
		} else {
			el.innerHTML = renderItems( s );
		}
	}

	function totalsHtml( zone, withDelivery ) {
		var sub = Basket.subtotal();
		var del = deliveryFor( zone, sub );
		var html = '<dl class="cobw-totals">' +
			'<div><dt>' + esc( T.subtotal ) + '</dt><dd>' + esc( money( sub ) ) + '</dd></div>';
		if ( withDelivery && del.label ) {
			html += '<div><dt>' + esc( T.delivery ) + '</dt><dd>' + esc( del.label ) + '</dd></div>';
		}
		if ( withDelivery ) {
			html += '<div class="cobw-totals__total"><dt>' + esc( T.total ) + '</dt><dd>' + esc( money( sub + del.fee ) ) + ( Basket.hasUnpriced() ? ' <small>+ ' + esc( T.priceRequest ) + '</small>' : '' ) + '</dd></div>';
		}
		html += '</dl>';
		return html;
	}

	function renderItems( s ) {
		if ( ! Basket.items.length ) {
			return '<div class="cobw-basket cobw-basket--empty"><p class="cobw-basket__empty">' + esc( T.empty ) + '</p></div>';
		}
		var sub = Basket.subtotal();
		var lines = Basket.items.map( function ( i ) {
			var opt = ( i.options || [] ).map( function ( o ) {
				return esc( o.name ) + ': ' + esc( o.value );
			} ).join( ', ' );
			var name = i.url ? '<a href="' + esc( i.url ) + '">' + esc( i.name ) + '</a>' : esc( i.name );
			return '<li class="cobw-line">' +
				( i.image ? '<img class="cobw-line__img" src="' + esc( i.image ) + '" alt="" loading="lazy" />' : '<span class="cobw-line__img cobw-line__img--none" aria-hidden="true"></span>' ) +
				'<div class="cobw-line__info">' +
					'<span class="cobw-line__name">' + name + '</span>' +
					( opt ? '<span class="cobw-line__opts">' + opt + '</span>' : '' ) +
					'<span class="cobw-line__price">' + ( i.price === null ? esc( T.priceRequest ) : esc( money( i.price ) ) ) + '</span>' +
					'<div class="cobw-qty cobw-qty--sm">' +
						'<button type="button" class="cobw-qty__btn" data-cobw-dec="' + esc( i.key ) + '" aria-label="' + esc( T.decrease + ': ' + i.name ) + '">−</button>' +
						'<span class="cobw-qty__val" aria-label="' + esc( T.qty ) + '">' + i.qty + '</span>' +
						'<button type="button" class="cobw-qty__btn" data-cobw-inc="' + esc( i.key ) + '" aria-label="' + esc( T.increase + ': ' + i.name ) + '"' + ( i.max && i.qty >= i.max ? ' disabled' : '' ) + '>+</button>' +
					'</div>' +
				'</div>' +
				'<div class="cobw-line__end">' +
					'<span class="cobw-line__total">' + ( i.price === null ? '' : esc( money( i.price * i.qty ) ) ) + '</span>' +
					'<button type="button" class="cobw-icon-btn cobw-line__remove" data-cobw-remove="' + esc( i.key ) + '" aria-label="' + esc( T.remove + ': ' + i.name ) + '">' + icon( 'trash' ) + '</button>' +
				'</div>' +
			'</li>';
		} ).join( '' );

		var notes = '';
		var freeOver = Number( C.freeOver ) || 0;
		if ( freeOver > 0 && ( Number( C.deliveryFee ) > 0 || ( C.zones && C.zones.length ) ) ) {
			var pct = Math.min( 100, Math.round( sub / freeOver * 100 ) );
			notes += '<div class="cobw-free"><p>' + esc( sub >= freeOver ? T.freeReached : sprintf( T.freeLeft, money( freeOver - sub ) ) ) + '</p>' +
				'<div class="cobw-free__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="' + pct + '"><span style="width:' + pct + '%"></span></div></div>';
		}
		var minOrder = Number( C.minOrder ) || 0;
		var below = minOrder > 0 && sub < minOrder;
		if ( below ) {
			notes += '<p class="cobw-notice cobw-notice--warn">' + esc( sprintf( T.minOrder, money( minOrder ) ) ) + '</p>';
		}
		if ( s.error ) {
			notes += '<p class="cobw-notice cobw-notice--error" role="alert">' + esc( s.error ) + '</p>';
		}

		var cta = needsForm()
			? '<button type="button" class="' + btnClass( 'cobw-btn--primary cobw-btn--block' ) + '" data-cobw-checkout' + ( below ? ' disabled' : '' ) + '><span>' + esc( T.checkout ) + '</span></button>'
			: '<button type="button" class="' + btnClass( 'cobw-btn--wa cobw-btn--block' ) + '" data-cobw-send' + ( below ? ' disabled' : '' ) + '>' + icon( 'whatsapp' ) + '<span>' + esc( T.send ) + '</span></button>';

		return '<div class="cobw-basket">' +
			'<ul class="cobw-lines">' + lines + '</ul>' +
			'<div class="cobw-basket__foot">' +
				totalsHtml( -1, ! ( C.zones && C.zones.length ) ) +
				notes +
				cta +
				'<button type="button" class="cobw-link-btn" data-cobw-clear>' + esc( T.clear ) + '</button>' +
			'</div>' +
		'</div>';
	}

	function renderForm( s ) {
		var saved = store( CUST_KEY ) || {};
		var uid = 'cobw-f' + Math.floor( Math.random() * 100000 );
		var fields = ( C.fields || [] ).map( function ( f ) {
			var id = uid + '-' + f.key;
			var value = saved[ f.key ] || '';
			var req = f.required ? ' required aria-required="true"' : '';
			var label = '<label for="' + id + '">' + esc( f.label ) + ( f.required ? ' <span class="cobw-req" aria-hidden="true">*</span>' : '' ) + '</label>';
			var input;

			if ( f.key === 'city' && C.zones && C.zones.length ) {
				// Delivery areas decide the charge, so the area is always required.
				label = '<label for="' + id + '">' + esc( f.label ) + ' <span class="cobw-req" aria-hidden="true">*</span></label>';
				input = '<select id="' + id + '" name="zone" data-cobw-zone required aria-required="true"><option value="-1">' + esc( T.selectOption ) + '</option>' +
					C.zones.map( function ( z, zi ) {
						return '<option value="' + zi + '"' + ( s.zone === zi ? ' selected' : '' ) + '>' + esc( z.name ) + ( z.fee > 0 ? ' (' + esc( money( z.fee ) ) + ')' : '' ) + '</option>';
					} ).join( '' ) + '</select>';
			} else if ( f.key === 'address' || f.key === 'note' ) {
				input = '<textarea id="' + id + '" name="' + f.key + '" rows="2"' + req + ( f.key === 'address' ? ' autocomplete="street-address"' : '' ) + '>' + esc( f.key === 'note' ? '' : value ) + '</textarea>';
			} else {
				var type = f.key === 'email' ? 'email' : ( f.key === 'phone' ? 'tel' : 'text' );
				var ac = { name: 'name', phone: 'tel', email: 'email', city: 'address-level2' }[ f.key ] || 'off';
				input = '<input type="' + type + '" id="' + id + '" name="' + f.key + '" value="' + esc( value ) + '" autocomplete="' + ac + '"' + req + ' />';
			}
			return '<div class="cobw-field">' + label + input + '</div>';
		} ).join( '' );

		// Zones without the city field shown: still let the customer pick an area.
		var hasCity = ( C.fields || [] ).some( function ( f ) {
			return f.key === 'city';
		} );
		if ( C.zones && C.zones.length && ! hasCity ) {
			fields += '<div class="cobw-field"><label for="' + uid + '-zone">' + esc( T.area ) + ' <span class="cobw-req" aria-hidden="true">*</span></label>' +
				'<select id="' + uid + '-zone" name="zone" data-cobw-zone required aria-required="true"><option value="-1">' + esc( T.selectOption ) + '</option>' +
				C.zones.map( function ( z, zi ) {
					return '<option value="' + zi + '"' + ( s.zone === zi ? ' selected' : '' ) + '>' + esc( z.name ) + ( z.fee > 0 ? ' (' + esc( money( z.fee ) ) + ')' : '' ) + '</option>';
				} ).join( '' ) + '</select></div>';
		}

		if ( C.agentMode === 'choose' && C.agents && C.agents.length > 1 ) {
			fields += '<div class="cobw-field"><label for="' + uid + '-agent">' + esc( T.sendTo ) + '</label>' +
				'<select id="' + uid + '-agent" name="agent">' +
				C.agents.map( function ( a, ai ) {
					return '<option value="' + ai + '"' + ( s.agent === ai ? ' selected' : '' ) + '>' + esc( a.label || a.number ) + '</option>';
				} ).join( '' ) + '</select></div>';
		}

		return '<form class="cobw-basket cobw-checkout" data-cobw-form novalidate>' +
			'<button type="button" class="cobw-link-btn cobw-back-btn" data-cobw-back>&larr; ' + esc( T.back ) + '</button>' +
			'<h3 class="cobw-checkout__title">' + esc( T.yourDetails ) + '</h3>' +
			fields +
			'<div class="cobw-hp" aria-hidden="true"><label>Website<input type="text" name="website" tabindex="-1" autocomplete="off" /></label></div>' +
			'<div class="cobw-basket__foot">' +
				'<div data-cobw-form-totals>' + totalsHtml( s.zone, true ) + '</div>' +
				( s.error ? '<p class="cobw-notice cobw-notice--error" role="alert">' + esc( s.error ) + '</p>' : '' ) +
				'<button type="submit" class="' + btnClass( 'cobw-btn--wa cobw-btn--block' ) + '">' + icon( 'whatsapp' ) + '<span>' + esc( T.send ) + '</span></button>' +
			'</div>' +
		'</form>';
	}

	function renderDone( s ) {
		return '<div class="cobw-basket cobw-done">' +
			'<div class="cobw-done__icon" aria-hidden="true">' + icon( 'whatsapp' ) + '</div>' +
			'<p class="cobw-done__text">' + esc( T.thanks ) + '</p>' +
			( s.url ? '<a class="' + btnClass( 'cobw-btn--wa cobw-btn--block' ) + '" href="' + esc( s.url ) + '" target="_blank" rel="noopener">' + icon( 'whatsapp' ) + '<span>' + esc( T.send ) + '</span></a>' : '' ) +
			'<button type="button" class="cobw-link-btn" data-cobw-close data-cobw-reset>' + esc( T.close ) + '</button>' +
		'</div>';
	}

	function validateForm( form ) {
		var ok = true;
		var first = null;
		form.querySelectorAll( '.cobw-field' ).forEach( function ( field ) {
			var input = field.querySelector( 'input, select, textarea' );
			if ( ! input ) {
				return;
			}
			field.classList.remove( 'has-error' );
			var old = field.querySelector( '.cobw-error' );
			if ( old ) {
				old.remove();
			}
			var v = ( input.value || '' ).trim();
			var msg = '';
			if ( input.required && ( ! v || ( input.name === 'zone' && v === '-1' ) ) ) {
				msg = T.required;
			} else if ( v && input.type === 'email' && ! /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test( v ) ) {
				msg = T.invalidEmail;
			} else if ( v && input.type === 'tel' && v.replace( /\D/g, '' ).length < 6 ) {
				msg = T.invalidPhone;
			}
			if ( msg ) {
				ok = false;
				field.classList.add( 'has-error' );
				input.setAttribute( 'aria-invalid', 'true' );
				field.insertAdjacentHTML( 'beforeend', '<span class="cobw-error" role="alert">' + esc( msg ) + '</span>' );
				if ( ! first ) {
					first = input;
				}
			} else {
				input.removeAttribute( 'aria-invalid' );
			}
		} );
		if ( first ) {
			first.focus();
		}
		return ok;
	}

	function collect( form ) {
		var customer = {};
		var zone = -1;
		var agent = 0;
		var website = '';
		if ( form ) {
			Array.prototype.forEach.call( form.elements, function ( el ) {
				if ( ! el.name ) {
					return;
				}
				if ( el.name === 'zone' ) {
					zone = parseInt( el.value, 10 );
				} else if ( el.name === 'agent' ) {
					agent = parseInt( el.value, 10 ) || 0;
				} else if ( el.name === 'website' ) {
					website = el.value;
				} else {
					customer[ el.name ] = el.value.trim();
				}
			} );
		}
		if ( zone >= 0 && C.zones && C.zones[ zone ] ) {
			customer.city = C.zones[ zone ].name;
		}
		return { customer: customer, zone: isNaN( zone ) ? -1 : zone, agent: agent, website: website };
	}

	/** Build the message in the browser if the server cannot be reached. */
	function localMessage( data ) {
		var sub = Basket.subtotal();
		var del = deliveryFor( data.zone, sub );
		var items = Basket.items.map( function ( i ) {
			var opt = ( i.options || [] ).map( function ( o ) {
				return o.name + ': ' + o.value;
			} ).join( ', ' );
			return fill( C.itemTemplate, {
				qty: i.qty,
				name: i.name,
				options: opt ? ' (' + opt + ')' : '',
				sku: i.sku,
				price: i.price === null ? T.priceRequest : money( i.price ),
				line_total: i.price === null ? T.priceRequest : money( i.price * i.qty ),
				url: i.url
			} );
		} ).join( '\n' );
		var c = data.customer;
		return fill( C.msgTemplate, {
			site_name: C.siteName,
			order_id: '',
			items: items,
			item_count: Basket.count(),
			subtotal: money( sub ),
			delivery: del.label,
			total: money( sub + del.fee ),
			customer_name: c.name,
			customer_phone: c.phone,
			customer_email: c.email,
			customer_address: c.address,
			customer_city: c.city,
			customer_note: c.note,
			date: new Date().toLocaleString()
		} );
	}

	function send( el, form ) {
		var s = state( el );
		s.error = '';
		if ( form && ! validateForm( form ) ) {
			return;
		}
		if ( ! C.agents || ! C.agents.length ) {
			s.error = T.noNumber;
			render( el );
			return;
		}
		var data = collect( form );
		var keep = {};
		[ 'name', 'phone', 'email', 'address' ].forEach( function ( k ) {
			if ( data.customer[ k ] ) {
				keep[ k ] = data.customer[ k ];
			}
		} );
		store( CUST_KEY, keep );

		var button = ( form || el ).querySelector( '[type="submit"], [data-cobw-send]' );
		if ( button ) {
			button.disabled = true;
			button.classList.add( 'is-loading' );
			button.querySelector( 'span' ).textContent = T.sending;
		}

		// Open the tab now, while we still have the click, so popup blockers allow it.
		var pre = null;
		if ( ! isMobile() ) {
			try {
				pre = window.open( '', '_blank' );
				if ( pre ) {
					pre.document.title = T.sending;
					pre.document.body.innerHTML = '<p style="font:16px sans-serif;padding:2em;text-align:center">' + esc( T.sending ) + '</p>';
				}
			} catch ( e ) {
				pre = null;
			}
		}

		var payload = {
			items: Basket.items.map( function ( i ) {
				return { id: i.id, qty: i.qty, options: i.options };
			} ),
			customer: data.customer,
			zone: data.zone,
			agent: data.agent,
			website: data.website
		};

		var finish = function ( number, message, order ) {
			var url = waUrl( number, message );
			emit( 'order_sent', { order: order, items: payload.items, total: Basket.subtotal() } );
			openWhatsApp( url, pre );
			s.view = 'done';
			s.url = url;
			if ( C.clearAfter ) {
				Basket.items = [];
				store( KEY, { items: [], t: Date.now() } );
			}
			render( el );
			refresh();
		};

		var fail = function ( msg ) {
			if ( pre && ! pre.closed ) {
				pre.close();
			}
			s.error = msg;
			if ( button ) {
				button.disabled = false;
				button.classList.remove( 'is-loading' );
				button.querySelector( 'span' ).textContent = T.send;
			}
			var box = ( form || el ).querySelector( '.cobw-basket__foot' );
			if ( box ) {
				var old = box.querySelector( '.cobw-notice--error' );
				if ( old ) {
					old.remove();
				}
				box.insertAdjacentHTML( 'afterbegin', '<p class="cobw-notice cobw-notice--error" role="alert">' + esc( msg ) + '</p>' );
			}
		};

		if ( ! window.fetch || ! C.restUrl ) {
			var agent = pickAgent( data.agent );
			finish( agent.number, localMessage( data ), '' );
			return;
		}

		window.fetch( C.restUrl, {
			method: 'POST',
			headers: { 'Content-Type': 'application/json' },
			credentials: 'same-origin',
			body: JSON.stringify( payload )
		} ).then( function ( res ) {
			return res.json().then( function ( json ) {
				return { status: res.status, json: json };
			} );
		} ).then( function ( r ) {
			if ( r.json && r.json.ok && r.json.number ) {
				finish( r.json.number, r.json.message, r.json.order );
			} else if ( r.status >= 400 && r.status < 500 && r.json && r.json.message && r.json.code && String( r.json.code ).indexOf( 'cobw_' ) === 0 ) {
				fail( r.json.message );
			} else {
				// Server problem (security plugin, REST disabled…): still send the order.
				var a = pickAgent( data.agent );
				finish( a.number, localMessage( data ), '' );
			}
		} ).catch( function () {
			var a = pickAgent( data.agent );
			finish( a.number, localMessage( data ), '' );
		} );
	}

	/* ------------------------------------------------------------------
	 * Events
	 * ---------------------------------------------------------------- */

	document.addEventListener( 'click', function ( e ) {
		var t = e.target;
		if ( ! t || ! t.closest ) {
			return;
		}
		var el;

		if ( ( el = t.closest( '[data-cobw-action]' ) ) ) {
			e.preventDefault();
			handleAction( el );
			return;
		}
		if ( ( el = t.closest( '[data-cobw-step]' ) ) ) {
			var wrap = el.closest( '[data-cobw-qty-wrap]' );
			var input = wrap && wrap.querySelector( '[data-cobw-qty]' );
			if ( input ) {
				var min = parseInt( input.min, 10 ) || 1;
				var max = parseInt( input.max, 10 ) || 0;
				var v = ( parseInt( input.value, 10 ) || min ) + parseInt( el.getAttribute( 'data-cobw-step' ), 10 );
				v = Math.max( min, v );
				if ( max ) {
					v = Math.min( max, v );
				}
				input.value = v;
			}
			return;
		}
		if ( ( el = t.closest( '[data-cobw-thumb]' ) ) ) {
			var gallery = el.closest( '[data-cobw-gallery]' );
			var main = gallery && gallery.querySelector( '[data-cobw-main]' );
			if ( main ) {
				main.src = el.getAttribute( 'data-cobw-thumb' );
				var srcset = el.getAttribute( 'data-cobw-srcset' );
				if ( srcset ) {
					main.srcset = srcset;
				} else {
					main.removeAttribute( 'srcset' );
				}
			}
			gallery.querySelectorAll( '[data-cobw-thumb]' ).forEach( function ( b ) {
				b.classList.toggle( 'is-active', b === el );
				if ( b === el ) {
					b.setAttribute( 'aria-current', 'true' );
				} else {
					b.removeAttribute( 'aria-current' );
				}
			} );
			return;
		}
		if ( t.closest( '[data-cobw-open]' ) ) {
			e.preventDefault();
			openDrawer();
			return;
		}
		if ( t.closest( '[data-cobw-modal-close]' ) || t.matches( '[data-cobw-modal]' ) ) {
			closeModal();
			return;
		}

		// Inside a basket view.
		var view = t.closest( '[data-cobw-basket]' );
		if ( view ) {
			var s = state( view );
			if ( ( el = t.closest( '[data-cobw-inc]' ) ) ) {
				var key = el.getAttribute( 'data-cobw-inc' );
				var item = Basket.items.filter( function ( i ) {
					return i.key === key;
				} )[ 0 ];
				if ( item ) {
					Basket.setQty( key, item.qty + 1 );
				}
				return;
			}
			if ( ( el = t.closest( '[data-cobw-dec]' ) ) ) {
				var k = el.getAttribute( 'data-cobw-dec' );
				var it = Basket.items.filter( function ( i ) {
					return i.key === k;
				} )[ 0 ];
				if ( it ) {
					Basket.setQty( k, it.qty - 1 );
				}
				return;
			}
			if ( ( el = t.closest( '[data-cobw-remove]' ) ) ) {
				Basket.remove( el.getAttribute( 'data-cobw-remove' ) );
				return;
			}
			if ( t.closest( '[data-cobw-clear]' ) ) {
				if ( window.confirm( T.clearConfirm ) ) {
					Basket.clear();
				}
				return;
			}
			if ( t.closest( '[data-cobw-checkout]' ) ) {
				s.view = 'form';
				s.error = '';
				render( view );
				var f = view.querySelector( 'input, select, textarea' );
				if ( f ) {
					f.focus();
				}
				return;
			}
			if ( t.closest( '[data-cobw-back]' ) ) {
				s.view = 'items';
				s.error = '';
				render( view );
				return;
			}
			if ( t.closest( '[data-cobw-send]' ) ) {
				send( view, null );
				return;
			}
			if ( t.closest( '[data-cobw-reset]' ) ) {
				s.view = 'items';
				s.url = '';
				render( view );
			}
		}

		if ( t.closest( '[data-cobw-close]' ) || t.matches( '[data-cobw-overlay]' ) ) {
			closeDrawer();
		}
	} );

	document.addEventListener( 'submit', function ( e ) {
		var form = e.target.closest && e.target.closest( '[data-cobw-form]' );
		if ( ! form ) {
			return;
		}
		e.preventDefault();
		send( form.closest( '[data-cobw-basket]' ), form );
	} );

	document.addEventListener( 'change', function ( e ) {
		var t = e.target;
		if ( t.matches( '[data-cobw-autosubmit]' ) && t.form ) {
			t.form.submit();
			return;
		}
		if ( t.matches( '[data-cobw-option]' ) ) {
			updateLivePrice( t );
			var field = t.closest( '.cobw-field' );
			if ( field && t.value ) {
				field.classList.remove( 'has-error' );
				var err = field.querySelector( '.cobw-error' );
				if ( err ) {
					err.remove();
				}
			}
			return;
		}
		if ( t.matches( '[data-cobw-zone]' ) ) {
			var zoneField = t.closest( '.cobw-field' );
			if ( zoneField && t.value !== '-1' ) {
				zoneField.classList.remove( 'has-error' );
				var zoneErr = zoneField.querySelector( '.cobw-error' );
				if ( zoneErr ) {
					zoneErr.remove();
				}
			}
			var view = t.closest( '[data-cobw-basket]' );
			var s = state( view );
			s.zone = parseInt( t.value, 10 );
			var box = view.querySelector( '[data-cobw-form-totals]' );
			if ( box ) {
				box.innerHTML = totalsHtml( s.zone, true );
			}
		}
		if ( t.name === 'agent' ) {
			state( t.closest( '[data-cobw-basket]' ) ).agent = parseInt( t.value, 10 ) || 0;
		}
	} );

	// Clear a field's error as soon as the customer types in it.
	document.addEventListener( 'input', function ( e ) {
		var field = e.target.closest && e.target.closest( '.cobw-field.has-error' );
		if ( field && ( e.target.value || '' ).trim() ) {
			field.classList.remove( 'has-error' );
			e.target.removeAttribute( 'aria-invalid' );
			var err = field.querySelector( '.cobw-error' );
			if ( err ) {
				err.remove();
			}
		}
	} );

	document.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Escape' ) {
			var modal = document.querySelector( '[data-cobw-modal]' );
			if ( modal && ! modal.hidden ) {
				closeModal();
			} else {
				closeDrawer();
			}
		} else if ( e.key === 'Tab' ) {
			trapFocus( e );
		}
	} );

	// Keep several open tabs in sync.
	window.addEventListener( 'storage', function ( e ) {
		if ( e.key === KEY ) {
			Basket.load();
			refresh();
		}
	} );

	/* ------------------------------------------------------------------
	 * Start
	 * ---------------------------------------------------------------- */

	function init() {
		// Remove fallbacks that are only needed without JavaScript.
		document.querySelectorAll( '[data-cobw-nojs]' ).forEach( function ( el ) {
			el.remove();
		} );

		Basket.load();
		// Mark live price boxes on product pages.
		document.querySelectorAll( '.cobw-single' ).forEach( function ( single ) {
			var price = single.querySelector( '.cobw-single__price' );
			if ( price ) {
				price.setAttribute( 'data-cobw-live-price', '' );
			}
		} );
		refresh();
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', init );
	} else {
		init();
	}

	// Small public API for developers and tracking scripts.
	window.COBW = {
		open: openDrawer,
		close: closeDrawer,
		items: function () {
			return Basket.items.slice();
		},
		clear: function () {
			Basket.clear();
		},
		refresh: refresh
	};
}() );
