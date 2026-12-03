<?php
/**
 * Ready-made forms.
 *
 * @package SmokyForms
 */

namespace SmokySystems\SmokyForms;

defined( 'ABSPATH' ) || exit;

/**
 * Templates offered when a new form is created. All of them, calculators included, are free.
 */
final class Templates {

	/**
	 * Option list helper.
	 *
	 * @param array $pairs label => calculation value.
	 * @return array
	 */
	private static function options( $pairs ) {
		$out = array();
		foreach ( $pairs as $label => $calc ) {
			$out[] = array(
				'label'    => (string) $label,
				'calc'     => $calc,
				'selected' => false,
			);
		}
		return $out;
	}

	/**
	 * Field helper.
	 *
	 * @param string $id    Field id.
	 * @param string $type  Type.
	 * @param string $label Label.
	 * @param array  $extra Other settings.
	 * @return array
	 */
	private static function f( $id, $type, $label, $extra = array() ) {
		return array_merge(
			array(
				'id'          => $id,
				'type'        => $type,
				'label'       => $label,
				'required'    => false,
				'help'        => '',
				'placeholder' => '',
				'default'     => '',
				'width'       => 'full',
			),
			$extra
		);
	}

	/**
	 * Conditional logic with one rule: show the field when the rule matches.
	 *
	 * @param string $field Field id.
	 * @param string $op    Operator.
	 * @param string $value Value.
	 * @return array
	 */
	private static function when( $field, $op, $value ) {
		return array(
			'enabled' => true,
			'action'  => 'show',
			'match'   => 'all',
			'rules'   => array(
				array(
					'field' => $field,
					'op'    => $op,
					'value' => $value,
				),
			),
		);
	}

	/**
	 * All templates.
	 *
	 * @return array<int,array> key, name, description, calc (bool), title, fields, tables, settings
	 */
	public static function all() {
		$name    = self::f( 'name', 'text', __( 'Name', 'smokyforms' ), array( 'required' => true ) );
		$email   = self::f( 'email', 'email', __( 'Email', 'smokyforms' ), array( 'required' => true ) );
		$phone   = self::f( 'phone', 'phone', __( 'Phone', 'smokyforms' ) );
		$message = self::f( 'message', 'textarea', __( 'Message', 'smokyforms' ), array( 'required' => true ) );
		$confirm = array(
			'confirm' => array(
				'enabled' => true,
				'field'   => 'email',
				'subject' => __( 'Thank you for your message', 'smokyforms' ),
				'message' => __( "Hello,\n\nthank you for contacting us. We received your message and will reply soon.\n\n{all_fields}", 'smokyforms' ),
			),
		);

		$templates = array(
			array(
				'key'         => 'blank',
				'name'        => __( 'Blank form', 'smokyforms' ),
				'description' => __( 'Start from an empty form.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Untitled form', 'smokyforms' ),
				'fields'      => array(),
			),
			array(
				'key'         => 'contact',
				'name'        => __( 'Contact form', 'smokyforms' ),
				'description' => __( 'Name, email, phone and message.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Contact form', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					$phone,
					$message,
				),
				'settings'    => $confirm,
			),
			array(
				'key'         => 'quote',
				'name'        => __( 'Quote request', 'smokyforms' ),
				'description' => __( 'Service, extras and size give an estimated price.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Quote request', 'smokyforms' ),
				'fields'      => array(
					self::f(
						'service',
						'radio',
						__( 'Service', 'smokyforms' ),
						array(
							'required' => true,
							'options'  => self::options(
								array(
									__( 'Basic cleaning', 'smokyforms' ) => 2,
									__( 'Deep cleaning', 'smokyforms' )  => 3.5,
								)
							),
						)
					),
					self::f( 'size', 'number', __( 'Size (m²)', 'smokyforms' ), array( 'required' => true, 'min' => 1, 'max' => '', 'step' => '' ) ),
					self::f(
						'extras',
						'checkbox',
						__( 'Extras', 'smokyforms' ),
						array(
							'options' => self::options(
								array(
									__( 'Windows', 'smokyforms' ) => 40,
									__( 'Balcony', 'smokyforms' ) => 25,
									__( 'Oven', 'smokyforms' )    => 30,
								)
							),
						)
					),
					self::f(
						'total',
						'calculation',
						__( 'Estimated price', 'smokyforms' ),
						array(
							'formula'  => '{service} * {size} + {extras}',
							'decimals' => 2,
							'prefix'   => '',
							'suffix'   => '',
							'visible'  => true,
						)
					),
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
				),
				'settings'    => $confirm,
			),
			array(
				'key'         => 'order',
				'name'        => __( 'Order form', 'smokyforms' ),
				'description' => __( 'Products with quantities, delivery and a discount over an amount.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Order form', 'smokyforms' ),
				'fields'      => array(
					self::f( 'qty_a', 'number', __( 'Product A – 12.00 each', 'smokyforms' ), array( 'width' => 'half', 'default' => '0', 'min' => 0, 'max' => '', 'step' => 1 ) ),
					self::f( 'qty_b', 'number', __( 'Product B – 18.50 each', 'smokyforms' ), array( 'width' => 'half', 'default' => '0', 'min' => 0, 'max' => '', 'step' => 1 ) ),
					self::f(
						'delivery',
						'select',
						__( 'Delivery', 'smokyforms' ),
						array(
							'required' => true,
							'options'  => self::options(
								array(
									__( 'Pick up', 'smokyforms' )  => 0,
									__( 'Standard', 'smokyforms' ) => 5,
									__( 'Express', 'smokyforms' )  => 12,
								)
							),
						)
					),
					self::f( 'subtotal', 'calculation', __( 'Subtotal', 'smokyforms' ), array( 'formula' => '{qty_a} * 12 + {qty_b} * 18.5', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					self::f( 'discount', 'calculation', __( 'Discount (10% over 100)', 'smokyforms' ), array( 'formula' => 'if({subtotal} > 100, {subtotal} * 0.1, 0)', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					self::f( 'total', 'calculation', __( 'Total', 'smokyforms' ), array( 'formula' => '{subtotal} - {discount} + {delivery}', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
				),
				'settings'    => $confirm,
			),
			array(
				'key'         => 'booking',
				'name'        => __( 'Booking with nights', 'smokyforms' ),
				'description' => __( 'Arrival and departure dates give the number of nights and the price.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Booking request', 'smokyforms' ),
				'fields'      => array(
					self::f( 'arrival', 'date', __( 'Arrival', 'smokyforms' ), array( 'required' => true, 'width' => 'half' ) ),
					self::f( 'departure', 'date', __( 'Departure', 'smokyforms' ), array( 'required' => true, 'width' => 'half' ) ),
					self::f(
						'room',
						'radio',
						__( 'Room', 'smokyforms' ),
						array(
							'required' => true,
							'options'  => self::options(
								array(
									__( 'Standard – 80 per night', 'smokyforms' ) => 80,
									__( 'Suite – 140 per night', 'smokyforms' )   => 140,
								)
							),
						)
					),
					self::f( 'nights', 'calculation', __( 'Nights', 'smokyforms' ), array( 'formula' => 'max(days({arrival}, {departure}), 0)', 'decimals' => 0, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					self::f( 'price', 'calculation', __( 'Price', 'smokyforms' ), array( 'formula' => '{nights} * {room}', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
				),
				'settings'    => $confirm,
			),
			array(
				'key'         => 'shipping',
				'name'        => __( 'Price table', 'smokyforms' ),
				'description' => __( 'Shipping price from a table of zones and parcel sizes.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Shipping price', 'smokyforms' ),
				'fields'      => array(
					self::f(
						'zone',
						'select',
						__( 'Zone', 'smokyforms' ),
						array(
							'required' => true,
							'width'    => 'half',
							'options'  => self::options(
								array(
									__( 'Zone 1', 'smokyforms' ) => 0,
									__( 'Zone 2', 'smokyforms' ) => 0,
									__( 'Zone 3', 'smokyforms' ) => 0,
								)
							),
						)
					),
					self::f(
						'parcel',
						'select',
						__( 'Parcel', 'smokyforms' ),
						array(
							'required' => true,
							'width'    => 'half',
							'options'  => self::options(
								array(
									__( 'Small', 'smokyforms' )  => 0,
									__( 'Medium', 'smokyforms' ) => 0,
									__( 'Large', 'smokyforms' )  => 0,
								)
							),
						)
					),
					self::f( 'cost', 'calculation', __( 'Shipping price', 'smokyforms' ), array( 'formula' => 'lookup(prices, {zone}, {parcel})', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					$email,
				),
				'tables'      => array(
					array(
						'id'    => 'prices',
						'name'  => __( 'Shipping prices', 'smokyforms' ),
						'rows'  => array( __( 'Zone 1', 'smokyforms' ), __( 'Zone 2', 'smokyforms' ), __( 'Zone 3', 'smokyforms' ) ),
						'cols'  => array( __( 'Small', 'smokyforms' ), __( 'Medium', 'smokyforms' ), __( 'Large', 'smokyforms' ) ),
						'cells' => array( array( 5, 8, 12 ), array( 7, 11, 16 ), array( 10, 15, 22 ) ),
					),
				),
			),
			array(
				'key'         => 'bmi',
				'name'        => __( 'BMI calculator', 'smokyforms' ),
				'description' => __( 'Body mass index from height and weight.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'BMI calculator', 'smokyforms' ),
				'fields'      => array(
					self::f( 'height', 'number', __( 'Height (cm)', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'min' => 50, 'max' => 250, 'step' => '' ) ),
					self::f( 'weight', 'number', __( 'Weight (kg)', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'min' => 10, 'max' => 400, 'step' => '' ) ),
					self::f( 'bmi', 'calculation', __( 'Your BMI', 'smokyforms' ), array( 'formula' => 'if({height} > 0, {weight} / (({height} / 100) ^ 2), 0)', 'decimals' => 1, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
				),
				'settings'    => array(
					'notify'       => array( 'enabled' => false ),
					'submit_label' => __( 'Send', 'smokyforms' ),
				),
			),
			array(
				'key'         => 'loan',
				'name'        => __( 'Loan calculator', 'smokyforms' ),
				'description' => __( 'Monthly payment from amount, interest rate and term.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Loan calculator', 'smokyforms' ),
				'fields'      => array(
					self::f( 'amount', 'number', __( 'Loan amount', 'smokyforms' ), array( 'required' => true, 'default' => '10000', 'min' => 0, 'max' => '', 'step' => '' ) ),
					self::f( 'rate', 'number', __( 'Yearly interest rate (%)', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'default' => '5', 'min' => 0, 'max' => 100, 'step' => '' ) ),
					self::f( 'months', 'number', __( 'Term (months)', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'default' => '36', 'min' => 1, 'max' => 600, 'step' => 1 ) ),
					self::f( 'monthly', 'calculation', __( 'Monthly payment', 'smokyforms' ), array( 'formula' => 'if({rate} > 0, {amount} * ({rate} / 1200) / (1 - (1 + {rate} / 1200) ^ (-{months})), {amount} / max({months}, 1))', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
				),
				'settings'    => array(
					'notify'       => array( 'enabled' => false ),
					'submit_label' => __( 'Send', 'smokyforms' ),
				),
			),
			array(
				'key'         => 'feedback',
				'name'        => __( 'Customer feedback', 'smokyforms' ),
				'description' => __( 'Star rating with follow-up questions that depend on the rating.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Customer feedback', 'smokyforms' ),
				'fields'      => array(
					self::f( 'rating', 'rating', __( 'How would you rate your experience?', 'smokyforms' ), array( 'required' => true, 'max' => 5 ) ),
					self::f( 'liked', 'textarea', __( 'What did you like most?', 'smokyforms' ), array( 'logic' => self::when( 'rating', 'gt', '3' ) ) ),
					self::f( 'improve', 'textarea', __( 'What should we do better?', 'smokyforms' ), array( 'logic' => self::when( 'rating', 'lt', '4' ) ) ),
					self::f( 'recommend', 'radio', __( 'Would you recommend us to a friend?', 'smokyforms' ), array( 'options' => self::options( array( __( 'Yes', 'smokyforms' ) => 0, __( 'No', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'name', 'text', __( 'Name', 'smokyforms' ), array( 'width' => 'half' ) ),
					self::f( 'email', 'email', __( 'Email', 'smokyforms' ), array( 'width' => 'half' ) ),
				),
				'settings'    => array(
					'success_message' => __( 'Thank you for your feedback!', 'smokyforms' ),
				),
			),
			array(
				'key'         => 'nps',
				'name'        => __( 'Net Promoter Score survey', 'smokyforms' ),
				'description' => __( '0 to 10 recommendation score with a follow-up question that depends on the score.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Net Promoter Score survey', 'smokyforms' ),
				'fields'      => array(
					self::f( 'score', 'nps', __( 'How likely are you to recommend us to a friend or colleague?', 'smokyforms' ), array( 'required' => true, 'low_label' => __( 'Not at all likely', 'smokyforms' ), 'high_label' => __( 'Extremely likely', 'smokyforms' ) ) ),
					self::f( 'why_high', 'textarea', __( 'What do you like most about us?', 'smokyforms' ), array( 'logic' => self::when( 'score', 'gt', '8' ) ) ),
					self::f( 'why_low', 'textarea', __( 'What could we do better?', 'smokyforms' ), array( 'logic' => self::when( 'score', 'lt', '9' ) ) ),
					self::f( 'email', 'email', __( 'Email (optional)', 'smokyforms' ) ),
				),
				'settings'    => array(
					'success_message' => __( 'Thank you for your feedback!', 'smokyforms' ),
				),
			),
			array(
				'key'         => 'survey',
				'name'        => __( 'Satisfaction survey', 'smokyforms' ),
				'description' => __( 'A Likert scale, a ranking and an open question.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Satisfaction survey', 'smokyforms' ),
				'fields'      => array(
					self::f(
						'satisfaction',
						'likert',
						__( 'How much do you agree with these statements?', 'smokyforms' ),
						array(
							'required' => true,
							'rows'     => array( __( 'The service met my expectations.', 'smokyforms' ), __( 'The staff were helpful.', 'smokyforms' ), __( 'The price was fair.', 'smokyforms' ) ),
							'columns'  => array( __( 'Strongly disagree', 'smokyforms' ), __( 'Disagree', 'smokyforms' ), __( 'Neutral', 'smokyforms' ), __( 'Agree', 'smokyforms' ), __( 'Strongly agree', 'smokyforms' ) ),
						)
					),
					self::f( 'priorities', 'ranking', __( 'Rank these by how important they are to you.', 'smokyforms' ), array( 'items' => array( __( 'Quality', 'smokyforms' ), __( 'Price', 'smokyforms' ), __( 'Speed', 'smokyforms' ), __( 'Support', 'smokyforms' ) ) ) ),
					self::f( 'comments', 'textarea', __( 'Anything else you would like to tell us?', 'smokyforms' ) ),
				),
				'settings'    => array(
					'success_message' => __( 'Thank you for your feedback!', 'smokyforms' ),
				),
			),
			array(
				'key'         => 'application',
				'name'        => __( 'Job application', 'smokyforms' ),
				'description' => __( 'Two pages with a CV upload.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Job application', 'smokyforms' ),
				'fields'      => array(
					$name,
					self::f( 'email', 'email', __( 'Email', 'smokyforms' ), array( 'required' => true, 'width' => 'half' ) ),
					self::f( 'phone', 'phone', __( 'Phone', 'smokyforms' ), array( 'width' => 'half' ) ),
					self::f( 'step2', 'page', __( 'Your application', 'smokyforms' ), array( 'prev_label' => '', 'next_label' => '' ) ),
					self::f( 'position', 'text', __( 'Position you are applying for', 'smokyforms' ), array( 'required' => true ) ),
					self::f( 'cv', 'file', __( 'Your CV', 'smokyforms' ), array( 'required' => true, 'extensions' => 'pdf, doc, docx, odt', 'max_size' => 5, 'max_files' => 1, 'attach' => true ) ),
					self::f( 'letter', 'textarea', __( 'Cover letter', 'smokyforms' ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you! We received your application.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'event',
				'name'        => __( 'Event registration', 'smokyforms' ),
				'description' => __( 'Register several people at once; the total follows the tickets.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Event registration', 'smokyforms' ),
				'fields'      => array(
					$name,
					$email,
					self::f(
						'attendees',
						'repeater',
						__( 'Attendees', 'smokyforms' ),
						array(
							'required'  => true,
							'min_rows'  => 1,
							'max_rows'  => 10,
							'add_label' => __( 'Add a person', 'smokyforms' ),
							'subfields' => array(
								self::f( 'person', 'text', __( 'Full name', 'smokyforms' ), array( 'required' => true, 'width' => 'half' ) ),
								self::f( 'ticket', 'select', __( 'Ticket', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'options' => self::options( array( __( 'Adult – 25', 'smokyforms' ) => 25, __( 'Child – 10', 'smokyforms' ) => 10 ) ) ) ),
							),
						)
					),
					self::f( 'total', 'calculation', __( 'Total', 'smokyforms' ), array( 'formula' => '{attendees.ticket}', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
				),
				'settings'    => $confirm,
			),
			array(
				'key'         => 'donation',
				'name'        => __( 'Donation', 'smokyforms' ),
				'description' => __( 'A fixed or custom amount, one time or repeating.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Donation', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					self::f( 'amount', 'radio', __( 'Donation amount', 'smokyforms' ), array( 'required' => true, 'options' => self::options( array( '10' => 0, '25' => 0, '50' => 0, '100' => 0, __( 'Other', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'other_amount', 'number', __( 'Other amount', 'smokyforms' ), array( 'required' => true, 'min' => 1, 'step' => '', 'logic' => self::when( 'amount', 'is', __( 'Other', 'smokyforms' ) ) ) ),
					self::f( 'frequency', 'radio', __( 'How often?', 'smokyforms' ), array( 'required' => true, 'options' => self::options( array( __( 'One time', 'smokyforms' ) => 0, __( 'Monthly', 'smokyforms' ) => 0, __( 'Yearly', 'smokyforms' ) => 0 ) ) ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you for your generous support!', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'newsletter',
				'name'        => __( 'Newsletter signup', 'smokyforms' ),
				'description' => __( 'Collect email addresses with a consent checkbox.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Newsletter signup', 'smokyforms' ),
				'fields'      => array(
					self::f( 'first_name', 'text', __( 'First name', 'smokyforms' ) ),
					$email,
					self::f( 'interests', 'checkbox', __( 'What would you like to hear about?', 'smokyforms' ), array( 'options' => self::options( array( __( 'News', 'smokyforms' ) => 0, __( 'Offers', 'smokyforms' ) => 0, __( 'Events', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'agree', 'consent', __( 'Consent', 'smokyforms' ), array( 'required' => true, 'text' => __( 'I agree to receive emails and can unsubscribe at any time.', 'smokyforms' ) ) ),
				),
				'settings'    => array( 'success_message' => __( 'You are subscribed. Thank you!', 'smokyforms' ) ),
			),
			array(
				'key'         => 'membership',
				'name'        => __( 'Membership application', 'smokyforms' ),
				'description' => __( 'Contact details, address and the kind of membership.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Membership application', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					$phone,
					self::f( 'address', 'address', __( 'Address', 'smokyforms' ), array( 'line2' => true, 'state' => true, 'country' => true ) ),
					self::f( 'type', 'radio', __( 'Membership type', 'smokyforms' ), array( 'required' => true, 'options' => self::options( array( __( 'Individual', 'smokyforms' ) => 0, __( 'Family', 'smokyforms' ) => 0, __( 'Student', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'why', 'textarea', __( 'Why would you like to join?', 'smokyforms' ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you! We received your application.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'consent',
				'name'        => __( 'Consent form', 'smokyforms' ),
				'description' => __( 'A statement to read, a checkbox, a signature and a date.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Consent form', 'smokyforms' ),
				'fields'      => array(
					self::f( 'statement', 'html', __( 'Statement', 'smokyforms' ), array( 'content' => __( 'Write the statement that people must read here.', 'smokyforms' ) ) ),
					$name,
					$email,
					self::f( 'agree', 'consent', __( 'Consent', 'smokyforms' ), array( 'required' => true, 'text' => __( 'I have read and agree to the statement above.', 'smokyforms' ) ) ),
					self::f( 'signature', 'signature', __( 'Signature', 'smokyforms' ), array( 'required' => true, 'width' => 'two-thirds' ) ),
					self::f( 'date', 'date', __( 'Date', 'smokyforms' ), array( 'required' => true, 'width' => 'third' ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you. Your consent has been recorded.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'testimonial',
				'name'        => __( 'Testimonial', 'smokyforms' ),
				'description' => __( 'A rating and a few words from your customers.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Testimonial', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					self::f( 'rating', 'rating', __( 'How would you rate us?', 'smokyforms' ), array( 'required' => true, 'max' => 5 ) ),
					self::f( 'testimonial', 'textarea', __( 'Your testimonial', 'smokyforms' ), array( 'required' => true ) ),
					self::f( 'publish', 'consent', __( 'Consent', 'smokyforms' ), array( 'text' => __( 'You may publish my testimonial on your website.', 'smokyforms' ) ) ),
				),
				'settings'    => array( 'success_message' => __( 'Thank you for your testimonial!', 'smokyforms' ) ),
			),
			array(
				'key'         => 'contest',
				'name'        => __( 'Contest entry', 'smokyforms' ),
				'description' => __( 'Entries with a consent to the contest rules.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Contest entry', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					$phone,
					self::f( 'entry', 'textarea', __( 'Your entry', 'smokyforms' ), array( 'required' => true ) ),
					self::f( 'rules', 'consent', __( 'Consent', 'smokyforms' ), array( 'required' => true, 'text' => __( 'I accept the contest rules.', 'smokyforms' ) ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Your entry has been received. Good luck!', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'gift',
				'name'        => __( 'Gift certificate order', 'smokyforms' ),
				'description' => __( 'The amount, the recipient and a personal message.', 'smokyforms' ),
				'calc'        => true,
				'title'       => __( 'Gift certificate order', 'smokyforms' ),
				'fields'      => array(
					self::f( 'amount', 'radio', __( 'Amount', 'smokyforms' ), array( 'required' => true, 'options' => self::options( array( '25' => 25, '50' => 50, '100' => 100 ) ) ) ),
					self::f( 'total', 'calculation', __( 'Total', 'smokyforms' ), array( 'formula' => '{amount}', 'decimals' => 2, 'prefix' => '', 'suffix' => '', 'visible' => true ) ),
					self::f( 'recipient', 'text', __( 'Recipient name', 'smokyforms' ), array( 'required' => true, 'width' => 'half' ) ),
					self::f( 'recipient_email', 'email', __( 'Recipient email', 'smokyforms' ), array( 'required' => true, 'width' => 'half' ) ),
					self::f( 'note', 'textarea', __( 'Personal message', 'smokyforms' ) ),
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
				),
				'settings'    => $confirm,
			),
			array(
				'key'         => 'webinar',
				'name'        => __( 'Webinar registration', 'smokyforms' ),
				'description' => __( 'Name, email, company and a question for the speaker.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Webinar registration', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					self::f( 'company', 'text', __( 'Company', 'smokyforms' ) ),
					self::f( 'source', 'select', __( 'How did you hear about us?', 'smokyforms' ), array( 'options' => self::options( array( __( 'Search engine', 'smokyforms' ) => 0, __( 'Social media', 'smokyforms' ) => 0, __( 'Friend or colleague', 'smokyforms' ) => 0, __( 'Other', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'question', 'textarea', __( 'A question for the speaker', 'smokyforms' ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'You are registered. We will send you the details by email.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'support',
				'name'        => __( 'Support request', 'smokyforms' ),
				'description' => __( 'Topic, priority, a description and a screenshot.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Support request', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					self::f( 'topic', 'select', __( 'Topic', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'options' => self::options( array( __( 'Billing', 'smokyforms' ) => 0, __( 'Technical problem', 'smokyforms' ) => 0, __( 'Account', 'smokyforms' ) => 0, __( 'Other', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'priority', 'radio', __( 'Priority', 'smokyforms' ), array( 'width' => 'half', 'options' => self::options( array( __( 'Low', 'smokyforms' ) => 0, __( 'Normal', 'smokyforms' ) => 0, __( 'High', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'subject', 'text', __( 'Subject', 'smokyforms' ), array( 'required' => true ) ),
					$message,
					self::f( 'screenshot', 'file', __( 'Screenshot', 'smokyforms' ), array( 'extensions' => 'jpg,jpeg,png,gif,pdf', 'max_files' => 3, 'max_size' => 5 ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you! We received your request and will reply soon.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'course',
				'name'        => __( 'Course registration', 'smokyforms' ),
				'description' => __( 'Choose a course and a preferred time.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Course registration', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					$phone,
					self::f( 'course', 'select', __( 'Course', 'smokyforms' ), array( 'required' => true, 'options' => self::options( array( __( 'Beginner course', 'smokyforms' ) => 0, __( 'Intermediate course', 'smokyforms' ) => 0, __( 'Advanced course', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'schedule', 'radio', __( 'Preferred time', 'smokyforms' ), array( 'options' => self::options( array( __( 'Weekdays', 'smokyforms' ) => 0, __( 'Evenings', 'smokyforms' ) => 0, __( 'Weekends', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'notes', 'textarea', __( 'Anything we should know?', 'smokyforms' ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you! We received your registration.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'project',
				'name'        => __( 'Project inquiry', 'smokyforms' ),
				'description' => __( 'Project type, budget, start date and details.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Project inquiry', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					self::f( 'company', 'text', __( 'Company', 'smokyforms' ) ),
					self::f( 'type', 'select', __( 'Project type', 'smokyforms' ), array( 'required' => true, 'width' => 'half', 'options' => self::options( array( __( 'New website', 'smokyforms' ) => 0, __( 'Redesign', 'smokyforms' ) => 0, __( 'Online shop', 'smokyforms' ) => 0, __( 'Other', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'start', 'date', __( 'Desired start date', 'smokyforms' ), array( 'width' => 'half' ) ),
					self::f( 'budget', 'radio', __( 'Budget', 'smokyforms' ), array( 'options' => self::options( array( '< 1,000' => 0, '1,000 – 5,000' => 0, '5,000 – 10,000' => 0, '> 10,000' => 0 ) ) ) ),
					self::f( 'details', 'textarea', __( 'Project details', 'smokyforms' ), array( 'required' => true ) ),
					self::f( 'brief', 'file', __( 'Brief (optional)', 'smokyforms' ), array( 'extensions' => 'pdf,doc,docx,jpg,png', 'max_files' => 2, 'max_size' => 5 ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you! We will study your project and get back to you.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'sponsorship',
				'name'        => __( 'Sponsorship request', 'smokyforms' ),
				'description' => __( 'For organizations that would like to sponsor you.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Sponsorship request', 'smokyforms' ),
				'fields'      => array(
					self::f( 'organization', 'text', __( 'Organization', 'smokyforms' ), array( 'required' => true ) ),
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					array_merge( $phone, array( 'width' => 'half' ) ),
					self::f( 'website', 'url', __( 'Website', 'smokyforms' ), array( 'width' => 'half' ) ),
					self::f( 'package', 'select', __( 'Package', 'smokyforms' ), array( 'options' => self::options( array( __( 'Bronze', 'smokyforms' ) => 0, __( 'Silver', 'smokyforms' ) => 0, __( 'Gold', 'smokyforms' ) => 0 ) ) ) ),
					self::f( 'about', 'textarea', __( 'Tell us about your organization', 'smokyforms' ), array( 'required' => true ) ),
				),
				'settings'    => array_merge( $confirm, array( 'success_message' => __( 'Thank you! We will contact you about the sponsorship.', 'smokyforms' ) ) ),
			),
			array(
				'key'         => 'quiz',
				'name'        => __( 'Quiz', 'smokyforms' ),
				'description' => __( 'Right answers, points and a pass mark. The visitor sees the score.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Quiz', 'smokyforms' ),
				'fields'      => array(
					$name,
					self::f( 'q1', 'radio', __( 'What is the capital of France?', 'smokyforms' ), array( 'required' => true, 'options' => array( array( 'label' => 'Paris', 'calc' => 0, 'selected' => false, 'correct' => true ), array( 'label' => 'Rome', 'calc' => 0, 'selected' => false ), array( 'label' => 'Madrid', 'calc' => 0, 'selected' => false ) ) ) ),
					self::f( 'q2', 'checkbox', __( 'Which of these numbers are prime?', 'smokyforms' ), array( 'points' => 2, 'options' => array( array( 'label' => '2', 'calc' => 0, 'selected' => false, 'correct' => true ), array( 'label' => '4', 'calc' => 0, 'selected' => false ), array( 'label' => '7', 'calc' => 0, 'selected' => false, 'correct' => true ), array( 'label' => '9', 'calc' => 0, 'selected' => false ) ) ) ),
					self::f( 'q3', 'select', __( 'How many days are there in a week?', 'smokyforms' ), array( 'required' => true, 'options' => array( array( 'label' => '5', 'calc' => 0, 'selected' => false ), array( 'label' => '7', 'calc' => 0, 'selected' => false, 'correct' => true ), array( 'label' => '10', 'calc' => 0, 'selected' => false ) ) ) ),
				),
				'settings'    => array(
					'success_message' => __( 'You scored {quiz_score} of {quiz_total} points ({quiz_percent}%). {quiz_result}', 'smokyforms' ),
					'quiz'            => array( 'enabled' => true, 'pass' => 60 ),
				),
			),
			array(
				'key'         => 'location',
				'name'        => __( 'Delivery location', 'smokyforms' ),
				'description' => __( 'Linked dropdowns: the city list follows the country.', 'smokyforms' ),
				'calc'        => false,
				'title'       => __( 'Delivery location', 'smokyforms' ),
				'fields'      => array(
					array_merge( $name, array( 'width' => 'half' ) ),
					array_merge( $email, array( 'width' => 'half' ) ),
					self::f( 'place', 'chained', __( 'Where should we deliver?', 'smokyforms' ), array( 'required' => true, 'levels' => array( __( 'Country', 'smokyforms' ), __( 'City', 'smokyforms' ) ), 'paths' => array( 'Germany > Berlin', 'Germany > Munich', 'France > Paris', 'France > Lyon', 'Italy > Rome', 'Italy > Milan' ) ) ),
					self::f( 'street', 'text', __( 'Street address', 'smokyforms' ), array( 'required' => true ) ),
				),
				'settings'    => $confirm,
			),
		);

		foreach ( $templates as &$t ) {
			$t['tables']   = $t['tables'] ?? array();
			$settings      = array_replace_recursive( Forms::default_settings(), $t['settings'] ?? array() );
			$t['settings'] = $settings;
		}
		return apply_filters( 'smokyforms_templates', $templates );
	}
}
