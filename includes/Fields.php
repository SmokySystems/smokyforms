<?php
/**
 * Field types: configuration, validation and values.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Registry of the field types.
 */
final class Fields {

	/**
	 * Field types. Pro and add-ons can add types through the `smokyforms_field_types` filter.
	 *
	 * Keys: label, group (basic|choice|special|layout), input (true when the field collects a value),
	 * numeric (true when the value can be used in a calculation).
	 *
	 * @return array<string,array>
	 */
	public static function types() {
		$types = array(
			'text'        => array( 'label' => __( 'Single line text', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => true ),
			'textarea'    => array( 'label' => __( 'Paragraph text', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => false ),
			'email'       => array( 'label' => __( 'Email', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => false ),
			'phone'       => array( 'label' => __( 'Phone', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => false ),
			'url'         => array( 'label' => __( 'Website', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => false ),
			'number'      => array( 'label' => __( 'Number', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => true ),
			'select'      => array( 'label' => __( 'Dropdown', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => true ),
			'radio'       => array( 'label' => __( 'Multiple choice', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => true ),
			'checkbox'    => array( 'label' => __( 'Checkboxes', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => true ),
			'range'       => array( 'label' => __( 'Slider', 'smokyforms' ), 'group' => 'basic', 'input' => true, 'numeric' => true ),
			'rating'      => array( 'label' => __( 'Rating', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => true ),
			'nps'         => array( 'label' => __( 'Net Promoter Score', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => true ),
			'likert'      => array( 'label' => __( 'Likert scale', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => false ),
			'chained'     => array( 'label' => __( 'Linked dropdowns', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => false ),
			'ranking'     => array( 'label' => __( 'Ranking', 'smokyforms' ), 'group' => 'choice', 'input' => true, 'numeric' => false ),
			'date'        => array( 'label' => __( 'Date', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => true ),
			'address'     => array( 'label' => __( 'Address', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => false ),
			'hidden'      => array( 'label' => __( 'Hidden field', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => true ),
			'consent'     => array( 'label' => __( 'Consent checkbox', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => false ),
			'file'        => array( 'label' => __( 'File upload', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => true ),
			'signature'   => array( 'label' => __( 'Signature', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => false ),
			'repeater'    => array( 'label' => __( 'Repeating group', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => true ),
			'calculation' => array( 'label' => __( 'Calculation', 'smokyforms' ), 'group' => 'special', 'input' => true, 'numeric' => true ),
			'heading'     => array( 'label' => __( 'Section heading', 'smokyforms' ), 'group' => 'layout', 'input' => false, 'numeric' => false ),
			'html'        => array( 'label' => __( 'Text block', 'smokyforms' ), 'group' => 'layout', 'input' => false, 'numeric' => false ),
			'review'      => array( 'label' => __( 'Review answers', 'smokyforms' ), 'group' => 'layout', 'input' => false, 'numeric' => false ),
			'page'        => array( 'label' => __( 'Page break', 'smokyforms' ), 'group' => 'layout', 'input' => false, 'numeric' => false ),
		);
		return apply_filters( 'smokyforms_field_types', $types );
	}

	/**
	 * Whether a type collects a value.
	 *
	 * @param string $type Field type.
	 * @return bool
	 */
	public static function is_input( $type ) {
		$types = self::types();
		return ! empty( $types[ $type ]['input'] );
	}

	/**
	 * Whether a type has choices.
	 *
	 * @param string $type Field type.
	 * @return bool
	 */
	public static function has_choices( $type ) {
		return in_array( $type, array( 'select', 'radio', 'checkbox' ), true );
	}

	/**
	 * Field widths in the form grid.
	 */
	const WIDTHS = array( 'full', 'half', 'third', 'two-thirds', 'quarter', 'three-quarters' );

	/**
	 * Types that can be used inside a repeating group.
	 */
	const SUB_TYPES = array( 'text', 'textarea', 'email', 'phone', 'url', 'number', 'select', 'date' );

	/**
	 * File types offered for a new upload field.
	 */
	const DEFAULT_EXTENSIONS = 'jpg, jpeg, png, gif, webp, pdf, doc, docx, xls, xlsx, odt, txt, zip';

	/**
	 * Cleans one field configuration coming from the builder.
	 *
	 * @param array $f   Raw field.
	 * @param bool  $sub Whether the field is inside a repeating group.
	 * @return array|null Clean field, or null when the type is unknown.
	 */
	public static function sanitize_config( $f, $sub = false ) {
		if ( ! is_array( $f ) || empty( $f['type'] ) ) {
			return null;
		}
		$type  = sanitize_key( $f['type'] );
		$types = self::types();
		if ( ! isset( $types[ $type ] ) || ( $sub && ! in_array( $type, self::SUB_TYPES, true ) ) ) {
			return null;
		}
		$id = isset( $f['id'] ) ? preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $f['id'] ) ) : '';
		if ( '' === $id ) {
			$id = 'f' . wp_rand( 1000, 999999 );
		}

		$out = array(
			'id'          => $id,
			'type'        => $type,
			'label'       => isset( $f['label'] ) ? sanitize_text_field( $f['label'] ) : '',
			'required'    => ! empty( $f['required'] ),
			'help'        => isset( $f['help'] ) ? sanitize_text_field( $f['help'] ) : '',
			'placeholder' => isset( $f['placeholder'] ) ? sanitize_text_field( $f['placeholder'] ) : '',
			'default'     => isset( $f['default'] ) ? sanitize_text_field( $f['default'] ) : '',
			'width'       => ( isset( $f['width'] ) && in_array( $f['width'], self::WIDTHS, true ) ) ? $f['width'] : 'full',
		);

		if ( self::has_choices( $type ) ) {
			$out['options'] = array();
			$options        = isset( $f['options'] ) && is_array( $f['options'] ) ? $f['options'] : array();
			foreach ( $options as $o ) {
				if ( ! is_array( $o ) ) {
					continue;
				}
				$label = isset( $o['label'] ) ? sanitize_text_field( $o['label'] ) : '';
				if ( '' === $label ) {
					continue;
				}
				$out['options'][] = array(
					'label'    => $label,
					'calc'     => ( isset( $o['calc'] ) && is_numeric( $o['calc'] ) ) ? (float) $o['calc'] : 0,
					'correct'  => ! empty( $o['correct'] ),
					'selected' => ! empty( $o['selected'] ),
					'image'    => isset( $o['image'] ) ? esc_url_raw( (string) $o['image'] ) : '',
				);
			}
		}

		if ( in_array( $type, array( 'radio', 'checkbox' ), true ) ) {
			$out['images'] = ! empty( $f['images'] );
		}

		if ( in_array( $type, array( 'radio', 'select', 'checkbox' ), true ) ) {
			$out['points'] = ( isset( $f['points'] ) && is_numeric( $f['points'] ) && $f['points'] >= 0 ) ? min( 1000, (float) $f['points'] ) : 1;
		}

		if ( 'number' === $type || 'range' === $type ) {
			foreach ( array( 'min', 'max', 'step' ) as $k ) {
				$out[ $k ] = ( isset( $f[ $k ] ) && is_numeric( $f[ $k ] ) ) ? (float) $f[ $k ] : '';
			}
			if ( 'range' === $type ) {
				$out['min']  = '' === $out['min'] ? 0 : $out['min'];
				$out['max']  = '' === $out['max'] || $out['max'] <= $out['min'] ? $out['min'] + 100 : $out['max'];
				$out['step'] = '' === $out['step'] || $out['step'] <= 0 ? 1 : $out['step'];
			}
		}

		if ( 'calculation' === $type ) {
			$out['formula']  = isset( $f['formula'] ) ? Formula::clean( (string) $f['formula'] ) : '';
			$out['decimals'] = isset( $f['decimals'] ) ? max( 0, min( 6, absint( $f['decimals'] ) ) ) : 2;
			$out['prefix']   = isset( $f['prefix'] ) ? sanitize_text_field( $f['prefix'] ) : '';
			$out['suffix']   = isset( $f['suffix'] ) ? sanitize_text_field( $f['suffix'] ) : '';
			$out['visible']  = ! isset( $f['visible'] ) || ! empty( $f['visible'] );
		}

		if ( 'consent' === $type ) {
			$out['text'] = isset( $f['text'] ) ? wp_kses( (string) $f['text'], array( 'a' => array( 'href' => true, 'target' => true, 'rel' => true ) ) ) : '';
		}

		if ( 'html' === $type ) {
			$out['content'] = isset( $f['content'] ) ? wp_kses_post( (string) $f['content'] ) : '';
		}

		if ( 'rating' === $type ) {
			$out['max'] = isset( $f['max'] ) ? max( 3, min( 10, absint( $f['max'] ) ) ) : 5;
		}

		if ( 'nps' === $type ) {
			$out['low_label']  = isset( $f['low_label'] ) ? sanitize_text_field( $f['low_label'] ) : '';
			$out['high_label'] = isset( $f['high_label'] ) ? sanitize_text_field( $f['high_label'] ) : '';
		}

		if ( 'likert' === $type ) {
			$out['rows']    = self::clean_list( $f['rows'] ?? array(), 30 );
			$out['columns'] = self::clean_list( $f['columns'] ?? array(), 10 );
		}

		if ( 'ranking' === $type ) {
			$out['items'] = self::clean_list( $f['items'] ?? array(), 20 );
		}

		if ( 'chained' === $type ) {
			$out['levels'] = self::clean_list( $f['levels'] ?? array(), 4 );
			$out['paths']  = self::clean_paths( $f['paths'] ?? array() );
		}

		if ( 'address' === $type ) {
			$out['line2']   = ! isset( $f['line2'] ) || ! empty( $f['line2'] );
			$out['state']   = ! isset( $f['state'] ) || ! empty( $f['state'] );
			$out['country'] = ! isset( $f['country'] ) || ! empty( $f['country'] );
		}

		if ( 'file' === $type ) {
			$out['extensions'] = self::clean_extensions( isset( $f['extensions'] ) ? (string) $f['extensions'] : self::DEFAULT_EXTENSIONS );
			$limit             = max( 1, floor( wp_max_upload_size() / MB_IN_BYTES ) );
			$out['max_size']   = ( isset( $f['max_size'] ) && is_numeric( $f['max_size'] ) && $f['max_size'] > 0 ) ? min( (float) $f['max_size'], $limit ) : min( 5, $limit );
			$out['max_files']  = isset( $f['max_files'] ) ? max( 1, min( 20, absint( $f['max_files'] ) ) ) : 1;
		}

		if ( 'file' === $type || 'signature' === $type ) {
			$out['attach'] = ! empty( $f['attach'] );
		}

		if ( 'repeater' === $type ) {
			$out['subfields'] = array();
			$seen             = array();
			foreach ( (array) ( $f['subfields'] ?? array() ) as $raw ) {
				$s = self::sanitize_config( $raw, true );
				if ( ! $s ) {
					continue;
				}
				while ( isset( $seen[ $s['id'] ] ) ) {
					$s['id'] .= 'x';
				}
				$seen[ $s['id'] ]   = true;
				$out['subfields'][] = $s;
			}
			$out['min_rows']  = isset( $f['min_rows'] ) ? min( 50, absint( $f['min_rows'] ) ) : 0;
			$out['max_rows']  = isset( $f['max_rows'] ) ? max( 1, min( 50, absint( $f['max_rows'] ) ) ) : 10;
			$out['max_rows']  = max( $out['max_rows'], $out['min_rows'], 1 );
			$out['add_label'] = isset( $f['add_label'] ) ? sanitize_text_field( $f['add_label'] ) : '';
		}

		if ( 'page' === $type ) {
			$out['prev_label'] = isset( $f['prev_label'] ) ? sanitize_text_field( $f['prev_label'] ) : '';
			$out['next_label'] = isset( $f['next_label'] ) ? sanitize_text_field( $f['next_label'] ) : '';
		}

		if ( ! $sub && 'page' !== $type && 'hidden' !== $type ) {
			$out['logic'] = Logic::sanitize( $f['logic'] ?? null );
		}

		return apply_filters( 'smokyforms_sanitize_field', $out, $f );
	}

	/**
	 * Cleans a list of short texts: no empty or repeated entries.
	 *
	 * @param mixed $list Raw list.
	 * @param int   $max  Most entries kept.
	 * @return string[]
	 */
	public static function clean_list( $list, $max ) {
		$out = array();
		foreach ( is_array( $list ) ? $list : array() as $item ) {
			$item = is_scalar( $item ) ? sanitize_text_field( (string) $item ) : '';
			if ( '' !== $item && ! in_array( $item, $out, true ) ) {
				$out[] = $item;
			}
		}
		return array_slice( $out, 0, $max );
	}

	/**
	 * Cleans the paths of linked dropdowns: "Europe > Germany > Berlin", two to four parts each.
	 *
	 * @param mixed $paths List of paths, or text with one path per line.
	 * @return string[]
	 */
	public static function clean_paths( $paths ) {
		if ( is_string( $paths ) ) {
			$paths = preg_split( '/\r\n|\r|\n/', $paths );
		}
		$out = array();
		foreach ( is_array( $paths ) ? $paths : array() as $line ) {
			$parts = array();
			foreach ( explode( '>', is_scalar( $line ) ? (string) $line : '' ) as $part ) {
				$part = sanitize_text_field( $part );
				if ( '' !== $part ) {
					$parts[] = $part;
				}
			}
			if ( count( $parts ) < 2 || count( $parts ) > 4 ) {
				continue;
			}
			$path = implode( ' > ', $parts );
			if ( ! in_array( $path, $out, true ) ) {
				$out[] = $path;
			}
			if ( count( $out ) >= 500 ) {
				break;
			}
		}
		return $out;
	}

	/**
	 * Number of dropdowns of a linked-dropdowns field (the longest path).
	 *
	 * @param array $field Field.
	 * @return int
	 */
	public static function chained_depth( $field ) {
		$depth = 2;
		foreach ( $field['paths'] ?? array() as $path ) {
			$depth = max( $depth, count( explode( ' > ', $path ) ) );
		}
		return min( 4, $depth );
	}

	/**
	 * Paths of a linked-dropdowns field as a tree: list of array( 'v' => text, 'c' => children ).
	 *
	 * @param array $field Field.
	 * @return array
	 */
	public static function chained_tree( $field ) {
		$tree = array();
		foreach ( $field['paths'] ?? array() as $path ) {
			$list = &$tree;
			foreach ( explode( ' > ', $path ) as $part ) {
				$found = false;
				foreach ( $list as $i => $node ) {
					if ( $node['v'] === $part ) {
						$found = $i;
						break;
					}
				}
				if ( false === $found ) {
					$list[] = array(
						'v' => $part,
						'c' => array(),
					);
					$found  = count( $list ) - 1;
				}
				$next = &$list[ $found ]['c'];
				unset( $list );
				$list = &$next;
				unset( $next );
			}
			unset( $list );
		}
		return $tree;
	}

	/**
	 * Every different text that appears at one level of the paths (what a visitor without JavaScript can choose).
	 *
	 * @param array $field Field.
	 * @param int   $level Level, starting at 0.
	 * @return string[]
	 */
	public static function chained_options( $field, $level ) {
		$out = array();
		foreach ( $field['paths'] ?? array() as $path ) {
			$parts = explode( ' > ', $path );
			if ( isset( $parts[ $level ] ) && ! in_array( $parts[ $level ], $out, true ) ) {
				$out[] = $parts[ $level ];
			}
		}
		return $out;
	}

	/**
	 * Parts of an address field, in the order they are shown.
	 *
	 * @param array $field Address field.
	 * @return array<string,string> Part key => label.
	 */
	public static function address_parts( $field ) {
		$parts = array(
			'line1' => __( 'Street address', 'smokyforms' ),
			'line2' => __( 'Apartment, suite, etc.', 'smokyforms' ),
			'city'  => __( 'City', 'smokyforms' ),
			'state' => __( 'State / Province / Region', 'smokyforms' ),
			'zip'   => __( 'ZIP / Postal code', 'smokyforms' ),
			'country' => __( 'Country', 'smokyforms' ),
		);
		foreach ( array( 'line2', 'state', 'country' ) as $k ) {
			if ( isset( $field[ $k ] ) && ! $field[ $k ] ) {
				unset( $parts[ $k ] );
			}
		}
		return $parts;
	}

	/**
	 * Allowed upload extensions of a list: only types WordPress itself accepts.
	 *
	 * @param string $list Comma separated extensions.
	 * @return string
	 */
	public static function clean_extensions( $list ) {
		$allowed = array();
		foreach ( array_keys( get_allowed_mime_types() ) as $group ) {
			foreach ( explode( '|', $group ) as $ext ) {
				$allowed[ $ext ] = true;
			}
		}
		$out = array();
		foreach ( preg_split( '/[\s,;|]+/', strtolower( $list ) ) as $ext ) {
			$ext = ltrim( $ext, '.' );
			if ( '' !== $ext && isset( $allowed[ $ext ] ) ) {
				$out[ $ext ] = $ext;
			}
		}
		return implode( ', ', $out );
	}

	/**
	 * Validates the rows of a repeating group. Rows where nothing was filled in are left out.
	 *
	 * @param array $field Repeating group.
	 * @param mixed $raw   Submitted rows.
	 * @return array{0:array,1:array} Rows and errors (keys "group.row.field", or the group id).
	 */
	public static function validate_rows( $field, $raw ) {
		$raw    = is_array( $raw ) ? $raw : array();
		$rows   = array();
		$errors = array();
		$seen   = 0;
		foreach ( $raw as $key => $r ) {
			if ( ! is_array( $r ) || ++$seen > $field['max_rows'] + 5 ) {
				continue;
			}
			$row    = array();
			$errs   = array();
			$filled = false;
			foreach ( $field['subfields'] as $s ) {
				list( $v, $e ) = self::validate( $s, $r[ $s['id'] ] ?? null );
				$row[ $s['id'] ] = $v;
				if ( '' !== $e ) {
					$errs[ $field['id'] . '.' . preg_replace( '/[^0-9]/', '', (string) $key ) . '.' . $s['id'] ] = $e;
				}
				if ( '' !== $v && array() !== $v ) {
					$filled = true;
				}
			}
			if ( ! $filled ) {
				continue;
			}
			$rows[] = $row;
			$errors = array_merge( $errors, $errs );
		}
		$count = count( $rows );
		if ( ! empty( $field['required'] ) && 0 === $count ) {
			$errors[ $field['id'] ] = __( 'This field is required.', 'smokyforms' );
		} elseif ( $count && $count < $field['min_rows'] ) {
			/* translators: %s: number of rows */
			$errors[ $field['id'] ] = sprintf( _n( 'Please fill in at least %s row.', 'Please fill in at least %s rows.', $field['min_rows'], 'smokyforms' ), number_format_i18n( $field['min_rows'] ) );
		} elseif ( $count > $field['max_rows'] ) {
			/* translators: %s: number of rows */
			$errors[ $field['id'] ] = sprintf( _n( 'Please fill in at most %s row.', 'Please fill in at most %s rows.', $field['max_rows'], 'smokyforms' ), number_format_i18n( $field['max_rows'] ) );
		}
		return array( $rows, $errors );
	}

	/**
	 * Validates and cleans a submitted value.
	 *
	 * @param array $field Field configuration.
	 * @param mixed $raw   Submitted value.
	 * @return array{0:mixed,1:string} Clean value and error message ('' when valid).
	 */
	public static function validate( $field, $raw ) {
		$type     = $field['type'];
		$required = ! empty( $field['required'] );
		$empty    = __( 'This field is required.', 'smokyforms' );

		if ( 'checkbox' === $type ) {
			$raw     = is_array( $raw ) ? $raw : ( null === $raw || '' === $raw ? array() : array( $raw ) );
			$labels  = wp_list_pluck( $field['options'], 'label' );
			$value   = array_values( array_intersect( $labels, array_map( 'wp_unslash', array_map( 'strval', $raw ) ) ) );
			$message = ( $required && ! $value ) ? $empty : '';
			return array( $value, $message );
		}

		if ( 'likert' === $type ) {
			$raw    = is_array( $raw ) ? $raw : array();
			$value  = array();
			$missed = false;
			foreach ( $field['rows'] as $i => $row ) {
				$answer = isset( $raw[ $i ] ) && is_scalar( $raw[ $i ] ) ? wp_unslash( (string) $raw[ $i ] ) : '';
				if ( in_array( $answer, $field['columns'], true ) ) {
					$value[ $row ] = $answer;
				} else {
					$missed = true;
				}
			}
			if ( ! $value ) {
				return array( array(), $required ? $empty : '' );
			}
			return array( $value, ( $required && $missed ) ? __( 'Please answer every row.', 'smokyforms' ) : '' );
		}

		if ( 'chained' === $type ) {
			$raw   = is_array( $raw ) ? array_values( $raw ) : array();
			$parts = array();
			foreach ( $raw as $part ) {
				$part = is_scalar( $part ) ? sanitize_text_field( wp_unslash( (string) $part ) ) : '';
				if ( '' !== $part ) {
					$parts[] = $part;
				}
			}
			if ( ! $parts ) {
				return array( '', $required ? $empty : '' );
			}
			$path = implode( ' > ', $parts );
			if ( in_array( $path, $field['paths'], true ) ) {
				return array( $path, '' );
			}
			return array( '', __( 'Please choose every option.', 'smokyforms' ) );
		}

		if ( 'ranking' === $type ) {
			$raw   = is_array( $raw ) ? array_values( $raw ) : array();
			$value = array();
			foreach ( $raw as $item ) {
				$item = is_scalar( $item ) ? wp_unslash( (string) $item ) : '';
				if ( in_array( $item, $field['items'], true ) && ! in_array( $item, $value, true ) ) {
					$value[] = $item;
				}
			}
			if ( ! $value ) {
				return array( array(), $required ? $empty : '' );
			}
			// Items that were left out keep their order at the end.
			$value = array_merge( $value, array_values( array_diff( $field['items'], $value ) ) );
			return array( $value, '' );
		}

		if ( 'address' === $type ) {
			$raw   = is_array( $raw ) ? $raw : array();
			$value = array();
			foreach ( array_keys( self::address_parts( $field ) ) as $k ) {
				$value[ $k ] = isset( $raw[ $k ] ) && is_scalar( $raw[ $k ] ) ? sanitize_text_field( wp_unslash( (string) $raw[ $k ] ) ) : '';
			}
			if ( '' === implode( '', $value ) ) {
				return array( array(), $required ? $empty : '' );
			}
			if ( $required ) {
				foreach ( array_diff( array_keys( $value ), array( 'line2' ) ) as $k ) {
					if ( '' === $value[ $k ] ) {
						return array( $value, __( 'Please fill in the whole address.', 'smokyforms' ) );
					}
				}
			}
			return array( $value, '' );
		}

		$raw = is_scalar( $raw ) ? wp_unslash( (string) $raw ) : '';

		if ( 'signature' === $type ) {
			if ( '' === $raw ) {
				return array( '', $required ? $empty : '' );
			}
			return array( $raw, Uploads::check_signature( $raw ) ? '' : __( 'The signature could not be read. Please sign again.', 'smokyforms' ) );
		}

		if ( 'consent' === $type ) {
			$value = '' !== $raw ? '1' : '';
			return array( $value, ( $required && '' === $value ) ? $empty : '' );
		}

		$value = 'textarea' === $type ? sanitize_textarea_field( $raw ) : sanitize_text_field( $raw );

		if ( '' === $value ) {
			return array( '', $required ? $empty : '' );
		}

		switch ( $type ) {
			case 'email':
				if ( ! is_email( $value ) ) {
					return array( $value, __( 'Please enter a valid email address.', 'smokyforms' ) );
				}
				break;
			case 'url':
				if ( ! preg_match( '#^https?://#i', $value ) ) {
					$value = 'https://' . $value;
				}
				if ( ! wp_http_validate_url( $value ) && false === filter_var( $value, FILTER_VALIDATE_URL ) ) {
					return array( $value, __( 'Please enter a valid website address.', 'smokyforms' ) );
				}
				$value = esc_url_raw( $value );
				break;
			case 'phone':
				if ( ! preg_match( '/^[0-9 +().\-\/]{5,25}$/', $value ) ) {
					return array( $value, __( 'Please enter a valid phone number.', 'smokyforms' ) );
				}
				break;
			case 'number':
			case 'range':
				$num = str_replace( ',', '.', $value );
				if ( ! is_numeric( $num ) ) {
					return array( $value, __( 'Please enter a number.', 'smokyforms' ) );
				}
				$num = (float) $num;
				if ( '' !== $field['min'] && $num < (float) $field['min'] ) {
					/* translators: %s: smallest allowed number */
					return array( $value, sprintf( __( 'Please enter a number of at least %s.', 'smokyforms' ), self::number_text( $field['min'] ) ) );
				}
				if ( '' !== $field['max'] && $num > (float) $field['max'] ) {
					/* translators: %s: largest allowed number */
					return array( $value, sprintf( __( 'Please enter a number of at most %s.', 'smokyforms' ), self::number_text( $field['max'] ) ) );
				}
				$value = self::number_text( $num );
				break;
			case 'date':
				$d = \DateTime::createFromFormat( '!Y-m-d', $value );
				if ( ! $d || $d->format( 'Y-m-d' ) !== $value ) {
					return array( $value, __( 'Please enter a valid date.', 'smokyforms' ) );
				}
				break;
			case 'select':
			case 'radio':
				if ( ! in_array( $value, wp_list_pluck( $field['options'], 'label' ), true ) ) {
					return array( '', __( 'Please choose one of the options.', 'smokyforms' ) );
				}
				break;
			case 'nps':
				if ( ! ctype_digit( $value ) || (int) $value > 10 ) {
					return array( '', __( 'Please choose one of the options.', 'smokyforms' ) );
				}
				$value = (string) (int) $value;
				break;
			case 'rating':
				if ( ! ctype_digit( $value ) || (int) $value < 1 || (int) $value > $field['max'] ) {
					return array( '', __( 'Please choose one of the options.', 'smokyforms' ) );
				}
				$value = (string) (int) $value;
				break;
		}
		return array( $value, '' );
	}

	/**
	 * Number of a value inside a calculation.
	 *
	 * Choices give the calculation value of the chosen option (checkboxes: the sum),
	 * dates give the number of days since 1 January 1970, everything else its numeric value.
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Clean value.
	 * @return float
	 */
	public static function numeric( $field, $value ) {
		switch ( $field['type'] ) {
			case 'file':
			case 'repeater':
				return (float) ( is_array( $value ) ? count( $value ) : 0 );
			case 'signature':
			case 'address':
			case 'ranking':
				return 0.0;
			case 'select':
			case 'radio':
			case 'checkbox':
				$sum    = 0.0;
				$chosen = (array) $value;
				foreach ( $field['options'] as $o ) {
					if ( in_array( $o['label'], $chosen, true ) ) {
						$sum += (float) $o['calc'];
					}
				}
				return $sum;
			case 'date':
				$d = \DateTime::createFromFormat( '!Y-m-d', (string) $value, new \DateTimeZone( 'UTC' ) );
				return $d ? floor( $d->getTimestamp() / DAY_IN_SECONDS ) : 0.0;
			default:
				$v = str_replace( ',', '.', (string) $value );
				return is_numeric( $v ) ? (float) $v : 0.0;
		}
	}

	/**
	 * Text of a value for e-mails.
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Clean value.
	 * @return string
	 */
	public static function display( $field, $value ) {
		if ( 'repeater' === $field['type'] ) {
			$lines = array();
			foreach ( (array) $value as $i => $row ) {
				$parts = array();
				foreach ( $field['subfields'] as $s ) {
					$v = self::display( $s, $row[ $s['id'] ] ?? '' );
					if ( '' !== $v ) {
						$parts[] = ( '' !== $s['label'] ? $s['label'] : $s['id'] ) . ': ' . $v;
					}
				}
				$lines[] = ( $i + 1 ) . '. ' . implode( ', ', $parts );
			}
			return implode( "\n", $lines );
		}
		if ( 'file' === $field['type'] || 'signature' === $field['type'] ) {
			$lines = array();
			foreach ( is_array( $value ) ? $value : array() as $file ) {
				if ( is_array( $file ) && isset( $file['url'] ) ) {
					$lines[] = $file['name'] . ' – ' . $file['url'];
				}
			}
			return implode( "\n", $lines );
		}
		if ( 'rating' === $field['type'] && '' !== $value ) {
			return $value . ' / ' . $field['max'];
		}
		if ( 'nps' === $field['type'] && '' !== $value ) {
			return $value . ' / 10';
		}
		if ( 'likert' === $field['type'] ) {
			$lines = array();
			foreach ( (array) $value as $row => $answer ) {
				$lines[] = $row . ': ' . $answer;
			}
			return implode( "\n", $lines );
		}
		if ( 'ranking' === $field['type'] ) {
			$lines = array();
			foreach ( array_values( (array) $value ) as $i => $item ) {
				$lines[] = ( $i + 1 ) . '. ' . $item;
			}
			return implode( "\n", $lines );
		}
		if ( 'address' === $field['type'] ) {
			$v     = is_array( $value ) ? $value : array();
			$lines = array(
				trim( ( $v['line1'] ?? '' ) . ' ' . ( $v['line2'] ?? '' ) ),
				trim( implode( ', ', array_filter( array( (string) ( $v['city'] ?? '' ), trim( ( $v['state'] ?? '' ) . ' ' . ( $v['zip'] ?? '' ) ) ), 'strlen' ) ) ),
				trim( (string) ( $v['country'] ?? '' ) ),
			);
			return implode( "\n", array_filter( $lines, 'strlen' ) );
		}
		if ( is_array( $value ) ) {
			return implode( ', ', $value );
		}
		if ( 'consent' === $field['type'] ) {
			return '1' === $value ? __( 'Yes', 'smokyforms' ) : __( 'No', 'smokyforms' );
		}
		if ( 'calculation' === $field['type'] && '' !== $value ) {
			return self::format_result( $field, (float) $value );
		}
		if ( 'date' === $field['type'] && '' !== $value ) {
			$ts = strtotime( $value . ' 00:00:00 UTC' );
			return $ts ? wp_date( get_option( 'date_format' ), $ts, new \DateTimeZone( 'UTC' ) ) : $value;
		}
		return (string) $value;
	}

	/**
	 * HTML of a value for e-mails: files become links, a signature an image.
	 *
	 * @param array $field Field configuration.
	 * @param mixed $value Clean value.
	 * @return string
	 */
	public static function display_html( $field, $value ) {
		if ( ( 'file' === $field['type'] || 'signature' === $field['type'] ) && is_array( $value ) ) {
			$out = array();
			foreach ( $value as $file ) {
				if ( ! is_array( $file ) || empty( $file['url'] ) ) {
					continue;
				}
				$link  = '<a href="' . esc_url( $file['url'] ) . '">' . esc_html( $file['name'] ) . '</a>';
				$out[] = 'signature' === $field['type'] ? '<a href="' . esc_url( $file['url'] ) . '"><img src="' . esc_url( $file['url'] ) . '" alt="' . esc_attr( $field['label'] ) . '" width="300" style="max-width:100%;height:auto;border:1px solid #e5e5e5;"></a>' : $link;
			}
			return implode( '<br>', $out );
		}
		$v = self::display( $field, $value );
		return nl2br( esc_html( $v ) );
	}

	/**
	 * Formatted calculation result with prefix and suffix, in the site's number format.
	 *
	 * @param array $field  Calculation field.
	 * @param float $number Result.
	 * @return string
	 */
	public static function format_result( $field, $number ) {
		return trim( $field['prefix'] . number_format_i18n( $number, (int) $field['decimals'] ) . $field['suffix'] );
	}

	/**
	 * Number without trailing zeros.
	 *
	 * @param float|string $n Number.
	 * @return string
	 */
	public static function number_text( $n ) {
		$s = rtrim( rtrim( sprintf( '%.10F', (float) $n ), '0' ), '.' );
		return '-0' === $s ? '0' : $s;
	}
}
