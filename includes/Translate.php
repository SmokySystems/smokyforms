<?php
/**
 * Translation of form texts with Polylang or WPML.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the texts of every form (labels, help, choices, button, messages) as strings and
 * shows the translated ones. Without Polylang or WPML nothing changes.
 */
final class Translate {

	const CONTEXT = 'SmokyForms';

	/**
	 * Whether switch_to() loaded only the texts of the plugin.
	 *
	 * @var bool
	 */
	private static $own = false;

	/**
	 * Registers hooks.
	 */
	public static function hooks() {
		add_action( 'smokyforms_form_saved', array( __CLASS__, 'register_saved' ), 10, 2 );
		add_action( 'admin_init', array( __CLASS__, 'register_all_on_strings_page' ) );
	}

	/**
	 * Whether a translation plugin is active.
	 *
	 * @return bool
	 */
	public static function active() {
		return function_exists( 'pll_register_string' ) || has_filter( 'wpml_translate_single_string' );
	}

	/**
	 * Current language code (empty when there is none).
	 *
	 * @return string
	 */
	public static function current() {
		if ( function_exists( 'pll_current_language' ) ) {
			return (string) pll_current_language();
		}
		if ( has_filter( 'wpml_current_language' ) ) {
			return (string) apply_filters( 'wpml_current_language', null ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
		}
		return '';
	}

	/**
	 * Switches WordPress to the language of the page the form was sent from. The request that sends a
	 * form has no page of its own, so on a site with several languages it runs in the main language.
	 *
	 * @param string $locale Locale posted with the form, for example pt_BR.
	 * @return bool Whether the language was switched (then call restore()).
	 */
	public static function switch_to( $locale ) {
		if ( ! preg_match( '/^[A-Za-z0-9_]{2,20}$/', $locale ) || determine_locale() === $locale ) {
			return false;
		}
		if ( switch_to_locale( $locale ) ) {
			return true;
		}
		// WordPress itself refuses languages that are not installed on the site; the plugin brings its own files.
		self::$own = Languages::load( $locale );
		return self::$own;
	}

	/**
	 * Goes back to the language of the request after switch_to() returned true.
	 */
	public static function restore() {
		if ( self::$own ) {
			self::$own = false;
			Languages::unload();
			return;
		}
		restore_previous_locale();
	}

	/**
	 * The translatable texts of a form: string name => text.
	 *
	 * @param array $form Form (with id).
	 * @return array<string,string>
	 */
	public static function strings( $form ) {
		$id  = (int) $form['id'];
		$out = array();
		$add = static function ( $name, $text ) use ( &$out, $id ) {
			if ( is_string( $text ) && '' !== trim( $text ) ) {
				$out[ 'form' . $id . '-' . $name ] = $text;
			}
		};
		foreach ( $form['fields'] as $f ) {
			$k = $f['id'];
			foreach ( array( 'label', 'help', 'placeholder', 'text', 'prev_label', 'next_label', 'low_label', 'high_label' ) as $key ) {
				if ( isset( $f[ $key ] ) ) {
					$add( $k . '-' . $key, $f[ $key ] );
				}
			}
			if ( isset( $f['content'] ) ) {
				$add( $k . '-content', $f['content'] );
			}
			foreach ( (array) ( $f['options'] ?? array() ) as $i => $o ) {
				$add( $k . '-option' . $i, $o['label'] );
			}
		}
		$s = $form['settings'];
		$add( 'submit_label', $s['submit_label'] ?? '' );
		$add( 'success_message', $s['success_message'] ?? '' );
		return $out;
	}

	/**
	 * Registers the strings of one form.
	 *
	 * @param array $form Form.
	 */
	public static function register( $form ) {
		foreach ( self::strings( $form ) as $name => $text ) {
			if ( function_exists( 'pll_register_string' ) ) {
				pll_register_string( $name, $text, self::CONTEXT, false !== strpos( $text, "\n" ) || strlen( $text ) > 80 );
			}
			do_action( 'wpml_register_single_string', self::CONTEXT, $name, $text ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
		}
	}

	/**
	 * After a form is saved.
	 *
	 * @param int   $post_id Form id.
	 * @param array $form    Clean form (without id).
	 */
	public static function register_saved( $post_id, $form ) {
		if ( self::active() ) {
			$form['id'] = (int) $post_id;
			self::register( $form );
		}
	}

	/**
	 * Polylang and WPML list the registered strings of the current request: register all forms
	 * when their string screens open.
	 */
	public static function register_all_on_strings_page() {
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! self::active() || ( 'mlang_strings' !== $page && false === strpos( $page, 'string-translation' ) ) ) {
			return;
		}
		foreach ( get_posts(
			array(
				'post_type'      => Forms::POST_TYPE,
				'post_status'    => 'publish',
				'posts_per_page' => 200,
				'fields'         => 'ids',
			)
		) as $id ) {
			$form = Forms::get( $id );
			if ( $form ) {
				self::register( $form );
			}
		}
	}

	/**
	 * One text in a language.
	 *
	 * @param string $text Original.
	 * @param string $name String name.
	 * @param string $lang Language code.
	 * @return string
	 */
	private static function one( $text, $name, $lang ) {
		if ( function_exists( 'pll_translate_string' ) ) {
			return (string) pll_translate_string( $text, $lang );
		}
		return (string) apply_filters( 'wpml_translate_single_string', $text, self::CONTEXT, $name, $lang ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- WPML's own hook.
	}

	/**
	 * A form setting that still holds the English text the plugin starts with, in the current language.
	 * A text written by the owner of the form stays as it is.
	 *
	 * @param string $text Text of the form.
	 * @return string
	 */
	public static function starter( $text ) {
		switch ( str_replace( "\r\n", "\n", trim( (string) $text ) ) ) {
			case 'Submit':
				return __( 'Submit', 'smokyforms' );
			case 'Thank you! Your message has been sent.':
				return __( 'Thank you! Your message has been sent.', 'smokyforms' );
			case 'Thank you for your message':
				return __( 'Thank you for your message', 'smokyforms' );
			case "Hello,\n\nthank you for contacting us. We received your message and will reply soon.\n\n{all_fields}":
				return __( "Hello,\n\nthank you for contacting us. We received your message and will reply soon.\n\n{all_fields}", 'smokyforms' );
		}
		return $text;
	}

	/**
	 * The form with its texts in a language. The labels of choices stay as they are (they are the
	 * stored answers); the translated text is added as `display`.
	 *
	 * @param array  $form Form.
	 * @param string $lang Language code; empty for the current one.
	 * @return array
	 */
	public static function form( $form, $lang = '' ) {
		$form = self::translated( $form, $lang );
		foreach ( array( 'submit_label', 'success_message' ) as $key ) {
			$form['settings'][ $key ] = self::starter( $form['settings'][ $key ] ?? '' );
		}
		return $form;
	}

	/**
	 * The form with the texts translated in Polylang or WPML.
	 *
	 * @param array  $form Form.
	 * @param string $lang Language code; empty for the current one.
	 * @return array
	 */
	private static function translated( $form, $lang ) {
		if ( ! self::active() ) {
			return $form;
		}
		$lang = '' !== $lang ? preg_replace( '/[^A-Za-z0-9_\-]/', '', $lang ) : self::current();
		if ( '' === $lang ) {
			return $form;
		}
		$id = (int) $form['id'];
		foreach ( $form['fields'] as $n => $f ) {
			$k = $f['id'];
			foreach ( array( 'label', 'help', 'placeholder', 'text', 'prev_label', 'next_label', 'low_label', 'high_label', 'content' ) as $key ) {
				if ( isset( $f[ $key ] ) && '' !== $f[ $key ] ) {
					$form['fields'][ $n ][ $key ] = self::one( $f[ $key ], 'form' . $id . '-' . $k . '-' . $key, $lang );
				}
			}
			foreach ( (array) ( $f['options'] ?? array() ) as $i => $o ) {
				$form['fields'][ $n ]['options'][ $i ]['display'] = self::one( $o['label'], 'form' . $id . '-' . $k . '-option' . $i, $lang );
			}
		}
		foreach ( array( 'submit_label', 'success_message' ) as $key ) {
			if ( ! empty( $form['settings'][ $key ] ) ) {
				$form['settings'][ $key ] = self::one( $form['settings'][ $key ], 'form' . $id . '-' . $key, $lang );
			}
		}
		return $form;
	}
}
