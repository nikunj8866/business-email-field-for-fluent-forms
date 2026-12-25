<?php
/**
 * Tests for Plugin.
 *
 * @package BusinessEmailFieldForFluentForms
 */

use BusinessEmailFieldForFluentForms\Editor;
use BusinessEmailFieldForFluentForms\Plugin;
use BusinessEmailFieldForFluentForms\Validation;
use PHPUnit\Framework\TestCase;

/**
 * Hook registration, class loading and the dependency notice.
 */
class Test_Plugin extends TestCase {

	/**
	 * Resets hooks.
	 */
	protected function setUp(): void {
		befff_test_reset_hooks();
	}

	/**
	 * With Fluent Forms active, the editor and validation hooks are registered.
	 */
	public function test_registers_hooks() {
		Plugin::register();

		$hooks = $GLOBALS['befff_test_hooks'];

		$this->assertSame( array( array( Editor::class, 'register_settings' ), 1 ), $hooks['fluentform/editor_element_customization_settings'][10][0] );
		$this->assertSame( array( array( Editor::class, 'place_settings' ), 1 ), $hooks['fluentform/editor_element_settings_placement'][10][0] );
		$this->assertSame( array( array( Editor::class, 'add_field_defaults' ), 1 ), $hooks['fluentform/editor_init_element_input_email'][10][0] );
		$this->assertSame( array( array( Editor::class, 'add_component_defaults' ), 1 ), $hooks['fluentform/editor_components'][10][0] );
		$this->assertSame( array( array( Validation::class, 'validate' ), 6 ), $hooks['fluentform/validate_input_item_input_email'][20][0] );
		$this->assertArrayNotHasKey( 'admin_notices', $hooks );
	}

	/**
	 * The autoloader loads plugin and core classes and ignores others.
	 */
	public function test_autoload() {
		$this->assertTrue( class_exists( 'BusinessEmailFieldForFluentForms\Messages' ) );
		$this->assertTrue( class_exists( 'BusinessEmailFieldForFluentForms\Core\Email_Checker' ) );
		$this->assertFalse( class_exists( 'BusinessEmailFieldForFluentForms\Nope' ) );
		$this->assertFalse( class_exists( 'BusinessEmailFieldForFluentForms\Other\Email_Checker' ) );
		$this->assertFalse( class_exists( 'BusinessEmailFieldForFluentForms\..\Plugin' ) );
	}

	/**
	 * The notice asks admins to install Fluent Forms; others see nothing.
	 */
	public function test_dependency_notice() {
		$GLOBALS['befff_test_can'] = true;
		ob_start();
		Plugin::dependency_notice();
		$html = ob_get_clean();

		$this->assertStringContainsString( 'requires Fluent Forms version 5.0.0 or later. You have version 7.0.1.', $html );

		$GLOBALS['befff_test_can'] = false;
		ob_start();
		Plugin::dependency_notice();
		$this->assertSame( '', ob_get_clean() );
	}
}
