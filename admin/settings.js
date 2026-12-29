/* Cusmin Login settings: WordPress's color picker and media library. No other dependencies. */
( function ( $ ) {
	'use strict';
	$( function () {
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
