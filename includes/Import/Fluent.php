<?php
/**
 * Importer for Fluent Forms.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the forms from the fluentform_forms and fluentform_form_meta tables.
 */
final class Fluent extends Source {

	/**
	 * Elements: source => type.
	 *
	 * @var array
	 */
	const TYPES = array(
		'input_text'       => 'text',
		'input_name'       => 'text',
		'input_email'      => 'email',
		'input_url'        => 'url',
		'input_number'     => 'number',
		'input_hidden'     => 'hidden',
		'textarea'         => 'textarea',
		'select'           => 'select',
		'input_radio'      => 'radio',
		'input_checkbox'   => 'checkbox',
		'select_country'   => 'select',
		'input_date'       => 'date',
		'input_file'       => 'file',
		'section_break'    => 'heading',
		'custom_html'      => 'html',
		'form_step'        => 'page',
		'ratings'          => 'rating',
		'terms_and_condition' => 'consent',
		'gdpr_agreement'   => 'consent',
		'address'          => 'address',
		'phone'            => 'phone',
	);

	/**
	 * Fields (flattened) of the form being converted, for names.
	 *
	 * @var array
	 */
	private $names = array();

	/**
	 * Key.
	 *
	 * @return string
	 */
	public function key() {
		return 'fluent';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Fluent Forms';
	}

	/**
	 * Forms.
	 *
	 * @return array<int,string>
	 */
	public function forms() {
		global $wpdb;
		if ( ! $this->has_table( 'fluentform_forms' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT id, title FROM ' . $wpdb->prefix . 'fluentform_forms ORDER BY id', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$out[ (int) $r['id'] ] = (string) $r['title'];
		}
		return $out;
	}

	/**
	 * One meta value of a form, decoded.
	 *
	 * @param int    $id  Form id.
	 * @param string $key Meta key.
	 * @return array
	 */
	private function meta( $id, $key ) {
		global $wpdb;
		$raw = $wpdb->get_var( $wpdb->prepare( 'SELECT value FROM ' . $wpdb->prefix . 'fluentform_form_meta WHERE form_id = %d AND meta_key = %s ORDER BY id LIMIT 1', $id, $key ) ); // phpcs:ignore WordPress.DB
		$val = json_decode( (string) $raw, true );
		return is_array( $val ) ? $val : array();
	}

	/**
	 * Flattens containers (columns) into one list.
	 *
	 * @param array $list Fields.
	 * @return array
	 */
	private function flatten( $list ) {
		$out = array();
		foreach ( $list as $f ) {
			if ( ! is_array( $f ) ) {
				continue;
			}
			if ( isset( $f['columns'] ) && is_array( $f['columns'] ) ) {
				foreach ( $f['columns'] as $col ) {
					$out = array_merge( $out, $this->flatten( (array) ( $col['fields'] ?? array() ) ) );
				}
				continue;
			}
			$out[] = $f;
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
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . 'fluentform_forms WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $row ) {
			return null;
		}
		$data = json_decode( (string) $row['form_fields'], true );
		if ( ! is_array( $data ) || empty( $data['fields'] ) ) {
			return null;
		}
		$src = $this->flatten( $data['fields'] );
		$this->names = array();
		foreach ( $src as $f ) {
			$n = (string) ( $f['attributes']['name'] ?? '' );
			if ( '' !== $n ) {
				$this->names[ $n ] = $this->clean_id( $n );
			}
		}
		$fields = array();
		foreach ( $src as $f ) {
			$el    = (string) ( $f['element'] ?? '' );
			$name  = (string) ( $f['attributes']['name'] ?? $f['uniqElKey'] ?? $el );
			$label = (string) ( $f['settings']['label'] ?? '' );
			$text  = '' !== $label ? wp_strip_all_tags( $label ) : $name;
			if ( ! isset( self::TYPES[ $el ] ) ) {
				/* translators: 1: field label, 2: field type of the other plugin */
				$this->note( sprintf( __( 'Field "%1$s" (%2$s) has no equivalent and was left out.', 'smokyforms' ), $text, $el ) );
				continue;
			}
			$to    = self::TYPES[ $el ];
			$set   = (array) ( $f['settings'] ?? array() );
			$extra = array(
				'required'    => ! empty( $set['validation_rules']['required']['value'] ),
				'help'        => wp_strip_all_tags( (string) ( $set['help_message'] ?? '' ) ),
				'placeholder' => (string) ( $f['attributes']['placeholder'] ?? '' ),
			);
			if ( isset( $f['attributes']['value'] ) && is_scalar( $f['attributes']['value'] ) && '' !== $f['attributes']['value'] && ! in_array( $to, array( 'radio', 'select', 'checkbox', 'html', 'heading' ), true ) ) {
				$extra['default'] = (string) $f['attributes']['value'];
			}
			if ( in_array( $to, array( 'select', 'radio', 'checkbox' ), true ) && 'select_country' !== $el ) {
				$extra['options'] = array();
				$def              = $f['attributes']['value'] ?? '';
				foreach ( (array) ( $set['advanced_options'] ?? array() ) as $o ) {
					$calc = $o['calc_value'] ?? '';
					$extra['options'][] = array(
						'label'    => (string) ( $o['label'] ?? '' ),
						'calc'     => is_numeric( $calc ) ? (float) $calc : 0,
						'selected' => is_array( $def ) ? in_array( $o['value'] ?? null, $def, true ) : ( '' !== (string) $def && (string) $def === (string) ( $o['value'] ?? '' ) ),
					);
				}
			}
			if ( 'html' === $to ) {
				$extra['content'] = (string) ( $set['html_codes'] ?? '' );
			}
			if ( 'heading' === $to ) {
				$text = wp_strip_all_tags( (string) ( $set['label'] ?? '' ) );
			}
			if ( 'consent' === $to ) {
				$extra['text'] = (string) ( $set['tc_agree_text'] ?? $set['gdpr_agreement_text'] ?? $text );
			}
			if ( 'number' === $to ) {
				foreach ( array( 'min', 'max' ) as $k ) {
					if ( isset( $f['attributes'][ $k ] ) && '' !== $f['attributes'][ $k ] ) {
						$extra[ $k ] = $f['attributes'][ $k ];
					}
				}
			}
			if ( 'rating' === $to && ! empty( $f['options'] ) ) {
				$extra['max'] = count( (array) $f['options'] );
			}
			$logic = $this->logic( (array) ( $set['conditional_logics'] ?? array() ), $text );
			if ( $logic ) {
				$extra['logic'] = $logic;
			}
			if ( 'address' === $to ) {
				$extra['line2'] = true;
			}
			$fields[] = $this->field( $name, $to, in_array( $to, array( 'html', 'page' ), true ) ? '' : $text, $extra );
		}

		$notify  = $this->meta( $id, 'notifications' );
		$confirm = $this->meta( $id, 'formSettings' );
		$conf    = (array) ( $confirm['confirmation'] ?? array() );
		$map     = function ( $text ) {
			return preg_replace_callback(
				'/\{inputs\.([A-Za-z0-9_\-]+)(?:\.[^}]*)?\}/',
				function ( $m ) {
					return isset( $this->names[ $m[1] ] ) ? '{field:' . $this->names[ $m[1] ] . '}' : '';
				},
				str_replace( array( '{all_data}', '{wp.admin_email}', '{wp.site_title}', '{wp.site_url}' ), array( '{all_fields}', '{admin_email}', '{site_name}', '{site_url}' ), (string) $text )
			);
		};
		$first = isset( $notify[0] ) ? (array) $notify[0] : $notify;
		$in    = array(
			'subject' => $map( $first['subject'] ?? '' ),
			'message' => $map( $first['message'] ?? '' ),
			'to'      => $map( $first['sendTo']['email'] ?? '' ),
			'submit'  => (string) ( $data['submitButton']['settings']['button_ui']['text'] ?? '' ),
		);
		if ( 'redirectToUrl' === ( $conf['redirectTo'] ?? '' ) && ! empty( $conf['customUrl'] ) ) {
			$in['redirect'] = (string) $conf['customUrl'];
		} elseif ( ! empty( $conf['messageToShow'] ) ) {
			$in['success'] = wp_strip_all_tags( $map( $conf['messageToShow'] ) );
		}
		return array(
			'title' => (string) $row['title'],
			'form'  => array(
				'fields'   => $fields,
				'tables'   => array(),
				'settings' => $this->settings( $in ),
			),
		);
	}

	/**
	 * Conditional logic of a field.
	 *
	 * @param array  $cl   conditional_logics.
	 * @param string $text Label for notes.
	 * @return array|null
	 */
	private function logic( $cl, $text ) {
		if ( empty( $cl['status'] ) || empty( $cl['conditions'] ) ) {
			return null;
		}
		$ops   = array(
			'='        => 'is',
			'!='       => 'is_not',
			'>'        => 'gt',
			'<'        => 'lt',
			'contains' => 'contains',
		);
		$rules = array();
		$lossy = false;
		foreach ( (array) $cl['conditions'] as $c ) {
			$field = (string) ( $c['field'] ?? '' );
			$op    = $ops[ $c['operator'] ?? '' ] ?? null;
			if ( null === $op || ! isset( $this->names[ $field ] ) ) {
				$lossy = true;
				continue;
			}
			$rules[] = array(
				'field' => $this->names[ $field ],
				'op'    => $op,
				'value' => (string) ( $c['value'] ?? '' ),
			);
		}
		if ( $lossy ) {
			/* translators: %s: field label */
			$this->note( sprintf( __( 'Some conditional rules of "%s" could not be carried over. Check them in the builder.', 'smokyforms' ), $text ) );
		}
		if ( ! $rules ) {
			return null;
		}
		return array(
			'enabled' => true,
			'action'  => 'show',
			'match'   => 'all' === ( $cl['type'] ?? 'any' ) ? 'all' : 'any',
			'rules'   => $rules,
		);
	}
}
