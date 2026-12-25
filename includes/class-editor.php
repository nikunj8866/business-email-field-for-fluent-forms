<?php
/**
 * Fluent Forms editor settings.
 *
 * @package BusinessEmailFieldForFluentForms
 */

namespace BusinessEmailFieldForFluentForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds the Business Email settings to the Fluent Forms Email field.
 *
 * "Business Email Only" goes in the field's General settings. "Always Allow"
 * and the error message go in Advanced, after "Validate as Unique", and show
 * only when Business Email Only is on. Fluent Forms saves the values with the
 * field, in the form.
 */
final class Editor {

	/**
	 * Fluent Forms element name of the Email field.
	 */
	const ELEMENT = 'input_email';

	/**
	 * Setting keys, stored in the field's `settings`.
	 */
	const BUSINESS_ONLY   = 'befff_business_only';
	const ALLOWED_DOMAINS = 'befff_allowed_domains';
	const MESSAGE         = 'befff_message';

	/**
	 * Adds the setting definitions to the editor.
	 *
	 * Runs on the `fluentform/editor_element_customization_settings` filter.
	 *
	 * @param mixed $settings Setting definitions, by key.
	 * @return mixed
	 */
	public static function register_settings( $settings ) {
		if ( ! is_array( $settings ) ) {
			return $settings;
		}

		$only_when_on = array(
			'depends_on' => 'settings/' . self::BUSINESS_ONLY,
			'value'      => 'yes',
			'operator'   => '==',
		);

		$settings[ self::BUSINESS_ONLY ] = array(
			'template'  => 'inputYesNoCheckBox',
			'label'     => __( 'Business Email Only', 'business-email-field-for-fluent-forms' ),
			'help_text' => __( 'Reject free, personal and temporary email addresses such as Gmail, Yahoo, Outlook and Mailinator.', 'business-email-field-for-fluent-forms' ),
		);

		$settings[ self::ALLOWED_DOMAINS ] = array(
			'template'   => 'inputTextarea',
			'label'      => __( 'Business Email: Always Allow', 'business-email-field-for-fluent-forms' ),
			'help_text'  => __( 'Domains to accept even though they are on the blocked list, one per line. For example: gmail.com', 'business-email-field-for-fluent-forms' ),
			'dependency' => $only_when_on,
		);

		$settings[ self::MESSAGE ] = array(
			'template'   => 'inputText',
			'label'      => __( 'Business Email: Error Message', 'business-email-field-for-fluent-forms' ),
			'help_text'  => __( 'Shown when the field rejects a personal or temporary address.', 'business-email-field-for-fluent-forms' ),
			'dependency' => $only_when_on,
		);

		return $settings;
	}

	/**
	 * Places the settings in the Email field's General and Advanced tabs.
	 *
	 * Runs on the `fluentform/editor_element_settings_placement` filter.
	 *
	 * @param mixed $placements Setting keys per element and tab.
	 * @return mixed
	 */
	public static function place_settings( $placements ) {
		if ( ! is_array( $placements ) || ! isset( $placements[ self::ELEMENT ] ) || ! is_array( $placements[ self::ELEMENT ] ) ) {
			return $placements;
		}

		$element = $placements[ self::ELEMENT ];

		$element['general']  = self::insert_after( isset( $element['general'] ) ? $element['general'] : array(), 'validation_rules', array( self::BUSINESS_ONLY ) );
		$element['advanced'] = self::insert_after( isset( $element['advanced'] ) ? $element['advanced'] : array(), 'unique_validation_message', array( self::ALLOWED_DOMAINS, self::MESSAGE ) );

		$placements[ self::ELEMENT ] = $element;

		return $placements;
	}

	/**
	 * Adds missing setting values to an Email field opened in the editor, so
	 * fields saved before this plugin was active show the settings too.
	 *
	 * Runs on the `fluentform/editor_init_element_input_email` filter.
	 *
	 * @param mixed $field Field.
	 * @return mixed
	 */
	public static function add_field_defaults( $field ) {
		if ( ! is_array( $field ) ) {
			return $field;
		}

		$settings = isset( $field['settings'] ) && is_array( $field['settings'] ) ? $field['settings'] : array();

		$field['settings'] = $settings + self::defaults();

		return $field;
	}

	/**
	 * Adds the setting values to the Email field in the editor's list of
	 * fields, so newly added Email fields have them.
	 *
	 * Runs on the `fluentform/editor_components` filter.
	 *
	 * @param mixed $components Editor fields, by group.
	 * @return mixed
	 */
	public static function add_component_defaults( $components ) {
		if ( ! is_array( $components ) ) {
			return $components;
		}

		foreach ( $components as $group => $items ) {
			if ( ! is_array( $items ) ) {
				continue;
			}

			foreach ( $items as $index => $item ) {
				if ( is_array( $item ) && isset( $item['element'] ) && self::ELEMENT === $item['element'] ) {
					$components[ $group ][ $index ] = self::add_field_defaults( $item );
				}
			}
		}

		return $components;
	}

	/**
	 * Returns the setting values for a new Email field.
	 *
	 * @return array<string, string>
	 */
	public static function defaults() {
		return array(
			self::BUSINESS_ONLY   => 'no',
			self::ALLOWED_DOMAINS => '',
			self::MESSAGE         => Messages::get_default(),
		);
	}

	/**
	 * Inserts keys into a list after a given key, or at the end when it is
	 * missing. Keys already in the list are not added again.
	 *
	 * @param mixed    $items List of setting keys.
	 * @param string   $after Key to insert after.
	 * @param string[] $keys  Keys to insert.
	 * @return array
	 */
	private static function insert_after( $items, $after, array $keys ) {
		$items = is_array( $items ) ? array_values( $items ) : array();
		$keys  = array_values( array_diff( $keys, $items ) );

		if ( array() === $keys ) {
			return $items;
		}

		$position = array_search( $after, $items, true );

		if ( false === $position ) {
			return array_merge( $items, $keys );
		}

		array_splice( $items, $position + 1, 0, $keys );

		return $items;
	}
}
