<?php
/**
 * Plugin Name:       Contact Form WpDevArt
 * Plugin URI:        https://wpdevart.com/wordpress-contact-form-plugin
 * Description:       Contact Form plugin is an handy and functional tool for creating and editing different types of contact forms for your WordPress website contact page. Contact Form builder plugin is the most important part of any WordPress website.
 * Version:           2.2.0
 * Requires at least: 5.0
 * Requires PHP:      7.0
 * Author:            wpdevart
 * Author URI:        https://wpdevart.com
 * License:           GPL-3.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-3.0.html
 * Text Domain:       contact-forms-builder
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Whether the premium version (contact-forms-builder-pro) is loaded, active, or
 * being activated in this request. The two versions share their functions, tables
 * and options, so only one of them may run at a time; the free version steps aside.
 *
 * @return bool
 */
function wpda_form_free_should_yield() {
	$pro = 'contact-forms-builder-pro/wpdevart-form.php';

	// The premium version (or another copy) was already loaded.
	if ( defined( 'wpda_form_PLUGIN_VERSION' ) || function_exists( 'wpda_form_email_submit' ) ) {
		return true;
	}

	// The premium version is active but loads after this plugin (e.g. network activation).
	$active = (array) get_option( 'active_plugins', array() );
	if ( in_array( $pro, $active, true ) ) {
		return true;
	}
	if ( is_multisite() ) {
		$network_active = (array) get_site_option( 'active_sitewide_plugins', array() );
		if ( isset( $network_active[ $pro ] ) ) {
			return true;
		}
	}

	// The premium version is being activated right now: let it load without conflicts.
	// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only check; WordPress verifies the activation nonce itself.
	if ( is_admin() && isset( $_REQUEST['action'] ) ) {
		$action = sanitize_key( wp_unslash( $_REQUEST['action'] ) );
		if ( in_array( $action, array( 'activate', 'error_scrape' ), true ) && isset( $_REQUEST['plugin'] ) && $pro === sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) ) ) {
			return true;
		}
		if ( 'activate-selected' === $action && isset( $_REQUEST['checked'] ) && is_array( $_REQUEST['checked'] ) ) {
			$checked = array_map( 'sanitize_text_field', wp_unslash( $_REQUEST['checked'] ) );
			if ( in_array( $pro, $checked, true ) ) {
				return true;
			}
		}
	}
	// phpcs:enable

	return false;
}

/**
 * Tells administrators why the free version is not running.
 *
 * @return void
 */
function wpda_form_free_yield_notice() {
	if ( ! current_user_can( 'activate_plugins' ) ) {
		return;
	}
	echo '<div class="notice notice-info"><p>'
		. esc_html__( 'Contact Form WpDevArt (free) is not running because the premium version is active. You can deactivate and delete the free version: your forms and submissions are kept.', 'contact-forms-builder' )
		. '</p></div>';
}

if ( wpda_form_free_should_yield() ) {
	add_action( 'admin_notices', 'wpda_form_free_yield_notice' );
	add_action( 'network_admin_notices', 'wpda_form_free_yield_notice' );
	return;
}

// Plugin version (also stored in the "wpdevart_forms_plugin_version" option).
define( 'wpda_form_PLUGIN_VERSION', '2.2.0' );

// Full path of this file.
define( 'wpda_form_CUR_FILE', __FILE__ );

// Plugin directory, e.g. wp-content/plugins/contact-forms-builder.
define( 'wpda_form_PLUGIN_DIR', untrailingslashit( dirname( wpda_form_CUR_FILE ) ) );

// Plugin URL, used to load style sheets and scripts.
define( 'wpda_form_PLUGIN_URI', plugin_dir_url( wpda_form_CUR_FILE ) );

// Kept for backward compatibility.
define( 'wpda_form_FILE_INI', wpda_form_PLUGIN_DIR . '/settings.ini' );

// CSV delimiter.
define( 'wpda_form_DELMITER', ',' );

// New line.
define( 'wpda_form_NEW_LINE', "\r\n" );

// Support forum.
define( 'wpdevart_contactform_support_url', 'https://wordpress.org/support/plugin/contact-forms-builder' );

// Gutenberg block.
require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/gutenberg/gutenberg.php';

// Common functions.
require_once wpda_form_PLUGIN_DIR . '/functions.php';

// Security and utility helpers.
require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/helpers.php';

// Database tables.
require_once wpda_form_PLUGIN_DIR . '/wpdevart-inc/db-tables.php';

// AJAX handlers (deleting forms, fields, submissions; front-end submission; captcha).
require_once wpda_form_PLUGIN_DIR . '/ajax/wpdevart-ajax-handling.php';

// Front-end form.
require_once wpda_form_PLUGIN_DIR . '/frontend/html-template.php';

// Front-end list of submissions.
require_once wpda_form_PLUGIN_DIR . '/frontend/form-submissions-template.php';

// Processing of submitted forms.
require_once wpda_form_PLUGIN_DIR . '/frontend/email-submits.php';

// Plugin admin class.
require_once wpda_form_PLUGIN_DIR . '/classes/core.php';

// Widget.
require_once wpda_form_PLUGIN_DIR . '/classes/forms-widget.php';

// Personal data exporter and eraser.
require_once wpda_form_PLUGIN_DIR . '/classes/GDPR.php';

$wpdevart_forms_obj = new wpdevartForms();
