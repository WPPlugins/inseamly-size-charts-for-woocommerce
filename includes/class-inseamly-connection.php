<?php
/**
 * The link between this store and the Inseamly service.
 *
 * @package Inseamly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Stores the connection and talks to the Inseamly service.
 */
final class Inseamly_Connection {

	const OPTION = 'inseamly_connection';

	/**
	 * Address of the Inseamly service, without a trailing slash.
	 *
	 * @return string
	 */
	public static function service_url() {
		return defined( 'INSEAMLY_SERVICE_URL' ) ? untrailingslashit( INSEAMLY_SERVICE_URL ) : 'https://inseamly.app';
	}

	/**
	 * The saved connection: store_id, secret, widget_key, site_key, home, connected.
	 *
	 * @return array
	 */
	public static function get() {
		$saved = get_option( self::OPTION );
		return is_array( $saved ) ? $saved : array();
	}

	/**
	 * Whether the merchant has connected this store.
	 *
	 * @return bool
	 */
	public static function is_connected() {
		$c = self::get();
		return ! empty( $c['connected'] ) && ! empty( $c['widget_key'] );
	}

	/**
	 * Whether this site was copied from (or moved away from) the address it was connected at.
	 *
	 * @return bool
	 */
	public static function address_changed() {
		$c = self::get();
		return self::is_connected() && ( ! isset( $c['home'] ) || self::home() !== $c['home'] );
	}

	/**
	 * The site address as saved in the settings (language plugins filter home_url()).
	 *
	 * @return string
	 */
	private static function home() {
		return untrailingslashit( (string) get_option( 'home' ) );
	}

	/**
	 * Connects this site. Only called when the merchant clicks Connect.
	 *
	 * @param bool $as_same_store Get the charts of the earlier connection back, if there is one.
	 * @return true|WP_Error
	 */
	public static function connect( $as_same_store = true ) {
		$site_key = wp_generate_password( 40, false );
		$answer   = self::post(
			'connect',
			array(
				'site'        => self::home(),
				'catalog_url' => rest_url( 'inseamly/v1/catalog' ),
				'site_key'    => $site_key,
				'name'        => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			),
			$as_same_store
		);
		if ( is_wp_error( $answer ) ) {
			return $answer;
		}
		foreach ( array( 'store_id', 'secret', 'widget_key' ) as $field ) {
			if ( empty( $answer[ $field ] ) || ! is_string( $answer[ $field ] ) ) {
				return new WP_Error( 'inseamly_answer', self::error_text() );
			}
		}
		update_option(
			self::OPTION,
			array(
				'store_id'   => sanitize_text_field( $answer['store_id'] ),
				'secret'     => sanitize_text_field( $answer['secret'] ),
				'widget_key' => sanitize_text_field( $answer['widget_key'] ),
				'site_key'   => $site_key,
				'home'       => self::home(),
				'connected'  => true,
			)
		);
		return true;
	}

	/**
	 * A link that signs the current user in to Inseamly.
	 *
	 * @return string|WP_Error
	 */
	public static function open_url() {
		$answer = self::post( 'open', array( 'user' => (string) get_current_user_id() ), true );
		if ( is_wp_error( $answer ) ) {
			if ( 'inseamly_401' === $answer->get_error_code() ) {
				self::set_connected( false );
				return new WP_Error( 'inseamly_401', __( 'The connection to Inseamly was lost. Please connect your store again.', 'inseamly-size-charts-for-woocommerce' ) );
			}
			return $answer;
		}
		$url = isset( $answer['url'] ) ? (string) $answer['url'] : '';
		if ( 0 !== strpos( $url, self::service_url() . '/' ) ) {
			return new WP_Error( 'inseamly_answer', self::error_text() );
		}
		return $url;
	}

	/**
	 * Disconnects this store. The connection is remembered so that connecting again brings
	 * the charts back.
	 *
	 * @return void
	 */
	public static function disconnect() {
		// A copy of the store must not disconnect the real one.
		if ( self::is_connected() && ! self::address_changed() ) {
			self::post( 'disconnect', array(), true );
		}
		self::set_connected( false );
	}

	/**
	 * Saves whether the store is connected.
	 *
	 * @param bool $on New state.
	 * @return void
	 */
	private static function set_connected( $on ) {
		$c = self::get();
		if ( $c ) {
			$c['connected'] = $on;
			update_option( self::OPTION, $c );
		}
	}

	/**
	 * General error text.
	 *
	 * @return string
	 */
	private static function error_text() {
		return __( 'Inseamly could not be reached. Please try again in a minute.', 'inseamly-size-charts-for-woocommerce' );
	}

	/**
	 * Calls the Inseamly service.
	 *
	 * @param string $path      connect, open or disconnect.
	 * @param array  $body      Data to send.
	 * @param bool   $with_auth Send this store's credentials, if it has any.
	 * @return array|WP_Error
	 */
	private static function post( $path, $body, $with_auth ) {
		$headers = array( 'Content-Type' => 'application/json' );
		$c       = self::get();
		if ( $with_auth && ! empty( $c['store_id'] ) && ! empty( $c['secret'] ) ) {
			$headers['Authorization'] = 'Bearer ' . $c['store_id'] . '.' . $c['secret'];
		}
		$response = wp_remote_post(
			self::service_url() . '/api/woocommerce/' . $path,
			array(
				'timeout' => 15,
				'headers' => $headers,
				'body'    => wp_json_encode( (object) $body ),
			)
		);
		if ( is_wp_error( $response ) ) {
			return new WP_Error( 'inseamly_network', self::error_text() . ' (' . $response->get_error_message() . ')' );
		}
		$code   = (int) wp_remote_retrieve_response_code( $response );
		$answer = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( 200 === $code && is_array( $answer ) ) {
			return $answer;
		}
		if ( 400 === $code ) {
			return new WP_Error( 'inseamly_400', __( 'Inseamly only works on stores that are public on the internet, not on a local test site.', 'inseamly-size-charts-for-woocommerce' ) );
		}
		return new WP_Error( 'inseamly_' . $code, self::error_text() . ' (' . $code . ')' );
	}
}
