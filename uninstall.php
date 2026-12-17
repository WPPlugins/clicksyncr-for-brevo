<?php
/**
 * @package   clicksyncr-for-brevo
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

function syncr_br_uninstall(): void {

	$syncr_uploads = wp_upload_dir( null, false );
	$syncr_brg_dir = is_array( $syncr_uploads ) && empty( $syncr_uploads['error'] ) && '' !== (string) ( $syncr_uploads['basedir'] ?? '' )
		? rtrim( (string) $syncr_uploads['basedir'], '/' ) . '/clicksyncr'
		: '';
	if ( '' !== $syncr_brg_dir ) {
		foreach ( (array) glob( $syncr_brg_dir . '/clicksyncr-for-brevo-*.log*' ) as $syncr_brg ) {
			if ( is_string( $syncr_brg ) && is_file( $syncr_brg ) ) {
				wp_delete_file( $syncr_brg );
			}
		}
	}
	delete_option( 'syncr_br_log_token' );
	delete_option( 'syncr_br_current' );
	delete_site_option( 'syncr_br_current_default' );
}

syncr_br_uninstall();
