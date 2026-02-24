<?php

namespace RewardrallyWoocommerce\Admin;

/**
 * RewardrallyWoocommerce Setup Class
 */
class Setup {
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'register_scripts' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'register_admin_config_scripts' ) );
		add_action( 'admin_menu', array( $this, 'register_page' ) );
	}

	/**
	 * Load all necessary dependencies.
	 *
	 * @since 1.0.0
	 */
	public function register_scripts() {
		if ( ! method_exists( 'Automattic\WooCommerce\Admin\PageController', 'is_admin_or_embed_page' ) ||
		! \Automattic\WooCommerce\Admin\PageController::is_admin_or_embed_page()
		) {
			return;
		}

		$script_path       = '/build/admin-page.js';
		$script_asset_path = dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . '/build/admin-page.asset.php';
		$script_asset      = file_exists( $script_asset_path )
		? require $script_asset_path
		: array(
			'dependencies' => array(),
			'version'      => filemtime( dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . $script_path ),
		);
		$script_url        = plugins_url( $script_path, REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE );

		wp_register_script(
			'rewardrally-woocommerce',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		wp_register_style(
			'rewardrally-woocommerce',
			plugins_url( '/build/admin-page.css', REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ),
			// Add any dependencies styles may have, such as wp-components.
			array(),
			filemtime( dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . '/build/admin-page.css' )
		);

		wp_enqueue_script( 'rewardrally-woocommerce' );
		wp_enqueue_style( 'rewardrally-woocommerce' );
	}

	/**
	 * Register admin settings scripts.
	 *
	 * @since 1.0.0
	 */
	public function register_admin_config_scripts() {
		$script_path       = '/build/admin-settings.js';
		$script_asset_path = dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . '/build/admin-settings.asset.php';
		$script_asset      = file_exists( $script_asset_path )
		? require $script_asset_path
		: array(
			'dependencies' => array(),
			'version'      => filemtime( dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . $script_path ),
		);
		$script_url        = plugins_url( $script_path, REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE );

		wp_enqueue_script(
			'rewardrally-admin-config',
			$script_url,
			$script_asset['dependencies'],
			$script_asset['version'],
			true
		);

		wp_enqueue_style(
			'rewardrally-admin-config',
			plugins_url( '/build/admin-settings.css', REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ),
			array(),
			filemtime( dirname( REWARDRALLY_WOOCOMMERCE_MAIN_PLUGIN_FILE ) . '/build/admin-settings.css' )
		);
	}

	/**
	 * Register storefront scripts.
	 *
	 * @since 1.0.0
	 */
	/**
	 * Register page in wc-admin.
	 *
	 * @since 1.0.0
	 */
	public function register_page() {

		if ( ! function_exists( 'wc_admin_register_page' ) ) {
			return;
		}

		wc_admin_register_page(
			array(
				'id'     => 'rewardrally_woocommerce-example-page',
				'title'  => __( 'Rewardrally Woocommerce', 'rewardrally_woocommerce' ),
				'parent' => 'woocommerce',
				'path'   => '/rewardrally-woocommerce',
			)
		);
	}
}
