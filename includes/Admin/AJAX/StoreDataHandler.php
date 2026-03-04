<?php

/**
 * Store Data AJAX Handler
 */

namespace RewardrallyWoocommerce\Admin\AJAX;

if (!defined('ABSPATH')) {
    exit;
}

class StoreDataHandler
{

    public static function handle_save_store_data()
    {
        error_log('🔍 AJAX Handler: handle_save_store_data called');
        error_log('📋 POST data: ' . json_encode($_POST));

        check_ajax_referer('rewardrally_nonce', 'nonce', false);
        error_log('✅ Nonce verified');

        if (isset($_POST['store_data'])) {
            error_log('📥 Store data received');
            $store_data = json_decode(stripslashes($_POST['store_data']), true);
            error_log('🔄 Decoded store data: ' . json_encode($store_data));

            if (is_array($store_data)) {
                error_log('✅ Store data is valid array, saving...');
                self::save_store_data($store_data);
                error_log('✅ Store data saved');
                wp_send_json_success(['message' => 'Store data saved successfully']);
            } else {
                error_log('❌ Store data is not an array');
                wp_send_json_error(['message' => 'Store data is not valid array']);
            }
        } else {
            error_log('❌ Store data not received in POST');
            wp_send_json_error(['message' => 'Store data not provided or invalid']);
        }
    }

    /**
     * Save full store data from storefront
     */
    private static function save_store_data($store_data)
    {
        if (!empty($store_data)) {
            // Sanitize the store data
            $sanitized_data = [
                'id' => sanitize_text_field($store_data['id'] ?? ''),
                'blog_id' => sanitize_text_field($store_data['blog_id'] ?? ''),
                'name' => sanitize_text_field($store_data['name'] ?? ''),
                'url' => esc_url_raw($store_data['url'] ?? ''),
                'description' => sanitize_textarea_field($store_data['description'] ?? ''),
                'language' => sanitize_text_field($store_data['language'] ?? ''),
                'currency' => sanitize_text_field($store_data['currency'] ?? ''),
                'timezone' => sanitize_text_field($store_data['timezone'] ?? ''),
                'admin_email' => sanitize_email($store_data['admin_email'] ?? ''),
                'wc_version' => sanitize_text_field($store_data['wc_version'] ?? ''),
                'wc_currency_symbol' => sanitize_text_field($store_data['wc_currency_symbol'] ?? ''),
            ];
            update_option('rewardrally_store_data', wp_json_encode($sanitized_data));
        }
    }
}
