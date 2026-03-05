<?php

/**
 * Plugin Name: Rewardrally Woocommerce
 * Version: 1.0.0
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

defined('ABSPATH') || exit;

if (! defined('REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE')) {
	define('REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE', __FILE__);
}

require_once plugin_dir_path(__FILE__) . '/vendor/autoload_packages.php';

use RewardrallyWoocommerce\Admin\Setup;
use RewardrallyWoocommerce\Admin\Settings;
use RewardrallyWoocommerce\Api\Webhooks;
use RewardrallyWoocommerce\Frontend\Checkout;

// phpcs:disable WordPress.Files.FileName

/**
 * WooCommerce fallback notice.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_missing_wc_notice()
{
	/* translators: %s WC download URL link. */
	echo '<div class="error"><p><strong>' . sprintf(esc_html__('Rewardrally Woocommerce requires WooCommerce to be installed and active. You can download %s here.', 'rewardrally_woocommerce'), '<a href="https://woocommerce.com/" target="_blank">WooCommerce</a>') . '</strong></p></div>';
}

register_activation_hook(__FILE__, 'rewardrally_woocommerce_activate');

/**
 * Activation hook.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_activate()
{
	if (! class_exists('WooCommerce')) {
		add_action('admin_notices', 'rewardrally_woocommerce_missing_wc_notice');
		return;
	}

	// Generate unique client ID on first activation
	$client_id = get_option('rewardrally_client_id');
	if (! $client_id) {
		// Generate UUID v4
		$client_id = sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff),
			mt_rand(0, 0x0fff) | 0x4000,
			mt_rand(0, 0x3fff) | 0x8000,
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff)
		);
		update_option('rewardrally_client_id', $client_id);
	}
}

if (! class_exists('RewardrallyWoocommerce')) :
	/**
	 * The RewardrallyWoocommerce class.
	 */
	class RewardrallyWoocommerce
	{
		/**
		 * This class instance.
		 *
		 * @var \RewardrallyWoocommerce single instance of this class.
		 */
		private static $instance;

		/**
		 * Constructor.
		 */
		public function __construct()
		{
			// Admin only initialization
			new Setup();
		}

		/**
		 * Cloning is forbidden.
		 */
		public function __clone()
		{
			wc_doing_it_wrong(__FUNCTION__, __('Cloning is forbidden.', 'rewardrally_woocommerce'), $this->version);
		}

		/**
	}

	/**
		 * Gets the main instance.
		 *
		 * Ensures only one instance can be loaded.
		 *
		 * @return \rewardrally_woocommerce
		 */
		public static function instance()
		{

			if (null === self::$instance) {
				self::$instance = new self();
			}

			return self::$instance;
		}
	}
endif;

add_action('plugins_loaded', 'rewardrally_woocommerce_init', 10);

/**
 * Initialize the plugin.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_init()
{
	load_plugin_textdomain('rewardrally_woocommerce', false, plugin_basename(dirname(__FILE__)) . '/languages');

	if (! class_exists('WooCommerce')) {
		add_action('admin_notices', 'rewardrally_woocommerce_missing_wc_notice');
		return;
	}

	// Initialize webhooks - must run on all contexts, not just admin
	new Webhooks();

	// Initialize checkout coin redemption (frontend all pages)
	if (!is_admin()) {
		new Checkout();
	}

	// Always register storefront scripts
	add_action('wp_enqueue_scripts', 'rewardrally_woocommerce_enqueue_storefront');

	// Admin only
	if (is_admin()) {
		RewardrallyWoocommerce::instance();
		// Initialize settings page
		new Settings();
	}
}

/**
 * Enqueue storefront extension scripts.
 *
 * @since 0.1.0
 */
function rewardrally_woocommerce_enqueue_storefront()
{
	$script_path       = '/build/storefront.js';
	$script_asset_path = dirname(REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE) . '/build/storefront.asset.php';
	$script_asset      = file_exists($script_asset_path)
		? require $script_asset_path
		: array(
			'dependencies' => array(),
			'version'      => filemtime(dirname(REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE) . $script_path),
		);
	$script_url        = plugins_url($script_path, REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE);

	wp_enqueue_script(
		'rewardrally-storefront-extension',
		$script_url,
		$script_asset['dependencies'],
		$script_asset['version'],
		true
	);

	// Pass user data to JavaScript
	$user_data = array(
		'id'       => 0,
		'name'     => 'Guest',
		'email'    => '',
		'login'    => 'guest',
		'role'     => 'guest',
		'is_admin' => false,
	);

	if (is_user_logged_in()) {
		$current_user = wp_get_current_user();
		$roles        = implode(', ', $current_user->roles);
		$is_admin     = in_array('administrator', $current_user->roles, true);

		$user_data = array(
			'id'       => $current_user->ID,
			'name'     => $current_user->display_name ?: $current_user->user_login,
			'email'    => $current_user->user_email,
			'login'    => $current_user->user_login,
			'role'     => $roles,
			'is_admin' => $is_admin,
		);
	}

	// Get store ID and detailed store data
	$client_id = get_option('rewardrally_client_id');
	if (! $client_id) {
		// Fallback: Generate UUID if not found
		$client_id = sprintf(
			'%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff),
			mt_rand(0, 0x0fff) | 0x4000,
			mt_rand(0, 0x3fff) | 0x8000,
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff),
			mt_rand(0, 0xffff)
		);
		update_option('rewardrally_client_id', $client_id);
	}

	$store_data = array(
		'id'          => $client_id,
		'blog_id'     => get_current_blog_id(),
		'name'        => get_bloginfo('name'),
		'url'         => get_site_url(),
		'description' => get_bloginfo('description'),
		'language'    => get_bloginfo('language'),
	);

	// Add WooCommerce specific data if WooCommerce is active
	if (class_exists('WooCommerce')) {
		$store_data['currency']       = get_woocommerce_currency();
		$store_data['timezone']       = wp_timezone_string();
		$store_data['admin_email']    = get_option('admin_email');
		$store_data['wc_version']     = WC()->version;
		$store_data['wc_currency_symbol'] = get_woocommerce_currency_symbol();
	}

	wp_localize_script('rewardrally-storefront-extension', 'rewardallyUser', $user_data);
	wp_localize_script('rewardrally-storefront-extension', 'rewardallyStore', $store_data);

	wp_enqueue_style(
		'rewardrally-storefront-extension',
		plugins_url('/build/storefront.css', REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE),
		array(),
		filemtime(dirname(REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE) . '/build/storefront.css')
	);
}
