<?php
/**
 * Plugin Name: ClickSyncr for Brevo – Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable & Forminator
 * Plugin URI: https://clicksyncr.com/integrations/brevo
 * Description: Connect your forms to Brevo. Sync every submission from Contact Form 7, WPForms, Gravity Forms, Ninja Forms, Fluent Forms, Formidable, or Forminator to a Brevo list as a contact, with attribute mapping and consent control.
 * Version: 26.12.17.15
 * Author: ClickSyncr
 * Author URI: https://profiles.wordpress.org/clicksyncr
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: clicksyncr-for-brevo
 * Domain Path: /languages
 * Requires at least: 6.7
 * Requires PHP: 7.4
 *
 * @package ClickSyncr_Brevo
 * @since 26.05.12.01
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


define( 'SYNCR_BR_FILE', __FILE__ );
define( 'SYNCR_BR_DIR', plugin_dir_path( __FILE__ ) );
define( 'SYNCR_BR_URL', plugin_dir_url( __FILE__ ) );
define( 'SYNCR_BR_BASENAME', plugin_basename( __FILE__ ) );


require_once SYNCR_BR_DIR . 'includes/bootstrap.php';
