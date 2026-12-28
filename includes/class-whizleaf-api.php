<?php
/**
 * Talks to Whizleaf: swaps the one-time code for a token, sends products, disconnects.
 *
 * @package Whizleaf
 */

defined( 'ABSPATH' ) || exit;

/**
 * The shop's link to its Whizleaf team. The token is kept in a non-autoloaded option.
 */
class Whizleaf_Api {

	const OPTION_TOKEN = 'whizleaf_token';
	const OPTION_TEAM  = 'whizleaf_team';

	/**
	 * Whizleaf's address. Developers can point it elsewhere with the whizleaf_base_url filter.
	 *
	 * @return string
	 */
	public function base_url() {
		return untrailingslashit( (string) apply_filters( 'whizleaf_base_url', 'https://www.whizleaf.com' ) );
	}

	/**
	 * @return bool
	 */
	public function is_connected() {
		return '' !== (string) get_option( self::OPTION_TOKEN, '' );
	}

	/**
	 * @return string The Whizleaf team the shop sends to.
	 */
	public function team() {
		return (string) get_option( self::OPTION_TEAM, '' );
	}

	/**
	 * Where the shop's admin approves the link, signed in to Whizleaf.
	 *
	 * @param string $return_url This plugin's page in wp-admin.
	 * @param string $state      A random value we check when the browser comes back.
	 * @return string
	 */
	public function connect_url( $return_url, $state ) {
		return $this->base_url() . '/app/connect/woocommerce?' . http_build_query(
			array(
				'site'   => home_url(),
				'return' => $return_url,
				'state'  => $state,
			),
			'',
			'&',
			PHP_QUERY_RFC3986
		);
	}

	/**
	 * Swaps the one-time code from the browser for a token.
	 *
	 * @param string $code The code Whizleaf added to the address.
	 * @return true|WP_Error
	 */
	public function exchange( $code ) {
		$result = $this->request( 'POST', '/api/connect/token', array( 'code' => $code ), false );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( empty( $result['token'] ) || ! is_string( $result['token'] ) ) {
			return new WP_Error( 'whizleaf_token', __( 'Whizleaf did not accept the link. Please try connecting again.', 'whizleaf' ) );
		}
		update_option( self::OPTION_TOKEN, $result['token'], false );
		update_option( self::OPTION_TEAM, isset( $result['team'] ) ? sanitize_text_field( (string) $result['team'] ) : '', false );

		return true;
	}

	/**
	 * Sends products; Whizleaf answers with the page where the shop ticks what goes in.
	 *
	 * @param array<int, array<string, string>> $products From Whizleaf_Products::to_payload().
	 * @return string|WP_Error The page to open.
	 */
	public function send( array $products ) {
		$result = $this->request(
			'POST',
			'/api/products',
			array(
				'currency' => get_woocommerce_currency(),
				'products' => $products,
			)
		);
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		$url = isset( $result['url'] ) ? (string) $result['url'] : '';
		if ( 0 !== strpos( $url, $this->base_url() . '/' ) ) {
			return new WP_Error( 'whizleaf_answer', __( 'Whizleaf sent an unexpected answer. Please try again.', 'whizleaf' ) );
		}

		return $url;
	}

	/**
	 * Ends the link on both sides. The local token goes even if Whizleaf cannot be reached.
	 */
	public function disconnect() {
		if ( $this->is_connected() ) {
			$this->request( 'POST', '/api/connect/disconnect', array() );
		}
		delete_option( self::OPTION_TOKEN );
		delete_option( self::OPTION_TEAM );
	}

	/**
	 * @param string               $method HTTP method.
	 * @param string               $path   API path.
	 * @param array<string, mixed> $body   JSON body.
	 * @param bool                 $auth   Whether to send the token.
	 * @return array<string, mixed>|WP_Error
	 */
	private function request( $method, $path, array $body, $auth = true ) {
		$headers = array(
			'Content-Type' => 'application/json',
			'Accept'       => 'application/json',
		);
		if ( $auth ) {
			$headers['Authorization'] = 'Bearer ' . (string) get_option( self::OPTION_TOKEN, '' );
		}
		$response = wp_remote_request(
			$this->base_url() . $path,
			array(
				'method'     => $method,
				'headers'    => $headers,
				'body'       => 'GET' === $method ? null : wp_json_encode( $body ),
				'timeout'    => 30,
				'user-agent' => 'Whizleaf-WooCommerce/' . WHIZLEAF_VERSION . '; ' . home_url(),
			)
		);
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$data   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$data   = is_array( $data ) ? $data : array();
		if ( 401 === $status && $auth ) {
			// The link was ended in Whizleaf: forget the token so the shop can connect again.
			delete_option( self::OPTION_TOKEN );
			delete_option( self::OPTION_TEAM );

			return new WP_Error( 'whizleaf_unauthorized', __( 'The link to Whizleaf has ended. Please connect again.', 'whizleaf' ) );
		}
		if ( $status < 200 || $status >= 300 ) {
			$messages = array(
				'no_products' => __( 'None of the chosen products has a name and a price.', 'whizleaf' ),
				'invalid_code' => __( 'The link request expired. Please connect again.', 'whizleaf' ),
			);
			$error = isset( $data['error'] ) ? (string) $data['error'] : '';

			/* translators: %d: HTTP status code */
			return new WP_Error( 'whizleaf_http', isset( $messages[ $error ] ) ? $messages[ $error ] : sprintf( __( 'Whizleaf could not be reached (error %d). Please try again in a minute.', 'whizleaf' ), $status ) );
		}

		return $data;
	}
}
