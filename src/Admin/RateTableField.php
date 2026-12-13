<?php
/**
 * Custom "jnt_rate_table" settings field.
 *
 * @package Penxel\JntWeightShipping
 */

declare(strict_types=1);

namespace Penxel\JntWeightShipping\Admin;

use Penxel\JntWeightShipping\Domain\InvalidRateTable;
use Penxel\JntWeightShipping\Domain\RateTable;

/**
 * Renders and validates the rate table editor.
 *
 * WC_Settings_API looks for generate_{type}_html() and validate_{type}_field()
 * on the settings object, so this lives as a trait on the shipping method.
 *
 * The editor itself is built by assets/js/editor.js from the data-config
 * attribute; it writes the whole table as JSON into one hidden input.
 */
trait RateTableField {

	/**
	 * Render the field row.
	 *
	 * @param string               $key  Field key.
	 * @param array<string, mixed> $data Field definition.
	 */
	public function generate_jnt_rate_table_html( $key, $data ): string {
		$field_key = $this->get_field_key( $key );
		$value     = (string) $this->get_option( $key, '' );
		$table     = null;

		if ( '' !== $value ) {
			try {
				$table = RateTable::fromJson( $value )->toArray();
			} catch ( InvalidRateTable $e ) {
				$table = null;
			}
		}

		$config = array(
			'table'    => $table,
			'presets'  => Presets::forEditor(),
			'currency' => html_entity_decode( get_woocommerce_currency_symbol(), ENT_QUOTES, 'UTF-8' ),
			'ajax'     => array(
				'url'    => admin_url( 'admin-ajax.php' ),
				'nonce'  => wp_create_nonce( ParseEndpoint::ACTION ),
				'action' => ParseEndpoint::ACTION,
			),
			'i18n'     => EditorStrings::all(),
		);

		ob_start();
		?>
		<tr valign="top">
			<th scope="row" class="titledesc">
				<label for="<?php echo esc_attr( $field_key ); ?>"><?php echo wp_kses_post( (string) $data['title'] ); ?></label>
			</th>
			<td class="forminp">
				<input type="hidden" id="<?php echo esc_attr( $field_key ); ?>" name="<?php echo esc_attr( $field_key ); ?>" value="<?php echo esc_attr( $value ); ?>" />
				<div class="jnt-ws-editor" data-input="<?php echo esc_attr( $field_key ); ?>" data-config="<?php echo esc_attr( (string) wp_json_encode( $config ) ); ?>">
					<noscript><p><?php esc_html_e( 'The rate table editor needs JavaScript.', 'jnt-weight-shipping' ); ?></p></noscript>
				</div>
			</td>
		</tr>
		<?php
		return (string) ob_get_clean();
	}

	/**
	 * Validate the posted JSON and store it normalised.
	 *
	 * @param string      $key   Field key.
	 * @param string|null $value Posted JSON.
	 * @throws \Exception With a translated, row-by-row message when invalid.
	 */
	public function validate_jnt_rate_table_field( $key, $value ): string {
		$json = trim( wp_unslash( (string) $value ) );

		try {
			return RateTable::fromJson( '' === $json ? '{}' : $json )->toJson();
		} catch ( InvalidRateTable $e ) {
			throw new \Exception( esc_html( EditorStrings::errorSummary( $e ) ) );
		}
	}
}
