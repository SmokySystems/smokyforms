<?php
/**
 * Admin requests that server firewalls do not block.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * The script assets/js/safe-post.js sends the texts of the plugin's admin screens packed as hex. Here they go back into $_POST
 * before the form handler runs. The handlers check the nonce and the permission and clean every field as for a form sent
 * without the script. Forms that visitors fill in are never packed.
 */
final class SafePost {

	const FIELD  = 'smokyforms_packed';
	const SCRIPT = 'smokyforms-safe-post';

	/**
	 * Registers hooks.
	 */
	public static function hooks() {
		add_action( 'admin_init', array( __CLASS__, 'unpack' ), 0 );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ), 5 );
	}

	/**
	 * Loads the script on every screen of the plugin, screens of add-ons included.
	 */
	public static function assets() {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only decides whether a script loads.
		if ( 0 === strpos( $page, 'smokyforms' ) ) {
			wp_enqueue_script( self::SCRIPT, SMOKYFORMS_URL . 'assets/js/safe-post.js', array(), SMOKYFORMS_VERSION, true );
		}
	}

	/**
	 * Reads packed data.
	 *
	 * @param mixed $hex Hex of a JSON text.
	 * @return array|null Null when it is damaged.
	 */
	public static function decode( $hex ) {
		$data = is_string( $hex ) && 0 === strlen( $hex ) % 2 && ctype_xdigit( $hex ) ? json_decode( hex2bin( $hex ), true ) : null;
		return is_array( $data ) ? $data : null;
	}

	/**
	 * Puts packed fields back into the request.
	 */
	public static function unpack() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended -- Nothing is saved here; the form handler that runs next checks the nonce.
		if ( empty( $_POST[ self::FIELD ] ) || ! is_string( $_POST[ self::FIELD ] ) || ! current_user_can( Admin\Menu::cap() ) ) {
			return;
		}
		$action = isset( $_POST['action'] ) && is_string( $_POST['action'] ) ? sanitize_key( wp_unslash( $_POST['action'] ) ) : '';
		$option = isset( $_POST['option_page'] ) && is_string( $_POST['option_page'] ) ? sanitize_key( wp_unslash( $_POST['option_page'] ) ) : '';
		if ( 'smokyforms_submit' === $action || ( 0 !== strpos( $action, 'smokyforms_' ) && 'smokyforms_settings' !== $option ) ) {
			return;
		}
		$list = self::decode( sanitize_text_field( wp_unslash( $_POST[ self::FIELD ] ) ) );
		unset( $_POST[ self::FIELD ], $_REQUEST[ self::FIELD ] );

		// Cut off on the way: stop, or the handler would save empty fields.
		if ( null === $list ) {
			wp_die(
				esc_html__( 'The form could not be saved.', 'smokyforms' ),
				'',
				array(
					'response'  => 400,
					'back_link' => true,
				)
			);
		}
		foreach ( $list as $pair ) {
			if ( ! is_array( $pair ) || 2 !== count( $pair ) || ! isset( $pair[0], $pair[1] ) || ! is_string( $pair[0] ) || ! is_string( $pair[1] ) ) {
				continue;
			}
			if ( in_array( $pair[0], array( 'action', 'option_page', '_wpnonce', '_wp_http_referer' ), true ) ) {
				continue;
			}
			// "notify[0][subject]" becomes a nested array, as in a normal form.
			parse_str( rawurlencode( $pair[0] ) . '=' . rawurlencode( $pair[1] ), $field );
			$field    = wp_slash( $field );
			$_POST    = array_replace_recursive( $_POST, $field );
			$_REQUEST = array_replace_recursive( $_REQUEST, $field );
		}
		// phpcs:enable
	}
}
