<?php
/**
 * Validation error messages.
 *
 * @package BusinessEmailFieldForFluentForms
 */

namespace BusinessEmailFieldForFluentForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Provides error messages and applies the message filters.
 *
 * Message order for a rejected address: the field's "Business Email: Error
 * Message" setting, then the built-in default, then the filter. For an address
 * this plugin can't check: the field's own email validation message, then the
 * filter.
 */
final class Messages {

	const INVALID    = 'invalid';
	const BLOCKED    = 'blocked';
	const VALIDATION = 'validation';

	/**
	 * Returns the error message for a failed validation.
	 *
	 * Applies one filter, once.
	 *
	 * @param string $type       One of the class constants.
	 * @param string $email      Submitted email address.
	 * @param string $domain     Normalized domain, or empty string for invalid errors.
	 * @param int    $form_id    Form ID.
	 * @param string $field_name Field name.
	 * @param array  $settings   Field settings.
	 * @return string Plain-text message.
	 */
	public static function get( $type, $email, $domain, $form_id, $field_name, array $settings ) {
		$base = self::get_base_message( $type, $settings );

		switch ( $type ) {
			case self::INVALID:
				/**
				 * Filters the message shown when the value is not an address
				 * this plugin can check, for example a domain without a
				 * top-level domain, or any value when the field's own email
				 * validation is turned off.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Submitted value.
				 * @param string $domain     Always an empty string.
				 * @param int    $form_id    Form ID.
				 * @param string $field_name Field name.
				 */
				$message = apply_filters( 'befff_invalid_email_message', $base, $email, $domain, $form_id, $field_name );
				break;

			case self::BLOCKED:
				/**
				 * Filters the message shown when a domain rule blocks the domain.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Submitted email address.
				 * @param string $domain     Normalized domain.
				 * @param int    $form_id    Form ID.
				 * @param string $field_name Field name.
				 */
				$message = apply_filters( 'befff_blocked_domain_message', $base, $email, $domain, $form_id, $field_name );
				break;

			default:
				/**
				 * Filters the message shown when `befff_validate_business_email`
				 * rejects a domain that no rule blocked.
				 *
				 * @since 1.0.0
				 *
				 * @param string $message    Message.
				 * @param string $email      Submitted email address.
				 * @param string $domain     Normalized domain.
				 * @param int    $form_id    Form ID.
				 * @param string $field_name Field name.
				 */
				$message = apply_filters( 'befff_validation_message', $base, $email, $domain, $form_id, $field_name );
		}

		if ( ! is_string( $message ) ) {
			return $base;
		}

		$message = trim( wp_strip_all_tags( $message ) );

		return '' === $message ? $base : $message;
	}

	/**
	 * Returns the message before filters.
	 *
	 * @param string $type     One of the class constants.
	 * @param array  $settings Field settings.
	 * @return string
	 */
	public static function get_base_message( $type, array $settings ) {
		if ( self::INVALID === $type ) {
			return self::clean( self::email_rule_message( $settings ), __( 'Please enter a valid email address.', 'business-email-field-for-fluent-forms' ) );
		}

		$default = self::get_default();

		return isset( $settings[ Editor::MESSAGE ] ) ? self::clean( $settings[ Editor::MESSAGE ], $default ) : $default;
	}

	/**
	 * Returns the default message for a rejected address.
	 *
	 * @return string
	 */
	public static function get_default() {
		return __( 'Please use your business email address. Personal email providers are not accepted.', 'business-email-field-for-fluent-forms' );
	}

	/**
	 * Returns the field's own email validation message, the global one when
	 * the field uses it.
	 *
	 * @param array $settings Field settings.
	 * @return mixed
	 */
	private static function email_rule_message( array $settings ) {
		$rule = isset( $settings['validation_rules']['email'] ) && is_array( $settings['validation_rules']['email'] )
			? $settings['validation_rules']['email']
			: array();

		if ( ! empty( $rule['global'] ) && ! empty( $rule['global_message'] ) ) {
			return $rule['global_message'];
		}

		return isset( $rule['message'] ) ? $rule['message'] : '';
	}

	/**
	 * Returns a message as plain text, or the fallback when it is empty.
	 *
	 * @param mixed  $message  Message.
	 * @param string $fallback Fallback.
	 * @return string
	 */
	private static function clean( $message, $fallback ) {
		if ( ! is_string( $message ) ) {
			return $fallback;
		}

		$message = trim( wp_strip_all_tags( $message ) );

		return '' === $message ? $fallback : $message;
	}
}
