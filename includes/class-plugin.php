<?php
/**
 * Plugin bootstrap.
 *
 * @package BusinessEmailFieldForFluentForms
 */

namespace BusinessEmailFieldForFluentForms;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Checks dependencies, loads classes on demand and registers hooks.
 *
 * On ordinary requests this class only registers hooks. Validation classes and
 * the blocked-domain list load only when a business email value is validated.
 * The shared code in includes/core/ is a copy of business-email-core.
 */
final class Plugin {

	/**
	 * Starts the plugin.
	 *
	 * @return void
	 */
	public static function init() {
		spl_autoload_register( array( __CLASS__, 'autoload' ) );

		add_action( 'plugins_loaded', array( __CLASS__, 'register' ) );
	}

	/**
	 * Loads a plugin class file when the class is first used.
	 *
	 * `Validation` loads includes/class-validation.php and `Core\Email_Checker`
	 * loads includes/core/class-email-checker.php.
	 *
	 * @param string $class_name Fully qualified class name.
	 * @return void
	 */
	public static function autoload( $class_name ) {
		$prefix = __NAMESPACE__ . '\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$parts = explode( '\\', substr( $class_name, strlen( $prefix ) ) );
		$class = array_pop( $parts );

		$is_core = ( array( 'Core' ) === $parts );

		if ( ! preg_match( '/^[A-Za-z0-9_]+$/', $class ) || ( array() !== $parts && ! $is_core ) ) {
			return;
		}

		$dir  = $is_core ? '/core/' : '/';
		$file = __DIR__ . $dir . 'class-' . strtolower( str_replace( '_', '-', $class ) ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}

	/**
	 * Registers the Fluent Forms integration when a compatible version is active.
	 *
	 * Runs on `plugins_loaded`, after Fluent Forms has defined its constants.
	 *
	 * @return void
	 */
	public static function register() {
		if ( ! self::is_fluentform_compatible() ) {
			add_action( 'admin_notices', array( __CLASS__, 'dependency_notice' ) );
			return;
		}

		// Form editor: the settings, where they appear, and their defaults.
		add_filter( 'fluentform/editor_element_customization_settings', array( Editor::class, 'register_settings' ) );
		add_filter( 'fluentform/editor_element_settings_placement', array( Editor::class, 'place_settings' ) );
		add_filter( 'fluentform/editor_init_element_' . Editor::ELEMENT, array( Editor::class, 'add_field_defaults' ) );
		add_filter( 'fluentform/editor_components', array( Editor::class, 'add_component_defaults' ) );

		// After Fluent Forms' own checks, so its errors come first.
		add_filter( 'fluentform/validate_input_item_' . Editor::ELEMENT, array( Validation::class, 'validate' ), 20, 6 );
	}

	/**
	 * Whether a compatible version of Fluent Forms is active.
	 *
	 * @return bool
	 */
	public static function is_fluentform_compatible() {
		return defined( 'FLUENTFORM_VERSION' )
			&& version_compare( FLUENTFORM_VERSION, BEFFF_MIN_FLUENTFORM_VERSION, '>=' );
	}

	/**
	 * Shows an admin notice when Fluent Forms is missing or too old.
	 *
	 * @return void
	 */
	public static function dependency_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( defined( 'FLUENTFORM_VERSION' ) ) {
			$message = sprintf(
				/* translators: 1: Required Fluent Forms version. 2: Installed Fluent Forms version. */
				__( 'Business Email Field for Fluent Forms requires Fluent Forms version %1$s or later. You have version %2$s.', 'business-email-field-for-fluent-forms' ),
				BEFFF_MIN_FLUENTFORM_VERSION,
				FLUENTFORM_VERSION
			);
		} else {
			$message = __( 'Business Email Field for Fluent Forms requires Fluent Forms to be installed and active.', 'business-email-field-for-fluent-forms' );
		}

		printf( '<div class="notice notice-error"><p>%s</p></div>', esc_html( $message ) );
	}
}
