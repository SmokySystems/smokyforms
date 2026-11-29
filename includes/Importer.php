<?php
/**
 * Moves forms from other form plugins into SmokyForms.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

use SmokySystems\SmokyForms\Import\Cf7;
use SmokySystems\SmokyForms\Import\Cff;
use SmokySystems\SmokyForms\Import\Fluent;
use SmokySystems\SmokyForms\Import\Gravity;
use SmokySystems\SmokyForms\Import\Ninja;
use SmokySystems\SmokyForms\Import\Source;
use SmokySystems\SmokyForms\Import\Wpforms;

defined( 'ABSPATH' ) || exit;

/**
 * The list of source plugins and the conversion of selected forms.
 */
final class Importer {

	const MAX_FORMS = 100;

	/**
	 * Source plugins.
	 *
	 * @return Source[] Keyed by key.
	 */
	public static function sources() {
		$list = array( new Cff(), new Cf7(), new Wpforms(), new Gravity(), new Fluent(), new Ninja() );
		$out  = array();
		foreach ( $list as $s ) {
			$out[ $s->key() ] = $s;
		}
		return $out;
	}

	/**
	 * Converts and saves forms.
	 *
	 * @param Source $source Source.
	 * @param int[]  $ids    Form ids in the source plugin.
	 * @return array[] Per form: title, id (SmokyForms id or 0), notes.
	 */
	public static function import( Source $source, array $ids ) {
		$report = array();
		foreach ( array_slice( array_unique( array_map( 'absint', $ids ) ), 0, self::MAX_FORMS ) as $id ) {
			$result = $source->convert( $id );
			$title  = $result ? $result['title'] : '#' . $id;
			if ( ! $result ) {
				$report[] = array(
					'title' => $title,
					'id'    => 0,
					'notes' => array( __( 'This form has no fields that could be read.', 'smokyforms' ) ),
				);
				continue;
			}
			$saved = Forms::save( 0, '' !== $title ? $title : __( 'Imported form', 'smokyforms' ), $result['form'] );
			$report[] = array(
				'title' => $title,
				'id'    => is_wp_error( $saved ) ? 0 : (int) $saved,
				'notes' => is_wp_error( $saved ) ? array( __( 'The form could not be saved.', 'smokyforms' ) ) : $result['notes'],
			);
		}
		return $report;
	}

	/**
	 * Converts a form from an export file of WPForms or Gravity Forms.
	 *
	 * @param string $json File content.
	 * @return array[]|null Report, or null when the file is not recognised.
	 */
	public static function import_file( $json ) {
		$doc = json_decode( (string) $json, true );
		if ( ! is_array( $doc ) ) {
			return null;
		}
		$items = isset( $doc['fields'] ) ? array( $doc ) : array_filter( $doc, 'is_array' );
		$out   = array();
		foreach ( array_slice( $items, 0, self::MAX_FORMS ) as $item ) {
			if ( empty( $item['fields'] ) || ! is_array( $item['fields'] ) ) {
				continue;
			}
			$gravity = ! isset( $item['settings'] );
			$source  = $gravity ? new Gravity() : new Wpforms();
			if ( $gravity ) {
				$item['notifications'] = (array) ( $item['notifications'] ?? array() );
				$item['confirmations'] = (array) ( $item['confirmations'] ?? array() );
				$result                = $source->from_data( $item, (string) ( $item['title'] ?? '' ) );
			} else {
				$result = $source->from_data( $item, (string) ( $item['settings']['form_title'] ?? '' ) );
			}
			if ( empty( $result['form']['fields'] ) ) {
				continue;
			}
			$title = '' !== $result['title'] ? $result['title'] : __( 'Imported form', 'smokyforms' );
			$saved = Forms::save( 0, $title, $result['form'] );
			$out[] = array(
				'title' => $title,
				'id'    => is_wp_error( $saved ) ? 0 : (int) $saved,
				'notes' => $result['notes'],
			);
		}
		return $out ? $out : null;
	}
}
