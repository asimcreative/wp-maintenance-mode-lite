/* Settings screen helpers: media library logo picker and "copy link". */
( function ( $ ) {
	'use strict';

	var frame;

	$( document ).on( 'click', '.wpmml-logo-choose', function ( event ) {
		event.preventDefault();
		var $field = $( this ).closest( '.wpmml-logo-field' );

		if ( ! frame ) {
			frame = wp.media( {
				title: wpmmlAdmin.chooseLogo,
				button: { text: wpmmlAdmin.useLogo },
				library: { type: 'image' },
				multiple: false
			} );
		}

		frame.off( 'select' ).on( 'select', function () {
			var image = frame.state().get( 'selection' ).first().toJSON();
			var url = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;
			$field.find( '.wpmml-logo-id' ).val( image.id );
			$field.find( '.wpmml-logo-preview' ).attr( 'src', url ).show();
			$field.find( '.wpmml-logo-remove' ).show();
		} );

		frame.open();
	} );

	$( document ).on( 'click', '.wpmml-logo-remove', function ( event ) {
		event.preventDefault();
		var $field = $( this ).closest( '.wpmml-logo-field' );
		$field.find( '.wpmml-logo-id' ).val( '0' );
		$field.find( '.wpmml-logo-preview' ).attr( 'src', '' ).hide();
		$( this ).hide();
	} );

	$( document ).on( 'click', '.wpmml-copy', function () {
		var $button = $( this );
		var input = $( $button.data( 'target' ) ).get( 0 );
		if ( ! input ) {
			return;
		}
		var done = function () {
			var label = $button.text();
			$button.text( wpmmlAdmin.copied );
			setTimeout( function () {
				$button.text( label );
			}, 1500 );
		};
		if ( navigator.clipboard && window.isSecureContext ) {
			navigator.clipboard.writeText( input.value ).then( done );
		} else {
			input.select();
			document.execCommand( 'copy' );
			done();
		}
	} );
}( jQuery ) );
