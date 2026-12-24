<?php
/**
 * Bundled translations.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Makes sure the plugin speaks the language of the site: the included, complete translation is used
 * instead of a language pack that may lack new texts, and a regional variant without a file of its own
 * (for example Spanish of Panama) uses its main language.
 */
final class Languages {

	/**
	 * Main variant of languages that have several files.
	 */
	const MAIN = array(
		'ary' => 'ar',
		'de'  => 'de_DE',
		'es'  => 'es_ES',
		'fr'  => 'fr_FR',
		'nl'  => 'nl_NL',
		'pt'  => 'pt_PT',
		'zh'  => 'zh_CN',
	);

	/**
	 * Folders with translations: text domain => path with a slash at the end.
	 *
	 * @var array<string,string>
	 */
	private static $dirs = array();

	/**
	 * Registers the translations of the plugin or of an add-on.
	 *
	 * @param string $domain Text domain.
	 * @param string $dir    Folder of the .mo files.
	 */
	public static function add( $domain, $dir ) {
		if ( ! self::$dirs ) {
			add_filter( 'load_textdomain_mofile', array( __CLASS__, 'mofile' ), 10, 2 );
			add_filter( 'load_script_translation_file', array( __CLASS__, 'json' ), 10, 3 );
		}
		self::$dirs[ $domain ] = trailingslashit( $dir );
	}

	/**
	 * The locale whose included file fits a locale best.
	 *
	 * @param string $domain Text domain.
	 * @param string $locale Locale, for example es_PA.
	 * @return string Empty when the language is not included.
	 */
	private static function best( $domain, $locale ) {
		$lang = strtolower( (string) strtok( $locale, '_' ) );
		foreach ( array( $locale, self::MAIN[ $lang ] ?? '', $lang ) as $try ) {
			if ( '' !== $try && is_readable( self::$dirs[ $domain ] . $domain . '-' . $try . '.mo' ) ) {
				return $try;
			}
		}
		$list = glob( self::$dirs[ $domain ] . $domain . '-' . $lang . '_*.mo' );
		return $list ? substr( basename( $list[0], '.mo' ), strlen( $domain ) + 1 ) : '';
	}

	/**
	 * Loads the included translations of a language that WordPress itself cannot switch to, because its
	 * own language files are not on the site. Only texts of the plugin and its add-ons change.
	 *
	 * @param string $locale Locale.
	 * @return bool Whether the language is included (then call unload()).
	 */
	public static function load( $locale ) {
		$loaded = false;
		foreach ( self::$dirs as $domain => $dir ) {
			$best = self::best( $domain, $locale );
			if ( '' !== $best ) {
				self::forget( $domain );
				$loaded = load_textdomain( $domain, $dir . $domain . '-' . $best . '.mo', determine_locale() ) || $loaded;
			}
		}
		return $loaded;
	}

	/**
	 * Goes back to the language of the request after load().
	 */
	public static function unload() {
		foreach ( array_keys( self::$dirs ) as $domain ) {
			self::forget( $domain );
		}
	}

	/**
	 * Drops the loaded texts of a text domain; WordPress loads them again when they are needed.
	 *
	 * @param string $domain Text domain.
	 */
	private static function forget( $domain ) {
		unload_textdomain( $domain, true );
		// Since WordPress 6.5 the files stay loaded for a text domain that may be loaded again.
		if ( class_exists( '\WP_Translation_Controller' ) ) {
			\WP_Translation_Controller::get_instance()->unload_textdomain( $domain );
		}
	}

	/**
	 * Chooses the .mo file. Files that the site owner keeps elsewhere are left alone.
	 *
	 * @param string $file   File WordPress wants to load.
	 * @param string $domain Text domain.
	 * @return string
	 */
	public static function mofile( $file, $domain ) {
		if ( ! isset( self::$dirs[ $domain ] ) || ! preg_match( '/^' . preg_quote( $domain, '/' ) . '-([A-Za-z0-9_]+)\.mo$/', basename( (string) $file ), $m ) ) {
			return $file;
		}
		$dir = wp_normalize_path( trailingslashit( dirname( $file ) ) );
		if ( wp_normalize_path( WP_LANG_DIR . '/plugins/' ) !== $dir && realpath( self::$dirs[ $domain ] ) !== realpath( $dir ) ) {
			return $file;
		}
		$best = self::best( $domain, $m[1] );
		return '' !== $best ? self::$dirs[ $domain ] . $domain . '-' . $best . '.mo' : $file;
	}

	/**
	 * Chooses the translation file of a script in the same way.
	 *
	 * @param string|false $file   File WordPress wants to load.
	 * @param string       $handle Script handle.
	 * @param string       $domain Text domain.
	 * @return string|false
	 */
	public static function json( $file, $handle, $domain ) {
		if ( ! $file || ! isset( self::$dirs[ $domain ] ) || is_readable( $file ) || ! preg_match( '/^' . preg_quote( $domain, '/' ) . '-([A-Za-z0-9_]+)-([0-9a-f]{32})\.json$/', basename( $file ), $m ) ) {
			return $file;
		}
		$best = self::best( $domain, $m[1] );
		return '' !== $best ? self::$dirs[ $domain ] . $domain . '-' . $best . '-' . $m[2] . '.json' : $file;
	}
}
