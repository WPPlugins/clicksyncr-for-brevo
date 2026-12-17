<?php
/**
 * @package   clicksyncr-for-brevo
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\Brevo\Core;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


final class StatusPanel {

	private const SETTINGS_URL = 'https://app.brevo.com/templates';
	private const LEARN_URL    = 'https://clicksyncr.com/integrations/brevo';

	public static function heading(): string {
		return __( 'Override for this form', 'clicksyncr-for-brevo' );
	}

	public static function status_label(): string {
		return __( 'Subscriber status', 'clicksyncr-for-brevo' );
	}

	public static function consent_label(): string {
		return __( 'Consent field', 'clicksyncr-for-brevo' );
	}

	public static function consent_placeholder(): string {
		return __( 'Not used', 'clicksyncr-for-brevo' );
	}

	public static function kept_state(): string {
		return '';
	}

	public static function consent_description(): string {
		return __( 'Ticked subscribes them. Unticked sends nothing to Brevo.', 'clicksyncr-for-brevo' );
	}

	public static function banner( string $api_key, string $group_id = '' ): string {
		return self::banner_for( Catalog::double_optin( $api_key, $group_id ) );
	}

	public static function intro( string $api_key, string $group_id = '' ): string {
		return self::banner( $api_key, $group_id ) . self::hinge_html();
	}

	public static function hinge_html(): string {
		return '<p style="margin:14px 0 2px;font-size:12px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#787c82">'
			. esc_html( self::heading() ) . '</p>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function status_options( string $api_key, string $group_id = '' ): array {
		return self::status_options_for( Catalog::double_optin( $api_key, $group_id ) );
	}

	public static function banner_for( ?bool $double_optin ): string {
		switch ( true ) {
			case true === $double_optin:
				$state = __( 'Available', 'clicksyncr-for-brevo' );
				break;
			case false === $double_optin:
				$state = __( 'Not set up', 'clicksyncr-for-brevo' );
				break;
			default:
				$state = __( 'Not connected', 'clicksyncr-for-brevo' );
				break;
		}

		switch ( true ) {
			case true === $double_optin:
				$outcome = __( 'The confirmation-email status sends Brevo\'s double opt-in email; contacts join the list after they confirm.', 'clicksyncr-for-brevo' );
				break;
			case false === $double_optin:
				$outcome = __( 'Create an active email template tagged "optin" in Brevo to send confirmation emails. Contacts are otherwise added right away.', 'clicksyncr-for-brevo' );
				break;
			default:
				$outcome = __( 'Connect your Brevo API key to see whether double opt-in is set up in your account.', 'clicksyncr-for-brevo' );
				break;
		}

		$badge = true === $double_optin
			? 'background:#eafaf1;border-color:#b6ecd0;color:#068a4b'
			: 'background:#fff;border-color:#c3c4c7;color:#50575e';

		return '<div style="border:1px solid #c5d9ed;background:#f0f6fc;border-radius:6px;padding:12px 14px;margin:12px 0">'
			. '<div style="font-size:11px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#135e96">'
			. esc_html__( 'Your account\'s Brevo setting', 'clicksyncr-for-brevo' )
			. '</div>'
			. '<p style="margin:8px 0 0;font-size:14px"><strong>'
			. esc_html__( 'Double opt-in', 'clicksyncr-for-brevo' )
			. '</strong> <span style="' . esc_attr( $badge ) . ';border-width:1px;border-style:solid;border-radius:999px;padding:1px 9px;font-size:11px;font-weight:700">'
			. esc_html( $state )
			. '</span></p>'
			. '<p style="margin:6px 0 0;color:#50575e">' . esc_html( $outcome ) . '</p>'
			. '<p style="margin:9px 0 0">'
			. '<a href="' . esc_url( self::SETTINGS_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Change in Brevo', 'clicksyncr-for-brevo' ) . ' &#8599;</a>'
			. '<span style="display:inline-block;width:16px"></span>'
			. '<a href="' . esc_url( self::LEARN_URL ) . '" target="_blank" rel="noopener">'
			. esc_html__( 'Learn more', 'clicksyncr-for-brevo' ) . ' &#8599;</a>'
			. '</p></div>';
	}

	/**
	 * @return array<string,string>
	 */
	public static function status_options_for( ?bool $double_optin ): array {
		return array(
			StatusPreference::Account     => __( 'Use Brevo default (added right away)', 'clicksyncr-for-brevo' ),
			StatusPreference::Active      => __( 'Subscribed - added to the list right away', 'clicksyncr-for-brevo' ),
			StatusPreference::Unconfirmed => ( function () use ( $double_optin ) {
				switch ( true ) {
					case false === $double_optin:
						return __( 'Confirmation email - needs a Brevo opt-in template (not set up yet)', 'clicksyncr-for-brevo' );
					default:
						return __( 'Confirmation email - added after they confirm', 'clicksyncr-for-brevo' );
				}
			} )(),
		);
	}

	public static function confirmation_setting(): string {
		return 'template';
	}

	public static function confirmation_managed(): string {
		return __( 'Brevo has no account switch for confirmation: it is a double opt-in template you create in Brevo, used only when the confirmation choice below is selected.', 'clicksyncr-for-brevo' );
	}

	public static function confirmation_note(): string {
		return __( 'Brevo contacts are added at once and have no pending status. A confirmation email is possible only through Brevo\'s double opt-in template flow, which adds them to the list after they click the link.', 'clicksyncr-for-brevo' );
	}

	public static function status_explanation(): string {
		return __( 'Use Brevo default and Subscribed add them to the list at once. Confirmation email sends Brevo\'s double opt-in email instead and adds them only after they confirm; it needs a double opt-in template in your Brevo account. When a consent field is chosen, it decides instead: see Consent field.', 'clicksyncr-for-brevo' );
	}
}
