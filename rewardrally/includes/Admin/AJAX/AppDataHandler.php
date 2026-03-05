<?php

/**
 * Application Data AJAX Handler
 */

namespace RewardrallyWoocommerce\Admin\AJAX;

if (!defined('ABSPATH')) {
    exit;
}

class AppDataHandler
{

    public static function handle_save_app_data()
    {
        error_log('🔍 AJAX Handler: handle_save_app_data called');
        error_log('📋 POST data: ' . json_encode($_POST));

        check_ajax_referer('rewardrally_nonce', 'nonce', false);
        error_log('✅ Nonce verified');

        if (isset($_POST['app_data'])) {
            error_log('📥 Application data received');
            $app_data = json_decode(stripslashes($_POST['app_data']), true);
            error_log('🔄 Decoded app data: ' . json_encode($app_data));

            if (is_array($app_data)) {
                error_log('✅ App data is valid array, saving...');

                // Save application ID and other app data
                if (isset($app_data['applicationId'])) {
                    update_option('rewardrally_application_id', sanitize_text_field($app_data['applicationId']));
                    error_log('💾 Application ID saved: ' . $app_data['applicationId']);
                }

                // Save full app data
                update_option('rewardrally_app_data', wp_json_encode($app_data));
                error_log('✅ Full app data saved');

                wp_send_json_success(['message' => 'Application data saved successfully']);
            } else {
                error_log('❌ App data is not an array');
                wp_send_json_error(['message' => 'App data is not valid array']);
            }
        } else {
            error_log('❌ App data not received in POST');
            wp_send_json_error(['message' => 'App data not provided']);
        }
    }
}
