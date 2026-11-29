<?php
/**
 * Importer for WPForms (Lite and Pro).
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the forms from the wpforms post type.
 */
final class Wpforms extends Source {

	/**
	 * Types: source => type.
	 *
	 * @var array
	 */
	const TYPES = array(
		'name'              => 'text',
		'text'              => 'text',
		'email'             => 'email',
		'textarea'          => 'textarea',
		'select'            => 'select',
		'radio'             => 'radio',
		'checkbox'          => 'checkbox',
		'number'            => 'number',
		'number-slider'     => 'number',
		'phone'             => 'phone',
		'url'               => 'url',
		'hidden'            => 'hidden',
		'html'              => 'html',
		'content'           => 'html',
		'divider'           => 'heading',
		'pagebreak'         => 'page',
		'file-upload'       => 'file',
		'date-time'         => 'date',
		'rating'            => 'rating',
		'address'           => 'address',
		'net_promoter_score' => 'nps',
		'signature'         => 'signature',
		'payment-multiple'  => 'radio',
		'payment-select'    => 'select',
		'payment-checkbox'  => 'checkbox',
	);

	/**
	 * Key.
	 *
	 * @return string
	 */
	public function key() {
		return 'wpforms';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'WPForms';
	}

	/**
	 * Forms.
	 *
	 * @return array<int,string>
	 */
	public function forms() {
		$out = array();
		foreach ( get_posts(
			array(
				'post_type'      => 'wpforms',
				'post_status'    => array( 'publish', 'draft', 'private' ),
				'posts_per_page' => 200,
				'orderby'        => 'ID',
				'order'          => 'ASC',
			)
		) as $p ) {
			$out[ (int) $p->ID ] = $p->post_title;
		}
		return $out;
	}

	/**
	 * Converts one form.
	 *
	 * @param int $id Id.
	 * @return array|null
	 */
	protected function build( $id ) {
		$post = get_post( $id );
		if ( ! $post || 'wpforms' !== $post->post_type ) {
			return null;
		}
		$data = json_decode( $post->post_content, true );
		if ( ! is_array( $data ) || empty( $data['fields'] ) ) {
			return null;
		}
		return $this->from_data( $data, $post->post_title );
	}

	/**
	 * Converts decoded form data (also used for export files).
	 *
	 * @param array  $data  Form data.
	 * @param string $title Title.
	 * @return array
	 */
	public function from_data( $data, $title ) {
		$this->notes = array();
		$src         = array_values( $data['fields'] );
		$ids         = array();
		$choices     = array();
		$dates       = array();
		foreach ( $src as $f ) {
			$ids[ (string) $f['id'] ] = 'f' . (int) $f['id'];
			if ( 'date-time' === ( $f['type'] ?? '' ) ) {
				$dates[ 'f' . (int) $f['id'] ] = true;
			}
			foreach ( (array) ( $f['choices'] ?? array() ) as $cid => $c ) {
				$choices[ (string) $f['id'] ][ (string) $cid ] = (string) ( $c['label'] ?? '' );
			}
		}
		$resolve = static function ( $name ) use ( $ids ) {
			return preg_match( '/^\$?F(\d+)$/', $name, $m ) && isset( $ids[ $m[1] ] ) ? '{' . $ids[ $m[1] ] . '}' : null;
		};
		$is_date = static function ( $id ) use ( $dates ) {
			return isset( $dates[ $id ] );
		};

		$fields = array();
		foreach ( $src as $f ) {
			$type  = (string) ( $f['type'] ?? '' );
			$label = (string) ( $f['label'] ?? '' );
			$name  = '' !== $label ? $label : $type . ' ' . $f['id'];
			if ( 'payment-total' === $type ) {
				/* translators: %s: field label */
				$this->note( sprintf( __( 'The payment total "%s" was left out. Use a calculation field to add up prices.', 'smokyforms' ), $name ) );
				continue;
			}
			if ( 'pagebreak' === $type && ! empty( $f['position'] ) && in_array( $f['position'], array( 'top', 'bottom' ), true ) ) {
				continue;
			}
			if ( ! isset( self::TYPES[ $type ] ) ) {
				if ( 0 === strpos( $type, 'payment-' ) ) {
					/* translators: %s: field label */
					$this->note( sprintf( __( 'The payment field "%s" was left out. SmokyForms Pro takes payments through PayPal.', 'smokyforms' ), $name ) );
				} else {
					/* translators: 1: field label, 2: field type of the other plugin */
					$this->note( sprintf( __( 'Field "%1$s" (%2$s) has no equivalent and was left out.', 'smokyforms' ), $name, $type ) );
				}
				continue;
			}
			$to    = self::TYPES[ $type ];
			$extra = array(
				'required'    => ! empty( $f['required'] ),
				'help'        => wp_strip_all_tags( (string) ( $f['description'] ?? '' ) ),
				'placeholder' => (string) ( $f['placeholder'] ?? '' ),
			);
			if ( isset( $f['size'] ) && 'small' === $f['size'] ) {
				$extra['width'] = 'half';
			}
			if ( isset( $f['default_value'] ) && '' !== $f['default_value'] && is_scalar( $f['default_value'] ) && ! in_array( $to, array( 'html', 'heading' ), true ) ) {
				$extra['default'] = (string) $f['default_value'];
			}
			if ( in_array( $to, array( 'radio', 'select', 'checkbox' ), true ) ) {
				$extra['options'] = array();
				foreach ( (array) ( $f['choices'] ?? array() ) as $c ) {
					$price = ( 0 === strpos( $type, 'payment-' ) && isset( $c['value'] ) ) ? preg_replace( '/[^0-9.\-]/', '', (string) $c['value'] ) : '';
					$extra['options'][] = array(
						'label'    => (string) ( $c['label'] ?? '' ),
						'calc'     => is_numeric( $price ) ? (float) $price : 0,
						'selected' => ! empty( $c['default'] ),
					);
				}
			}
			if ( 'html' === $to ) {
				$extra['content'] = (string) ( $f['code'] ?? $f['content'] ?? '' );
			}
			if ( 'number' === $to ) {
				foreach ( array( 'min', 'max', 'step' ) as $k ) {
					if ( isset( $f[ $k ] ) && '' !== $f[ $k ] ) {
						$extra[ $k ] = $f[ $k ];
					}
				}
			}
			if ( 'rating' === $to && ! empty( $f['scale'] ) ) {
				$extra['max'] = (int) $f['scale'];
			}
			if ( 'file' === $to && ! empty( $f['extensions'] ) ) {
				$extra['extensions'] = str_replace( ',', ' ', (string) $f['extensions'] );
			}
			if ( 'page' === $to ) {
				$extra['next_label'] = (string) ( $f['next'] ?? '' );
				$extra['prev_label'] = (string) ( $f['prev'] ?? '' );
			}
			$logic = $this->logic( $f, $ids, $choices, $name );
			if ( $logic ) {
				$extra['logic'] = $logic;
			}
			$fields[] = $this->field( $ids[ (string) $f['id'] ], $to, in_array( $to, array( 'html', 'page' ), true ) ? '' : $name, $extra );

			if ( ! empty( $f['calculation_is_enabled'] ) && ! empty( $f['calculation_code'] ) ) {
				$fields[ count( $fields ) - 1 ] = $this->field( $ids[ (string) $f['id'] ], 'calculation', $name, $this->calculation( $f, $name, $resolve, $is_date ) + array( 'help' => $extra['help'] ) );
			}
		}

		$set      = (array) ( $data['settings'] ?? array() );
		$notify   = (array) ( $set['notifications'][1] ?? array() );
		$confirm  = (array) ( $set['confirmations'][1] ?? array() );
		$map      = static function ( $text ) use ( $ids ) {
			return preg_replace_callback(
				'/\{field_id="(\d+)"\}/',
				static function ( $m ) use ( $ids ) {
					return isset( $ids[ $m[1] ] ) ? '{field:' . $ids[ $m[1] ] . '}' : '';
				},
				(string) $text
			);
		};
		$in       = array(
			'to'      => $map( $notify['email'] ?? '' ),
			'subject' => $map( $notify['subject'] ?? '' ),
			'message' => $map( $notify['message'] ?? '' ),
			'submit'  => (string) ( $set['submit_text'] ?? '' ),
		);
		if ( ! empty( $notify['replyto'] ) ) {
			$this->note( __( 'The reply-to address of the notification was not carried over.', 'smokyforms' ) );
		}
		if ( 'redirect' === ( $confirm['type'] ?? '' ) ) {
			$in['redirect'] = (string) ( $confirm['redirect'] ?? '' );
		} elseif ( ! empty( $confirm['message'] ) ) {
			$in['success'] = wp_strip_all_tags( $map( $confirm['message'] ) );
		}
		if ( count( (array) ( $set['notifications'] ?? array() ) ) > 1 ) {
			$this->note( __( 'Only the first notification was carried over.', 'smokyforms' ) );
		}
		$form = array(
			'fields'   => $fields,
			'tables'   => array(),
			'settings' => $this->settings( $in ),
		);
		if ( ! empty( $set['form_desc'] ) ) {
			$form['settings']['description'] = wp_strip_all_tags( (string) $set['form_desc'] );
		}
		return array(
			'title' => '' !== $title ? $title : (string) ( $set['form_title'] ?? '' ),
			'form'  => $form,
			'notes' => array_values( array_unique( $this->notes ) ),
		);
	}

	/**
	 * Calculation field settings from WPForms calculation code.
	 *
	 * @param array    $f       Field.
	 * @param string   $name    Label for notes.
	 * @param callable $resolve Resolver.
	 * @param callable $is_date Date test.
	 * @return array
	 */
	private function calculation( $f, $name, $resolve, $is_date ) {
		$code = trim( (string) $f['calculation_code'] );
		$code = rtrim( $code, "; \t\r\n" );
		$why  = '';
		$res  = null;
		if ( false === strpos( $code, ';' ) && ! preg_match( '/\b(if|else|elseif)\b/i', $code ) ) {
			$res = Formulas::convert( $code, $resolve, $why, $is_date );
		}
		$out = array(
			'formula'  => '',
			'decimals' => 2,
			'visible'  => true,
		);
		if ( null === $res ) {
			/* translators: 1: field label, 2: original formula */
			$this->note( sprintf( __( 'The formula of "%1$s" could not be converted and was left empty. Original: %2$s', 'smokyforms' ), $name, preg_replace( '/\s+/', ' ', $code ) ) );
		} else {
			$out['formula'] = $res;
		}
		return $out;
	}

	/**
	 * Conditional logic of a field.
	 *
	 * @param array  $f       Field.
	 * @param array  $ids     Field ids.
	 * @param array  $choices Choice labels by field and choice id.
	 * @param string $name    Label for notes.
	 * @return array|null
	 */
	private function logic( $f, $ids, $choices, $name ) {
		if ( empty( $f['conditional_logic'] ) || empty( $f['conditionals'] ) || ! is_array( $f['conditionals'] ) ) {
			return null;
		}
		$ops    = array(
			'==' => 'is',
			'!=' => 'is_not',
			'e'  => 'empty',
			'!e' => 'not_empty',
			'>'  => 'gt',
			'<'  => 'lt',
			'c'  => 'contains',
		);
		$groups = array_values( $f['conditionals'] );
		$rules  = array();
		$lossy  = false;
		$multi  = count( $groups ) > 1;
		foreach ( $groups as $g ) {
			if ( $multi && count( $g ) > 1 ) {
				$lossy = true;
				continue;
			}
			foreach ( (array) $g as $r ) {
				$op  = $ops[ $r['operator'] ?? '' ] ?? null;
				$fid = (string) ( $r['field'] ?? '' );
				if ( null === $op || ! isset( $ids[ $fid ] ) ) {
					$lossy = true;
					continue;
				}
				$val = (string) ( $r['value'] ?? '' );
				if ( isset( $choices[ $fid ][ $val ] ) ) {
					$val = $choices[ $fid ][ $val ];
				}
				$rules[] = array(
					'field' => $ids[ $fid ],
					'op'    => $op,
					'value' => $val,
				);
			}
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
			'action'  => 'hide' === ( $f['conditional_type'] ?? 'show' ) ? 'hide' : 'show',
			'match'   => $multi ? 'any' : 'all',
			'rules'   => $rules,
		);
	}
}
