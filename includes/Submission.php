<?php
/**
 * Form submissions.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Validates submissions, recomputes calculations on the server and sends the e-mails.
 * Free does not store entries; SmokyForms Pro and add-ons can use the `smokyforms_submitted` action.
 */
final class Submission {

	/**
	 * REST route for the JavaScript submit.
	 */
	public static function routes() {
		register_rest_route(
			'smokyforms/v1',
			'/submit/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( __CLASS__, 'rest' ),
				'permission_callback' => '__return_true', // Public forms; protected by the spam checks below.
				'args'                => array(
					'id' => array(
						'validate_callback' => static function ( $v ) {
							return is_numeric( $v );
						},
					),
				),
			)
		);
	}

	/**
	 * Admin-post registration must happen on every request, not only REST ones.
	 */
	public static function boot() {
		add_action( 'admin_post_smokyforms_submit', array( __CLASS__, 'fallback' ) );
		add_action( 'admin_post_nopriv_smokyforms_submit', array( __CLASS__, 'fallback' ) );
	}

	/**
	 * REST callback.
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function rest( $request ) {
		$result = self::process( (int) $request['id'], self::clean_post( $request->get_body_params() ), $request->get_file_params() );
		if ( Captcha::math_enabled() ) {
			// A fresh question for the next try; the one just sent is used up.
			$challenge      = Captcha::challenge();
			$result['math'] = array(
				'question' => $challenge['a'] . ' ' . $challenge['symbol'] . ' ' . $challenge['b'] . ' = ?',
				'token'    => $challenge['token'],
			);
		}
		return new \WP_REST_Response( $result, $result['ok'] ? 200 : ( $result['status'] ?? 422 ) );
	}

	/**
	 * Submission without JavaScript: process, then go back to the page with a message.
	 */
	public static function fallback() {
		// The nonce only proves who is logged in. Without a valid one the visitor is treated as logged out (the same as a submission without JavaScript on a cached page), so a forged request is never attributed to a logged-in visitor.
		$nonce = isset( $_POST['smokyforms_nonce'] ) ? sanitize_text_field( wp_unslash( $_POST['smokyforms_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'smokyforms_submit' ) ) {
			wp_set_current_user( 0 );
		}
		$id     = isset( $_POST['smokyforms_id'] ) ? absint( $_POST['smokyforms_id'] ) : 0;
		$result = self::process( $id, self::posted(), self::posted_files() );
		$back   = wp_get_referer() ? wp_get_referer() : home_url( '/' );
		$back   = remove_query_arg( array( 'smokyforms_sent', 'smokyforms_error' ), $back );
		if ( $result['ok'] && ! empty( $result['redirect'] ) ) {
			wp_safe_redirect( $result['redirect'] );
			exit;
		}
		$arg = $result['ok'] ? 'smokyforms_sent' : 'smokyforms_error';
		wp_safe_redirect( add_query_arg( $arg, $id, $back ) . '#smokyforms-' . $id . '-1' );
		exit;
	}

	/**
	 * Keys of the posted data that the plugin itself reads. Everything else is dropped.
	 */
	const POSTED_KEYS = array(
		'smokyforms_id',
		'smokyforms_t',
		'smokyforms_lang',
		'smokyforms_locale',
		'smokyforms_website',
		'smokyforms_referrer',
		'smokyforms_math',
		'smokyforms_math_token',
		'g-recaptcha-response',
		'h-captcha-response',
	);

	/**
	 * The posted data of a submission without JavaScript: only the known keys, each one sanitized when it is read.
	 *
	 * @return array
	 */
	private static function posted() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- fallback() decides with the nonce who the visitor is; the other checks do not depend on it.
		$post = array();
		foreach ( self::POSTED_KEYS as $key ) {
			if ( isset( $_POST[ $key ] ) && is_scalar( $_POST[ $key ] ) ) {
				$post[ $key ] = sanitize_text_field( wp_unslash( (string) $_POST[ $key ] ) );
			}
		}
		if ( isset( $_POST['_wp_http_referer'] ) && is_scalar( $_POST['_wp_http_referer'] ) ) {
			$post['_wp_http_referer'] = esc_url_raw( wp_unslash( (string) $_POST['_wp_http_referer'] ) );
		}
		if ( isset( $_POST['smokyforms'] ) && is_array( $_POST['smokyforms'] ) ) {
			// The values of the fields (also nested rows). Each type is validated again in process().
			$post['smokyforms'] = map_deep( wp_unslash( $_POST['smokyforms'] ), 'sanitize_textarea_field' );
		}
		// phpcs:enable
		return $post;
	}

	/**
	 * The same for data that does not come from $_POST (the REST request): known keys only, sanitized.
	 *
	 * @param array $data Posted data.
	 * @return array
	 */
	private static function clean_post( $data ) {
		$post = array();
		foreach ( self::POSTED_KEYS as $key ) {
			if ( isset( $data[ $key ] ) && is_scalar( $data[ $key ] ) ) {
				$post[ $key ] = sanitize_text_field( (string) $data[ $key ] );
			}
		}
		if ( isset( $data['_wp_http_referer'] ) && is_scalar( $data['_wp_http_referer'] ) ) {
			$post['_wp_http_referer'] = esc_url_raw( (string) $data['_wp_http_referer'] );
		}
		if ( isset( $data['smokyforms'] ) && is_array( $data['smokyforms'] ) ) {
			$post['smokyforms'] = map_deep( $data['smokyforms'], 'sanitize_textarea_field' );
		}
		return $post;
	}

	/**
	 * The uploaded files of a submission without JavaScript: only `smokyforms_files`, every part cast or sanitized.
	 *
	 * @return array In the $_FILES format.
	 */
	private static function posted_files() {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- fallback() decides with the nonce who the visitor is; the other checks do not depend on it.
		if ( empty( $_FILES['smokyforms_files'] ) || ! is_array( $_FILES['smokyforms_files'] ) ) {
			return array();
		}
		$src = $_FILES['smokyforms_files']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- every part is cast or sanitized below.
		$out = array();
		foreach ( array( 'name', 'tmp_name', 'error', 'size' ) as $part ) {
			if ( ! isset( $src[ $part ] ) || ! is_array( $src[ $part ] ) ) {
				return array();
			}
			foreach ( $src[ $part ] as $field => $list ) {
				$field = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $field ) );
				foreach ( (array) $list as $i => $value ) {
					if ( 'error' === $part || 'size' === $part ) {
						$value = absint( $value );
					} elseif ( 'name' === $part ) {
						$value = sanitize_file_name( wp_basename( (string) $value ) );
					} else {
						$value = is_string( $value ) ? $value : '';
					}
					$out['smokyforms_files'][ $part ][ $field ][ (int) $i ] = $value;
				}
			}
		}
		// phpcs:enable
		return $out;
	}

	/**
	 * Signed time stamp put into every form, to recognise bots that submit instantly.
	 *
	 * @return string
	 */
	public static function time_token() {
		$t = (string) time();
		return $t . '.' . substr( hash_hmac( 'sha256', $t, wp_salt( 'nonce' ) ), 0, 16 );
	}

	/**
	 * Handles one submission, with the messages in the language of the page the form is on.
	 *
	 * @param int        $id    Form id.
	 * @param array      $post  Posted data (slashes removed or not, values are cleaned per field).
	 * @param array|null $files Uploaded files in the $_FILES format (none by default).
	 * @return array ok, message, errors, redirect
	 */
	public static function process( $id, $post, $files = null ) {
		$switched = Translate::switch_to( isset( $post['smokyforms_locale'] ) && is_string( $post['smokyforms_locale'] ) ? $post['smokyforms_locale'] : '' );
		$result   = self::handle( $id, $post, $files );
		if ( $switched ) {
			restore_previous_locale();
		}
		return $result;
	}

	/**
	 * Validates and sends one submission.
	 *
	 * @param int        $id    Form id.
	 * @param array      $post  Posted data (slashes removed or not, values are cleaned per field).
	 * @param array|null $files Uploaded files in the $_FILES format (none by default).
	 * @return array ok, message, errors, redirect
	 */
	private static function handle( $id, $post, $files ) {
		$form = Forms::get( $id );
		if ( ! $form || 'publish' !== $form['status'] ) {
			return array(
				'ok'      => false,
				'status'  => 404,
				'message' => __( 'This form does not exist.', 'smokyforms' ),
			);
		}

		$form    = apply_filters( 'smokyforms_submission_form', $form, $post );
		$shown   = Translate::form( $form, isset( $post['smokyforms_lang'] ) ? sanitize_text_field( (string) $post['smokyforms_lang'] ) : '' );
		$success = array(
			'ok'       => true,
			'message'  => wpautop( Notifications::replace( $shown['settings']['success_message'], $shown, array(), true ) ),
			'redirect' => $form['settings']['redirect'],
		);

		// Honeypot: bots fill every field. Answer as if it worked, so they learn nothing.
		if ( ! empty( $post['smokyforms_website'] ) ) {
			return $success;
		}

		$spam = self::spam_check( $form, $post );
		if ( $spam ) {
			return array(
				'ok'      => false,
				'status'  => 400,
				'message' => $spam,
				'errors'  => array(),
			);
		}

		$raw     = isset( $post['smokyforms'] ) && is_array( $post['smokyforms'] ) ? $post['smokyforms'] : array();
		$files   = is_array( $files ) ? $files : array();
		$values  = array();
		$errors  = array();
		$pending = array();
		foreach ( $form['fields'] as $f ) {
			if ( ! Fields::is_input( $f['type'] ) || 'calculation' === $f['type'] ) {
				continue;
			}
			if ( 'repeater' === $f['type'] ) {
				list( $value, $errs ) = Fields::validate_rows( $f, $raw[ $f['id'] ] ?? null );
				$values[ $f['id'] ]   = $value;
				$errors               = array_merge( $errors, $errs );
				continue;
			}
			if ( 'file' === $f['type'] ) {
				list( $value, $error ) = Uploads::validate( $f, Uploads::from_request( $files, $f['id'] ) );
				$pending[ $f['id'] ]   = $value;
				$values[ $f['id'] ]    = array();
			} else {
				list( $value, $error ) = Fields::validate( $f, $raw[ $f['id'] ] ?? null );
				$values[ $f['id'] ]    = $value;
			}
			if ( '' !== $error ) {
				$errors[ $f['id'] ] = $error;
			}
		}

		// Conditional logic: hidden fields count as empty, are not checked and are left out of the e-mails.
		$hidden = array();
		for ( $pass = 0; $pass < 5; $pass++ ) {
			$visible = array_diff_key( $values, $hidden );
			$now     = Logic::hidden( $form, Forms::calculate( $form, $visible ) );
			if ( $now === $hidden ) {
				break;
			}
			$hidden = $now;
		}
		foreach ( array_keys( $errors ) as $key ) {
			if ( isset( $hidden[ explode( '.', (string) $key )[0] ] ) ) {
				unset( $errors[ $key ] );
			}
		}
		$values = array_diff_key( $values, $hidden );

		$errors  = apply_filters( 'smokyforms_validation_errors', $errors, $form, $values );
		$message = __( 'Please check the form and try again.', 'smokyforms' );
		// An add-on can refuse the whole form (for example a closed form) with the key `_form`: its text becomes the message.
		if ( isset( $errors['_form'] ) ) {
			$message = (string) $errors['_form'];
			unset( $errors['_form'] );
			return array(
				'ok'      => false,
				'status'  => 422,
				'message' => $message,
				'errors'  => $errors,
			);
		}
		if ( $errors ) {
			return array(
				'ok'      => false,
				'status'  => 422,
				'message' => $message,
				'errors'  => $errors,
			);
		}
		if ( ! empty( $form['settings']['captcha'] ) && Captcha::math_enabled() ) {
			Captcha::use_math( $post );
		}

		// Never trust a total from the browser: calculations are done again here.
		$values = array_diff_key( Forms::calculate( $form, $values ), $hidden );

		// Files are saved only now that the whole submission is valid.
		$values = Uploads::store( $form, $values, $pending );

		$page              = isset( $post['_wp_http_referer'] ) ? esc_url_raw( wp_unslash( $post['_wp_http_referer'] ) ) : (string) wp_get_raw_referer();
		$values['_meta']   = Notifications::context( $page, isset( $post['smokyforms_referrer'] ) && is_string( $post['smokyforms_referrer'] ) ? wp_unslash( $post['smokyforms_referrer'] ) : '' );
		$quiz              = Quiz::grade( $form, $values );
		if ( $quiz ) {
			$values['_meta']['quiz'] = $quiz;
		}
		$entry             = array(
			'form_id' => $form['id'],
			'values'  => $values,
			'page'    => $page,
			'date'    => current_time( 'mysql', true ),
		);

		/**
		 * Fires after a valid submission, before the e-mails go out. SmokyForms Pro stores entries here.
		 *
		 * @param array $entry Form id, values by field id, page and date (UTC).
		 * @param array $form  Form.
		 */
		do_action( 'smokyforms_submitted', $entry, $form );

		Notifications::send( $form, $values );

		foreach ( (array) ( $form['settings']['redirect_rules'] ?? array() ) as $rule ) {
			$target = null;
			foreach ( $form['fields'] as $f ) {
				if ( $f['id'] === $rule['field'] ) {
					$target = $f;
				}
			}
			if ( $target && Logic::test( $target, $values[ $rule['field'] ] ?? '', $rule['op'], $rule['value'] ) ) {
				$success['redirect'] = $rule['url'];
				break;
			}
		}
		$success['message'] = wpautop( Notifications::replace( $shown['settings']['success_message'], $form, $values, true ) );
		if ( $quiz ) {
			$success['quiz'] = array(
				'score'   => $quiz['score'],
				'total'   => $quiz['total'],
				'percent' => $quiz['percent'],
				'passed'  => $quiz['passed'],
			);
		}
		$success            = apply_filters( 'smokyforms_success_response', $success, $entry, $form );
		return $success;
	}

	/**
	 * Time check, rate limit and CAPTCHA.
	 *
	 * @param array $form Form.
	 * @param array $post Posted data.
	 * @return string Error message, '' when the submission may go on.
	 */
	private static function spam_check( $form, $post ) {
		$token = isset( $post['smokyforms_t'] ) ? (string) $post['smokyforms_t'] : '';
		$parts = explode( '.', $token );
		$min   = (int) Settings::get( 'min_seconds' );
		if ( 2 !== count( $parts ) || ! hash_equals( substr( hash_hmac( 'sha256', $parts[0], wp_salt( 'nonce' ) ), 0, 16 ), $parts[1] ) ) {
			return __( 'The form could not be checked. Please reload the page and try again.', 'smokyforms' );
		}
		if ( $min > 0 && time() - (int) $parts[0] < $min ) {
			return __( 'That was very fast. Please wait a moment and send the form again.', 'smokyforms' );
		}

		// At most 10 submissions per minute per visitor and form.
		$ip  = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$key = 'smokyforms_rl_' . md5( $form['id'] . '|' . $ip . '|' . wp_salt( 'nonce' ) );
		$hit = (int) get_transient( $key );
		if ( $hit >= (int) apply_filters( 'smokyforms_rate_limit', 10, $form ) ) {
			return __( 'Too many submissions. Please wait a minute and try again.', 'smokyforms' );
		}
		set_transient( $key, $hit + 1, MINUTE_IN_SECONDS );

		if ( ! empty( $form['settings']['captcha'] ) ) {
			return Captcha::verify( $post, $ip );
		}
		return '';
	}
}
