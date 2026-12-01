<?php
/**
 * Who may fill in a form: logged-in users only and a form password.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Per-form access settings: `access.login` and `access.password`.
 */
final class Access {

	const COOKIE_DAYS = 7;

	/**
	 * Registers hooks.
	 */
	public static function hooks() {
		add_action( 'template_redirect', array( __CLASS__, 'unlock' ), 1 );
		add_filter( 'smokyforms_gate', array( __CLASS__, 'gate' ), 10, 2 );
		add_filter( 'smokyforms_validation_errors', array( __CLASS__, 'enforce' ), 5, 2 );
	}

	/**
	 * Cleans the access settings of a form.
	 *
	 * @param mixed $raw Raw settings.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$raw = is_array( $raw ) ? $raw : array();
		return array(
			'login'    => ! empty( $raw['login'] ),
			'password' => isset( $raw['password'] ) ? trim( sanitize_text_field( $raw['password'] ) ) : '',
		);
	}

	/**
	 * Cookie name and value that prove the password was entered.
	 *
	 * @param array $form Form.
	 * @return array array( name, value )
	 */
	private static function cookie( $form ) {
		return array(
			'smokyforms_pw_' . (int) $form['id'],
			hash_hmac( 'sha256', $form['id'] . '|' . $form['settings']['access']['password'], wp_salt( 'auth' ) ),
		);
	}

	/**
	 * Whether the visitor has the password cookie (or no password is needed).
	 *
	 * @param array $form Form.
	 * @return bool
	 */
	private static function has_password( $form ) {
		if ( '' === ( $form['settings']['access']['password'] ?? '' ) ) {
			return true;
		}
		list( $name, $value ) = self::cookie( $form );
		return isset( $_COOKIE[ $name ] ) && hash_equals( $value, sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) ) );
	}

	/**
	 * Handles the password box: sets the cookie and goes back to the page.
	 */
	public static function unlock() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- public password box, nothing is changed on the site.
		if ( empty( $_POST['smokyforms_unlock'] ) || ! isset( $_POST['smokyforms_password'] ) ) {
			return;
		}
		$id   = absint( $_POST['smokyforms_unlock'] );
		$form = Forms::get( $id );
		$back = remove_query_arg( 'smokyforms_pw_error', wp_get_referer() ? wp_get_referer() : home_url( '/' ) );
		if ( $form && '' !== $form['settings']['access']['password'] ) {
			$given = sanitize_text_field( wp_unslash( $_POST['smokyforms_password'] ) );
			if ( hash_equals( $form['settings']['access']['password'], trim( $given ) ) ) {
				list( $name, $value ) = self::cookie( $form );
				setcookie( $name, $value, time() + self::COOKIE_DAYS * DAY_IN_SECONDS, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), true );
				wp_safe_redirect( $back );
				exit;
			}
			$back = add_query_arg( 'smokyforms_pw_error', $id, $back );
		}
		wp_safe_redirect( $back );
		exit;
		// phpcs:enable
	}

	/**
	 * Text or password box shown instead of the form.
	 *
	 * @param string $html Current gate.
	 * @param array  $form Form.
	 * @return string
	 */
	public static function gate( $html, $form ) {
		if ( '' !== $html ) {
			return $html;
		}
		$access = $form['settings']['access'] ?? array();
		if ( ! empty( $access['login'] ) && ! is_user_logged_in() ) {
			return '<div class="smokyforms-message smokyforms-closed" data-state="error" role="status"><p>' . esc_html__( 'Please log in to fill in this form.', 'smokyforms' ) . ' <a href="' . esc_url( wp_login_url( (string) get_permalink() ) ) . '">' . esc_html__( 'Log in', 'smokyforms' ) . '</a></p></div>';
		}
		if ( ! self::has_password( $form ) ) {
			$error = isset( $_GET['smokyforms_pw_error'] ) && absint( $_GET['smokyforms_pw_error'] ) === (int) $form['id']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$uid   = 'smokyforms-pw-' . (int) $form['id'];
			return '<form class="smokyforms smokyforms-password" method="post" action="">'
				. '<input type="hidden" name="smokyforms_unlock" value="' . esc_attr( (string) $form['id'] ) . '">'
				. ( $error ? '<div class="smokyforms-message" data-state="error" role="alert"><p>' . esc_html__( 'The password is not correct.', 'smokyforms' ) . '</p></div>' : '' )
				. '<div class="smokyforms-field"><label class="smokyforms-label" for="' . esc_attr( $uid ) . '">' . esc_html__( 'This form is protected. Enter the password to open it.', 'smokyforms' ) . '</label>'
				. '<input type="password" id="' . esc_attr( $uid ) . '" name="smokyforms_password" required autocomplete="off"></div>'
				. '<div class="smokyforms-submit"><button type="submit" class="smokyforms-button wp-element-button">' . esc_html__( 'Open the form', 'smokyforms' ) . '</button></div></form>';
		}
		return '';
	}

	/**
	 * Refuses a submission when the access rules are not met.
	 *
	 * @param array $errors Errors.
	 * @param array $form   Form.
	 * @return array
	 */
	public static function enforce( $errors, $form ) {
		$access = $form['settings']['access'] ?? array();
		if ( ! empty( $access['login'] ) && ! is_user_logged_in() ) {
			$errors['_form'] = __( 'Please log in to fill in this form.', 'smokyforms' );
		} elseif ( ! self::has_password( $form ) ) {
			$errors['_form'] = __( 'The password is not correct.', 'smokyforms' );
		}
		return $errors;
	}
}
