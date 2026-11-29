<?php
/**
 * Importer for Gravity Forms.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the forms from the gf_form and gf_form_meta tables.
 */
final class Gravity extends Source {

	/**
	 * Types: source => type.
	 *
	 * @var array
	 */
	const TYPES = array(
		'text'       => 'text',
		'name'       => 'text',
		'textarea'   => 'textarea',
		'select'     => 'select',
		'multiselect' => 'checkbox',
		'number'     => 'number',
		'checkbox'   => 'checkbox',
		'radio'      => 'radio',
		'hidden'     => 'hidden',
		'html'       => 'html',
		'section'    => 'heading',
		'page'       => 'page',
		'phone'      => 'phone',
		'email'      => 'email',
		'fileupload' => 'file',
		'date'       => 'date',
		'website'    => 'url',
		'address'    => 'address',
		'consent'    => 'consent',
		'product'    => 'radio',
		'option'     => 'checkbox',
	);

	/**
	 * Key.
	 *
	 * @return string
	 */
	public function key() {
		return 'gravity';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Gravity Forms';
	}

	/**
	 * Forms.
	 *
	 * @return array<int,string>
	 */
	public function forms() {
		global $wpdb;
		if ( ! $this->has_table( 'gf_form' ) ) {
			return array();
		}
		$out = array();
		foreach ( (array) $wpdb->get_results( 'SELECT id, title FROM ' . $wpdb->prefix . 'gf_form WHERE is_trash = 0 ORDER BY id', ARRAY_A ) as $r ) { // phpcs:ignore WordPress.DB
			$out[ (int) $r['id'] ] = (string) $r['title'];
		}
		return $out;
	}

	/**
	 * Decodes a JSON or serialized column.
	 *
	 * @param mixed $raw Raw value.
	 * @return array
	 */
	private function decode( $raw ) {
		$raw = (string) $raw;
		$j   = json_decode( $raw, true );
		if ( is_array( $j ) ) {
			return $j;
		}
		$s = is_serialized( $raw ) ? @unserialize( $raw, array( 'allowed_classes' => false ) ) : null; // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions
		return is_array( $s ) ? $s : array();
	}

	/**
	 * Converts a form.
	 *
	 * @param int $id Id.
	 * @return array|null
	 */
	protected function build( $id ) {
		global $wpdb;
		$title = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT title FROM ' . $wpdb->prefix . 'gf_form WHERE id = %d', $id ) ); // phpcs:ignore WordPress.DB
		$meta  = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . $wpdb->prefix . 'gf_form_meta WHERE form_id = %d', $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
		if ( ! $meta ) {
			return null;
		}
		$display = $this->decode( $meta['display_meta'] ?? '' );
		if ( empty( $display['fields'] ) ) {
			return null;
		}
		$display['notifications'] = $this->decode( $meta['notifications'] ?? '' );
		$display['confirmations'] = $this->decode( $meta['confirmations'] ?? '' );
		return $this->from_data( $display, $title );
	}

	/**
	 * Replaces merge tags such as {Label:3} by {f3}.
	 *
	 * @param string $text Text.
	 * @param array  $ids  Known ids.
	 * @return string
	 */
	private function tags( $text, $ids ) {
		return preg_replace_callback(
			'/\{[^{}:]*:(\d+)(?:\.\d+)?(?::[^{}]*)?\}/',
			static function ( $m ) use ( $ids ) {
				return isset( $ids[ $m[1] ] ) ? '{field:' . $ids[ $m[1] ] . '}' : '';
			},
			(string) $text
		);
	}

	/**
	 * Converts decoded form data.
	 *
	 * @param array  $data  display_meta plus notifications and confirmations.
	 * @param string $title Title.
	 * @return array
	 */
	public function from_data( $data, $title ) {
		$this->notes = array();
		$src         = array_values( $data['fields'] );
		$ids         = array();
		$dates       = array();
		foreach ( $src as $f ) {
			$ids[ (string) $f['id'] ] = 'f' . (int) $f['id'];
			if ( 'date' === ( $f['type'] ?? '' ) ) {
				$dates[ 'f' . (int) $f['id'] ] = true;
			}
		}
		$resolve = static function ( $name ) use ( $ids ) {
			return preg_match( '/^F(\d+)$/', $name, $m ) && isset( $ids[ $m[1] ] ) ? '{' . $ids[ $m[1] ] . '}' : null;
		};
		$is_date = static function ( $id ) use ( $dates ) {
			return isset( $dates[ $id ] );
		};

		$fields = array();
		foreach ( $src as $f ) {
			$type  = (string) ( $f['type'] ?? '' );
			$label = (string) ( $f['label'] ?? '' );
			$name  = '' !== $label ? $label : $type . ' ' . $f['id'];
			if ( ! isset( self::TYPES[ $type ] ) ) {
				/* translators: 1: field label, 2: field type of the other plugin */
				$this->note( sprintf( __( 'Field "%1$s" (%2$s) has no equivalent and was left out.', 'smokyforms' ), $name, $type ) );
				continue;
			}
			$to    = self::TYPES[ $type ];
			$extra = array(
				'required'    => ! empty( $f['isRequired'] ),
				'help'        => wp_strip_all_tags( (string) ( $f['description'] ?? '' ) ),
				'placeholder' => (string) ( $f['placeholder'] ?? '' ),
			);
			if ( in_array( $f['size'] ?? '', array( 'small' ), true ) || in_array( $f['layoutGridColumnSpan'] ?? 0, array( 6 ), true ) ) {
				$extra['width'] = 'half';
			}
			if ( ! empty( $f['defaultValue'] ) && is_scalar( $f['defaultValue'] ) ) {
				$extra['default'] = (string) $f['defaultValue'];
			}
			if ( in_array( $to, array( 'radio', 'select', 'checkbox' ), true ) ) {
				$use_values        = ! empty( $f['enableChoiceValue'] ) || in_array( $type, array( 'product', 'option' ), true );
				$extra['options'] = array();
				foreach ( (array) ( $f['choices'] ?? array() ) as $c ) {
					$num = isset( $c['price'] ) && '' !== $c['price'] ? preg_replace( '/[^0-9.\-]/', '', (string) $c['price'] ) : ( $use_values && isset( $c['value'] ) ? (string) $c['value'] : '' );
					$extra['options'][] = array(
						'label'    => (string) ( $c['text'] ?? '' ),
						'calc'     => is_numeric( $num ) ? (float) $num : 0,
						'selected' => ! empty( $c['isSelected'] ),
					);
				}
				if ( 'product' === $type && ( 'singleproduct' === ( $f['inputType'] ?? '' ) || empty( $f['choices'] ) ) ) {
					$to = 'number';
					unset( $extra['options'] );
					$extra['default'] = isset( $f['basePrice'] ) ? preg_replace( '/[^0-9.\-]/', '', (string) $f['basePrice'] ) : '';
					/* translators: %s: field label */
					$this->note( sprintf( __( 'The product "%s" became a number field. Payments are not carried over.', 'smokyforms' ), $name ) );
				} elseif ( in_array( $f['inputType'] ?? '', array( 'select', 'checkbox', 'radio' ), true ) ) {
					$to = array(
						'select'   => 'select',
						'checkbox' => 'checkbox',
						'radio'    => 'radio',
					)[ $f['inputType'] ];
				}
			}
			if ( 'html' === $to ) {
				$extra['content'] = (string) ( $f['content'] ?? '' );
			}
			if ( 'consent' === $to ) {
				$extra['text'] = (string) ( $f['checkboxLabel'] ?? $label );
			}
			if ( 'number' === $to ) {
				foreach ( array( 'min' => 'rangeMin', 'max' => 'rangeMax' ) as $k => $g ) {
					if ( isset( $f[ $g ] ) && '' !== $f[ $g ] ) {
						$extra[ $k ] = $f[ $g ];
					}
				}
			}
			if ( 'file' === $to && ! empty( $f['allowedExtensions'] ) ) {
				$extra['extensions'] = str_replace( ',', ' ', (string) $f['allowedExtensions'] );
			}
			if ( 'page' === $to ) {
				$extra['next_label'] = (string) ( $f['nextButton']['text'] ?? '' );
				$extra['prev_label'] = (string) ( $f['previousButton']['text'] ?? '' );
			}
			$logic = $this->logic( $f['conditionalLogic'] ?? null, $ids, $name );
			if ( $logic ) {
				$extra['logic'] = $logic;
			}
			if ( 'number' === $to && ! empty( $f['enableCalculation'] ) && ! empty( $f['calculationFormula'] ) ) {
				$to    = 'calculation';
				$extra = array(
					'help' => $extra['help'],
				) + $this->calculation( $f, $name, $ids, $resolve, $is_date );
				if ( $logic ) {
					$extra['logic'] = $logic;
				}
			}
			$fields[] = $this->field( $ids[ (string) $f['id'] ], $to, in_array( $to, array( 'html', 'page' ), true ) ? '' : $name, $extra );
		}

		$notify = array();
		foreach ( (array) ( $data['notifications'] ?? array() ) as $n ) {
			if ( 'form_submission' === ( $n['event'] ?? 'form_submission' ) && ( ! isset( $n['isActive'] ) || ! empty( $n['isActive'] ) ) ) {
				$notify = (array) $n;
				break;
			}
		}
		$in = array(
			'subject' => $this->tags( $notify['subject'] ?? '', $ids ),
			'message' => $this->tags( $notify['message'] ?? '', $ids ),
			'submit'  => (string) ( $data['button']['text'] ?? '' ),
		);
		$to = (string) ( $notify['to'] ?? '' );
		if ( 'field' === ( $notify['toType'] ?? '' ) ) {
			$to = '';
		} elseif ( false !== strpos( $to, '{admin_email}' ) ) {
			$to = '{admin_email}';
		}
		$in['to'] = $to;
		foreach ( (array) ( $data['confirmations'] ?? array() ) as $c ) {
			if ( 'redirect' === ( $c['type'] ?? '' ) ) {
				$in['redirect'] = (string) ( $c['url'] ?? '' );
			} elseif ( ! empty( $c['message'] ) ) {
				$in['success'] = wp_strip_all_tags( $this->tags( $c['message'], $ids ) );
			}
			break;
		}
		if ( count( (array) ( $data['notifications'] ?? array() ) ) > 1 ) {
			$this->note( __( 'Only the first notification was carried over.', 'smokyforms' ) );
		}
		$form = array(
			'fields'   => $fields,
			'tables'   => array(),
			'settings' => $this->settings( $in ),
		);
		if ( ! empty( $data['description'] ) ) {
			$form['settings']['description'] = wp_strip_all_tags( (string) $data['description'] );
		}
		return array(
			'title' => '' !== $title ? $title : (string) ( $data['title'] ?? '' ),
			'form'  => $form,
			'notes' => array_values( array_unique( $this->notes ) ),
		);
	}

	/**
	 * Calculation field.
	 *
	 * @param array    $f       Field.
	 * @param string   $name    Label.
	 * @param array    $ids     Ids.
	 * @param callable $resolve Resolver.
	 * @param callable $is_date Date test.
	 * @return array
	 */
	private function calculation( $f, $name, $ids, $resolve, $is_date ) {
		$formula = (string) $f['calculationFormula'];
		$code    = preg_replace( '/\{[^{}:]*:(\d+)(?:\.\d+)?(?::[^{}]*)?\}/', 'F$1', $formula );
		$why     = '';
		$res     = Formulas::convert( $code, $resolve, $why, $is_date );
		$out     = array(
			'formula'  => '',
			'decimals' => isset( $f['calculationRounding'] ) && is_numeric( $f['calculationRounding'] ) ? (int) $f['calculationRounding'] : 2,
			'visible'  => true,
		);
		if ( null === $res ) {
			/* translators: 1: field label, 2: original formula */
			$this->note( sprintf( __( 'The formula of "%1$s" could not be converted and was left empty. Original: %2$s', 'smokyforms' ), $name, $formula ) );
		} else {
			$out['formula'] = $res;
		}
		return $out;
	}

	/**
	 * Conditional logic.
	 *
	 * @param array|null $cl   conditionalLogic.
	 * @param array      $ids  Ids.
	 * @param string     $name Label.
	 * @return array|null
	 */
	private function logic( $cl, $ids, $name ) {
		if ( ! is_array( $cl ) || empty( $cl['rules'] ) ) {
			return null;
		}
		$ops   = array(
			'is'       => 'is',
			'isnot'    => 'is_not',
			'>'        => 'gt',
			'<'        => 'lt',
			'contains' => 'contains',
		);
		$rules = array();
		$lossy = false;
		foreach ( $cl['rules'] as $r ) {
			$fid = (string) ( $r['fieldId'] ?? '' );
			$op  = $ops[ $r['operator'] ?? '' ] ?? null;
			if ( null === $op || ! isset( $ids[ $fid ] ) ) {
				$lossy = true;
				continue;
			}
			$rules[] = array(
				'field' => $ids[ $fid ],
				'op'    => $op,
				'value' => (string) ( $r['value'] ?? '' ),
			);
		}
		if ( $lossy ) {
			/* translators: %s: field label */
			$this->note( sprintf( __( 'Some conditional rules of "%s" could not be carried over. Check them in the builder.', 'smokyforms' ), $name ) );
		}
		if ( ! $rules ) {
			return null;
		}
		return array(
			'enabled' => true,
			'action'  => 'hide' === ( $cl['actionType'] ?? 'show' ) ? 'hide' : 'show',
			'match'   => 'any' === ( $cl['logicType'] ?? 'all' ) ? 'any' : 'all',
			'rules'   => $rules,
		);
	}
}
