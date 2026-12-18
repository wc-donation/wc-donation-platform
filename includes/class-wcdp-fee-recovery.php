<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class WCDP_Fee_Recovery
 */
class WCDP_Fee_Recovery {

	public function __construct() {
		if ( get_option( 'wcdp_fee_recovery', 'no' ) !== 'yes' ) {
			return;
		}

		// Preferred position: inside the WCDP review-order footer, right above the fees.
		add_action( 'wcdp_fee_recovery', array( $this, 'add_fee_recovery_checkbox' ) );

		// Fallback for the default WooCommerce (or theme override) review-order template,
		// which only exposes the standard cart-contents hook.
		add_action( 'woocommerce_review_order_after_cart_contents', array( $this, 'add_fee_recovery_checkbox_fallback' ) );
		add_action( 'woocommerce_cart_calculate_fees', array( $this, 'add_transaction_fee_cart' ), 10, 1 );
		add_action( 'woocommerce_admin_field_wcdp_fee_recovery', array( $this, 'settings_fee_recovery' ) );
	}

	/**
	 * Add the fee recovery checkbox at the fallback position.
	 *
	 * When the WCDP review-order template renders, it calls the dedicated
	 * wcdp_fee_recovery hook, so the checkbox is already shown in its preferred
	 * footer position and must not be rendered again here.
	 */
	public function add_fee_recovery_checkbox_fallback(): void {
		if ( ! empty( WCDP_Hooks::$using_wcdp_review_order ) ) {
			return;
		}
		$this->add_fee_recovery_checkbox();
	}

	/**
	 * Add a checkbox to the WooCommerce checkout form
	 */
	public function add_fee_recovery_checkbox(): void {
		if ( ! WCDP_Form::cart_contains_donation() ) {
			return;
		}
		?>
		<tr class="wcdp-fee-recovery-row">
			<th colspan="2">
				<label class="wcdp-fee-recovery" for="wcdp_fee_recovery">
					<input type="checkbox" id="wcdp_fee_recovery" class="wcdp-fee-recovery__input" name="wcdp_fee_recovery"
						value="wcdp_fee_recovery" <?php checked( $this->is_fee_recovery_checked() ); ?>>
					<span class="wcdp-fee-recovery__body">
						<span></span>
						<span class="wcdp-fee-recovery__body-header">
							<?php esc_html_e( 'Yes, I want to cover the transaction fee.', 'wc-donation-platform' ); ?>
						</span>
						<span class="wcdp-fee-recovery__body-cover-checkbox">
							<svg class="wcdp-fee-recovery__body-cover-checkbox--svg" viewBox="0 0 12 10">
								<polyline points="1.5 6 4.5 9 10.5 1"></polyline>
							</svg>
						</span>
					</span>
				</label>
			</th>
		</tr>
		<?php
	}

	/**
	 * Add the transaction fee to the cart if the checkbox is checked
	 */
	public function add_transaction_fee_cart( WC_Cart $cart ): void {
		if ( is_admin() && ! defined( 'DOING_AJAX' ) || is_null( WC()->cart ) ) {
			return;
		}

		$payment_method = $this->get_selected_payment_method();
		if ( ! $payment_method ) {
			return;
		}

		$fees = $this->get_fee_values();
		if ( ! isset( $fees[ $payment_method ] ) ) {
			return;
		}

		$value_fixed    = isset( $fees[ $payment_method ]['fixed'] ) ? max( 0, (float) $fees[ $payment_method ]['fixed'] ) : 0;
		$value_variable = isset( $fees[ $payment_method ]['variable'] )
			? min( 100, max( 0, (float) $fees[ $payment_method ]['variable'] ) )
			: 0;

		$amount = $cart->get_cart_contents_total();
		$fee    = $value_fixed + ( $value_variable / 100 * $amount );
		$fee    = apply_filters( 'wcdp_fee_amount', $fee, $payment_method, $cart );

		$cart->add_fee( __( 'Transaction costs', 'wc-donation-platform' ), $fee );
	}

	/**
	 * Add Fee recovery options table to general settings
	 */
	public function settings_fee_recovery( $value ): void {
		?>
		<script>
			(function ($) {
				function toggleFeeRecovery() {
					$('.show_if_fee_recovery').toggle($('#wcdp_fee_recovery').prop('checked'));
				}
				$(document).ready(toggleFeeRecovery);
				$('#wcdp_fee_recovery').on('change', toggleFeeRecovery);
			})(jQuery);
		</script>
		<tr class="show_if_fee_recovery">
			<th scope="row" class="titledesc"></th>
			<td class="forminp forminp-checkbox">
				<fieldset>
					<?php
					$payment_methods = WC()->payment_gateways->get_available_payment_gateways();
					if ( ! $payment_methods ) {
						esc_html_e( 'No active payment methods found.', 'wc-donation-platform' );
						return;
					}

					esc_html_e( 'Enter the fixed transaction costs in the left field and the percentage transaction costs in the right field.', 'wc-donation-platform' );
					$fees = $this->get_fee_values();
					?>
					<table>
						<?php
						foreach ( $payment_methods as $method ) :
							$fee_data       = $fees[ $method->id ] ?? array();
							$value_fixed    = max( 0, (float) ( $fee_data['fixed'] ?? 0 ) );
							$value_variable = min( 100, max( 0, (float) ( $fee_data['variable'] ?? 0 ) ) );
							?>
							<tr>
								<td><label><?php echo esc_html( $method->get_title() ); ?></label></td>
								<td>
									<?php echo esc_html( get_woocommerce_currency_symbol() ); ?>
									<input name="wcdp_fixed_<?php echo esc_attr( $method->id ); ?>"
										id="wcdp_fixed_<?php echo esc_attr( $method->id ); ?>" type="number" style="width: 100px;"
										value="<?php echo esc_attr( $value_fixed ); ?>"
										placeholder="<?php esc_html_e( 'Fixed', 'wc-donation-platform' ); ?>" min="0"
										step="<?php echo esc_attr( $value['step'] ?? '0.01' ); ?>" />
									<?php esc_html_e( '(fixed)', 'wc-donation-platform' ); ?>&nbsp;&nbsp;&nbsp;
									<input name="wcdp_variable_<?php echo esc_attr( $method->id ); ?>"
										id="wcdp_variable_<?php echo esc_attr( $method->id ); ?>" type="number" style="width: 100px;"
										value="<?php echo esc_attr( $value_variable ); ?>"
										placeholder="<?php esc_html_e( 'Variable', 'wc-donation-platform' ); ?>" min="0" max="100"
										step="any" />
									% <?php esc_html_e( '(variable)', 'wc-donation-platform' ); ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
				</fieldset>
			</td>
		</tr>
		<?php
	}

	/**
	 * Return the configured per-gateway fee values.
	 *
	 * The plugin stores a JSON string, but imported/CLI-written options may be
	 * arrays. Normalise both forms to an array.
	 *
	 * @return array
	 */
	private function get_fee_values(): array {
		$raw_values = get_option( 'wcdp_fee_recovery_values', '{}' );

		if ( is_array( $raw_values ) ) {
			return $raw_values;
		}

		if ( ! is_string( $raw_values ) || '' === $raw_values ) {
			return array();
		}

		$values = json_decode( $raw_values, true );

		return is_array( $values ) ? $values : array();
	}

	/**
	 * Check if the fee recovery checkbox was checked
	 */
	private function is_fee_recovery_checked(): bool {
		$post_data = $this->get_post_data();
		return '' !== $post_data && strpos( $post_data, 'wcdp_fee_recovery=wcdp_fee_recovery' ) !== false;
	}

	/**
	 * Return the raw WooCommerce checkout post_data payload as a safe string.
	 *
	 * WooCommerce sends the serialized checkout form in the post_data field.
	 * Guard against array input so a malformed request cannot trigger a
	 * TypeError in strpos()/preg_match().
	 */
	private function get_post_data(): string {
		if ( ! isset( $_POST['post_data'] ) || ! is_string( $_POST['post_data'] ) ) {
			return '';
		}

		return wp_unslash( $_POST['post_data'] );
	}

	/**
	 * Get the selected payment method from request data
	 */
	private function get_selected_payment_method(): ?string {
		if ( $this->is_fee_recovery_checked() ) {
			if ( preg_match( '/payment_method=([\w-]+)/', $this->get_post_data(), $matches ) ) {
				return sanitize_key( $matches[1] );
			}
			return null;
		}

		if ( ! isset( $_POST['wcdp_fee_recovery'], $_POST['payment_method'] ) || ! is_scalar( $_POST['payment_method'] ) ) {
			return null;
		}

		return sanitize_key( wp_unslash( (string) $_POST['payment_method'] ) );
	}
}
