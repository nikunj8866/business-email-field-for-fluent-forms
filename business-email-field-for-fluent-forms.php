<?php
/**
 * Plugin Name:       Business Email Field for Fluent Forms
 * Description:       Require a business or work email in Fluent Forms. Blocks Gmail, Yahoo, Outlook and other free and disposable email domains.
 * Version:           1.0.0
 * Requires at least: 6.6
 * Requires PHP:      7.4
 * Requires Plugins:  fluentform
 * Author:            Nikunj Hatkar
 * Author URI:        https://profiles.wordpress.org/nikunj8866/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       business-email-field-for-fluent-forms
 *
 * @package BusinessEmailFieldForFluentForms
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BEFFF_VERSION', '1.0.0' );
define( 'BEFFF_PLUGIN_FILE', __FILE__ );
define( 'BEFFF_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BEFFF_MIN_FLUENTFORM_VERSION', '5.0.0' );

require_once BEFFF_PLUGIN_DIR . 'includes/class-plugin.php';

\BusinessEmailFieldForFluentForms\Plugin::init();
