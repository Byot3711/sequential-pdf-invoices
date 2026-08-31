<?php
/**
 * Plugin Name:       Sequential PDF Invoices
 * Description:       Generate professional, sequential PDF invoices for orders, attach them to emails and let customers download them from their account. Compatible with WooCommerce.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * WC requires at least: 6.0
 * WC tested up to:   9.5
 * Author:            Woo PDF Invoice
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sequential-pdf-invoices
 *
 * @package WooPdfInvoice
 */

declare( strict_types=1 );

namespace WooPdfInvoice;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Plugin constants.
 */
define( 'WPI_VERSION', '1.0.0' );
define( 'WPI_FILE', __FILE__ );
define( 'WPI_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPI_URL', plugin_dir_url( __FILE__ ) );
define( 'WPI_BASENAME', plugin_basename( __FILE__ ) );

/*
 * Composer autoloader (dompdf + PSR-4 classes shipped inside vendor/).
 */
$wpi_autoload = WPI_PATH . 'vendor/autoload.php';

if ( file_exists( $wpi_autoload ) ) {
	require_once $wpi_autoload;
} else {
	/*
	 * Defensive fallback so the plugin still loads its own classes when
	 * vendor/ is missing. PDF generation will be unavailable in that case.
	 */
	spl_autoload_register(
		static function ( string $class ): void {
			$prefix = __NAMESPACE__ . '\\';

			if ( 0 !== strncmp( $class, $prefix, strlen( $prefix ) ) ) {
				return;
			}

			$relative = substr( $class, strlen( $prefix ) );
			$file     = WPI_PATH . 'src/' . str_replace( '\\', '/', $relative ) . '.php';

			if ( is_readable( $file ) ) {
				require $file;
			}
		}
	);
}

/**
 * Declares compatibility with WooCommerce's High-Performance Order Storage
 * (custom order tables). The plugin already branches for both storage modes
 * throughout (OrderActions, uninstall.php), so this just makes that support
 * explicit to WooCommerce and to the Plugin Check / WooCommerce.org review.
 *
 * @return void
 */
function wpi_declare_hpos_compatibility(): void {
	if ( ! class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		return;
	}

	\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', WPI_FILE, true );
}

add_action( 'before_woocommerce_init', __NAMESPACE__ . '\\wpi_declare_hpos_compatibility' );

/**
 * Boots the plugin once WooCommerce is available.
 *
 * @return void
 */
function wpi_boot(): void {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action(
			'admin_notices',
			static function (): void {
				echo '<div class="notice notice-error"><p>';
				echo esc_html__( 'Sequential PDF Invoices requires WooCommerce to be installed and active.', 'sequential-pdf-invoices' );
				echo '</p></div>';
			}
		);

		return;
	}

	Plugin::instance()->boot();
}

add_action( 'plugins_loaded', __NAMESPACE__ . '\\wpi_boot', 20 );

register_activation_hook( __FILE__, [ Installer::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ Installer::class, 'deactivate' ] );
