<?php
/**
 * Importer for Ninja Forms (3.x).
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the forms from the nf3_* tables.
 */
final class Ninja extends Source {

	/**
	 * Field types: source => type.
	 *
	 * @var array
	 */
	const TYPES = array(
		'textbox'      => 'text',
		'firstname'    => 'text',
		'lastname'     => 'text',
		'email'        => 'email',
		'textarea'     => 'textarea',
		'listselect'   => 'select',
		'listradio'    => 'radio',
		'listcheckbox' => 'checkbox',
		'number'       => 'number',
		'phone'        => 'phone',
		'html'         => 'html',
		'hidden'       => 'hidden',
		'date'         => 'date',
		'hr'           => 'heading',
		'terms'        => 'consent',
		'file_upload'  => 'file',
		'starrating'   => 'rating',
		'address'      => 'text',
		'city'         => 'text',
		'zip'          => 'text',
		'liststate'    => 'text',
		'listcountry'  => 'select',
	);

	/**
	 * Key.
	 *
	 * @return string
	 */
	public function key() {
		return 'ninja';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Ninja Forms';
	}

	/**
	 * Forms.
	 *
	 * @return array<int,string>
	 */
	public function forms() {
		global $wpdb;
		if ( ! $this->has_table( 'nf3_forms' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT id, title FROM ' . $wpdb->prefix . 'nf3_forms ORDER BY id', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$out[ (int) $r['id'] ] = (string) $r['title'];
		}
		return $out;
	}

	/**
	 * Meta of one row as key => value.
	 *
	 * @param string $table  Meta table without prefix.
	 * @param int    $parent Parent id.
	 * @return array
	 */
	private function meta( $table, $parent ) {
		global $wpdb;
		$out = array();
		foreach ( (array) $wpdb->get_results( $wpdb->prepare( 'SELECT `key`, `value` FROM ' . $wpdb->prefix . $table . ' WHERE parent_id = %d', $parent ), ARRAY_A ) as $m ) { // phpcs:ignore WordPress.DB
			$out[ $m['key'] ] = maybe_unserialize( $m['value'] );
		}
		return $out;
	}

	/**
	 * Converts a form.
	 *
	 * @param int $id Id.
	 * @return array|null
	 */
	protected function build( $id ) {
		global $wpdb;
		$title = $wpdb->get_var( $wpdb->prepare( 'SELECT title FROM ' . $wpdb->prefix . 'nf3_forms WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		if ( null === $title ) {
			return null;
		}
		$rows   = $wpdb->get_results( $wpdb->prepare( 'SELECT id, type, label, `key` FROM ' . $wpdb->prefix . 'nf3_fields WHERE parent_id = %d ORDER BY id', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$fields = array();
		$first  = array();
		foreach ( (array) $rows as $r ) {
			$type = (string) $r['type'];
			$text = '' !== (string) $r['label'] ? wp_strip_all_tags( (string) $r['label'] ) : (string) $r['key'];
			if ( in_array( $type, array( 'submit', 'spam', 'recaptcha', 'recaptcha_v3', 'hcaptcha', 'confirm', 'save', 'password', 'passwordconfirm' ), true ) ) {
				if ( 'submit' === $type ) {
					$first = $this->meta( 'nf3_field_meta', (int) $r['id'] );
				}
				continue;
			}
			if ( ! isset( self::TYPES[ $type ] ) ) {
				/* translators: 1: field label, 2: field type of the other plugin */
				$this->note( sprintf( __( 'Field "%1$s" (%2$s) has no equivalent and was left out.', 'smokyforms' ), $text, $type ) );
				continue;
			}
			$to   = self::TYPES[ $type ];
			$meta = $this->meta( 'nf3_field_meta', (int) $r['id'] );
			$extra = array(
				'required'    => ! empty( $meta['required'] ),
				'help'        => wp_strip_all_tags( (string) ( $meta['desc_text'] ?? '' ) ),
				'placeholder' => (string) ( $meta['placeholder'] ?? '' ),
			);
			if ( isset( $meta['default'] ) && is_scalar( $meta['default'] ) && '' !== $meta['default'] && ! in_array( $to, array( 'select', 'radio', 'checkbox' ), true ) ) {
				$extra['default'] = (string) $meta['default'];
			}
			if ( in_array( $to, array( 'select', 'radio', 'checkbox' ), true ) && 'listcountry' !== $type ) {
				$extra['options'] = array();
				foreach ( (array) ( $meta['options'] ?? array() ) as $o ) {
					$calc = $o['calc'] ?? '';
					$extra['options'][] = array(
						'label'    => (string) ( $o['label'] ?? '' ),
						'calc'     => is_numeric( $calc ) ? (float) $calc : 0,
						'selected' => ! empty( $o['selected'] ),
					);
				}
			}
			if ( 'html' === $to ) {
				$extra['content'] = (string) ( $meta['default'] ?? '' );
			}
			if ( 'consent' === $to ) {
				$extra['text'] = (string) ( $meta['label'] ?? $text );
			}
			if ( 'number' === $to ) {
				foreach ( array( 'min' => 'num_min', 'max' => 'num_max', 'step' => 'num_step' ) as $k => $g ) {
					if ( isset( $meta[ $g ] ) && '' !== $meta[ $g ] ) {
						$extra[ $k ] = $meta[ $g ];
					}
				}
			}
			if ( 'heading' === $to ) {
				$text = '';
			}
			$fields[] = $this->field( (string) $r['key'], $to, $text, $extra );
		}
		$in = array(
			'submit' => (string) ( $first['label'] ?? '' ),
		);
		$actions = $wpdb->get_results( $wpdb->prepare( 'SELECT id, type FROM ' . $wpdb->prefix . 'nf3_actions WHERE parent_id = %d ORDER BY id', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		$sent    = false;
		foreach ( (array) $actions as $a ) {
			$m = $this->meta( 'nf3_action_meta', (int) $a['id'] );
			if ( 'email' === $a['type'] && ! $sent && ! empty( $m['active'] ) ) {
				$sent       = true;
				$in['to']   = (string) ( $m['to'] ?? '' );
				$in['subject'] = $this->tags( (string) ( $m['email_subject'] ?? '' ), $fields );
				$in['message'] = $this->tags( (string) ( $m['email_message'] ?? '' ), $fields );
			} elseif ( 'successmessage' === $a['type'] && ! empty( $m['message'] ) ) {
				$in['success'] = wp_strip_all_tags( $this->tags( (string) $m['message'], $fields ) );
			} elseif ( 'redirect' === $a['type'] && ! empty( $m['redirect_url'] ) ) {
				$in['redirect'] = (string) $m['redirect_url'];
			}
		}
		$this->note( __( 'Conditional rules and calculations of Ninja Forms were not carried over. Add them in the builder.', 'smokyforms' ) );
		return array(
			'title' => (string) $title,
			'form'  => array(
				'fields'   => $fields,
				'tables'   => array(),
				'settings' => $this->settings( $in ),
			),
		);
	}

	/**
	 * Replaces {field:key} and {all_fields} merge tags.
	 *
	 * @param string $text   Text.
	 * @param array  $fields Converted fields.
	 * @return string
	 */
	private function tags( $text, $fields ) {
		$ids = wp_list_pluck( $fields, 'id' );
		return preg_replace_callback(
			'/\{field:([A-Za-z0-9_\-]+)\}/',
			function ( $m ) use ( $ids ) {
				$id = $this->clean_id( $m[1] );
				return in_array( $id, $ids, true ) ? '{field:' . $id . '}' : '';
			},
			str_replace( '{fields_table}', '{all_fields}', $text )
		);
	}
}
