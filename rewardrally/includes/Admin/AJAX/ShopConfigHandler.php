<?php

/**
 * Shop Configuration AJAX Handler
 */

namespace RewardrallyWoocommerce\Admin\AJAX;

if (!defined('ABSPATH')) {
    exit;
}

class ShopConfigHandler
{

    public static function handle_clear_shop_config()
    {
        error_log('🔍 AJAX Handler: handle_clear_shop_config called');

        check_ajax_referer('rewardrally_nonce', 'nonce', false);
        error_log('✅ Nonce verified');

        // Delete the stored configuration
        delete_option('rewardrally_store_data');
        delete_option('rewardrally_shop_id');

        error_log('🗑️ Shop configuration cleared');
        wp_send_json_success(['message' => 'Shop configuration cleared. Please refresh the page.']);
    }
}
