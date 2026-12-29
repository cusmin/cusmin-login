/* Cusmin Login settings: the tabs, WordPress's color picker and media library. No other dependencies. */
( function ( $ ) {
	'use strict';
	$( function () {
		// Tabs: show one section, keep ?tab= in the address and in the page Save returns to.
		var tabs = $( '.cusmin-tabs .nav-tab' );
		var referer = $( '.cusmin-form input[name="_wp_http_referer"]' );
		tabs.on( 'click', function ( event ) {
			var key = $( this ).data( 'tab' );
			event.preventDefault();
			tabs.removeClass( 'nav-tab-active' ).removeAttr( 'aria-current' );
			$( this ).addClass( 'nav-tab-active' ).attr( 'aria-current', 'page' );
			$( '.cusmin-panel' ).removeClass( 'is-active' ).filter( '[data-tab="' + key + '"]' ).addClass( 'is-active' );
			if ( window.history && window.history.replaceState ) {
				var url = new URL( window.location.href );
				url.searchParams.set( 'tab', key );
				url.searchParams.delete( 'settings-updated' );
				window.history.replaceState( null, '', url.toString() );
				referer.val( url.pathname + url.search );
			}
		} );

		// The picker's "Select Color" button gets the field's label too, so a screen reader hears which color it is.
		$( '.cusmin-color' ).wpColorPicker().each( function () {
			var label = $.trim( $( 'label[for="' + this.id + '"]' ).text() );
			var button = $( this ).closest( '.wp-picker-container' ).find( '.wp-color-result' );
			if ( label && button.length ) {
				button.attr( 'aria-label', label + ': ' + $.trim( button.text() ) );
			}
		} );

		$( '.cusmin-image' ).each( function () {
			var box = $( this );
			var input = box.find( 'input[type=hidden]' );
			var img = box.find( 'img' );
			var remove = box.find( '.cusmin-image-remove' );
			var frame = null;

			box.find( '.cusmin-image-choose' ).on( 'click', function () {
				if ( ! frame ) {
					frame = wp.media( {
						title: window.cusminLogin.choose,
						button: { text: window.cusminLogin.use },
						library: { type: 'image' },
						multiple: false
					} );
					frame.on( 'select', function () {
						var image = frame.state().get( 'selection' ).first().toJSON();
						var size = image.sizes && image.sizes.medium ? image.sizes.medium : image;
						input.val( image.id );
						img.attr( 'src', size.url ).show();
						remove.prop( 'hidden', false );
					} );
				}
				frame.open();
			} );

			remove.on( 'click', function () {
				input.val( '' );
				img.removeAttr( 'src' ).hide();
				remove.prop( 'hidden', true );
			} );
		} );
	} );
}( jQuery ) );
