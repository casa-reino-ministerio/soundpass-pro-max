<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Handles WooCommerce Subscriptions annual renewal:
 * extends all active stream licenses for the subscriber by 365 days.
 *
 * Requires WC Subscriptions to be active — checked in soundpass_run()
 * before this class is registered.
 */
class SoundPass_Membership {

	/**
	 * Called on `woocommerce_subscription_renewal_payment_complete`.
	 *
	 * @param \WC_Subscription $subscription
	 */
	public function extend_user_licenses( $subscription ): void {
		if ( ! $subscription ) return;

		// Only process annual subscriptions
		$period   = $subscription->get_billing_period();
		$interval = (int) $subscription->get_billing_interval();

		$is_annual = ( $period === 'year' && $interval === 1 )
			|| ( $period === 'month' && $interval === 12 );

		if ( ! $is_annual ) return;

		$user_id = $subscription->get_user_id();
		if ( ! $user_id ) return;

		$this->extend_stream_licenses( $user_id, 365 );

		// Log the renewal action in subscription notes
		$subscription->add_order_note(
			sprintf(
				/* translators: number of days */
				__( 'SoundPass: licencias stream del usuario extendidas %d días por renovación anual.', 'soundpass-pro-max' ),
				365
			)
		);
	}

	/**
	 * Extend all active stream licenses for $user_id by $days.
	 */
	private function extend_stream_licenses( int $user_id, int $days ): void {
		global $wpdb;

		$ids = $wpdb->get_col( $wpdb->prepare(
			"SELECT id FROM {$wpdb->prefix}sp_licenses
			 WHERE user_id = %d
			   AND license_type = 'stream'
			   AND (expires_at IS NULL OR expires_at > NOW())",
			$user_id
		) );

		foreach ( $ids as $id ) {
			SoundPass_Licenses::extend( (int) $id, $days );
		}
	}
}
