<?php
/**
 * Quiz mode: right answers, points, percentage and pass or fail.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Per-form quiz settings: `quiz.enabled`, `quiz.pass` (percent) and the two result messages.
 * Per-field settings: `points`, and `correct` on each choice of a radio, dropdown or checkbox field.
 */
final class Quiz {

	/**
	 * Default quiz settings.
	 *
	 * @return array
	 */
	public static function defaults() {
		return array(
			'enabled'      => false,
			'pass'         => 50,
			'pass_message' => __( 'Well done, you passed!', 'smokyforms' ),
			'fail_message' => __( 'You did not pass this time.', 'smokyforms' ),
		);
	}

	/**
	 * Cleans the quiz settings of a form.
	 *
	 * @param mixed $raw Raw settings.
	 * @return array
	 */
	public static function sanitize( $raw ) {
		$defaults = self::defaults();
		$raw      = is_array( $raw ) ? $raw : array();
		$pass     = isset( $raw['pass'] ) && is_numeric( $raw['pass'] ) ? (float) $raw['pass'] : $defaults['pass'];
		return array(
			'enabled'      => ! empty( $raw['enabled'] ),
			'pass'         => max( 0, min( 100, $pass ) ),
			'pass_message' => isset( $raw['pass_message'] ) ? sanitize_text_field( $raw['pass_message'] ) : $defaults['pass_message'],
			'fail_message' => isset( $raw['fail_message'] ) ? sanitize_text_field( $raw['fail_message'] ) : $defaults['fail_message'],
		);
	}

	/**
	 * Fields that take part in the quiz: choice fields with at least one right answer.
	 *
	 * @param array $form Form.
	 * @return array
	 */
	private static function graded( $form ) {
		$list = array();
		foreach ( $form['fields'] as $f ) {
			if ( ! in_array( $f['type'], array( 'radio', 'select', 'checkbox' ), true ) || empty( $f['options'] ) ) {
				continue;
			}
			foreach ( $f['options'] as $o ) {
				if ( ! empty( $o['correct'] ) ) {
					$list[] = $f;
					break;
				}
			}
		}
		return $list;
	}

	/**
	 * Grades the answers.
	 *
	 * @param array $form   Form.
	 * @param array $values Answers by field id.
	 * @return array|null Score, total, percent, passed and grade; null when the form is not a quiz.
	 */
	public static function grade( $form, $values ) {
		$settings = self::sanitize( $form['settings']['quiz'] ?? array() );
		if ( ! $settings['enabled'] ) {
			return null;
		}
		$score = 0.0;
		$total = 0.0;
		foreach ( self::graded( $form ) as $f ) {
			$points = isset( $f['points'] ) && is_numeric( $f['points'] ) ? max( 0, (float) $f['points'] ) : 1.0;
			$right  = array();
			foreach ( $f['options'] as $o ) {
				if ( ! empty( $o['correct'] ) ) {
					$right[] = $o['label'];
				}
			}
			$given = isset( $values[ $f['id'] ] ) ? (array) $values[ $f['id'] ] : array();
			$given = array_values( array_filter( array_map( 'strval', $given ), 'strlen' ) );
			sort( $right );
			sort( $given );
			$total += $points;
			if ( $given === $right ) {
				$score += $points;
			}
		}
		if ( $total <= 0 ) {
			return null;
		}
		$percent = round( $score / $total * 100, 1 );
		return array(
			'score'   => $score,
			'total'   => $total,
			'percent' => $percent,
			'passed'  => $percent >= $settings['pass'],
			'grade'   => self::letter( $percent ),
			'message' => $percent >= $settings['pass'] ? $settings['pass_message'] : $settings['fail_message'],
		);
	}

	/**
	 * Letter grade of a percentage.
	 *
	 * @param float $percent Percentage.
	 * @return string
	 */
	public static function letter( $percent ) {
		if ( $percent >= 90 ) {
			return 'A';
		}
		if ( $percent >= 80 ) {
			return 'B';
		}
		if ( $percent >= 70 ) {
			return 'C';
		}
		if ( $percent >= 60 ) {
			return 'D';
		}
		return 'F';
	}

	/**
	 * Smart tag values of a graded quiz.
	 *
	 * @param array|null $quiz Result of grade().
	 * @return array Tag => text.
	 */
	public static function tags( $quiz ) {
		$quiz = is_array( $quiz ) ? $quiz : array();
		return array(
			'{quiz_score}'   => isset( $quiz['score'] ) ? Fields::number_text( $quiz['score'] ) : '',
			'{quiz_total}'   => isset( $quiz['total'] ) ? Fields::number_text( $quiz['total'] ) : '',
			'{quiz_percent}' => isset( $quiz['percent'] ) ? Fields::number_text( $quiz['percent'] ) : '',
			'{quiz_grade}'   => (string) ( $quiz['grade'] ?? '' ),
			'{quiz_result}'  => (string) ( $quiz['message'] ?? '' ),
		);
	}
}
