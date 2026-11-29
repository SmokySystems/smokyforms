<?php
/**
 * Screen "Import from other plugins".
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Admin;

use SmokySystems\SmokyForms\Importer;

defined( 'ABSPATH' ) || exit;

/**
 * Lists the forms found from other form plugins and imports the ones the user ticks.
 */
final class ImportPage {

	const SLUG = 'smokyforms-import';

	/**
	 * Registers hooks.
	 */
	public static function hooks() {
		add_action( 'admin_post_smokyforms_import_plugin', array( __CLASS__, 'run' ) );
		add_action( 'admin_post_smokyforms_import_file', array( __CLASS__, 'run_file' ) );
	}

	/**
	 * Key of the report transient of this user.
	 *
	 * @return string
	 */
	private static function report_key() {
		return 'smokyforms_import_' . get_current_user_id();
	}

	/**
	 * Back to the page.
	 *
	 * @param string $state Optional state.
	 */
	private static function back( $state = '' ) {
		$url = admin_url( Menu::PARENT . '&page=' . self::SLUG );
		if ( '' !== $state ) {
			$url = add_query_arg( 'state', $state, $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Imports the ticked forms of one plugin.
	 */
	public static function run() {
		check_admin_referer( 'smokyforms_import_plugin' );
		if ( ! current_user_can( Menu::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'smokyforms' ) );
		}
		$key     = isset( $_POST['source'] ) ? sanitize_key( wp_unslash( $_POST['source'] ) ) : '';
		$sources = Importer::sources();
		$ids     = isset( $_POST['forms'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['forms'] ) ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		if ( ! isset( $sources[ $key ] ) || ! $ids ) {
			self::back( 'none' );
		}
		set_transient( self::report_key(), Importer::import( $sources[ $key ], $ids ), HOUR_IN_SECONDS );
		self::back( 'done' );
	}

	/**
	 * Imports an export file.
	 */
	public static function run_file() {
		check_admin_referer( 'smokyforms_import_file' );
		if ( ! current_user_can( Menu::cap() ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'smokyforms' ) );
		}
		if ( empty( $_FILES['smokyforms_source_file']['tmp_name'] ) || ! is_uploaded_file( $_FILES['smokyforms_source_file']['tmp_name'] ) ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
			self::back( 'nofile' );
		}
		$tmp = $_FILES['smokyforms_source_file']['tmp_name']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
		if ( filesize( $tmp ) > 2 * MB_IN_BYTES ) {
			self::back( 'large' );
		}
		$report = Importer::import_file( (string) file_get_contents( $tmp ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		if ( null === $report ) {
			self::back( 'invalid' );
		}
		set_transient( self::report_key(), $report, HOUR_IN_SECONDS );
		self::back( 'done' );
	}

	/**
	 * The page.
	 */
	public static function page() {
		if ( ! current_user_can( Menu::cap() ) ) {
			return;
		}
		$state  = isset( $_GET['state'] ) ? sanitize_key( wp_unslash( $_GET['state'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$errors = array(
			'none'    => __( 'Tick at least one form to import.', 'smokyforms' ),
			'nofile'  => __( 'Choose a file to import.', 'smokyforms' ),
			'large'   => __( 'The file is too large. An export file is smaller than 2 MB.', 'smokyforms' ),
			'invalid' => __( 'No form could be read from this file.', 'smokyforms' ),
		);
		echo '<div class="wrap"><h1>' . esc_html__( 'Import from other plugins', 'smokyforms' ) . '</h1>';
		echo '<p>' . esc_html__( 'Move your forms from another form plugin, calculations included, without paying for its export. The forms are copied as new forms; nothing is changed or deleted in the other plugin.', 'smokyforms' ) . '</p>';
		if ( isset( $errors[ $state ] ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $errors[ $state ] ) . '</p></div>';
		}
		if ( 'done' === $state ) {
			self::report();
		}
		$found = false;
		foreach ( Importer::sources() as $source ) {
			$forms = $source->forms();
			if ( ! $forms ) {
				continue;
			}
			$found = true;
			echo '<h2>' . esc_html( $source->label() ) . '</h2>';
			echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
			echo '<input type="hidden" name="action" value="smokyforms_import_plugin"><input type="hidden" name="source" value="' . esc_attr( $source->key() ) . '">';
			wp_nonce_field( 'smokyforms_import_plugin' );
			echo '<table class="widefat striped" style="max-width:640px"><tbody>';
			foreach ( $forms as $id => $title ) {
				echo '<tr><td style="width:30px"><input type="checkbox" name="forms[]" value="' . (int) $id . '" checked></td><td>' . esc_html( '' !== $title ? $title : '#' . $id ) . '</td></tr>';
			}
			echo '</tbody></table><p><button type="submit" class="button button-primary">' . esc_html__( 'Import the ticked forms', 'smokyforms' ) . '</button></p></form>';
		}
		if ( ! $found ) {
			echo '<p><strong>' . esc_html__( 'No forms of Calculated Fields Form, Contact Form 7, WPForms, Gravity Forms, Fluent Forms or Ninja Forms were found on this site.', 'smokyforms' ) . '</strong> ';
			echo esc_html__( 'Install SmokyForms on the site that has the forms, or import an export file below.', 'smokyforms' ) . '</p>';
		}
		?>
		<h2><?php esc_html_e( 'Import an export file', 'smokyforms' ); ?></h2>
		<form method="post" enctype="multipart/form-data" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
			<input type="hidden" name="action" value="smokyforms_import_file">
			<?php wp_nonce_field( 'smokyforms_import_file' ); ?>
			<p><?php esc_html_e( 'Choose the .json file made with the export of WPForms or Gravity Forms.', 'smokyforms' ); ?></p>
			<input type="file" name="smokyforms_source_file" accept=".json,application/json">
			<button type="submit" class="button"><?php esc_html_e( 'Import', 'smokyforms' ); ?></button>
		</form>
		</div>
		<?php
	}

	/**
	 * Result of the last import.
	 */
	private static function report() {
		$report = get_transient( self::report_key() );
		delete_transient( self::report_key() );
		if ( ! is_array( $report ) ) {
			return;
		}
		echo '<div class="notice notice-success"><p><strong>' . esc_html__( 'Import finished.', 'smokyforms' ) . '</strong></p>';
		foreach ( $report as $r ) {
			echo '<p>';
			if ( $r['id'] ) {
				echo '<a href="' . esc_url( Menu::builder_url( $r['id'] ) ) . '">' . esc_html( $r['title'] ) . '</a>';
			} else {
				echo esc_html( $r['title'] );
			}
			echo '</p>';
			if ( $r['notes'] ) {
				echo '<ul style="list-style:disc;margin-left:20px">';
				foreach ( $r['notes'] as $n ) {
					echo '<li>' . esc_html( $n ) . '</li>';
				}
				echo '</ul>';
			}
		}
		echo '</div>';
	}
}
