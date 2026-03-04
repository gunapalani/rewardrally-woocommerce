<?php

/**
 * Shop Details AJAX Handler - Handle shop synchronization requests
 */

namespace RewardrallyWoocommerce\Admin\AJAX;

use RewardrallyWoocommerce\Admin\Utilities\ShopDetailsManager;
use RewardrallyWoocommerce\Admin\Utilities\ShopIdManager;

if (!defined('ABSPATH')) {
    exit;
}

class ShopDetailsHandler
{

    public function __construct()
    {
        add_action('wp_ajax_rr_sync_shop_details', [$this, 'handle_sync_shop_details']);
        add_action('wp_ajax_rr_fetch_shop_details', [$this, 'handle_fetch_shop_details']);
        add_action('wp_ajax_rr_save_shop_details', [$this, 'handle_save_shop_details']);
    }

    /**
     * Handle shop details sync via AJAX
     * wp_ajax_rr_sync_shop_details
     */
    public function handle_sync_shop_details()
    {
        error_log('📡 AJAX: Sync shop details requested');

        // Verify nonce
        if (!isset($_REQUEST['nonce']) || !wp_verify_nonce($_REQUEST['nonce'], 'rewardrally_shop_nonce')) {
            error_log('❌ Nonce verification failed');
            wp_send_json_error(['message' => 'Nonce verification failed'], 403);
        }

        // Check capabilities
        if (!current_user_can('manage_options')) {
            error_log('❌ User does not have manage_options capability');
            wp_send_json_error(['message' => 'Insufficient permissions'], 403);
        }

        // Extract access token from request
        $access_token = sanitize_text_field($_REQUEST['token'] ?? '');
        if ($access_token) {
            error_log('🔐 Access token received from client for sync');
        }

        try {
            // Sync shop to API with token
            $result = ShopDetailsManager::sync_shop_to_api($access_token);

            if ($result) {
                error_log('✅ Shop sync successful via AJAX - Shop _id: ' . ($result['_id'] ?? 'unknown'));
                wp_send_json_success([
                    'message' => 'Shop details synced successfully',
                    'data' => $result,
                ]);
            } else {
                error_log('❌ Shop sync failed');
                wp_send_json_error(['message' => 'Failed to sync shop details'], 500);
            }
        } catch (\Exception $e) {
            error_log('❌ Exception in sync_shop_details: ' . $e->getMessage());
            wp_send_json_error(['message' => 'Exception: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Handle fetching shop details via AJAX
     * wp_ajax_rr_fetch_shop_details
     */
    public function handle_fetch_shop_details()
    {
        error_log('📡 AJAX: Fetch shop details requested');

        // Verify nonce
        if (!isset($_REQUEST['nonce']) || !wp_verify_nonce($_REQUEST['nonce'], 'rewardrally_shop_nonce')) {
            error_log('❌ Nonce verification failed');
            wp_send_json_error(['message' => 'Nonce verification failed'], 403);
        }

        // Check capabilities
        if (!current_user_can('manage_options')) {
            error_log('❌ User does not have manage_options capability');
            wp_send_json_error(['message' => 'Insufficient permissions'], 403);
        }

        try {
            $shop_id = ShopIdManager::get_shop_id();
            error_log('🔍 Fetching shop details for: ' . $shop_id);

            // Extract the access token from request (passed from JavaScript localStorage)
            $access_token = sanitize_text_field($_REQUEST['token'] ?? '');
            if ($access_token) {
                error_log('🔐 Access token received from client');
            } else {
                error_log('⚠️ No access token in request, will try from options');
            }

            // Fetch shop details with provided token
            $result = ShopDetailsManager::fetch_shop_details($shop_id, $access_token);

            if ($result) {
                error_log('✅ Shop details fetched successfully');
                error_log('📦 Shop _id: ' . ($result['_id'] ?? 'N/A'));
                wp_send_json_success([
                    'message' => 'Shop details retrieved',
                    'data' => $result,
                ]);
            } else {
                error_log('⚠️ No existing shop details found');
                wp_send_json_success([
                    'message' => 'No existing shop found',
                    'data' => null,
                ]);
            }
        } catch (\Exception $e) {
            error_log('❌ Exception in fetch_shop_details: ' . $e->getMessage());
            wp_send_json_error(['message' => 'Exception: ' . $e->getMessage()], 500);
        }
    }

    /**
     * Handle saving shop details via AJAX
     * wp_ajax_rr_save_shop_details
     * 
     * Expects POST data:
     * - nonce: security token
     * - shopData: object with shop details to save
     */
    public function handle_save_shop_details()
    {
        error_log('📡 AJAX: Save shop details requested');

        // Verify nonce
        if (!isset($_REQUEST['nonce']) || !wp_verify_nonce($_REQUEST['nonce'], 'rewardrally_shop_nonce')) {
            error_log('❌ Nonce verification failed');
            wp_send_json_error(['message' => 'Nonce verification failed'], 403);
        }

        // Check capabilities
        if (!current_user_can('manage_options')) {
            error_log('❌ User does not have manage_options capability');
            wp_send_json_error(['message' => 'Insufficient permissions'], 403);
        }

        try {
            // Get and validate shop data
            $shop_data = isset($_REQUEST['shopData']) ? (array) $_REQUEST['shopData'] : [];

            if (empty($shop_data)) {
                error_log('❌ No shop data provided');
                wp_send_json_error(['message' => 'Shop data is required'], 400);
            }

            error_log('📨 Shop data keys: ' . json_encode(array_keys($shop_data)));

            // Extract the access token from request (passed from JavaScript localStorage)
            $access_token = sanitize_text_field($_REQUEST['token'] ?? '');
            if ($access_token) {
                error_log('🔐 Access token received from client');
            } else {
                error_log('⚠️ No access token in request, will try from options');
            }

            // Sanitize the shop data
            $credentials = [
                'shop' => sanitize_text_field($shop_data['shop'] ?? get_bloginfo('name')),
                'accessToken' => sanitize_text_field($shop_data['accessToken'] ?? ''),
                'applicationId' => sanitize_text_field($shop_data['applicationId'] ?? ''),
                'themeColor' => sanitize_hex_color($shop_data['themeColor'] ?? '#FF0000'),
                'pointConversion' => absint($shop_data['pointConversion'] ?? 1),
                'rewardName' => sanitize_text_field($shop_data['rewardName'] ?? 'Points'),
                'showLoginNudge' => (bool) ($shop_data['showLoginNudge'] ?? true),
            ];

            if (isset($shop_data['gameActions']) && is_array($shop_data['gameActions'])) {
                $credentials['gameActions'] = array_map('sanitize_text_field', $shop_data['gameActions']);
            }

            if (isset($shop_data['discountRules']) && is_array($shop_data['discountRules'])) {
                $credentials['discountRules'] = $shop_data['discountRules'];
            }

            if (isset($shop_data['rewardRules']) && is_array($shop_data['rewardRules'])) {
                $credentials['rewardRules'] = $shop_data['rewardRules'];
            }

            // Save shop details with provided token
            $shop_id = ShopIdManager::get_shop_id();
            $result = ShopDetailsManager::save_shop_details($shop_id, $credentials, null, $access_token);

            if ($result) {
                error_log('✅ Shop details saved successfully');
                error_log('📦 Shop _id: ' . ($result['_id'] ?? 'N/A'));
                wp_send_json_success([
                    'message' => 'Shop details saved successfully',
                    'data' => $result,
                ]);
            } else {
                error_log('❌ Failed to save shop details');
                wp_send_json_error(['message' => 'Failed to save shop details'], 500);
            }
        } catch (\Exception $e) {
            error_log('❌ Exception in save_shop_details: ' . $e->getMessage());
            wp_send_json_error(['message' => 'Exception: ' . $e->getMessage()], 500);
        }
    }
}
