<?php
/**
 * Sequential invoice number generator.
 *
 * @package WooPdfInvoice
 */

declare( strict_types=1 );

namespace WooPdfInvoice\Invoice;

use WooPdfInvoice\Admin\Settings;

/**
 * Class NumberGenerator
 */
final class NumberGenerator {

	/**
	 * Option key holding the next invoice counter.
	 *
	 * @var string
	 */
	public const COUNTER_OPTION = 'wpi_invoice_counter';

	/**
	 * Assigns the next number and advances the counter atomically.
	 *
	 * @return string
	 */
	public function next(): string {
		$settings = Settings::get();

		$counter   = $this->increment_counter();
		$padding   = max( 1, min( 12, (int) ( $settings['invoice_padding'] ?? 4 ) ) );
		$formatted = str_pad( (string) $counter, $padding, '0', STR_PAD_LEFT );

		return $this->compose( $settings, $formatted );
	}

	/**
	 * Atomically reads and advances the counter, returning the value assigned
	 * to this call.
	 *
	 * A plain get_option()/update_option() round trip is not safe under
	 * concurrent requests: two orders processed at (near) the same time can
	 * both read the same counter value and mint duplicate invoice numbers,
	 * which is unacceptable for a legally-sequential numbering scheme. The
	 * `SELECT ... FOR UPDATE` below takes a row lock on the option row for
	 * the duration of the transaction, so a second concurrent caller blocks
	 * until the first has read and advanced the counter, instead of racing it.
	 *
	 * @return int
	 */
	private function increment_counter(): int {
		global $wpdb;

		if ( false === get_option( self::COUNTER_OPTION, false ) ) {
			add_option( self::COUNTER_OPTION, 1, '', false );
		}

		$wpdb->query( 'START TRANSACTION' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		$counter = (int) $wpdb->get_var( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"SELECT option_value FROM {$wpdb->options} WHERE option_name = %s FOR UPDATE", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::COUNTER_OPTION
			)
		);
		$counter = max( 1, $counter );

		$wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->prepare(
				"UPDATE {$wpdb->options} SET option_value = %d WHERE option_name = %s", // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				$counter + 1,
				self::COUNTER_OPTION
			)
		);

		$wpdb->query( 'COMMIT' ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching

		wp_cache_delete( self::COUNTER_OPTION, 'options' );

		return $counter;
	}

	/**
	 * Previews the next number without consuming it.
	 *
	 * @return string
	 */
	public function preview(): string {
		$settings = Settings::get();
		$counter  = max( 1, (int) get_option( self::COUNTER_OPTION, 1 ) );
		$padding  = max( 1, min( 12, (int) ( $settings['invoice_padding'] ?? 4 ) ) );

		return $this->compose( $settings, str_pad( (string) $counter, $padding, '0', STR_PAD_LEFT ) );
	}

	/**
	 * Builds the final number from prefix + core + suffix.
	 *
	 * @param array  $settings Settings array.
	 * @param string $core     Padded numeric core.
	 *
	 * @return string
	 */
	private function compose( array $settings, string $core ): string {
		$prefix = (string) ( $settings['invoice_prefix'] ?? '' );
		$suffix = (string) ( $settings['invoice_suffix'] ?? '' );

		return $prefix . $core . $suffix;
	}
}
