<?php
/**
 * What Inseamly needs to know about products to pick the right size chart.
 *
 * @package Inseamly
 */

defined( 'ABSPATH' ) || exit;

/**
 * Product facts, and the read-only REST route the Inseamly service uses to list products.
 */
final class Inseamly_Product {

	/**
	 * Hooks.
	 *
	 * @return void
	 */
	public static function init() {
		add_action( 'rest_api_init', array( __CLASS__, 'register_route' ) );
	}

	/**
	 * Plain text (WordPress keeps names HTML-encoded).
	 *
	 * @param string $text Name.
	 * @return string
	 */
	private static function plain( $text ) {
		return html_entity_decode( wp_strip_all_tags( (string) $text ), ENT_QUOTES, 'UTF-8' );
	}

	/**
	 * Names of a product's terms.
	 *
	 * @param int    $id       Product ID.
	 * @param string $taxonomy Taxonomy.
	 * @return string[]
	 */
	private static function term_names( $id, $taxonomy ) {
		$terms = taxonomy_exists( $taxonomy ) ? get_the_terms( $id, $taxonomy ) : false;
		if ( ! is_array( $terms ) ) {
			return array();
		}
		return array_map( array( __CLASS__, 'plain' ), wp_list_pluck( $terms, 'name' ) );
	}

	/**
	 * Categories (with their parents), tags and brand of a product.
	 *
	 * @param WC_Product $product Product.
	 * @return array
	 */
	public static function facts( $product ) {
		$id         = $product->get_id();
		$categories = array();
		foreach ( $product->get_category_ids() as $category ) {
			$categories[] = (int) $category;
			foreach ( get_ancestors( $category, 'product_cat', 'taxonomy' ) as $ancestor ) {
				$categories[] = (int) $ancestor;
			}
		}
		$brands = self::term_names( $id, 'product_brand' );
		return array(
			'id'         => $id,
			'name'       => self::plain( $product->get_name() ),
			'categories' => array_values( array_unique( $categories ) ),
			'tags'       => array_values( self::term_names( $id, 'product_tag' ) ),
			'brand'      => $brands ? reset( $brands ) : '',
		);
	}

	/**
	 * The product with this ID; for a variation, its parent.
	 *
	 * @param int $id Product ID.
	 * @return WC_Product|null
	 */
	private static function find( $id ) {
		$product = wc_get_product( $id );
		if ( $product && $product->is_type( 'variation' ) ) {
			$product = wc_get_product( $product->get_parent_id() );
		}
		return $product ? $product : null;
	}

	/**
	 * Registers GET /wp-json/inseamly/v1/catalog.
	 *
	 * @return void
	 */
	public static function register_route() {
		register_rest_route(
			'inseamly/v1',
			'/catalog',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'catalog' ),
				'permission_callback' => array( __CLASS__, 'may_read' ),
				'args'                => array(
					'kind' => array(
						'type'     => 'string',
						'enum'     => array( 'products', 'categories', 'product' ),
						'required' => true,
					),
					'q'    => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
					'id'   => array(
						'type'              => 'integer',
						'default'           => 0,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * Only the Inseamly service may read, with the key this site gave it when it connected.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return bool
	 */
	public static function may_read( $request ) {
		$c   = Inseamly_Connection::get();
		$key = (string) $request->get_header( 'x_inseamly_key' );
		return Inseamly_Connection::is_connected() && ! empty( $c['site_key'] ) && hash_equals( $c['site_key'], $key );
	}

	/**
	 * Answers the catalog route.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public static function catalog( $request ) {
		switch ( $request['kind'] ) {
			case 'product':
				$product = self::find( $request['id'] );
				$data    = array( 'product' => $product ? self::facts( $product ) : null );
				break;
			case 'categories':
				$data = array( 'items' => self::categories() );
				break;
			default:
				$data = array( 'items' => self::search( $request['q'] ) );
		}
		$response = new WP_REST_Response( $data );
		$response->header( 'Cache-Control', 'no-store' );
		return $response;
	}

	/**
	 * Up to 50 products whose name or text contains the search words.
	 *
	 * @param string $q Search words; empty for all.
	 * @return array
	 */
	private static function search( $q ) {
		$args = array(
			'limit'   => 50,
			'orderby' => 'title',
			'order'   => 'ASC',
			'status'  => array( 'publish', 'private', 'draft' ),
		);
		if ( '' !== $q ) {
			$args['s'] = $q;
		}
		$items = array();
		foreach ( wc_get_products( $args ) as $product ) {
			$items[] = array(
				'id'   => $product->get_id(),
				'name' => self::plain( $product->get_name() ),
			);
		}
		return $items;
	}

	/**
	 * All product categories, named "Parent / Child".
	 *
	 * @return array
	 */
	private static function categories() {
		$terms = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'number'     => 2000,
			)
		);
		if ( ! is_array( $terms ) ) {
			return array();
		}
		$by_id = array();
		foreach ( $terms as $term ) {
			$by_id[ $term->term_id ] = $term;
		}
		$items = array();
		foreach ( $terms as $term ) {
			$names = array( self::plain( $term->name ) );
			$up    = $term;
			for ( $i = 0; $i < 5 && $up->parent && isset( $by_id[ $up->parent ] ); $i++ ) {
				$up = $by_id[ $up->parent ];
				array_unshift( $names, self::plain( $up->name ) );
			}
			$items[] = array(
				'id'   => $term->term_id,
				'name' => implode( ' / ', $names ),
			);
		}
		usort(
			$items,
			static function ( $a, $b ) {
				return strcasecmp( $a['name'], $b['name'] );
			}
		);
		return $items;
	}
}
