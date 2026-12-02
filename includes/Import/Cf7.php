<?php
/**
 * Importer for Contact Form 7.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Reads the forms from the wpcf7_contact_form post type.
 */
final class Cf7 extends Source {

	/**
	 * Tag types: source => type.
	 *
	 * @var array
	 */
	const TYPES = array(
		'text'       => 'text',
		'email'      => 'email',
		'url'        => 'url',
		'tel'        => 'phone',
		'number'     => 'number',
		'range'      => 'range',
		'star'       => 'rating',
		'date'       => 'date',
		'textarea'   => 'textarea',
		'select'     => 'select',
		'checkbox'   => 'checkbox',
		'radio'      => 'radio',
		'acceptance' => 'consent',
		'file'       => 'file',
		'hidden'     => 'hidden',
	);

	/**
	 * Key.
	 *
	 * @return string
	 */
	public function key() {
		return 'cf7';
	}

	/**
	 * Name.
	 *
	 * @return string
	 */
	public function label() {
		return 'Contact Form 7';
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
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => array( 'publish', 'draft' ),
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
	 * Groups of the Conditional Fields plugin: name => start, end offsets and the logic that shows it.
	 *
	 * @param string $markup Form markup.
	 * @param array  $rules  Meta wpcf7cf_options.
	 * @return array<string,array{start:int,end:int,logic:array|null}>
	 */
	private function group_logic( $markup, $rules ) {
		$spans = array();
		$stack = array();
		if ( preg_match_all( '/\[(\/?)group(?:\s+([A-Za-z0-9_\-]+))?[^\]]*\]/i', $markup, $m, PREG_SET_ORDER | PREG_OFFSET_CAPTURE ) ) {
			foreach ( $m as $x ) {
				if ( '' === $x[1][0] && isset( $x[2][0] ) ) {
					$stack[] = array( $x[2][0], $x[0][1] );
				} elseif ( '/' === $x[1][0] && $stack ) {
					$open     = array_pop( $stack );
					$spans[]  = array( 'name' => $open[0], 'start' => $open[1], 'end' => $x[0][1] );
				}
			}
		}
		$ops = array(
			'equals'     => 'is',
			'not equals' => 'is_not',
			'is empty'   => 'empty',
			'not empty'  => 'not_empty',
			'>'          => 'gt',
			'<'          => 'lt',
		);
		foreach ( $spans as $n => $span ) {
			$blocks = array();
			foreach ( $rules as $entry ) {
				if ( ! is_array( $entry ) || ( $entry['then_field'] ?? '' ) !== $span['name'] ) {
					continue;
				}
				$list = array();
				foreach ( (array) ( $entry['and_rules'] ?? array() ) as $r ) {
					$op = $ops[ $r['operator'] ?? '' ] ?? '';
					if ( '' === $op || empty( $r['if_field'] ) ) {
						$this->note( sprintf( /* translators: %s: group name */ __( 'A condition of the group "%s" could not be converted.', 'smokyforms' ), $span['name'] ) );
						continue;
					}
					$list[] = array( 'field' => $this->clean_id( $r['if_field'] ), 'op' => $op, 'value' => (string) ( $r['if_value'] ?? '' ) );
				}
				if ( $list ) {
					$blocks[] = $list;
				}
			}
			$logic = null;
			if ( 1 === count( $blocks ) ) {
				$logic = array( 'enabled' => true, 'action' => 'show', 'match' => 'all', 'rules' => $blocks[0] );
			} elseif ( count( $blocks ) > 1 ) {
				$flat = array();
				foreach ( $blocks as $b ) {
					if ( 1 !== count( $b ) ) {
						$this->note( sprintf( /* translators: %s: group name */ __( 'The group "%s" has several sets of conditions; only the first was kept.', 'smokyforms' ), $span['name'] ) );
						$flat = $blocks[0];
						break;
					}
					$flat[] = $b[0];
				}
				$logic = array( 'enabled' => true, 'action' => 'show', 'match' => count( $flat ) === count( $blocks ) ? 'any' : 'all', 'rules' => $flat );
			}
			$spans[ $n ]['logic'] = $logic;
		}
		return $spans;
	}

	/**
	 * Logic of the innermost group that holds an offset.
	 *
	 * @param array $groups Groups from group_logic().
	 * @param int   $at     Offset of the tag.
	 * @return array|null
	 */
	private function logic_at( $groups, $at ) {
		$best = null;
		foreach ( $groups as $g ) {
			if ( $at > $g['start'] && $at < $g['end'] && ( null === $best || $g['start'] > $best['start'] ) && ! empty( $g['logic'] ) ) {
				$best = $g;
			}
		}
		return $best ? $best['logic'] : null;
	}

	/**
	 * Converts a form.
	 *
	 * @param int $id Id.
	 * @return array|null
	 */
	protected function build( $id ) {
		$post = get_post( $id );
		if ( ! $post || 'wpcf7_contact_form' !== $post->post_type ) {
			return null;
		}
		$markup = (string) get_post_meta( $id, '_form', true );
		$mail   = (array) get_post_meta( $id, '_mail', true );
		$mail2  = (array) get_post_meta( $id, '_mail_2', true );
		$msgs   = (array) get_post_meta( $id, '_messages', true );
		$labels = array();
		if ( preg_match_all( '/<label[^>]*>(.*?)<\/label>/is', $markup, $blocks ) ) {
			foreach ( $blocks[1] as $b ) {
				if ( preg_match( '/\[[a-z]+\*?\s+([A-Za-z0-9_\-]+)/', $b, $m ) ) {
					$labels[ $m[1] ] = trim( wp_strip_all_tags( preg_replace( '/\[[^\]]*\]/', '', $b ) ) );
				}
			}
		}

		$groups = $this->group_logic( $markup, (array) get_post_meta( $id, 'wpcf7cf_options', true ) );
		$cursor = 0;
		$fields = array();
		$names  = array();
		$submit = '';
		if ( preg_match_all( '/\[([a-z_]+)(\*?)((?:\s+(?:"[^"]*"|\'[^\']*\'|[^\s\]]+))*)\s*\]/i', $markup, $tags, PREG_SET_ORDER ) ) {
			foreach ( $tags as $t ) {
				$kind = strtolower( $t[1] );
				$req  = '*' === $t[2];
				$at   = strpos( $markup, $t[0], $cursor );
				if ( false !== $at ) {
					$cursor = $at + 1;
				}
				preg_match_all( '/"([^"]*)"|\'([^\']*)\'|([^\s]+)/', trim( $t[3] ), $parts, PREG_SET_ORDER );
				$args = array();
				foreach ( $parts as $p ) {
					$args[] = isset( $p[3] ) ? $p[3] : ( '' !== ( $p[1] ?? '' ) ? $p[1] : ( $p[2] ?? '' ) );
				}
				if ( 'submit' === $kind ) {
					$submit = (string) ( $args[0] ?? '' );
					continue;
				}
				if ( ! isset( self::TYPES[ $kind ] ) ) {
					if ( ! in_array( $kind, array( 'captchac', 'captchar', 'quiz', 'honeypot', 'group' ), true ) ) {
						/* translators: %s: tag type of the other plugin */
						$this->note( sprintf( __( 'The tag "%s" has no equivalent and was left out.', 'smokyforms' ), $kind ) );
					}
					continue;
				}
				$name = (string) array_shift( $args );
				if ( '' === $name ) {
					continue;
				}
				$to    = self::TYPES[ $kind ];
				$text  = isset( $labels[ $name ] ) && '' !== $labels[ $name ] ? $labels[ $name ] : $name;
				$extra = array( 'required' => $req );
				$opts  = array();
				$ph    = '';
				foreach ( $args as $a ) {
					if ( preg_match( '/^(min|max|step):(.+)$/', $a, $m ) ) {
						$extra[ $m[1] ] = $m[2];
					} elseif ( preg_match( '/^placeholder$/', $a ) ) {
						$ph = '1';
					} elseif ( ! preg_match( '/^(?:id|class|size|maxlength|minlength|default|first_as_label|use_label_element|exclusive|label_first|akismet|autocomplete|limit|filetypes|readonly):|^(?:placeholder|multiple|include_blank|free_text|exclusive|optional|invert|label_first|use_label_element)$/', $a ) ) {
						$opts[] = $a;
					}
				}
				if ( preg_match( '/\[' . preg_quote( $kind, '/' ) . '\*?\s+' . preg_quote( $name, '/' ) . '\b[^\]]*placeholder\s+"([^"]*)"/', $markup, $pm ) ) {
					$extra['placeholder'] = $pm[1];
				}
				if ( in_array( $to, array( 'select', 'checkbox', 'radio' ), true ) ) {
					$extra['options'] = array();
					foreach ( $opts as $o ) {
						$extra['options'][] = array( 'label' => explode( '|', $o )[0] );
					}
				}
				if ( 'consent' === $to ) {
					$extra['text'] = $opts ? $opts[0] : $text;
				}
				if ( 'file' === $to ) {
					$extra['help'] = '';
				}
				$id             = $this->clean_id( $name );
				$names[ $name ] = $id;
				$logic          = false !== $at ? $this->logic_at( $groups, $at ) : null;
				if ( $logic ) {
					$extra['logic'] = $logic;
				}
				$fields[]       = $this->field( $id, $to, 'consent' === $to ? $text : $text, $extra );
			}
		}
		if ( ! $fields ) {
			return null;
		}
		$map = static function ( $text ) use ( $names ) {
			$text = (string) $text;
			$text = str_replace( array( '[_site_title]', '[_site_url]', '[_site_admin_email]', '[_post_title]', '[_url]', '[_date]', '[_time]', '[_remote_ip]' ), array( '{site_name}', '{site_url}', '{admin_email}', '{page_title}', '{page_url}', '{date}', '{date}', '{user_ip}' ), $text );
			return preg_replace_callback(
				'/\[([A-Za-z0-9_\-]+)\]/',
				static function ( $m ) use ( $names ) {
					return isset( $names[ $m[1] ] ) ? '{field:' . $names[ $m[1] ] . '}' : $m[0];
				},
				$text
			);
		};
		$confirm_field = '';
		if ( ! empty( $mail2['active'] ) && preg_match( '/^\[([A-Za-z0-9_\-]+)\]$/', trim( (string) ( $mail2['recipient'] ?? '' ) ), $rm ) && isset( $names[ $rm[1] ] ) ) {
			$confirm_field = $names[ $rm[1] ];
		}
		$body = $map( $mail['body'] ?? '' );
		if ( '' !== $body && false === strpos( $body, '{' ) ) {
			$body = '';
		}
		$in   = array(
			'to'              => $map( $mail['recipient'] ?? '' ),
			'subject'         => $map( $mail['subject'] ?? '' ),
			'message'         => $body,
			'submit'          => $submit,
			'success'         => (string) ( $msgs['mail_sent_ok'] ?? '' ),
			'confirm_field'   => $confirm_field,
			'confirm_subject' => $map( $mail2['subject'] ?? '' ),
			'confirm_message' => $map( $mail2['body'] ?? '' ),
		);
		return array(
			'title' => $post->post_title,
			'form'  => array(
				'fields'   => $fields,
				'tables'   => array(),
				'settings' => $this->settings( $in ),
			),
		);
	}
}
