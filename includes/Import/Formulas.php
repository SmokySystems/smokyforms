<?php
/**
 * Converts formulas of other form plugins into the SmokyForms formula language.
 *
 * Understands arithmetic, comparisons, && || !, the ?: operator and the common functions.
 * Anything it cannot carry over exactly (text comparisons, unknown functions) makes it
 * return null and say why, so the caller can leave the formula empty and tell the user.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms\Import;

defined( 'ABSPATH' ) || exit;

/**
 * Tokenizer and converter.
 */
final class Formulas {

	/**
	 * Tokens: array( type, text ). Types: num, id, op, str.
	 *
	 * @var array
	 */
	private $t = array();

	/**
	 * Position.
	 *
	 * @var int
	 */
	private $p = 0;

	/**
	 * Maps an identifier to a SmokyForms reference such as "{f12}", or null when unknown.
	 *
	 * @var callable
	 */
	private $resolve;

	/**
	 * Tells whether a reference is a date field (for date differences).
	 *
	 * @var callable|null
	 */
	private $is_date;

	/**
	 * Why the conversion failed.
	 *
	 * @var string
	 */
	private $why = '';

	/**
	 * Converts a formula.
	 *
	 * @param string        $src     Formula of the other plugin.
	 * @param callable      $resolve Identifier => "{id}" or null.
	 * @param string        $why     Receives the reason when null is returned.
	 * @param callable|null $is_date Reference id => bool.
	 * @return string|null
	 */
	public static function convert( $src, $resolve, &$why = '', $is_date = null ) {
		$c          = new self();
		$c->resolve = $resolve;
		$c->is_date = $is_date;
		$c->t       = $c->tokenize( (string) $src );
		if ( null === $c->t ) {
			$why = $c->why;
			return null;
		}
		if ( ! $c->t ) {
			$why = 'empty';
			return null;
		}
		$out = $c->ternary();
		if ( null === $out || $c->p < count( $c->t ) ) {
			$why = '' !== $c->why ? $c->why : 'syntax';
			return null;
		}
		return $out[0];
	}

	/**
	 * Splits the source into tokens.
	 *
	 * @param string $s Source.
	 * @return array|null
	 */
	private function tokenize( $s ) {
		$tokens = array();
		$len    = strlen( $s );
		$i      = 0;
		while ( $i < $len ) {
			$ch = $s[ $i ];
			if ( ctype_space( $ch ) ) {
				++$i;
				continue;
			}
			if ( preg_match( '/\G\$?[A-Za-z_][A-Za-z0-9_]*(?:\|[A-Za-z]+)?/', $s, $m, 0, $i ) ) {
				$tokens[] = array( 'id', $m[0] );
				$i       += strlen( $m[0] );
				continue;
			}
			if ( preg_match( '/\G(?:\d+\.?\d*|\.\d+)(?:[eE][+-]?\d+)?/', $s, $m, 0, $i ) ) {
				$tokens[] = array( 'num', $m[0] );
				$i       += strlen( $m[0] );
				continue;
			}
			if ( '"' === $ch || "'" === $ch ) {
				$this->why = 'text';
				return null;
			}
			if ( preg_match( '/\G(?:===|!==|\*\*|<=|>=|==|!=|&&|\|\||[-+*\/%^<>!?:(),])/', $s, $m, 0, $i ) ) {
				$tokens[] = array( 'op', $m[0] );
				$i       += strlen( $m[0] );
				continue;
			}
			$this->why = 'character';
			return null;
		}
		return $tokens;
	}

	/**
	 * Next token matches an operator?
	 *
	 * @param string $op Operator.
	 * @return bool
	 */
	private function is( $op ) {
		return isset( $this->t[ $this->p ] ) && 'op' === $this->t[ $this->p ][0] && $op === $this->t[ $this->p ][1];
	}

	/**
	 * Wraps a child in parentheses when its precedence is lower.
	 *
	 * @param array $node array( text, precedence ).
	 * @param int   $min  Lowest precedence that needs no parentheses.
	 * @return string
	 */
	private function wrap( $node, $min ) {
		return $node[1] < $min ? '(' . $node[0] . ')' : $node[0];
	}

	/**
	 * Condition ? a : b.
	 *
	 * @return array|null array( text, precedence ).
	 */
	private function ternary() {
		$c = $this->or_();
		if ( null === $c ) {
			return null;
		}
		if ( $this->is( '?' ) ) {
			++$this->p;
			$a = $this->ternary();
			if ( null === $a || ! $this->is( ':' ) ) {
				return null;
			}
			++$this->p;
			$b = $this->ternary();
			if ( null === $b ) {
				return null;
			}
			return array( 'if(' . $c[0] . ', ' . $a[0] . ', ' . $b[0] . ')', 9 );
		}
		return $c;
	}

	/**
	 * Left-associative binary level.
	 *
	 * @param string[] $ops   Operators of this level.
	 * @param callable $next  Next level.
	 * @param int      $prec  Precedence of this level.
	 * @param array    $alias Source operator => emitted operator.
	 * @return array|null
	 */
	private function level( $ops, $next, $prec, $alias = array() ) {
		$left = $next();
		if ( null === $left ) {
			return null;
		}
		while ( isset( $this->t[ $this->p ] ) && 'op' === $this->t[ $this->p ][0] && in_array( $this->t[ $this->p ][1], $ops, true ) ) {
			$op = $this->t[ $this->p ][1];
			++$this->p;
			$right = $next();
			if ( null === $right ) {
				return null;
			}
			$emit = $alias[ $op ] ?? $op;
			if ( '-' === $op ) {
				$days = $this->date_difference( $left, $right );
				if ( null !== $days ) {
					$left = array( $days, 10 );
					continue;
				}
			}
			$left = array( $this->wrap( $left, $prec ) . ' ' . $emit . ' ' . $this->wrap( $right, $prec + 1 ), $prec );
		}
		return $left;
	}

	/**
	 * "later - earlier" of two date fields becomes days(earlier, later); days() runs from its first date to its second.
	 *
	 * @param array $left  Left node.
	 * @param array $right Right node.
	 * @return string|null
	 */
	private function date_difference( $left, $right ) {
		if ( ! $this->is_date || ! preg_match( '/^\{([a-z0-9_]+)\}$/', $left[0], $a ) || ! preg_match( '/^\{([a-z0-9_]+)\}$/', $right[0], $b ) ) {
			return null;
		}
		if ( ! call_user_func( $this->is_date, $a[1] ) || ! call_user_func( $this->is_date, $b[1] ) ) {
			return null;
		}
		return 'days(' . $right[0] . ', ' . $left[0] . ')';
	}

	/**
	 * Or.
	 *
	 * @return array|null
	 */
	private function or_() {
		return $this->level( array( '||' ), array( $this, 'and_' ), 1 );
	}

	/**
	 * And.
	 *
	 * @return array|null
	 */
	private function and_() {
		return $this->level( array( '&&' ), array( $this, 'cmp' ), 2 );
	}

	/**
	 * Comparisons.
	 *
	 * @return array|null
	 */
	private function cmp() {
		return $this->level( array( '<', '<=', '>', '>=', '==', '===', '!=', '!==' ), array( $this, 'add' ), 3, array( '===' => '==', '!==' => '!=' ) );
	}

	/**
	 * Plus and minus.
	 *
	 * @return array|null
	 */
	private function add() {
		return $this->level( array( '+', '-' ), array( $this, 'mul' ), 4 );
	}

	/**
	 * Times, divided by, remainder.
	 *
	 * @return array|null
	 */
	private function mul() {
		return $this->level( array( '*', '/', '%' ), array( $this, 'pow' ), 5 );
	}

	/**
	 * Power.
	 *
	 * @return array|null
	 */
	private function pow() {
		$base = $this->unary();
		if ( null === $base ) {
			return null;
		}
		if ( $this->is( '^' ) || $this->is( '**' ) ) {
			++$this->p;
			$exp = $this->pow();
			if ( null === $exp ) {
				return null;
			}
			return array( $this->wrap( $base, 7 ) . ' ^ ' . $this->wrap( $exp, 6 ), 6 );
		}
		return $base;
	}

	/**
	 * Sign and not.
	 *
	 * @return array|null
	 */
	private function unary() {
		foreach ( array( '-', '!', '+' ) as $op ) {
			if ( $this->is( $op ) ) {
				++$this->p;
				$inner = $this->unary();
				if ( null === $inner ) {
					return null;
				}
				if ( '+' === $op ) {
					return $inner;
				}
				return array( $op . $this->wrap( $inner, 8 ), 8 );
			}
		}
		return $this->primary();
	}

	/**
	 * Number, reference, function call or group.
	 *
	 * @return array|null
	 */
	private function primary() {
		if ( ! isset( $this->t[ $this->p ] ) ) {
			return null;
		}
		list( $type, $text ) = $this->t[ $this->p ];
		if ( 'num' === $type ) {
			++$this->p;
			return array( $text, 10 );
		}
		if ( 'op' === $type && '(' === $text ) {
			++$this->p;
			$inner = $this->ternary();
			if ( null === $inner || ! $this->is( ')' ) ) {
				return null;
			}
			++$this->p;
			return array( $inner[0], $inner[1] );
		}
		if ( 'id' !== $type ) {
			return null;
		}
		++$this->p;
		if ( $this->is( '(' ) ) {
			++$this->p;
			$args = array();
			if ( $this->is( ')' ) ) {
				++$this->p;
			} else {
				do {
					$a = $this->ternary();
					if ( null === $a ) {
						return null;
					}
					$args[] = $a;
					$more   = $this->is( ',' );
					if ( $more ) {
						++$this->p;
					}
				} while ( $more );
				if ( ! $this->is( ')' ) ) {
					return null;
				}
				++$this->p;
			}
			return $this->call( $text, $args );
		}
		$ref = call_user_func( $this->resolve, $text );
		if ( null === $ref ) {
			$this->why = 'reference:' . $text;
			return null;
		}
		return array( $ref, 10 );
	}

	/**
	 * A function call.
	 *
	 * @param string $name Function name.
	 * @param array  $args Converted arguments.
	 * @return array|null
	 */
	private function call( $name, $args ) {
		$n    = strtolower( $name );
		$text = array_map(
			static function ( $a ) {
				return $a[0];
			},
			$args
		);
		$cnt  = count( $text );
		switch ( $n ) {
			case 'abs':
			case 'ceil':
			case 'floor':
			case 'sqrt':
				if ( 1 === $cnt ) {
					return array( $n . '(' . $text[0] . ')', 10 );
				}
				break;
			case 'min':
			case 'max':
				if ( $cnt >= 1 ) {
					return array( $n . '(' . implode( ', ', $text ) . ')', 10 );
				}
				break;
			case 'round':
			case 'prec':
				if ( 1 === $cnt || 2 === $cnt ) {
					return array( 'round(' . implode( ', ', $text ) . ')', 10 );
				}
				break;
			case 'pow':
				if ( 2 === $cnt ) {
					return array( $this->wrap( $args[0], 7 ) . ' ^ ' . $this->wrap( $args[1], 6 ), 6 );
				}
				break;
			case 'if':
			case 'iif':
				if ( 3 === $cnt ) {
					return array( 'if(' . implode( ', ', $text ) . ')', 10 );
				}
				break;
			case 'sum':
				if ( $cnt >= 1 ) {
					return array( implode( ' + ', array_map( array( $this, 'sum_part' ), $args ) ), 4 );
				}
				break;
			case 'average':
			case 'avg':
				if ( $cnt >= 1 ) {
					return array( '(' . implode( ' + ', array_map( array( $this, 'sum_part' ), $args ) ) . ') / ' . $cnt, 5 );
				}
				break;
			case 'num':
				if ( 1 === $cnt || 2 === $cnt ) {
					return $args[0];
				}
				break;
		}
		$this->why = 'function:' . $name;
		return null;
	}

	/**
	 * One term of a sum.
	 *
	 * @param array $a Node.
	 * @return string
	 */
	private function sum_part( $a ) {
		return $this->wrap( $a, 5 );
	}
}
