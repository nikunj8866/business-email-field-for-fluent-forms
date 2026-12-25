<?php
/**
 * Tests for Editor.
 *
 * @package BusinessEmailFieldForFluentForms
 */

use BusinessEmailFieldForFluentForms\Editor;
use PHPUnit\Framework\TestCase;

/**
 * Form editor settings.
 */
class Test_Editor extends TestCase {

	/**
	 * The three settings are defined; the dependent ones show only when
	 * Business Email Only is on.
	 */
	public function test_registers_settings() {
		$settings = Editor::register_settings( array( 'is_unique' => array( 'template' => 'inputYesNoCheckBox' ) ) );

		$this->assertArrayHasKey( 'is_unique', $settings );
		$this->assertSame( 'inputYesNoCheckBox', $settings['befff_business_only']['template'] );
		$this->assertSame( 'inputTextarea', $settings['befff_allowed_domains']['template'] );
		$this->assertSame( 'inputText', $settings['befff_message']['template'] );

		$dependency = array(
			'depends_on' => 'settings/befff_business_only',
			'value'      => 'yes',
			'operator'   => '==',
		);

		$this->assertSame( $dependency, $settings['befff_allowed_domains']['dependency'] );
		$this->assertSame( $dependency, $settings['befff_message']['dependency'] );
		$this->assertArrayNotHasKey( 'dependency', $settings['befff_business_only'] );

		$this->assertSame( 'oops', Editor::register_settings( 'oops' ) );
	}

	/**
	 * The toggle goes after Validate Email; the other settings after
	 * "Validation Message for Duplicate". Running twice adds nothing.
	 */
	public function test_places_settings() {
		$placements = array(
			'input_email' => array(
				'general'  => array( 'label', 'validation_rules', 'placeholder' ),
				'advanced' => array( 'value', 'is_unique', 'unique_validation_message', 'name' ),
			),
			'input_text'  => array(
				'general' => array( 'label' ),
			),
		);

		$expected = array(
			'input_email' => array(
				'general'  => array( 'label', 'validation_rules', 'befff_business_only', 'placeholder' ),
				'advanced' => array( 'value', 'is_unique', 'unique_validation_message', 'befff_allowed_domains', 'befff_message', 'name' ),
			),
			'input_text'  => array(
				'general' => array( 'label' ),
			),
		);

		$this->assertSame( $expected, Editor::place_settings( $placements ) );
		$this->assertSame( $expected, Editor::place_settings( Editor::place_settings( $placements ) ) );
	}

	/**
	 * When the anchor keys are missing, the settings go at the end.
	 */
	public function test_places_settings_without_anchors() {
		$result = Editor::place_settings( array( 'input_email' => array( 'general' => array( 'label' ) ) ) );

		$this->assertSame( array( 'label', 'befff_business_only' ), $result['input_email']['general'] );
		$this->assertSame( array( 'befff_allowed_domains', 'befff_message' ), $result['input_email']['advanced'] );

		$this->assertSame( array( 'input_text' => array() ), Editor::place_settings( array( 'input_text' => array() ) ) );
		$this->assertSame( 'oops', Editor::place_settings( 'oops' ) );
	}

	/**
	 * Fields opened in the editor get missing values; saved values stay.
	 */
	public function test_field_defaults() {
		$field = Editor::add_field_defaults(
			array(
				'element'  => 'input_email',
				'settings' => array(
					'label'               => 'Email',
					'befff_business_only' => 'yes',
				),
			)
		);

		$this->assertSame(
			array(
				'label'                 => 'Email',
				'befff_business_only'   => 'yes',
				'befff_allowed_domains' => '',
				'befff_message'         => 'Please use your business email address. Personal email providers are not accepted.',
			),
			$field['settings']
		);

		$this->assertSame( Editor::defaults(), Editor::add_field_defaults( array( 'element' => 'input_email' ) )['settings'] );
		$this->assertSame( false, Editor::add_field_defaults( false ) );
	}

	/**
	 * The Email field in the editor's list of fields gets the defaults;
	 * other fields are untouched.
	 */
	public function test_component_defaults() {
		$components = Editor::add_component_defaults(
			array(
				'general'  => array(
					array(
						'element'  => 'input_text',
						'settings' => array( 'label' => 'Text' ),
					),
					array(
						'element'  => 'input_email',
						'settings' => array( 'label' => 'Email' ),
					),
				),
				'advanced' => 'not a list',
			)
		);

		$this->assertSame( array( 'label' => 'Text' ), $components['general'][0]['settings'] );
		$this->assertSame( 'no', $components['general'][1]['settings']['befff_business_only'] );
		$this->assertSame( 'not a list', $components['advanced'] );
		$this->assertSame( null, Editor::add_component_defaults( null ) );
	}
}
