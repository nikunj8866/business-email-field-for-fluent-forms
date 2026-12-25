<?php
/**
 * Fluent Forms validation adapter.
 *
 * @package BusinessEmailFieldForFluentForms
 */

namespace BusinessEmailFieldForFluentForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Validates Email fields that have Business Email Only turned on, through
 * Fluent Forms' `fluentform/validate_input_item_input_email` filter.
 */
final class Validation {

	const RESULT_VALID    = 'valid';
	const RESULT_INVALID  = 'invalid';
	const RESULT_BLOCKED  = 'blocked';
	const RESULT_REJECTED = 'rejected';

	/**
	 * Key of this plugin's error in the field's error list.
	 */
	const ERROR_KEY = 'business_email';

	/**
	 * Checks one Email field.
	 *
	 * Fluent Forms runs its own rules (required, email) first and passes their
	 * errors in `$errors`. A field that already has an error is left alone, so
	 * the visitor sees one message at a time.
	 *
	 * @param mixed $error     Error so far for this field: empty, a string or
	 *                         an array of messages.
	 * @param mixed $field     Field, with `name` and `raw` (the saved field).
	 * @param mixed $form_data Submitted values, by field name.
	 * @param mixed $fields    All fields of the form.
	 * @param mixed $form      Form.
	 * @param mixed $errors    Errors from Fluent Forms' own rules, by field name.
	 * @return mixed The error for this field.
	 */
	public static function validate( $error, $field, $form_data, $fields = array(), $form = null, $errors = array() ) {
		if ( ! empty( $error ) || ! is_array( $field ) ) {
			return $error;
		}

		$settings = isset( $field['raw']['settings'] ) && is_array( $field['raw']['settings'] ) ? $field['raw']['settings'] : array();

		if ( ! isset( $settings[ Editor::BUSINESS_ONLY ] ) || 'yes' !== $settings[ Editor::BUSINESS_ONLY ] ) {
			return $error;
		}

		$field_name = isset( $field['name'] ) && is_string( $field['name'] ) ? $field['name'] : '';

		if ( '' === $field_name || ( is_array( $errors ) && ! empty( $errors[ $field_name ] ) ) ) {
			return $error;
		}

		$form_id = is_object( $form ) && isset( $form->id ) ? (int) $form->id : 0;
		$value   = is_array( $form_data ) && isset( $form_data[ $field_name ] ) ? $form_data[ $field_name ] : '';

		$check = self::check( $value, $form_id, $field_name, $settings );

		if ( null === $check ) {
			return $error;
		}

		/**
		 * Fires once after an Email field with Business Email Only is checked.
		 *
		 * Does not fire for empty values or fields Fluent Forms already
		 * rejected. Use it for logging or integrations; it cannot change the
		 * result. The submitted email address is never passed.
		 *
		 * @since 1.0.0
		 *
		 * @param string $domain     Normalized domain, or an empty string for `invalid`.
		 * @param string $status     `valid`, `invalid`, `blocked` or `rejected`.
		 * @param int    $form_id    Form ID.
		 * @param string $field_name Field name.
		 */
		do_action( 'befff_after_validate_business_email', $check['domain'], $check['result'], $form_id, $field_name );

		if ( '' === $check['message'] ) {
			return $error;
		}

		return array( self::ERROR_KEY => $check['message'] );
	}

	/**
	 * Runs the validation sequence for a submitted value.
	 *
	 * Independent of Fluent Forms objects so it can be tested on its own.
	 *
	 * @param mixed  $value      Submitted value.
	 * @param int    $form_id    Form ID.
	 * @param string $field_name Field name.
	 * @param array  $settings   Field settings.
	 * @return array{result: string, domain: string, message: string}|null
	 *         Null for an empty value. `message` is empty when valid.
	 */
	public static function check( $value, $form_id, $field_name, array $settings ) {
		Domain_Rules::remember_field( $form_id, $field_name, $settings );

		$check = Domain_Rules::checker()->check( $value, false, $form_id, $field_name );

		if ( null === $check ) {
			return null;
		}

		switch ( $check['result'] ) {
			case self::RESULT_VALID:
				return self::outcome( self::RESULT_VALID, $check['domain'], '' );

			case self::RESULT_INVALID:
				$type = Messages::INVALID;
				break;

			case self::RESULT_BLOCKED:
				$type = Messages::BLOCKED;
				break;

			default:
				$type = Messages::VALIDATION;
		}

		return self::outcome(
			$check['result'],
			$check['domain'],
			Messages::get( $type, $check['email'], $check['domain'], $form_id, $field_name, $settings )
		);
	}

	/**
	 * Builds a check outcome.
	 *
	 * @param string $result  Result code.
	 * @param string $domain  Normalized domain or empty string.
	 * @param string $message Error message or empty string.
	 * @return array{result: string, domain: string, message: string}
	 */
	private static function outcome( $result, $domain, $message ) {
		return array(
			'result'  => $result,
			'domain'  => $domain,
			'message' => $message,
		);
	}
}
