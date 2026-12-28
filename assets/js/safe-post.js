/**
 * Sends the texts of the SmokyForms admin screens packed as hex, so that server firewalls (ModSecurity and others)
 * do not mistake code or words in them for an attack. Unpacked by the class SafePost.
 */
( function () {
	'use strict';

	// Old browser: everything is sent as it is.
	if ( ! window.TextEncoder ) {
		return;
	}

	// Many firewalls refuse requests above 128 KB. Hex doubles the size, so larger data is sent as it is.
	var MAX = 120000;

	function pack( data ) {
		var hex = Array.from( new window.TextEncoder().encode( JSON.stringify( data ) ), function ( b ) {
			return ( b < 16 ? '0' : '' ) + b.toString( 16 );
		} ).join( '' );
		return hex.length > MAX ? '' : hex;
	}

	// For the form builder, which saves through the REST API.
	window.smokyformsPack = pack;

	document.addEventListener( 'formdata', function ( e ) {
		var form = e.target,
			action = form.querySelector( 'input[name="action"]' ),
			option = form.querySelector( 'input[name="option_page"]' ),
			list = [],
			packed;

		if ( ! ( action && 0 === action.value.indexOf( 'smokyforms_' ) ) && ! ( option && 'smokyforms_settings' === option.value ) ) {
			return;
		}
		form.querySelectorAll( 'textarea[name], input[type="text"][name], input[type="search"][name], input[type="url"][name], input:not([type])[name]' ).forEach( function ( f ) {
			var v = e.formData.getAll( f.name );
			if ( 1 !== v.length || 'string' !== typeof v[ 0 ] || ! v[ 0 ] || /\[\]$/.test( f.name ) ) {
				return;
			}
			// Broken characters (half an emoji) would make the list unreadable for PHP.
			list.push( [ f.name, new window.TextDecoder().decode( new window.TextEncoder().encode( v[ 0 ].replace( /\r\n|\r|\n/g, '\r\n' ) ) ) ] );
		} );
		packed = list.length ? pack( list ) : '';
		if ( packed ) {
			list.forEach( function ( pair ) {
				e.formData.delete( pair[ 0 ] );
			} );
			e.formData.append( 'smokyforms_packed', packed );
		}
	} );
} )();
