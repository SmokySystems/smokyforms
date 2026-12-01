<?php
/**
 * Content checks: blocked words and Akismet.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Refuses a submission whose text contains a blocked word, or that Akismet calls spam.
 */
final class Spam {

	/**
	 * Registers hooks.
	 */
	public static function hooks() {
		add_filter( 'smokyforms_validation_errors', array( __CLASS__, 'check' ), 20, 3 );
	}

	/**
	 * Whether Akismet is installed with a key.
	 *
	 * @return bool
	 */
	public static function akismet_ready() {
		return class_exists( '\Akismet' ) && method_exists( '\Akismet', 'get_api_key' ) && '' !== (string) \Akismet::get_api_key();
	}

	/**
	 * Text answers of a submission, joined.
	 *
	 * @param array $form   Form.
	 * @param array $values Values by field id.
	 * @return string
	 */
	private static function text( $form, $values ) {
		$out = array();
		foreach ( $form['fields'] as $f ) {
			if ( ! in_array( $f['type'], array( 'text', 'textarea', 'email', 'url', 'phone' ), true ) ) {
				continue;
			}
			$v = $values[ $f['id'] ] ?? '';
			if ( is_string( $v ) && '' !== $v ) {
				$out[] = $v;
			}
		}
		return implode( "\n", $out );
	}

	/**
	 * Validation filter: adds the key `_form` when the content looks like spam.
	 *
	 * @param array $errors Errors.
	 * @param array $form   Form.
	 * @param array $values Values.
	 * @return array
	 */
	public static function check( $errors, $form, $values ) {
		if ( $errors ) {
			return $errors;
		}
		$text = self::text( $form, $values );
		if ( '' === $text ) {
			return $errors;
		}
		$words = array_filter( array_map( 'trim', preg_split( '/[\r\n,]+/', (string) Settings::get( 'blocked_words' ) ) ) );
		foreach ( $words as $w ) {
			if ( false !== stripos( $text, $w ) ) {
				$errors['_form'] = __( 'Your message could not be sent because it contains a word that is not allowed.', 'smokyforms' );
				do_action( 'smokyforms_spam_blocked', $form, $values, 'word' );
				return $errors;
			}
		}
		if ( Settings::get( 'akismet' ) && self::akismet_ready() && self::akismet_says_spam( $form, $values, $text ) ) {
			$errors['_form'] = __( 'Your message was marked as spam and could not be sent.', 'smokyforms' );
			do_action( 'smokyforms_spam_blocked', $form, $values, 'akismet' );
		}
		return $errors;
	}

	/**
	 * Asks Akismet.
	 *
	 * @param array  $form   Form.
	 * @param array  $values Values.
	 * @param string $text   Text answers.
	 * @return bool
	 */
	private static function akismet_says_spam( $form, $values, $text ) {
		$email = '';
		$name  = '';
		foreach ( $form['fields'] as $f ) {
			$v = $values[ $f['id'] ] ?? '';
			if ( '' === $email && 'email' === $f['type'] && is_string( $v ) ) {
				$email = $v;
			}
			if ( '' === $name && 'text' === $f['type'] && is_string( $v ) && false !== stripos( $f['label'], 'name' ) ) {
				$name = $v;
			}
		}
		$data = array(
			'blog'                 => home_url(),
			'blog_lang'            => get_locale(),
			'blog_charset'         => get_option( 'blog_charset' ),
			'user_ip'              => isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '',
			'user_agent'           => isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '',
			'referrer'             => isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '',
			'comment_type'         => 'contact-form',
			'comment_author'       => $name,
			'comment_author_email' => $email,
			'comment_content'      => $text,
		);
		$response = \Akismet::http_post( http_build_query( $data ), 'comment-check' );
		return is_array( $response ) && isset( $response[1] ) && 'true' === trim( (string) $response[1] );
	}
}
