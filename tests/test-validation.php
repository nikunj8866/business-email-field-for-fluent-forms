<?php
/**
 * Tests for Validation and Domain_Rules.
 *
 * @package BusinessEmailFieldForFluentForms
 */

use BusinessEmailFieldForFluentForms\Domain_Rules;
use BusinessEmailFieldForFluentForms\Validation;
use PHPUnit\Framework\TestCase;

/**
 * Submission checks through the fluentform/validate_input_item_input_email filter.
 */
class Test_Validation extends TestCase {

	const BLOCKED_MESSAGE = 'Please use your business email address. Personal email providers are not accepted.';

	/**
	 * Resets hooks and cached lists.
	 */
	protected function setUp(): void {
		befff_test_reset_hooks();
		Domain_Rules::reset();
	}

	/**
	 * Builds the field Fluent Forms passes to the filter.
	 *
	 * @param array $settings Field settings.
	 * @return array
	 */
	private function field( array $settings = array( 'befff_business_only' => 'yes' ) ) {
		return array(
			'element' => 'input_email',
			'name'    => 'email',
			'raw'     => array(
				'element'  => 'input_email',
				'settings' => $settings,
			),
		);
	}

	/**
	 * Runs the filter for one submitted value.
	 *
	 * @param mixed $value    Submitted value.
	 * @param array $field    Field.
	 * @param mixed $error    Error from earlier filters.
	 * @param array $errors   Errors from Fluent Forms' own rules.
	 * @return mixed
	 */
	private function submit( $value, $field = null, $error = '', $errors = array() ) {
		return Validation::validate( $error, $field ?? $this->field(), array( 'email' => $value ), array(), new BEFFF_Test_Form( 42 ), $errors );
	}

	/**
	 * Personal and disposable domains are rejected; business domains pass.
	 */
	public function test_blocks_personal_domains() {
		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), $this->submit( 'jane@gmail.com' ) );
		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), $this->submit( 'boss@mailinator.com' ) );
		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), $this->submit( ' JANE@YAHOO.COM ' ) );
		$this->assertSame( '', $this->submit( 'jane@acme-corp.example' ) );
	}

	/**
	 * Fields without Business Email Only are not checked.
	 */
	public function test_ignores_fields_without_the_setting() {
		$this->assertSame( '', $this->submit( 'jane@gmail.com', $this->field( array() ) ) );
		$this->assertSame( '', $this->submit( 'jane@gmail.com', $this->field( array( 'befff_business_only' => 'no' ) ) ) );
		$this->assertSame( array(), befff_test_calls( 'befff_after_validate_business_email' ) );
	}

	/**
	 * Empty values are left to Fluent Forms' required rule.
	 */
	public function test_ignores_empty_values() {
		$this->assertSame( '', $this->submit( '' ) );
		$this->assertSame( '', $this->submit( null ) );
		$this->assertSame( array(), befff_test_calls( 'befff_after_validate_business_email' ) );
	}

	/**
	 * A field that already failed another check keeps that error, and is
	 * not checked again.
	 */
	public function test_keeps_earlier_errors() {
		$unique = array( 'unique' => 'Email address need to be unique.' );

		$this->assertSame( $unique, $this->submit( 'jane@gmail.com', null, $unique ) );
		$this->assertSame( '', $this->submit( 'jane@gmail.com', null, '', array( 'email' => array( 'email' => 'This field must contain a valid email' ) ) ) );
		$this->assertSame( array(), befff_test_calls( 'befff_after_validate_business_email' ) );
	}

	/**
	 * The field's "Always Allow" list accepts listed domains, one per line.
	 */
	public function test_always_allow_list() {
		$field = $this->field(
			array(
				'befff_business_only'   => 'yes',
				'befff_allowed_domains' => "Gmail.com\n\n  yahoo.com  ",
			)
		);

		$this->assertSame( '', $this->submit( 'jane@gmail.com', $field ) );
		$this->assertSame( '', $this->submit( 'jane@yahoo.com', $field ) );
		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), $this->submit( 'jane@outlook.com', $field ) );
	}

	/**
	 * The field's own message replaces the default; an empty one falls back.
	 */
	public function test_field_message() {
		$own = $this->field(
			array(
				'befff_business_only' => 'yes',
				'befff_message'       => '  <b>Work email only, please.</b> ',
			)
		);

		$this->assertSame( array( 'business_email' => 'Work email only, please.' ), $this->submit( 'jane@gmail.com', $own ) );

		$empty = $this->field(
			array(
				'befff_business_only' => 'yes',
				'befff_message'       => '   ',
			)
		);

		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), $this->submit( 'jane@gmail.com', $empty ) );
	}

	/**
	 * A value this plugin can't check gets the field's email message.
	 */
	public function test_invalid_value_uses_field_email_message() {
		$field = $this->field(
			array(
				'befff_business_only' => 'yes',
				'validation_rules'    => array(
					'email' => array(
						'value'          => false,
						'message'        => 'Own email message',
						'global'         => false,
						'global_message' => 'Global email message',
					),
				),
			)
		);

		$this->assertSame( array( 'business_email' => 'Own email message' ), $this->submit( 'not-an-email', $field ) );

		$field['raw']['settings']['validation_rules']['email']['global'] = true;
		$this->assertSame( array( 'business_email' => 'Global email message' ), $this->submit( 'not-an-email', $field ) );

		$this->assertSame( array( 'business_email' => 'Please enter a valid email address.' ), $this->submit( 'not-an-email' ) );
	}

	/**
	 * Domain filters at each scope, with field beating form beating global.
	 */
	public function test_domain_filters() {
		add_filter(
			'befff_allowed_domains',
			function ( $domains ) {
				$domains[] = 'gmail.com';
				return $domains;
			}
		);
		add_filter(
			'befff_form_blocked_domains',
			function ( $domains, $form_id ) {
				if ( 42 === $form_id ) {
					$domains[] = 'gmail.com';
					$domains[] = 'competitor.example';
				}
				return $domains;
			},
			10,
			2
		);
		add_filter(
			'befff_field_allowed_domains',
			function ( $domains, $form_id, $field_name ) {
				if ( 'email' === $field_name ) {
					$domains[] = 'competitor.example';
				}
				return $domains;
			},
			10,
			3
		);

		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), $this->submit( 'jane@gmail.com' ), 'form block beats global allow' );
		$this->assertSame( '', $this->submit( 'jane@competitor.example' ), 'field allow beats form block' );
	}

	/**
	 * The final filter can reject or accept, and rejections get their own message filter.
	 */
	public function test_validate_filter_and_messages() {
		add_filter(
			'befff_validate_business_email',
			function ( $is_valid, $email, $domain ) {
				return 'acme-corp.example' === $domain ? false : $is_valid;
			},
			10,
			3
		);
		add_filter(
			'befff_validation_message',
			function () {
				return 'Rejected by custom code.';
			}
		);

		$this->assertSame( array( 'business_email' => 'Rejected by custom code.' ), $this->submit( 'jane@acme-corp.example' ) );
		$this->assertSame(
			array( array( self::BLOCKED_MESSAGE, 'jane@acme-corp.example', 'acme-corp.example', 42, 'email' ) ),
			befff_test_calls( 'befff_validation_message' )
		);
	}

	/**
	 * The action fires once per checked field, without the email address.
	 */
	public function test_after_validate_action() {
		$this->submit( 'jane@gmail.com' );
		$this->submit( 'jane@acme-corp.example' );
		$this->submit( 'not-an-email' );

		$this->assertSame(
			array(
				array( 'gmail.com', 'blocked', 42, 'email' ),
				array( 'acme-corp.example', 'valid', 42, 'email' ),
				array( '', 'invalid', 42, 'email' ),
			),
			befff_test_calls( 'befff_after_validate_business_email' )
		);
	}

	/**
	 * Unexpected arguments don't cause errors.
	 */
	public function test_bad_input() {
		$this->assertSame( 'x', Validation::validate( 'x', null, null ) );
		$this->assertSame( '', Validation::validate( '', 'not an array', array() ) );
		$this->assertSame( '', Validation::validate( '', array( 'raw' => array( 'settings' => array( 'befff_business_only' => 'yes' ) ) ), array() ) );
		$this->assertSame( array( 'business_email' => self::BLOCKED_MESSAGE ), Validation::validate( '', $this->field(), array( 'email' => 'jane@gmail.com' ), array(), null ) );
	}
}
