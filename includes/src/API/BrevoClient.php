<?php
/**
 * @package   clicksyncr-for-brevo
 * @author    clicksyncr
 * @copyright 2026 ClickSyncr
 * @license   GPL-2.0-or-later
 */

declare(strict_types=1);

namespace ClickSyncr\Brevo\API;

use ClickSyncr\Brevo\Core\SubscriberStatus;
use ClickSyncr\Brevo\Core\Val;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class BrevoClient {

	/**
	 * @readonly
	 */
	private string $api_key;
	private const API_BASE        = 'https://api.brevo.com/v3';
	private const LIST_PAGE_LIMIT = 50;
	private const PAGE_MAX_ITER   = 50;

	/**
	 * @var string[]
	 */
	private const PHONE_ATTRIBUTES = array( 'SMS', 'WHATSAPP', 'LANDLINE_NUMBER' );

	public function __construct( string $api_key ) {
		$this->api_key = $api_key;
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function test(): array {
		$response = $this->get( '/account' );

		return array(
			'success' => $response['success'],
			'message' => $response['success']
				? __( 'Successfully connected to Brevo', 'clicksyncr-for-brevo' )
				: Val::str_or( $response['message'], __( 'Failed to connect to Brevo', 'clicksyncr-for-brevo' ) ),
			'data'    => $response['data'],
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_groups(): array {
		$rows = array();

		for ( $page = 0; $page < self::PAGE_MAX_ITER; $page++ ) {
			$response = $this->get( '/contacts/lists?limit=' . self::LIST_PAGE_LIMIT . '&offset=' . ( $page * self::LIST_PAGE_LIMIT ) . '&sort=desc' );
			if ( ! $response['success'] ) {
				return array(
					'success' => false,
					'message' => $response['message'],
					'data'    => array(),
				);
			}

			$lists = Val::arr( $response['data']['lists'] ?? null );
			foreach ( $lists as $list ) {
				$list = Val::arr( $list );
				$id   = Val::str( Val::flat( $list['id'] ?? '' ) );
				if ( '' === $id ) {
					continue;
				}
				$rows[] = array(
					'id'          => $id,
					'name'        => Val::str( $list['name'] ?? '' ),
					'subscribers' => Val::int( $list['uniqueSubscribers'] ?? $list['totalSubscribers'] ?? 0 ),
				);
			}

			if ( count( $lists ) < self::LIST_PAGE_LIMIT ) {
				break;
			}
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array( 'data' => $rows ),
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_fields( string $group_id = '' ): array {
		unset( $group_id );

		$response = $this->get( '/contacts/attributes' );
		if ( ! $response['success'] ) {
			return array(
				'success' => false,
				'message' => $response['message'],
				'data'    => array(),
			);
		}

		$rows = array();
		foreach ( Val::arr( $response['data']['attributes'] ?? null ) as $attribute ) {
			$attribute = Val::arr( $attribute );
			$name      = Val::str( $attribute['name'] ?? '' );
			if ( '' === $name || 'normal' !== Val::str( $attribute['category'] ?? '' ) ) {
				continue;
			}
			$rows[] = array(
				'key'  => $name,
				'name' => $name,
				'type' => Val::str_or( Val::str( $attribute['type'] ?? '' ), 'text' ),
			);
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array( 'data' => $rows ),
		);
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	public function get_doi_template(): array {
		$response = $this->get( '/smtp/templates?templateStatus=true&limit=50' );
		if ( ! $response['success'] ) {
			return array(
				'success' => false,
				'message' => $response['message'],
				'data'    => array(),
			);
		}

		foreach ( Val::arr( $response['data']['templates'] ?? null ) as $template ) {
			$template = Val::arr( $template );
			$name     = Val::str( $template['name'] ?? '' );
			if ( 'optin' === Val::str( $template['tag'] ?? '' ) || 1 === preg_match( '/optin|opt-in/i', $name ) ) {
				return array(
					'success' => true,
					'message' => '',
					'data'    => array(
						'id'   => Val::int( $template['id'] ?? 0 ),
						'name' => $name,
					),
				);
			}
		}

		return array(
			'success' => true,
			'message' => '',
			'data'    => array(),
		);
	}

	/**
	 * @param array<array-key,mixed>  $subscriber_data Keyed by attribute name, plus 'email'.
	 * @param array<string,string> $field_types     Attribute name => Brevo type, for coercion.
	 * @return array<array-key,mixed>
	 */
	public function subscribe(
		string $group_id,
		array $subscriber_data,
		array $field_types = array(),
		?string $status = SubscriberStatus::Active
	): array {
		$email = sanitize_email( Val::str( $subscriber_data['email'] ?? '' ) );
		if ( '' === $email ) {
			return array(
				'success' => false,
				'message' => __( 'Email is required', 'clicksyncr-for-brevo' ),
			);
		}

		if ( '' === $group_id ) {
			return array(
				'success' => false,
				'message' => __( 'No Brevo list selected', 'clicksyncr-for-brevo' ),
			);
		}

		$attributes = array();
		foreach ( $subscriber_data as $key => $value ) {
			$value = Val::flat( $value );
			if ( 'email' === $key || '' === $value ) {
				continue;
			}
			$attributes[ (string) $key ] = $this->coerce_attribute_value( $value, $field_types[ $key ] ?? 'text' );
		}

		if ( SubscriberStatus::Unconfirmed === $status ) {
			$template = $this->get_doi_template();
			if ( ! $template['success'] ) {
				return $template;
			}
			$template_id = Val::int( $template['data']['id'] ?? 0 );
			if ( 0 === $template_id ) {
				return array(
					'success' => false,
					'message' => __( 'No double opt-in template found in your Brevo account. Create an active email template tagged "optin" in Brevo to use the confirmation-email status.', 'clicksyncr-for-brevo' ),
				);
			}

			$payload = array(
				'email'          => $email,
				'includeListIds' => array( (int) $group_id ),
				'templateId'     => $template_id,
				'redirectionUrl' => home_url( '/' ),
			);
			if ( array() !== $attributes ) {
				$payload['attributes'] = $attributes;
			}

			$result = $this->send_contact( '/contacts/doubleOptinConfirmation', $payload, $attributes );
			if ( $result['success'] ) {
				$result['data'] = array(
					'list_id'              => $group_id,
					'pending_confirmation' => true,
				) + Val::arr( $result['data'] ?? null );
			}

			return $result;
		}

		$payload = array(
			'email'         => $email,
			'listIds'       => array( (int) $group_id ),
			'updateEnabled' => true,
		);
		if ( array() !== $attributes ) {
			$payload['attributes'] = $attributes;
		}

		$result = $this->send_contact( '/contacts', $payload, $attributes );
		if ( $result['success'] ) {
			$result['data'] = array( 'list_id' => $group_id ) + Val::arr( $result['data'] ?? null );
		}

		return $result;
	}

	/**
	 * @param array<array-key,mixed> $payload
	 * @param array<array-key,mixed> $attributes
	 * @return array<array-key,mixed>
	 */
	private function send_contact( string $endpoint, array $payload, array $attributes ): array {
		$result      = $this->post( $endpoint, $payload );
		$dropped     = array();
		$max_retries = count( array_intersect( array_keys( $attributes ), self::PHONE_ATTRIBUTES ) );

		for ( $i = 0; ! $result['success'] && $i < $max_retries; $i++ ) {
			$bad = $this->phone_attribute_from_error( Val::str( $result['message'] ?? '' ), $attributes );
			if ( null === $bad ) {
				break;
			}
			unset( $attributes[ $bad ] );
			$dropped[] = $bad;
			if ( array() === $attributes ) {
				unset( $payload['attributes'] );
			} else {
				$payload['attributes'] = $attributes;
			}
			$result = $this->post( $endpoint, $payload );
		}

		if ( $result['success'] && array() !== $dropped ) {
			$result['degraded']       = true;
			$result['dropped_fields'] = $dropped;
		}

		return $result;
	}

	/**
	 * @param array<array-key,mixed> $attributes
	 */
	private function phone_attribute_from_error( string $message, array $attributes ): ?string {
		$msg = strtolower( $message );
		if ( strpos( $msg, 'invalid' ) === false ) {
			return null;
		}
		if ( strpos( $msg, 'whatsapp' ) !== false && isset( $attributes['WHATSAPP'] ) ) {
			return 'WHATSAPP';
		}
		if ( strpos( $msg, 'landline' ) !== false && isset( $attributes['LANDLINE_NUMBER'] ) ) {
			return 'LANDLINE_NUMBER';
		}
		if ( strpos( $msg, 'phone' ) !== false && isset( $attributes['SMS'] ) ) {
			return 'SMS';
		}

		return null;
	}

	/**
	 * @return bool|float|string
	 */
	private function coerce_attribute_value( string $value, string $type ) {
		switch ( strtolower( $type ) ) {
			case 'boolean':
				$trimmed = trim( $value );
				if ( '' !== $trimmed
					&& null === filter_var( $trimmed, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE ) ) {
					return true;
				}
				return (bool) filter_var( $trimmed, FILTER_VALIDATE_BOOLEAN );

			case 'float':
			case 'number':
				$clean = str_replace( ',', '', $value );
				return is_numeric( $clean ) ? (float) $clean : sanitize_text_field( $value );

			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function get( string $endpoint ): array {
		return $this->request( 'GET', $endpoint );
	}

	/**
	 * @param array<array-key,mixed> $data
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function post( string $endpoint, array $data = array() ): array {
		return $this->request( 'POST', $endpoint, $data );
	}

	/**
	 * @param array<array-key,mixed> $data
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function request( string $method, string $endpoint, array $data = array() ): array {
		$args = array(
			'method'     => $method,
			'headers'    => array(
				'api-key'      => $this->api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
			),
			'timeout'    => 30,
			'user-agent' => 'ClickSyncr-Brevo/' . SYNCR_BR_VER . ' (WordPress)',
		);

		if ( array() !== $data && in_array( $method, array( 'POST', 'PUT' ), true ) ) {
			$body = wp_json_encode( $data );
			if ( ! is_string( $body ) ) {
				return array(
					'success' => false,
					'message' => __( 'Failed to encode request', 'clicksyncr-for-brevo' ),
					'data'    => array(),
				);
			}
			$args['body'] = $body;
		}

		$url      = self::API_BASE . $endpoint;
		$response = wp_remote_request( $url, $args );

		return $this->parse_response( $response );
	}

	/**
	 * @param array<mixed>|\WP_Error $response
	 * @return array{success:bool,message:string,data:array<mixed>}
	 */
	private function parse_response( $response ): array {
		if ( is_wp_error( $response ) ) {
			return array(
				'success' => false,
				'message' => $response->get_error_message(),
				'data'    => array(),
			);
		}

		$status_code = wp_remote_retrieve_response_code( $response );
		$body        = (string) wp_remote_retrieve_body( $response );
		$data        = Val::arr( '' !== $body ? json_decode( $body, true ) : array() );

		if ( in_array( $status_code, array( 200, 201, 204 ), true ) ) {
			return array(
				'success' => true,
				'message' => '',
				'data'    => $data,
			);
		}

		return array(
			'success' => false,
			'message' => Val::str_or( Val::str( $data['message'] ?? '' ), __( 'API request failed', 'clicksyncr-for-brevo' ) ),
			'data'    => $data,
		);
	}
}
