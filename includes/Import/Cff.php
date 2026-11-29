<?php
/**
 * Importer for Calculated Fields Form.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the forms from the plugin's own table.
 */
final class Cff extends Source {

	const TABLE = 'cp_calculated_fields_form_settings';

	/**
	 * Field types: source => type.
	 *
	 * @var array
	 */
	const TYPES = array(
		'ftext'         => 'text',
		'fnumber'       => 'number',
		'fcurrency'     => 'number',
		'fslider'       => 'number',
		'femail'        => 'email',
		'fdate'         => 'date',
		'ftextarea'     => 'textarea',
		'fcheck'        => 'checkbox',
		'fradio'        => 'radio',
		'fdropdown'     => 'select',
		'ffile'         => 'file',
		'fPhone'        => 'phone',
		'fhidden'       => 'hidden',
		'fSectionBreak' => 'heading',
		'fPageBreak'    => 'page',
		'fCommentArea'  => 'html',
		'fhtml'         => 'html',
		'fCalculated'   => 'calculation',
	);

	/**
	 * Key.
	 *
	 * @return string
	 */
	public function key() {
		return 'cff';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Calculated Fields Form';
	}

	/**
	 * Forms.
	 *
	 * @return array<int,string>
	 */
	public function forms() {
		global $wpdb;
		if ( ! $this->has_table( self::TABLE ) ) {
			return array();
		}
		$rows = $wpdb->get_results( 'SELECT id, form_name FROM ' . $wpdb->prefix . self::TABLE . ' ORDER BY id', ARRAY_A ); // phpcs:ignore WordPress.DB
		$out  = array();
		foreach ( (array) $rows as $r ) {
			$out[ (int) $r['id'] ] = (string) $r['form_name'];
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
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . self::TABLE . ' WHERE id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $row ) {
			return null;
		}
		$data = json_decode( (string) $row['form_structure'], true );
		if ( ! is_array( $data ) || empty( $data[0] ) || ! is_array( $data[0] ) ) {
			return null;
		}
		$src    = $data[0];
		$meta   = isset( $data[1][0] ) && is_array( $data[1][0] ) ? $data[1][0] : array();
		$ids    = array();
		$dates  = array();
		$labels = array();
		foreach ( $src as $f ) {
			if ( ! empty( $f['name'] ) ) {
				$ids[ $f['name'] ] = $this->clean_id( $f['name'] );
				if ( 'fdate' === ( $f['ftype'] ?? '' ) ) {
					$dates[ $ids[ $f['name'] ] ] = true;
				}
				$labels[ $f['name'] ] = (string) ( $f['title'] ?? '' );
			}
		}
		$resolve = static function ( $name ) use ( $ids ) {
			return isset( $ids[ $name ] ) ? '{' . $ids[ $name ] . '}' : null;
		};
		$is_date = static function ( $id ) use ( $dates ) {
			return isset( $dates[ $id ] );
		};

		$fields  = array();
		$pending = array();
		foreach ( $src as $f ) {
			$type = $f['ftype'] ?? '';
			$name = (string) ( $f['name'] ?? '' );
			$text = '' !== ( $labels[ $name ] ?? '' ) ? $labels[ $name ] : $name;
			if ( ! isset( self::TYPES[ $type ] ) ) {
				/* translators: 1: field label, 2: field type of the other plugin */
				$this->note( sprintf( __( 'Field "%1$s" (%2$s) has no equivalent and was left out.', 'smokyforms' ), $text, $type ) );
				continue;
			}
			$to    = self::TYPES[ $type ];
			$extra = array(
				'required' => ! empty( $f['required'] ),
				'help'     => wp_strip_all_tags( (string) ( $f['userhelp'] ?? '' ) ),
			);
			if ( 'half' === ( $f['size'] ?? '' ) ) {
				$extra['width'] = 'half';
			}
			if ( isset( $f['predefined'] ) && '' !== $f['predefined'] && ! in_array( $to, array( 'calculation', 'heading', 'html' ), true ) ) {
				$extra['default'] = (string) $f['predefined'];
			}
			if ( 'number' === $to ) {
				foreach ( array( 'min', 'max', 'step' ) as $k ) {
					if ( isset( $f[ $k ] ) && '' !== $f[ $k ] ) {
						$extra[ $k ] = $f[ $k ];
					}
				}
			}
			if ( in_array( $to, array( 'checkbox', 'radio', 'select' ), true ) ) {
				$extra['options'] = $this->options( $f, $text );
			}
			if ( 'html' === $to ) {
				$extra['content'] = (string) ( $f['fcontent'] ?? $f['title'] ?? '' );
			}
			if ( 'calculation' === $to ) {
				$extra += array(
					'formula'  => '',
					'decimals' => 2,
					'visible'  => true,
				);
				$pending[ count( $fields ) ] = array( $f, $text );
			}
			if ( ! empty( $f['dependencies'] ) ) {
				/* translators: %s: field label */
				$this->note( sprintf( __( 'The conditional rules of "%s" were not carried over. Add them in the builder.', 'smokyforms' ), $text ) );
			}
			$fields[] = $this->field( $name, $to, 'html' === $to ? '' : $text, $extra );
		}

		foreach ( $pending as $pos => $item ) {
			$fields[ $pos ] = array_merge( $fields[ $pos ], $this->calculation( $item[0], $item[1], $resolve, $is_date, $fields ) );
		}

		$confirm = '';
		if ( ! empty( $row['cu_enable_copy_to_user'] ) && '' !== (string) $row['cu_enable_copy_to_user'] && 'false' !== $row['cu_enable_copy_to_user'] && ! empty( $row['cu_user_email_field'] ) ) {
			$confirm = $ids[ $row['cu_user_email_field'] ] ?? '';
		}
		$to = trim( (string) ( $row['fp_destination_emails'] ?? '' ) );
		$form = array(
			'fields'   => $fields,
			'tables'   => array(),
			'settings' => $this->settings(
				array(
					'to'            => $to,
					'subject'       => (string) ( $row['fp_subject'] ?? '' ),
					'submit'        => (string) ( $row['vs_text_submitbtn'] ?? '' ),
					'redirect'      => (string) ( $row['fp_return_page'] ?? '' ),
					'confirm_field' => $confirm,
					'confirm_subject' => (string) ( $row['cu_subject'] ?? '' ),
				)
			),
		);
		if ( ! empty( $meta['description'] ) ) {
			$form['settings']['description'] = wp_strip_all_tags( (string) $meta['description'] );
		}
		return array(
			'title' => (string) $row['form_name'],
			'form'  => $form,
		);
	}

	/**
	 * Choices of a field with their numeric values.
	 *
	 * @param array  $f    Source field.
	 * @param string $text Label for notes.
	 * @return array
	 */
	private function options( $f, $text ) {
		$out      = array();
		$guessed  = false;
		$choices  = isset( $f['choices'] ) ? (array) $f['choices'] : array();
		$values   = isset( $f['choicesVal'] ) ? (array) $f['choicesVal'] : array();
		$selected = $f['choiceSelected'] ?? array();
		foreach ( $choices as $i => $label ) {
			$label = wp_strip_all_tags( (string) $label );
			$calc  = 0;
			if ( isset( $values[ $i ] ) && is_numeric( $values[ $i ] ) ) {
				$calc = (float) $values[ $i ];
			} elseif ( ( ! isset( $values[ $i ] ) || '' === $values[ $i ] ) && preg_match( '/-?\d+(?:[.,]\d+)?/', str_replace( ',', '', $label ), $m ) && false ) {
				$calc = (float) $m[0];
			} elseif ( isset( $values[ $i ] ) && '' !== $values[ $i ] ) {
				$guessed = true;
			}
			if ( is_array( $selected ) ) {
				$sel = ! empty( $selected[ $i ] );
			} else {
				$sel = '' !== (string) $selected && (string) $selected === (string) $label;
			}
			$out[] = array(
				'label'    => $label,
				'calc'     => $calc,
				'selected' => $sel,
			);
		}
		if ( $guessed ) {
			/* translators: %s: field label */
			$this->note( sprintf( __( 'Some choices of "%s" have values that are not numbers; their calculation value is 0.', 'smokyforms' ), $text ) );
		}
		return $out;
	}

	/**
	 * Calculated field settings.
	 *
	 * @param array    $f       Source field.
	 * @param string   $text    Label for notes.
	 * @param callable $resolve Resolver.
	 * @param callable $is_date Date test.
	 * @param array    $fields  Converted fields; choice values may be numbered.
	 * @return array
	 */
	private function calculation( $f, $text, $resolve, $is_date, &$fields ) {
		$out = array(
			'formula'  => '',
			'decimals' => 2,
			'visible'  => true,
		);
		$eq  = trim( (string) ( $f['eq'] ?? '' ) );
		if ( '' === $eq ) {
			return $out;
		}
		$eq  = $this->text_comparisons( $eq, $fields );
		$why = '';
		$res = Formulas::convert( $eq, $resolve, $why, $is_date );
		if ( null === $res ) {
			/* translators: 1: field label, 2: original formula */
			$this->note( sprintf( __( 'The formula of "%1$s" could not be converted and was left empty. Original: %2$s', 'smokyforms' ), $text, $eq ) );
		} else {
			$out['formula'] = $res;
		}
		if ( isset( $f['dformat'] ) && 'digits' === $f['dformat'] ) {
			$out['decimals'] = 0;
		}
		return $out;
	}

	/**
	 * Turns comparisons with a choice text (fieldname3=='Male') into comparisons with the
	 * choice's calculation value. Choices without values are numbered 1, 2, 3 for this.
	 *
	 * @param string $eq     Equation.
	 * @param array  $fields Converted fields (changed when choices are numbered).
	 * @return string
	 */
	private function text_comparisons( $eq, &$fields ) {
		return preg_replace_callback(
			'/\b(fieldname\d+)\s*(===|!==|==|!=)\s*([\'"])(.*?)\3/',
			function ( $m ) use ( &$fields ) {
				$id = $this->clean_id( $m[1] );
				foreach ( $fields as $i => $f ) {
					if ( $f['id'] !== $id || empty( $f['options'] ) ) {
						continue;
					}
					$all_zero = 0 === count( array_filter( wp_list_pluck( $f['options'], 'calc' ) ) );
					if ( $all_zero ) {
						foreach ( $fields[ $i ]['options'] as $k => $o ) {
							$fields[ $i ]['options'][ $k ]['calc'] = $k + 1;
						}
					}
					foreach ( $fields[ $i ]['options'] as $o ) {
						if ( $o['label'] === $m[4] ) {
							return $m[1] . ' ' . $m[2] . ' ' . $o['calc'];
						}
					}
				}
				return $m[0];
			},
			$eq
		);
	}
}
