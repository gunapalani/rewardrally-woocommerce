<?php

/**
 * Shop ID Manager
 */

namespace RewardrallyWoocommerce\Admin\Utilities;

if (!defined('ABSPATH')) {
    exit;
}

class ShopIdManager
{

    /**
     * Get shop ID - single ID for entire store (not per user)
     */
    public static function get_shop_id()
    {
        error_log('🔍 get_shop_id() called');

        // Use a fixed shop ID - same for all users and admin
        // This can be overridden in wp-config.php: define('REWARDRALLY_SHOP_ID', 'your-shop-id');
        if (defined('REWARDRALLY_SHOP_ID')) {
            error_log('✅ Using constant REWARDRALLY_SHOP_ID: ' . REWARDRALLY_SHOP_ID);
            return REWARDRALLY_SHOP_ID;
        }

        // Fallback: Generate once and store
        $shop_id = get_option('rewardrally_shop_id');
        error_log('📦 Retrieved shop ID from options: ' . ($shop_id ?: 'NOT FOUND'));

        if (empty($shop_id)) {
            error_log('⚙️ Generating new shop ID from home_url()');
            $home_url = home_url();
            error_log('🏠 Home URL: ' . $home_url);

            $shop_id = substr(md5($home_url), 0, 12);
            error_log('🔐 Generated Shop ID: ' . $shop_id);

            update_option('rewardrally_shop_id', $shop_id);
            error_log('💾 Saved shop ID to database');
        }

        error_log('✅ Returning shop ID: ' . $shop_id);
        return $shop_id;
    }
}
