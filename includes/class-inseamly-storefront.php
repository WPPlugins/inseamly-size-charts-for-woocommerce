<?php
/**
 * Shows the size guide on product pages.
 *
 * @package Inseamly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds an empty box above the add-to-cart form; assets/inseamly.js fills it with the
 * product's size guide.
 */
final class Inseamly_Storefront {

	/**
	 * Whether the automatic box is on the page already.
	 *
	 * @var bool
	 */
	private static $printed = false;

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		// Classic themes, block themes and page builders all run this action above the form.
		add_action( 'woocommerce_before_add_to_cart_form', array( __CLASS__, 'print_box' ), 5 );
		add_shortcode( 'inseamly_size_guide', array( __CLASS__, 'shortcode' ) );
	}

	/**
	 * Prints the box, once per page.
	 *
	 * @return void
	 */
	public static function print_box() {
		global $product;
		if ( self::$printed || ! $product instanceof WC_Product || ! Inseamly_Connection::is_connected() ) {
			return;
		}
		self::$printed = true;
		self::enqueue();
		echo '<div class="inseamly-box" data-url="' . esc_url( self::chart_url( $product ) ) . '"></div>';
	}

	/**
	 * [inseamly_size_guide]: the size guide in a place the merchant chooses.
	 *
	 * @return string
	 */
	public static function shortcode() {
		global $product;
		$current = $product instanceof WC_Product ? $product : wc_get_product( get_the_ID() );
		if ( ! $current || ! Inseamly_Connection::is_connected() ) {
			return '';
		}
		self::enqueue();
		return '<div class="inseamly-box" data-here="1" data-url="' . esc_url( self::chart_url( $current ) ) . '"></div>';
	}

	/**
	 * Loads the script and stylesheet, after the page.
	 *
	 * @return void
	 */
	private static function enqueue() {
		$base = plugins_url( 'assets/', INSEAMLY_FILE );
		$late = array(
			'in_footer' => true,
			'strategy'  => 'defer',
		);
		wp_enqueue_style( 'inseamly', $base . 'size-guide.css', array(), INSEAMLY_VERSION );
		wp_enqueue_script( 'inseamly-size-guide', $base . 'size-guide.js', array(), INSEAMLY_VERSION, $late );
		wp_enqueue_script( 'inseamly', $base . 'inseamly.js', array( 'inseamly-size-guide' ), INSEAMLY_VERSION, $late );
	}

	/**
	 * Where the browser asks for this product's size guide.
	 *
	 * @param WC_Product $product Product.
	 * @return string
	 */
	private static function chart_url( $product ) {
		$c     = Inseamly_Connection::get();
		$facts = Inseamly_Product::facts( $product );
		$query = array(
			'k=' . rawurlencode( $c['widget_key'] ),
			'p=' . (int) $facts['id'],
			'lang=' . rawurlencode( str_replace( '_', '-', determine_locale() ) ),
		);
		foreach ( array_slice( $facts['categories'], 0, 50 ) as $category ) {
			$query[] = 'c=' . (int) $category;
		}
		foreach ( array_slice( $facts['tags'], 0, 50 ) as $tag ) {
			$query[] = 't=' . rawurlencode( $tag );
		}
		if ( '' !== $facts['brand'] ) {
			$query[] = 'v=' . rawurlencode( $facts['brand'] );
		}
		return Inseamly_Connection::service_url() . '/widget/v1/chart?' . implode( '&', $query );
	}
}
