<?php
/**
 * The WooCommerce shipping method.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping;

use Penxel\JntWeightShipping\Admin\RateTableField;
use Penxel\JntWeightShipping\Domain\InvalidRateTable;
use Penxel\JntWeightShipping\Domain\RateCalculator;
use Penxel\JntWeightShipping\Domain\RateTable;
use Penxel\JntWeightShipping\Domain\Weight;
use Penxel\JntWeightShipping\Support\WeightResolver;
use WC_Product;
use WC_Shipping_Method;

/**
 * Weight-based rate for one shipping zone.
 *
 * Settings open on their own page (no `instance-settings-modal` support) because
 * the rate table editor needs more room than the zone modal gives it.
 */
class ShippingMethod extends WC_Shipping_Method {

	use RateTableField;

	/**
	 * Constructor.
	 *
	 * @param int $instance_id Shipping method instance ID.
	 */
	public function __construct( $instance_id = 0 ) {
		parent::__construct( $instance_id );

		$this->id                 = Plugin::METHOD_ID;
		$this->method_title       = __( 'J&T Weight Shipping', 'jnt-weight-shipping' );
		$this->method_description = __( 'Charge by total cart weight using a courier rate table, plus one rule for anything heavier than the table.', 'jnt-weight-shipping' );
		$this->supports           = array( 'shipping-zones', 'instance-settings' );

		$this->init();
	}

	/**
	 * Load settings and hook saving.
	 */
	public function init(): void {
		$this->instance_form_fields = $this->fields();
		$this->title                = (string) $this->get_option( 'title', __( 'J&T Express', 'jnt-weight-shipping' ) );
		$this->tax_status           = (string) $this->get_option( 'tax_status', 'taxable' );

		// No woocommerce_update_options_shipping_{id} hook: the instance settings
		// screen calls process_admin_options() itself.
	}

	/**
	 * Instance settings.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function fields(): array {
		return array(
			'title'               => array(
				'title'       => __( 'Title', 'jnt-weight-shipping' ),
				'type'        => 'text',
				'description' => __( 'Name the customer sees at checkout.', 'jnt-weight-shipping' ),
				'default'     => __( 'J&T Express', 'jnt-weight-shipping' ),
				'desc_tip'    => true,
			),
			'tax_status'          => array(
				'title'   => __( 'Tax status', 'jnt-weight-shipping' ),
				'type'    => 'select',
				'class'   => 'wc-enhanced-select',
				'default' => 'taxable',
				'options' => array(
					'taxable' => __( 'Taxable', 'jnt-weight-shipping' ),
					'none'    => _x( 'None', 'Tax status', 'jnt-weight-shipping' ),
				),
			),
			'rate_table'          => array(
				'title'   => __( 'Rate table', 'jnt-weight-shipping' ),
				'type'    => 'jnt_rate_table',
				'default' => '',
			),
			'default_item_weight' => array(
				'title'       => __( 'Default item weight (kg)', 'jnt-weight-shipping' ),
				'type'        => 'decimal',
				'placeholder' => '0',
				'description' => __( 'Used for products that have no weight set. Leave empty to count them as weightless.', 'jnt-weight-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'packaging_weight'    => array(
				'title'       => __( 'Packaging weight (kg)', 'jnt-weight-shipping' ),
				'type'        => 'decimal',
				'placeholder' => '0',
				'description' => __( 'Added once to every package, e.g. the box and filler.', 'jnt-weight-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
			'max_weight'          => array(
				'title'       => __( 'Maximum weight (kg)', 'jnt-weight-shipping' ),
				'type'        => 'decimal',
				'placeholder' => __( 'No limit', 'jnt-weight-shipping' ),
				'description' => __( 'Hide this method when the package is heavier than this. Leave empty for no limit.', 'jnt-weight-shipping' ),
				'default'     => '',
				'desc_tip'    => true,
			),
		);
	}

	/**
	 * Price the package and offer one rate.
	 *
	 * @param array<string, mixed> $package Package from the cart.
	 */
	public function calculate_shipping( $package = array() ): void {
		$table = $this->rateTable();
		if ( null === $table ) {
			return;
		}

		$resolver = new WeightResolver(
			$this->kgOption( 'default_item_weight' ) ?? 0,
			$this->kgOption( 'packaging_weight' ) ?? 0
		);
		$resolved = $resolver->resolve( $this->packageItems( $package ) );

		/**
		 * Filters the package weight in grams before it is priced.
		 *
		 * @since 1.0.0
		 *
		 * @param int                  $grams   Total weight in grams, packaging included.
		 * @param array<string, mixed> $package Package from the cart.
		 * @param ShippingMethod       $method  This shipping method instance.
		 */
		$grams = (int) apply_filters( 'jnt_weight_shipping_package_grams', $resolved->grams, $package, $this );

		$max = $this->kgOption( 'max_weight' );
		if ( null !== $max && $max > 0 && $grams > $max ) {
			return;
		}

		$quote = ( new RateCalculator() )->quote( $grams, $table );
		if ( null === $quote ) {
			return;
		}

		/**
		 * Filters the final shipping cost.
		 *
		 * @since 1.0.0
		 *
		 * @param float                       $cost    Cost in store currency.
		 * @param array<string, mixed>        $package Package from the cart.
		 * @param ShippingMethod              $method  This shipping method instance.
		 * @param \Penxel\JntWeightShipping\Domain\Quote $quote Price breakdown.
		 */
		$cost = (float) apply_filters( 'jnt_weight_shipping_cost', $quote->cost(), $package, $this, $quote );

		$this->add_rate(
			array(
				'id'        => $this->get_rate_id(),
				'label'     => $this->title,
				'cost'      => $cost,
				'package'   => $package,
				'meta_data' => array(
					'_jnt_weight_grams' => $grams,
				),
			)
		);
	}

	/**
	 * Saved rate table, or null when none is set yet.
	 */
	public function rateTable(): ?RateTable {
		$json = (string) $this->get_option( 'rate_table', '' );
		if ( '' === $json ) {
			return null;
		}

		try {
			return RateTable::fromJson( $json );
		} catch ( InvalidRateTable $e ) {
			return null;
		}
	}

	/**
	 * Map cart lines to plain weight items.
	 *
	 * @param array<string, mixed> $package Package from the cart.
	 * @return list<array{grams: int|null, qty: int}>
	 */
	private function packageItems( array $package ): array {
		$items    = array();
		$contents = isset( $package['contents'] ) && is_array( $package['contents'] ) ? $package['contents'] : array();

		foreach ( $contents as $line ) {
			$product = $line['data'] ?? null;
			if ( ! $product instanceof WC_Product || ! $product->needs_shipping() ) {
				continue;
			}

			$weight  = $product->get_weight();
			$items[] = array(
				'grams' => '' === $weight ? null : (int) round( (float) wc_get_weight( (float) $weight, 'g' ) ),
				'qty'   => (int) ( $line['quantity'] ?? 0 ),
			);
		}

		return $items;
	}

	/**
	 * Read a kg setting as grams.
	 *
	 * @param string $key Option key.
	 */
	private function kgOption( string $key ): ?int {
		$value = (string) $this->get_option( $key, '' );
		if ( '' === $value ) {
			return null;
		}

		$grams = Weight::kgToGrams( $value );
		return null === $grams ? null : max( 0, $grams );
	}

	/**
	 * Reject negative numbers in the kg fields.
	 *
	 * @param string      $key   Field key.
	 * @param string|null $value Posted value.
	 * @throws \Exception When the value is negative.
	 */
	public function validate_decimal_field( $key, $value ) {
		$value = parent::validate_decimal_field( $key, $value );

		if ( '' !== $value && (float) $value < 0 ) {
			/* translators: %s: field label */
			throw new \Exception( sprintf( esc_html__( '%s cannot be negative.', 'jnt-weight-shipping' ), esc_html( (string) ( $this->instance_form_fields[ $key ]['title'] ?? $key ) ) ) );
		}

		return $value;
	}
}
