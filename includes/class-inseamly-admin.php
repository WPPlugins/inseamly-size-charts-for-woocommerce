<?php
/**
 * The plugin's page in the WordPress dashboard (WooCommerce > Size charts).
 *
 * @package Inseamly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Connect, open and disconnect.
 */
final class Inseamly_Admin {

	const CAPABILITY = 'manage_woocommerce';

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ), 60 );
		add_action( 'admin_init', array( __CLASS__, 'privacy_text' ) );
		add_action( 'admin_post_inseamly_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_inseamly_open', array( __CLASS__, 'handle_open' ) );
		add_action( 'admin_post_inseamly_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( INSEAMLY_FILE ), array( __CLASS__, 'plugin_links' ) );
	}

	/**
	 * Adds the page.
	 *
	 * @return void
	 */
	public static function menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Size charts', 'inseamly-size-charts-for-woocommerce' ),
			__( 'Size charts', 'inseamly-size-charts-for-woocommerce' ),
			self::CAPABILITY,
			'inseamly',
			array( __CLASS__, 'page' )
		);
	}

	/**
	 * Address of the page.
	 *
	 * @return string
	 */
	private static function page_url() {
		return admin_url( 'admin.php?page=inseamly' );
	}

	/**
	 * "Size charts" link in the plugin list.
	 *
	 * @param string[] $links Links.
	 * @return string[]
	 */
	public static function plugin_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::page_url() ) . '">' . esc_html__( 'Size charts', 'inseamly-size-charts-for-woocommerce' ) . '</a>' );
		return $links;
	}

	/**
	 * Suggested text for the store's privacy policy.
	 *
	 * @return void
	 */
	public static function privacy_text() {
		wp_add_privacy_policy_content(
			'Inseamly Size Charts',
			'<p>' . esc_html__( 'Our product pages show size charts from Inseamly (IGLOMART LLC). To load a size chart, your browser asks Inseamly\'s server for the chart of the product you are viewing. Like any web request, this includes your IP address, which Inseamly does not store. Inseamly sets no cookies on our store.', 'inseamly-size-charts-for-woocommerce' ) . '</p>'
		);
	}

	/**
	 * Stops requests that aren't from a store manager using our forms.
	 *
	 * @param string $action Action name.
	 * @return void
	 */
	private static function guard( $action ) {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'inseamly-size-charts-for-woocommerce' ), '', array( 'response' => 403 ) );
		}
		check_admin_referer( $action );
	}

	/**
	 * Goes back to our page, showing a message there.
	 *
	 * @param string $type success or error.
	 * @param string $text Message.
	 * @return void
	 */
	private static function back( $type, $text ) {
		set_transient( 'inseamly_notice_' . get_current_user_id(), array( $type, $text ), MINUTE_IN_SECONDS );
		wp_safe_redirect( self::page_url() );
		exit;
	}

	/**
	 * Connect button.
	 *
	 * @return void
	 */
	public static function handle_connect() {
		self::guard( 'inseamly_connect' );
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- guard() checks the nonce.
		$result = Inseamly_Connection::connect( empty( $_POST['new_store'] ) );
		if ( is_wp_error( $result ) ) {
			self::back( 'error', $result->get_error_message() );
		}
		self::back( 'success', __( 'Your store is connected. Click "Open size charts" to create your first chart.', 'inseamly-size-charts-for-woocommerce' ) );
	}

	/**
	 * Open button: signs the user in to Inseamly (in a new tab).
	 *
	 * @return void
	 */
	public static function handle_open() {
		self::guard( 'inseamly_open' );
		$url = Inseamly_Connection::open_url();
		if ( is_wp_error( $url ) ) {
			self::back( 'error', $url->get_error_message() );
		}
		add_filter( 'allowed_redirect_hosts', array( __CLASS__, 'allow_service' ) );
		nocache_headers();
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Lets wp_safe_redirect() go to the Inseamly service.
	 *
	 * @param string[] $hosts Allowed hosts.
	 * @return string[]
	 */
	public static function allow_service( $hosts ) {
		$hosts[] = wp_parse_url( Inseamly_Connection::service_url(), PHP_URL_HOST );
		return $hosts;
	}

	/**
	 * Disconnect button.
	 *
	 * @return void
	 */
	public static function handle_disconnect() {
		self::guard( 'inseamly_disconnect' );
		Inseamly_Connection::disconnect();
		self::back( 'success', __( 'Your store is disconnected. We keep your charts for 30 days in case you connect again.', 'inseamly-size-charts-for-woocommerce' ) );
	}

	/**
	 * Opens a form that posts to one of our handlers.
	 *
	 * @param string $action  Action name.
	 * @param bool   $new_tab Open in a new tab.
	 * @return void
	 */
	private static function form_start( $action, $new_tab = false ) {
		echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"' . ( $new_tab ? ' target="_blank"' : '' ) . '>';
		echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
		wp_nonce_field( $action );
	}

	/**
	 * The page.
	 *
	 * @return void
	 */
	public static function page() {
		if ( ! current_user_can( self::CAPABILITY ) ) {
			return;
		}
		echo '<div class="wrap"><h1>' . esc_html__( 'Size charts', 'inseamly-size-charts-for-woocommerce' ) . '</h1>';

		$key    = 'inseamly_notice_' . get_current_user_id();
		$notice = get_transient( $key );
		if ( is_array( $notice ) ) {
			delete_transient( $key );
			echo '<div class="notice is-dismissible notice-' . ( 'error' === $notice[0] ? 'error' : 'success' ) . '"><p>' . esc_html( $notice[1] ) . '</p></div>';
		}

		if ( ! Inseamly_Connection::is_connected() ) {
			self::page_connect();
		} elseif ( Inseamly_Connection::address_changed() ) {
			self::page_moved();
		} else {
			self::page_connected();
		}
		echo '</div>';
	}

	/**
	 * The page before connecting.
	 *
	 * @return void
	 */
	private static function page_connect() {
		echo '<div class="card"><h2>' . esc_html__( 'Help shoppers pick the right size', 'inseamly-size-charts-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Inseamly adds a "Size guide" link to your product pages. It is an online service: you create your size charts at Inseamly, and this plugin shows them in your store. The free plan includes 3 size charts.', 'inseamly-size-charts-for-woocommerce' ) . '</p>';
		self::form_start( 'inseamly_connect' );
		echo '<p><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Connect my store', 'inseamly-size-charts-for-woocommerce' ) . '</button></p></form>';
		echo '<p class="description">' . esc_html__( 'When you click Connect, your store\'s name and web address are sent to Inseamly (IGLOMART LLC). Inseamly can then read your product names, categories, tags and brands, so you can choose which products get a chart. It can\'t read orders or customers. To show a chart, your shoppers\' browsers load it from Inseamly.', 'inseamly-size-charts-for-woocommerce' ) . '</p>';
		self::legal_links();
		echo '</div>';
	}

	/**
	 * The page of a connected store.
	 *
	 * @return void
	 */
	private static function page_connected() {
		echo '<div class="card"><h2>' . esc_html__( 'Your store is connected', 'inseamly-size-charts-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Create and edit your size charts at Inseamly. The "Size guide" link then appears on your product pages, above the add-to-cart button.', 'inseamly-size-charts-for-woocommerce' ) . '</p>';
		self::form_start( 'inseamly_open', true );
		echo '<p><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Open size charts', 'inseamly-size-charts-for-woocommerce' ) . '</button></p></form>';
		echo '<p class="description">' . esc_html__( 'Opens in a new tab.', 'inseamly-size-charts-for-woocommerce' ) . '</p></div>';

		echo '<div class="card"><h2>' . esc_html__( 'Show it somewhere else', 'inseamly-size-charts-for-woocommerce' ) . '</h2>';
		/* translators: %s: shortcode */
		echo '<p>' . sprintf( esc_html__( 'To choose the place yourself, put the shortcode %s in your product page template.', 'inseamly-size-charts-for-woocommerce' ), '<code>[inseamly_size_guide]</code>' ) . '</p></div>';

		echo '<div class="card"><h2>' . esc_html__( 'Disconnect', 'inseamly-size-charts-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Your size guides disappear from your store. Your charts are kept for 30 days in case you connect again, then deleted.', 'inseamly-size-charts-for-woocommerce' ) . '</p>';
		self::form_start( 'inseamly_disconnect' );
		echo '<p><button type="submit" class="button">' . esc_html__( 'Disconnect', 'inseamly-size-charts-for-woocommerce' ) . '</button></p></form>';
		self::legal_links();
		echo '</div>';
	}

	/**
	 * The page after the site was moved or copied to another address.
	 *
	 * @return void
	 */
	private static function page_moved() {
		echo '<div class="card"><h2>' . esc_html__( 'Your site has a new address', 'inseamly-size-charts-for-woocommerce' ) . '</h2>';
		echo '<p>' . esc_html__( 'Did your store move here, or is this a copy of it (for example a test site)?', 'inseamly-size-charts-for-woocommerce' ) . '</p>';
		self::form_start( 'inseamly_connect' );
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'My store moved here', 'inseamly-size-charts-for-woocommerce' ) . '</button></p></form>';
		self::form_start( 'inseamly_connect' );
		echo '<input type="hidden" name="new_store" value="1">';
		echo '<p><button type="submit" class="button">' . esc_html__( 'This is a copy: start with no charts', 'inseamly-size-charts-for-woocommerce' ) . '</button></p></form></div>';
	}

	/**
	 * Links to the terms, the privacy policy and support.
	 *
	 * @return void
	 */
	private static function legal_links() {
		$base = Inseamly_Connection::service_url();
		echo '<p class="description">';
		echo '<a href="' . esc_url( $base . '/terms' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Terms of use', 'inseamly-size-charts-for-woocommerce' ) . '</a> · ';
		echo '<a href="' . esc_url( $base . '/privacy/woocommerce' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Privacy policy', 'inseamly-size-charts-for-woocommerce' ) . '</a> · ';
		echo '<a href="' . esc_url( $base . '/support' ) . '" target="_blank" rel="noopener">' . esc_html__( 'Support', 'inseamly-size-charts-for-woocommerce' ) . '</a></p>';
	}
}
