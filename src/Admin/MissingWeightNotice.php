<?php
/**
 * Warns about products without a weight.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Admin;

use WP_Query;

/**
 * A product with no weight ships for the first-row price (or the default weight),
 * which silently undercharges. This notice makes the gap visible on the shipping
 * screens and links to a filtered product list.
 */
final class MissingWeightNotice {

	private const TRANSIENT    = 'jnt_weight_shipping_missing_weight_count';
	private const DISMISS_META = 'jnt_weight_shipping_dismissed_missing_weight';
	private const DISMISS_ARG  = 'jnt-ws-dismiss-weight';
	private const FILTER_ARG   = 'jnt_ws_missing_weight';

	/**
	 * Register hooks.
	 */
	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'render' ) );
		add_action( 'admin_init', array( self::class, 'maybeDismiss' ) );
		add_action( 'pre_get_posts', array( self::class, 'filterProductList' ) );
		add_action( 'save_post_product', array( self::class, 'flush' ) );
		add_action( 'woocommerce_update_product', array( self::class, 'flush' ) );
	}

	/**
	 * Show the notice on the shipping settings screens.
	 */
	public static function render(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Read-only screen detection.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
		// phpcs:enable

		if ( 'wc-settings' !== $page || 'shipping' !== $tab || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		$count = self::count();
		if ( 0 === $count || (int) get_user_meta( get_current_user_id(), self::DISMISS_META, true ) === $count ) {
			return;
		}

		$list    = admin_url( 'edit.php?post_type=product&' . self::FILTER_ARG . '=1' );
		$dismiss = wp_nonce_url( add_query_arg( self::DISMISS_ARG, $count ), self::DISMISS_ARG );

		printf(
			'<div class="notice notice-warning"><p>%s <a href="%s">%s</a> · <a href="%s">%s</a></p></div>',
			esc_html(
				sprintf(
					/* translators: %d: number of products */
					_n(
						'J&T Weight Shipping: %d physical product has no weight, so its shipping may be undercharged.',
						'J&T Weight Shipping: %d physical products have no weight, so their shipping may be undercharged.',
						$count,
						'jnt-weight-shipping'
					),
					$count
				)
			),
			esc_url( $list ),
			esc_html__( 'Show them', 'jnt-weight-shipping' ),
			esc_url( $dismiss ),
			esc_html__( 'Dismiss', 'jnt-weight-shipping' )
		);
	}

	/**
	 * Remember the dismissal for the current count; a new product without weight shows it again.
	 */
	public static function maybeDismiss(): void {
		if ( ! isset( $_GET[ self::DISMISS_ARG ] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Verified below.
			return;
		}

		check_admin_referer( self::DISMISS_ARG );
		update_user_meta( get_current_user_id(), self::DISMISS_META, absint( $_GET[ self::DISMISS_ARG ] ) );

		wp_safe_redirect( remove_query_arg( array( self::DISMISS_ARG, '_wpnonce' ) ) );
		exit;
	}

	/**
	 * Number of published, non-virtual simple products with no weight (cached 10 minutes).
	 */
	public static function count(): int {
		$cached = get_transient( self::TRANSIENT );
		if ( false !== $cached ) {
			return (int) $cached;
		}

		$query = new WP_Query(
			array_merge(
				self::queryArgs(),
				array(
					'post_type'      => 'product',
					'post_status'    => 'publish',
					'fields'         => 'ids',
					'posts_per_page' => 1,
				)
			)
		);

		$count = (int) $query->found_posts;
		set_transient( self::TRANSIENT, $count, 10 * MINUTE_IN_SECONDS );

		return $count;
	}

	/**
	 * Apply the same filter to Products → All Products when linked from the notice.
	 *
	 * @param WP_Query $query Main admin query.
	 */
	public static function filterProductList( WP_Query $query ): void {
		if ( ! is_admin() || ! $query->is_main_query() || empty( $_GET[ self::FILTER_ARG ] ) || 'product' !== $query->get( 'post_type' ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only list filter.
			return;
		}

		foreach ( self::queryArgs() as $key => $value ) {
			$query->set( $key, $value );
		}
	}

	/**
	 * Clear the cached count when a product changes.
	 */
	public static function flush(): void {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Shared query clauses: simple, non-virtual, empty weight.
	 *
	 * Variable products are skipped because a variation may carry its own weight.
	 *
	 * @return array<string, mixed>
	 */
	private static function queryArgs(): array {
		return array(
			// phpcs:disable WordPress.DB.SlowDBQuery -- Admin-only, cached count.
			'tax_query'  => array(
				array(
					'taxonomy' => 'product_type',
					'field'    => 'slug',
					'terms'    => array( 'simple' ),
				),
			),
			'meta_query' => array(
				'relation' => 'AND',
				array(
					'relation' => 'OR',
					array(
						'key'     => '_weight',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => '_weight',
						'value' => '',
					),
				),
				array(
					'relation' => 'OR',
					array(
						'key'     => '_virtual',
						'compare' => 'NOT EXISTS',
					),
					array(
						'key'   => '_virtual',
						'value' => 'no',
					),
				),
			),
			// phpcs:enable
		);
	}
}
