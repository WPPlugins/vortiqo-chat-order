/* Vortiqo Chat Order – admin screens. */
( function ( $ ) {
	'use strict';

	var L = window.cobwAdmin || {};

	/* Settings tabs */
	function showTab( id ) {
		var $panels = $( '.cobw-tab-panel' );
		if ( ! $panels.length ) {
			return;
		}
		if ( ! id || ! $panels.filter( '[data-panel="' + id + '"]' ).length ) {
			id = $panels.first().data( 'panel' );
		}
		$panels.hide().filter( '[data-panel="' + id + '"]' ).show();
		$( '.cobw-tabs .nav-tab' ).removeClass( 'nav-tab-active' ).filter( '[data-tab="' + id + '"]' ).addClass( 'nav-tab-active' );
		$( '.cobw-settings-form' ).attr( 'action', 'options.php' );
		$( 'input[name="_wp_http_referer"]' ).val( function ( i, v ) {
			return v.split( '#' )[ 0 ] + '#' + id;
		} );
		$( '.cobw-settings-form p.submit' ).toggle( id !== 'help' );
	}

	$( document ).on( 'click', '.cobw-tabs .nav-tab', function ( e ) {
		e.preventDefault();
		var id = $( this ).data( 'tab' );
		if ( window.history && window.history.replaceState ) {
			window.history.replaceState( null, '', '#' + id );
		}
		showTab( id );
	} );

	/* Agents repeater */
	function reindex( $wrap ) {
		var name = $wrap.data( 'name' );
		$wrap.find( '.cobw-repeater-row' ).each( function ( i ) {
			$( this ).find( '[data-field]' ).each( function () {
				$( this ).attr( 'name', name + '[' + i + '][' + $( this ).data( 'field' ) + ']' );
			} );
		} );
	}

	$( document ).on( 'click', '.cobw-repeater-add', function () {
		var $wrap = $( this ).closest( '.cobw-repeater' );
		var $row = $wrap.find( '.cobw-repeater-row' ).first().clone();
		$row.find( 'input' ).val( '' );
		$wrap.find( '.cobw-repeater-rows' ).append( $row );
		reindex( $wrap );
		$row.find( 'input' ).first().trigger( 'focus' );
	} );

	$( document ).on( 'click', '.cobw-repeater-remove', function () {
		var $wrap = $( this ).closest( '.cobw-repeater' );
		if ( $wrap.find( '.cobw-repeater-row' ).length > 1 ) {
			$( this ).closest( '.cobw-repeater-row' ).remove();
		} else {
			$( this ).closest( '.cobw-repeater-row' ).find( 'input' ).val( '' );
		}
		reindex( $wrap );
	} );

	/* Product options */
	$( document ).on( 'click', '.cobw-add-option', function () {
		var $list = $( '.cobw-options-list' );
		var next = parseInt( $list.attr( 'data-next' ), 10 ) || 0;
		var html = $( '#tmpl-cobw-option-row' ).html().replace( /__i__/g, next );
		$list.attr( 'data-next', next + 1 ).append( html );
		$list.find( '.cobw-option-row' ).last().find( 'input' ).first().trigger( 'focus' );
	} );

	$( document ).on( 'click', '.cobw-remove-option', function () {
		$( this ).closest( '.cobw-option-row' ).remove();
	} );

	/* Gallery */
	function galleryIds( $box ) {
		var ids = $box.find( '.cobw-gallery__list li' ).map( function () {
			return $( this ).data( 'id' );
		} ).get();
		$box.find( '.cobw-gallery__ids' ).val( ids.join( ',' ) );
	}

	$( document ).on( 'click', '.cobw-gallery__add', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '.cobw-gallery' );
		var frame = wp.media( {
			title: L.chooseImages,
			button: { text: L.useImages },
			multiple: 'add',
			library: { type: 'image' }
		} );
		frame.on( 'select', function () {
			frame.state().get( 'selection' ).each( function ( att ) {
				var a = att.toJSON();
				if ( $box.find( 'li[data-id="' + a.id + '"]' ).length ) {
					return;
				}
				var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
				$box.find( '.cobw-gallery__list' ).append(
					$( '<li/>' ).attr( 'data-id', a.id )
						.append( $( '<img/>' ).attr( { src: src, alt: '' } ) )
						.append( $( '<button type="button" class="cobw-gallery__remove">&times;</button>' ).attr( 'aria-label', L.remove ) )
				);
			} );
			galleryIds( $box );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.cobw-gallery__remove', function () {
		var $box = $( this ).closest( '.cobw-gallery' );
		$( this ).closest( 'li' ).remove();
		galleryIds( $box );
	} );

	/* Category image */
	$( document ).on( 'click', '.cobw-single-image__pick', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '.cobw-single-image' );
		var frame = wp.media( { title: L.chooseImages, multiple: false, library: { type: 'image' } } );
		frame.on( 'select', function () {
			var a = frame.state().get( 'selection' ).first().toJSON();
			var src = a.sizes && a.sizes.thumbnail ? a.sizes.thumbnail.url : a.url;
			$box.find( 'input' ).val( a.id );
			$box.find( '.cobw-single-image__preview' ).html( $( '<img/>' ).attr( { src: src, alt: '' } ) );
		} );
		frame.open();
	} );

	$( document ).on( 'click', '.cobw-single-image__clear', function ( e ) {
		e.preventDefault();
		var $box = $( this ).closest( '.cobw-single-image' );
		$box.find( 'input' ).val( '' );
		$box.find( '.cobw-single-image__preview' ).empty();
	} );

	// Clear category image field after a term is added via AJAX.
	$( document ).ajaxComplete( function ( event, xhr, settings ) {
		if ( settings && settings.data && typeof settings.data === 'string' && settings.data.indexOf( 'action=add-tag' ) !== -1 ) {
			$( '#addtag .cobw-single-image__clear' ).trigger( 'click' );
		}
	} );

	$( function () {
		showTab( window.location.hash.replace( '#', '' ) );
		if ( $.fn.wpColorPicker ) {
			$( '.cobw-color' ).wpColorPicker();
		}
		if ( $.fn.sortable ) {
			$( '.cobw-options-list' ).sortable( { handle: '.cobw-option-handle', items: '.cobw-option-row' } );
			$( '.cobw-gallery__list' ).sortable( {
				items: 'li',
				update: function () {
					galleryIds( $( this ).closest( '.cobw-gallery' ) );
				}
			} );
		}
	} );
}( jQuery ) );
