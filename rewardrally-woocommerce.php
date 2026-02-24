<?php
/**
 * Plugin Name: Rewardrally Woocommerce
 * Version: 0.1.0
 * Author: The WordPress Contributors
 * Author URI: https://woocommerce.com
 * Text Domain: rewardrally-woocommerce
 * Domain Path: /languages
 *
 * License: GNU General Public License v3.0
 * License URI: http://www.gnu.org/licenses/gpl-3.0.html
 *
 * @package extension
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE' ) ) {
	define( 'REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE', __FILE__ );
}

require_once plugin_dir_path( __FILE__ ) . '/vendor/autoload_packages.php';

use RewardrallyWoocommerce\Admin\Setup;

// phpcs:disable WordPress.Files.FileName

/**
 * WooCommerce fallback notice.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_missing_wc_notice() {
	/* translators: %s WC download URL link. */
	echo '<div class="error"><p><strong>' . sprintf( esc_html__( 'Rewardrally Woocommerce requires WooCommerce to be installed and active. You can download %s here.', 'rewardrally_woocommerce' ), '<a href="https://woocommerce.com/" target="_blank">WooCommerce</a>' ) . '</strong></p></div>';
}

register_activation_hook( __FILE__, 'rewardrally_woocommerce_activate' );

/**
 * Activation hook.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_activate() {
	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'rewardrally_woocommerce_missing_wc_notice' );
		return;
	}
}

if ( ! class_exists( 'RewardrallyWoocommerce' ) ) :
	/**
	 * The RewardrallyWoocommerce class.
	 */
	class RewardrallyWoocommerce {
		/**
		 * This class instance.
		 *
		 * @var \RewardrallyWoocommerce single instance of this class.
		 */
		private static $instance;

		/**
		 * Constructor.
		 */
		public function __construct() {
			if ( is_admin() ) {
				new Setup();
			}
		}

		/**
		 * Cloning is forbidden.
		 */
		public function __clone() {
			wc_doing_it_wrong( __FUNCTION__, __( 'Cloning is forbidden.', 'rewardrally_woocommerce' ), $this->version );
		}

		/**
		 * Unserializing instances of this class is forbidden.
		 */
		public function __wakeup() {
			wc_doing_it_wrong( __FUNCTION__, __( 'Unserializing instances of this class is forbidden.', 'rewardrally_woocommerce' ), $this->version );
		}

		/**
		 * Gets the main instance.
		 *
		 * Ensures only one instance can be loaded.
		 *
		 * @return \rewardrally_woocommerce
		 */
		public static function instance() {

			if ( null === self::$instance ) {
				self::$instance = new self();
			}

			return self::$instance;
		}
	}
endif;

add_action( 'plugins_loaded', 'rewardrally_woocommerce_init', 10 );

/**
 * Initialize the plugin.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_init() {
	load_plugin_textdomain( 'rewardrally_woocommerce', false, plugin_basename( dirname( __FILE__ ) ) . '/languages' );

	if ( ! class_exists( 'WooCommerce' ) ) {
		add_action( 'admin_notices', 'rewardrally_woocommerce_missing_wc_notice' );
		return;
	}

	// Always register storefront scripts
	add_action( 'wp_enqueue_scripts', 'rewardrally_woocommerce_enqueue_storefront' );

	// Admin only
	if ( is_admin() ) {
		RewardrallyWoocommerce::instance();
	}
}

/**
 * Enqueue storefront extension scripts.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_enqueue_storefront() {
	$script_path       = '/build/storefront.js';
	$script_asset_path = dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . '/build/storefront.asset.php';
	$script_asset      = file_exists( $script_asset_path )
	? require $script_asset_path
	: array(
		'dependencies' => array(),
		'version'      => filemtime( dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . $script_path ),
	);
	$script_url        = plugins_url( $script_path, REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE );

	wp_enqueue_script(
		'rewardrally-storefront-extension',
		$script_url,
		$script_asset['dependencies'],
		$script_asset['version'],
		true
	);

	wp_enqueue_style(
		'rewardrally-storefront-extension',
		plugins_url( '/build/storefront.css', REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ),
		array(),
		filemtime( dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . '/build/storefront.css' )
	);
}
