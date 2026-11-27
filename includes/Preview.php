<?php
/**
 * Private preview of a form on a page of the site, with the theme around it.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Opens a form on its own page for the people who manage forms. Nothing is published and search engines are told to stay away.
 */
class Preview {

	/**
	 * Registers hooks.
	 */
	public static function hooks() {
		add_action( 'template_redirect', array( __CLASS__, 'show' ), 0 );
	}

	/**
	 * Address of the preview of a form.
	 *
	 * @param int $form_id Form id.
	 * @return string
	 */
	public static function url( $form_id ) {
		return add_query_arg( 'smokyforms_preview', (int) $form_id, home_url( '/' ) );
	}

	/**
	 * Shows the preview page.
	 */
	public static function show() {
		if ( ! isset( $_GET['smokyforms_preview'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			return;
		}
		$id = absint( wp_unslash( $_GET['smokyforms_preview'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! is_user_logged_in() ) {
			auth_redirect();
		}
		if ( ! current_user_can( Admin\Menu::cap() ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to access this page.' ), '', array( 'response' => 403 ) ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
		}
		$form = Forms::get( $id );
		if ( ! $form ) {
			wp_die( esc_html__( 'Not found' ), '', array( 'response' => 404 ) ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain
		}
		status_header( 200 );
		nocache_headers();
		add_filter( 'wp_robots', 'wp_robots_no_robots' );
		add_filter(
			'pre_get_document_title',
			function () use ( $form ) {
				return $form['title'];
			}
		);
		get_header();
		echo '<div id="primary" class="content-area"><main id="main" class="site-main"><div class="inside-article" style="max-width:800px;margin:2em auto;padding:0 20px">';
		echo do_shortcode( '[smokyforms id="' . (int) $id . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div></main></div>';
		get_footer();
		exit;
	}
}
