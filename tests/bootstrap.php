<?php
/**
 * PHPUnit bootstrap with minimal WordPress and Fluent Forms stand-ins.
 *
 * These stubs let the plugin's classes run without a WordPress install. They
 * implement only what the plugin calls.
 *
 * @package BusinessEmailFieldForFluentForms
 */


define( 'ABSPATH', __DIR__ . '/' );
define( 'BEFFF_PLUGIN_DIR', dirname( __DIR__ ) . '/' );
define( 'BEFFF_PLUGIN_FILE', dirname( __DIR__ ) . '/business-email-field-for-fluent-forms.php' );
define( 'BEFFF_MIN_FLUENTFORM_VERSION', '5.0.0' );

require_once __DIR__ . '/../vendor/autoload.php';

/*
 * Hooks.
 */

$GLOBALS['befff_test_hooks'] = array();
$GLOBALS['befff_test_calls'] = array();

function add_filter( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	$GLOBALS['befff_test_hooks'][ $hook ][ $priority ][] = array( $callback, $accepted_args );
	return true;
}

function add_action( $hook, $callback, $priority = 10, $accepted_args = 1 ) {
	return add_filter( $hook, $callback, $priority, $accepted_args );
}

function apply_filters( $hook, $value, ...$args ) {
	$GLOBALS['befff_test_calls'][ $hook ][] = array_merge( array( $value ), $args );

	if ( empty( $GLOBALS['befff_test_hooks'][ $hook ] ) ) {
		return $value;
	}

	$callbacks = $GLOBALS['befff_test_hooks'][ $hook ];
	ksort( $callbacks );

	foreach ( $callbacks as $list ) {
		foreach ( $list as $item ) {
			list( $callback, $accepted ) = $item;
			$value = call_user_func_array( $callback, array_slice( array_merge( array( $value ), $args ), 0, $accepted ) );
		}
	}

	return $value;
}

function do_action( $hook, ...$args ) {
	$GLOBALS['befff_test_calls'][ $hook ][] = $args;

	if ( empty( $GLOBALS['befff_test_hooks'][ $hook ] ) ) {
		return;
	}

	foreach ( $GLOBALS['befff_test_hooks'][ $hook ] as $list ) {
		foreach ( $list as $item ) {
			list( $callback, $accepted ) = $item;
			call_user_func_array( $callback, array_slice( $args, 0, $accepted ) );
		}
	}
}

/**
 * Removes all hooks and recorded calls.
 */
function befff_test_reset_hooks() {
	$GLOBALS['befff_test_hooks'] = array();
	$GLOBALS['befff_test_calls'] = array();
}

/**
 * Returns the recorded calls of a hook.
 *
 * @param string $hook Hook name.
 * @return array[]
 */
function befff_test_calls( $hook ) {
	return $GLOBALS['befff_test_calls'][ $hook ] ?? array();
}

/*
 * WordPress functions.
 */

function __( $text, $domain = 'default' ) {
	return $text;
}

function esc_attr( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_url( $url ) {
	return $url;
}

function plugin_basename( $file ) {
	return basename( dirname( $file ) ) . '/' . basename( $file );
}

function esc_html__( $text, $domain = 'default' ) {
	return esc_html( $text );
}

function esc_textarea( $text ) {
	return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' );
}

function esc_html_e( $text, $domain = 'default' ) {
	echo esc_html( $text );
}

function wp_strip_all_tags( $text ) {
	$text = preg_replace( '@<(script|style)[^>]*?>.*?</\\1>@si', '', $text );
	return trim( strip_tags( $text ) );
}

function current_user_can( $capability ) {
	return ! empty( $GLOBALS['befff_test_can'] );
}

/**
 * Simplified copy of WordPress is_email().
 *
 * @param string $email Email.
 * @return string|false
 */
function is_email( $email ) {
	if ( strlen( $email ) < 6 || strpos( $email, '@', 1 ) === false ) {
		return false;
	}

	list( $local, $domain ) = explode( '@', $email, 2 );

	if ( ! preg_match( '/^[a-zA-Z0-9!#$%&\'*+\/=?^_`{|}~\.-]+$/', $local ) ) {
		return false;
	}

	if ( preg_match( '/\.{2,}/', $domain ) || trim( $domain, " \t\n\r\0\x0B." ) !== $domain ) {
		return false;
	}

	$subs = explode( '.', $domain );

	if ( 2 > count( $subs ) ) {
		return false;
	}

	foreach ( $subs as $sub ) {
		if ( trim( $sub, " \t\n\r\0\x0B-" ) !== $sub || ! preg_match( '/^[a-z0-9-]+$/i', $sub ) ) {
			return false;
		}
	}

	return $email;
}

/*
 * Fluent Forms.
 */

define( 'FLUENTFORM_VERSION', '7.0.1' );

/**
 * Minimal Fluent Forms form object.
 */
class BEFFF_Test_Form {
	public $id;

	public function __construct( $id ) {
		$this->id = $id;
	}
}

require_once BEFFF_PLUGIN_DIR . 'includes/class-plugin.php';

spl_autoload_register( array( 'BusinessEmailFieldForFluentForms\Plugin', 'autoload' ) );
