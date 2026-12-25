<?php
/**
 * Domain rules for Fluent Forms forms.
 *
 * @package BusinessEmailFieldForFluentForms
 */

namespace BusinessEmailFieldForFluentForms;

use BusinessEmailFieldForFluentForms\Core\Domain_Rule_Resolver;
use BusinessEmailFieldForFluentForms\Core\Domain_Validator;
use BusinessEmailFieldForFluentForms\Core\Email_Checker;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Connects the shared domain rules and email check to this plugin's hooks and
 * field settings.
 *
 * Scopes are checked from most to least specific: field, form, global. Within
 * a scope, an allowed domain wins over a blocked domain. Lists are built once
 * per request.
 */
final class Domain_Rules {

	/**
	 * Checker built for this request.
	 *
	 * @var Email_Checker|null
	 */
	private static $checker = null;

	/**
	 * "Always allow" domains from field settings, keyed "form_id|field_name".
	 *
	 * @var array<string, string[]>
	 */
	private static $field_allowed = array();

	/**
	 * Returns the email checker, building it on first use.
	 *
	 * @return Email_Checker
	 */
	public static function checker() {
		if ( null === self::$checker ) {
			self::$checker = new Email_Checker(
				new Domain_Rule_Resolver( array( __CLASS__, 'get_domains' ) ),
				array(
					'policy' => array( __CLASS__, 'apply_policy' ),
				)
			);
		}

		return self::$checker;
	}

	/**
	 * Stores a field's "always allow" setting for the field-scope list.
	 *
	 * Call before checking a value of that field.
	 *
	 * @param int    $form_id    Form ID.
	 * @param string $field_name Field name.
	 * @param array  $settings   Field settings.
	 * @return void
	 */
	public static function remember_field( $form_id, $field_name, array $settings ) {
		$text = isset( $settings[ Editor::ALLOWED_DOMAINS ] ) ? $settings[ Editor::ALLOWED_DOMAINS ] : '';

		self::$field_allowed[ (int) $form_id . '|' . (string) $field_name ] = Domain_Validator::parse_list( $text );
	}

	/**
	 * Resolves the rule for a domain.
	 *
	 * @param string $domain     Normalized domain.
	 * @param int    $form_id    Form ID.
	 * @param string $field_name Field name.
	 * @return array{decision: string, scope: string, domain: string}
	 */
	public static function resolve( $domain, $form_id, $field_name ) {
		return self::checker()->resolver()->resolve( $domain, $form_id, $field_name );
	}

	/**
	 * Clears lists and field settings stored during this request.
	 *
	 * Intended for tests and long-running processes.
	 *
	 * @return void
	 */
	public static function reset() {
		self::$checker       = null;
		self::$field_allowed = array();
	}

	/**
	 * Supplies a domain list through this plugin's settings and filters.
	 *
	 * @param string[] $defaults  Predefined list for the global blocked list, empty otherwise.
	 * @param string   $type      `allowed` or `blocked`.
	 * @param string   $scope     `field`, `form` or `global`.
	 * @param int      $form_id   Form ID.
	 * @param string   $field_key Field name.
	 * @return mixed Filtered list. The resolver ignores non-array values.
	 */
	public static function get_domains( $defaults, $type, $scope, $form_id, $field_key ) {
		$blocked    = ( Domain_Rule_Resolver::BLOCKED === $type );
		$field_name = (string) $field_key;

		switch ( $scope ) {
			case 'field':
				if ( $blocked ) {
					/**
					 * Filters the blocked domains for one field of one form.
					 *
					 * Runs once per request, form and field, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains    Domains. Empty by default.
					 * @param int      $form_id    Form ID.
					 * @param string   $field_name Field name.
					 */
					return apply_filters( 'befff_field_blocked_domains', $defaults, $form_id, $field_name );
				}

				$key      = $form_id . '|' . $field_name;
				$defaults = isset( self::$field_allowed[ $key ] ) ? self::$field_allowed[ $key ] : array();

				/**
				 * Filters the allowed domains for one field of one form.
				 *
				 * Runs once per request, form and field, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains    Domains from the field's "Always Allow" setting.
				 * @param int      $form_id    Form ID.
				 * @param string   $field_name Field name.
				 */
				return apply_filters( 'befff_field_allowed_domains', $defaults, $form_id, $field_name );

			case 'form':
				if ( $blocked ) {
					/**
					 * Filters the blocked domains for one form.
					 *
					 * Runs once per request and form, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains Domains. Empty by default.
					 * @param int      $form_id Form ID.
					 */
					return apply_filters( 'befff_form_blocked_domains', $defaults, $form_id );
				}

				/**
				 * Filters the allowed domains for one form.
				 *
				 * Runs once per request and form, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 * @param int      $form_id Form ID.
				 */
				return apply_filters( 'befff_form_allowed_domains', $defaults, $form_id );

			default:
				if ( $blocked ) {
					/**
					 * Filters the global blocked domains: the predefined list of
					 * free, personal and temporary email domains.
					 *
					 * Runs once per request, during validation.
					 *
					 * @since 1.0.0
					 *
					 * @param string[] $domains Domains.
					 */
					return apply_filters( 'befff_blocked_domains', $defaults );
				}

				/**
				 * Filters the global allowed domains.
				 *
				 * Runs once per request, during validation.
				 *
				 * @since 1.0.0
				 *
				 * @param string[] $domains Domains. Empty by default.
				 */
				return apply_filters( 'befff_allowed_domains', $defaults );
		}
	}

	/**
	 * Gives the `befff_validate_business_email` filter the final say on a
	 * syntactically valid email.
	 *
	 * @param bool   $is_valid  Result of the domain rules.
	 * @param string $email     Submitted email address.
	 * @param string $domain    Normalized domain.
	 * @param int    $form_id   Form ID.
	 * @param string $field_key Field name.
	 * @return bool
	 */
	public static function apply_policy( $is_valid, $email, $domain, $form_id, $field_key ) {
		/**
		 * Filters the domain-policy result for a syntactically valid email.
		 *
		 * Runs after the domain rules are resolved, only for fields with
		 * Business Email Only turned on. It does not run for empty or
		 * malformed values, so it cannot make them valid.
		 *
		 * @since 1.0.0
		 *
		 * @param bool   $is_valid   Result of the domain rules.
		 * @param string $email      Submitted email address.
		 * @param string $domain     Normalized domain.
		 * @param int    $form_id    Form ID.
		 * @param string $field_name Field name.
		 */
		return (bool) apply_filters( 'befff_validate_business_email', $is_valid, $email, $domain, $form_id, (string) $field_key );
	}
}
