<?php
/**
 * Base of the importers that read forms made with other plugins.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * A source plugin. The forms are read from its data in the database, so it only has to have been
 * installed on this site; it does not have to be active.
 */
abstract class Source {

	/**
	 * Notes of the conversion in progress: what could not be carried over.
	 *
	 * @var string[]
	 */
	protected $notes = array();

	/**
	 * Short key.
	 *
	 * @return string
	 */
	abstract public function key();

	/**
	 * Name of the plugin.
	 *
	 * @return string
	 */
	abstract public function label();

	/**
	 * Forms found: id => title.
	 *
	 * @return array<int,string>
	 */
	abstract public function forms();

	/**
	 * Converts one form.
	 *
	 * @param int $id Form id in the source plugin.
	 * @return array|null array( 'title' => string, 'form' => array ) or null when it cannot be read.
	 */
	abstract protected function build( $id );

	/**
	 * Converts one form and returns it with the notes.
	 *
	 * @param int $id Form id.
	 * @return array|null array( 'title', 'form', 'notes' )
	 */
	public function convert( $id ) {
		$this->notes = array();
		$out         = $this->build( $id );
		if ( ! $out || empty( $out['form']['fields'] ) ) {
			return null;
		}
		$out['notes'] = array_values( array_unique( $this->notes ) );
		return $out;
	}

	/**
	 * Remembers something that was not carried over.
	 *
	 * @param string $text Note.
	 */
	protected function note( $text ) {
		$this->notes[] = $text;
	}

	/**
	 * Whether a table exists.
	 *
	 * @param string $suffix Name without the prefix.
	 * @return bool
	 */
	protected function has_table( $suffix ) {
		global $wpdb;
		$name = $wpdb->prefix . $suffix;
		return $name === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $name ) ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * A field in the shape the builder stores. Fields::sanitize_config completes and cleans it.
	 *
	 * @param string $id    Field id.
	 * @param string $type  SmokyForms type.
	 * @param string $label Label.
	 * @param array  $extra More settings.
	 * @return array
	 */
	protected function field( $id, $type, $label, $extra = array() ) {
		return array_merge(
			array(
				'id'    => $this->clean_id( $id ),
				'type'  => $type,
				'label' => wp_strip_all_tags( (string) $label ),
			),
			$extra
		);
	}

	/**
	 * A field id the builder accepts.
	 *
	 * @param string $id Raw id.
	 * @return string
	 */
	protected function clean_id( $id ) {
		$id = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string) $id ) );
		return '' === $id ? 'f' . wp_rand( 1000, 999999 ) : $id;
	}

	/**
	 * Notification and confirmation settings from plain values.
	 *
	 * @param array $in to, subject, message (notification), confirm_field, confirm_subject, confirm_message, success, redirect, submit.
	 * @return array
	 */
	protected function settings( $in ) {
		$s = array();
		if ( ! empty( $in['submit'] ) ) {
			$s['submit_label'] = $in['submit'];
		}
		if ( ! empty( $in['success'] ) ) {
			$s['success_message'] = $in['success'];
		}
		if ( ! empty( $in['redirect'] ) ) {
			$s['redirect'] = $in['redirect'];
		}
		$s['notify'] = array(
			'enabled' => true,
			'to'      => ! empty( $in['to'] ) ? $in['to'] : '{admin_email}',
			'subject' => ! empty( $in['subject'] ) ? $in['subject'] : '',
			'message' => ! empty( $in['message'] ) ? $in['message'] : '{all_fields}',
		);
		if ( '' === $s['notify']['subject'] ) {
			unset( $s['notify']['subject'] );
		}
		if ( ! empty( $in['confirm_field'] ) ) {
			$s['confirm'] = array(
				'enabled' => true,
				'field'   => $in['confirm_field'],
				'subject' => isset( $in['confirm_subject'] ) ? $in['confirm_subject'] : '',
				'message' => isset( $in['confirm_message'] ) ? $in['confirm_message'] : '',
			);
		}
		return $s;
	}
}
