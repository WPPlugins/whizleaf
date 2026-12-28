<?php
/**
 * WooCommerce products in the form Whizleaf reads.
 *
 * @package Whizleaf
 */

defined( 'ABSPATH' ) || exit;

/**
 * Reads products the way shoppers see them: prices as shown in the shop (with or without tax,
 * following the shop's display setting), the main photo, the product page.
 */
class Whizleaf_Products {

	/** Whizleaf takes up to this many products at a time. */
	const MAX = 1000;

	/**
	 * Published products of the shop, on sale first, then the newest.
	 *
	 * @return int[]
	 */
	public static function all_ids() {
		$on_sale = array_map( 'intval', wc_get_product_ids_on_sale() );
		$others  = wc_get_products(
			array(
				'status'     => 'publish',
				'visibility' => 'visible',
				'limit'      => self::MAX,
				'orderby'    => 'date',
				'order'      => 'DESC',
				'return'     => 'ids',
			)
		);
		$parents = array();
		foreach ( $on_sale as $id ) {
			// wc_get_product_ids_on_sale() lists variations and their parents; keep the parents.
			$product = wc_get_product( $id );
			if ( $product && ! $product->is_type( 'variation' ) && 'publish' === $product->get_status() ) {
				$parents[] = $id;
			}
		}

		return array_slice( array_values( array_unique( array_merge( $parents, array_map( 'intval', (array) $others ) ) ) ), 0, self::MAX );
	}

	/**
	 * @param int[] $ids Product IDs.
	 * @return array<int, array<string, string>>
	 */
	public static function to_payload( array $ids ) {
		$out = array();
		foreach ( array_slice( $ids, 0, self::MAX ) as $id ) {
			$product = wc_get_product( (int) $id );
			if ( ! $product || 'publish' !== $product->get_status() ) {
				continue;
			}
			$item = self::item( $product );
			if ( null !== $item ) {
				$out[] = $item;
			}
		}

		return $out;
	}

	/**
	 * @param WC_Product $product A product.
	 * @return array<string, string>|null
	 */
	private static function item( $product ) {
		// A variable product: its lowest price (what "from …" shows in the shop).
		if ( $product->is_type( 'variable' ) ) {
			$price   = (float) $product->get_variation_price( 'min', true );
			$regular = (float) $product->get_variation_regular_price( 'min', true );
		} else {
			$price   = (float) wc_get_price_to_display( $product );
			$regular = '' !== (string) $product->get_regular_price() ? (float) wc_get_price_to_display( $product, array( 'price' => $product->get_regular_price() ) ) : 0.0;
		}
		if ( $price <= 0 ) {
			return null;
		}
		$image = $product->get_image_id() ? wp_get_attachment_image_url( $product->get_image_id(), 'large' ) : '';
		$ean   = method_exists( $product, 'get_global_unique_id' ) ? (string) $product->get_global_unique_id() : '';

		return array(
			'name'          => wp_strip_all_tags( $product->get_name() ),
			'price'         => self::decimal( $price ),
			'regular_price' => $regular > $price ? self::decimal( $regular ) : '',
			'image'         => $image ? (string) $image : '',
			'url'           => (string) get_permalink( $product->get_id() ),
			'sku'           => (string) $product->get_sku(),
			'ean'           => $ean,
			'brand'         => self::first_term( $product->get_id(), 'product_brand' ),
			'category'      => self::first_term( $product->get_id(), 'product_cat' ),
			'description'   => wp_trim_words( wp_strip_all_tags( (string) $product->get_short_description() ), 60, '…' ),
		);
	}

	/**
	 * @param float $amount A price.
	 * @return string "12.50"
	 */
	private static function decimal( $amount ) {
		return number_format( (float) $amount, wc_get_price_decimals(), '.', '' );
	}

	/**
	 * @param int    $id       Product ID.
	 * @param string $taxonomy Taxonomy name.
	 * @return string The first term's name, or ''.
	 */
	private static function first_term( $id, $taxonomy ) {
		if ( ! taxonomy_exists( $taxonomy ) ) {
			return '';
		}
		$terms = get_the_terms( $id, $taxonomy );
		if ( ! is_array( $terms ) ) {
			return '';
		}
		foreach ( $terms as $term ) {
			// "Uncategorized", the category WooCommerce gives products nobody sorted, says nothing.
			if ( 'product_cat' !== $taxonomy || (int) get_option( 'default_product_cat' ) !== (int) $term->term_id ) {
				return wp_strip_all_tags( $term->name );
			}
		}

		return '';
	}
}
