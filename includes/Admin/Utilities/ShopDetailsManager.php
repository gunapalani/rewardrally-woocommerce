<?php

/**
 * Shop Details Manager - Handle fetching and saving shop data from/to API
 */

namespace RewardrallyWoocommerce\Admin\Utilities;

if (!defined('ABSPATH')) {
    exit;
}

class ShopDetailsManager
{

    const API_BASE_URL = 'https://stage-gamificationapi.rewardrally.in/';

    /**
     * Fetch shop details from API
     * 
     * @param string $shop_id - The shop ID to fetch
     * @param string $access_token - Bearer token for authentication
     * @return array|null - Shop details or null if not found
     */
    public static function fetch_shop_details($shop_id, $access_token = null)
    {
        error_log('🔍 Fetching shop details for shop ID: ' . $shop_id);

        try {
            $url = self::API_BASE_URL . 'v1/shopify/shopId/' . urlencode($shop_id);

            // Use provided token, fallback to stored app data
            if (!$access_token) {
                $app_data = get_option('rewardrally_app_data');
                $access_token = $app_data['token']['access_token'] ?? null;
            }

            $headers = [
                'Content-Type' => 'application/json',
            ];

            // Add Bearer token if available
            if ($access_token) {
                $headers['Authorization'] = 'Bearer ' . $access_token;
                error_log('🔐 Using Bearer token for authentication');
            } else {
                error_log('⚠️ No access token available - API call may fail');
                return null;
            }

            error_log('📡 API GET Request to: ' . $url);
            error_log('🔐 Authorization header present: Yes');

            $response = wp_remote_get($url, [
                'timeout' => 10,
                'headers' => $headers,
            ]);

            if (is_wp_error($response)) {
                $error_msg = $response->get_error_message();
                error_log('❌ API Error: ' . $error_msg);
                error_log('❌ Error Code: ' . $response->get_error_code());
                return null;
            }

            $status_code = wp_remote_retrieve_response_code($response);
            error_log('📬 API Response Status: ' . $status_code);

            $body = wp_remote_retrieve_body($response);
            error_log('📦 API Response Body: ' . substr($body, 0, 500));

            $decoded = json_decode($body, true);

            if (isset($decoded['data'])) {
                error_log('✅ Shop details found');
                error_log('📋 Shop ID from API: ' . ($decoded['data']['_id'] ?? 'N/A'));
                return $decoded['data'];
            }

            error_log('⚠️ Shop details not found in API response');
            error_log('⚠️ Response structure: ' . json_encode($decoded));
            return null;
        } catch (\Exception $e) {
            error_log('❌ Exception fetching shop details: ' . $e->getMessage());
            error_log('❌ Exception trace: ' . $e->getTraceAsString());
            return null;
        }
    }

    /**
     * Save or update shop details
     * 
     * @param string $shop_id - The shop ID
     * @param array $credentials - Credentials/data to save
     * @param array|null $existing_shop - Existing shop data (if updating)
     * @param string|null $access_token - Bearer token for authentication
     * @return array|null - Saved shop data or null on failure
     */
    public static function save_shop_details($shop_id, $credentials, $existing_shop = null, $access_token = null)
    {
        error_log('💾 Saving shop details for shop ID: ' . $shop_id);
        error_log('📨 Credentials to save: ' . json_encode(array_keys($credentials)));

        try {
            // Get existing shop details if not provided
            $shop_details = $existing_shop ?: self::fetch_shop_details($shop_id, $access_token);

            // Build payload
            $payload = [];

            if ($shop_details) {
                // Merge existing shop data with new credentials
                $payload = array_merge($shop_details, $credentials);
                error_log('🔄 Merging with existing shop data');
            } else {
                // New shop
                $payload = $credentials;
                error_log('✨ Creating new shop');
            }

            // Preserve shop field if it exists
            if (isset($shop_details['shop']) && !isset($payload['shop'])) {
                $payload['shop'] = $shop_details['shop'];
                error_log('📌 Preserved shop field: ' . $shop_details['shop']);
            }

            // Determine API endpoint and method
            if ($shop_details && isset($shop_details['_id'])) {
                $url = self::API_BASE_URL . 'v1/shopify/' . urlencode($shop_details['_id']);
                $method = 'PUT';
                error_log('🔄 UPDATE endpoint: ' . $url);
            } else {
                $url = self::API_BASE_URL . 'v1/shopify';
                $method = 'POST';
                error_log('✨ CREATE endpoint: ' . $url);
            }

            // Use provided token or fall back to stored app data
            if (!$access_token) {
                $app_data = get_option('rewardrally_app_data');
                $access_token = $app_data['token']['access_token'] ?? null;
            }

            $headers = [
                'Content-Type' => 'application/json',
            ];

            // Add Bearer token if available
            if ($access_token) {
                $headers['Authorization'] = 'Bearer ' . $access_token;
                error_log('🔐 Using Bearer token for API call');
            } else {
                error_log('❌ No access token available - API call will fail');
                return null;
            }

            error_log('📡 API ' . $method . ' Request to: ' . $url);

            // Make API request
            $response = wp_remote_request($url, [
                'method' => $method,
                'timeout' => 10,
                'headers' => $headers,
                'body' => wp_json_encode($payload),
            ]);

            if (is_wp_error($response)) {
                $error_msg = $response->get_error_message();
                error_log('❌ API Error: ' . $error_msg);
                error_log('❌ Error Code: ' . $response->get_error_code());
                return null;
            }

            $status_code = wp_remote_retrieve_response_code($response);
            error_log('📬 API Response Status: ' . $status_code);

            $body = wp_remote_retrieve_body($response);
            error_log('📦 API Response Body: ' . substr($body, 0, 500));

            $decoded = json_decode($body, true);

            if (isset($decoded['data'])) {
                error_log('✅ Shop details saved successfully');
                error_log('📋 Shop _id: ' . ($decoded['data']['_id'] ?? 'N/A'));
                error_log('📋 Updated at: ' . ($decoded['data']['updatedAt'] ?? 'N/A'));
                return $decoded['data'];
            }

            error_log('❌ No data in response: ' . $body);
            return null;
        } catch (\Exception $e) {
            error_log('❌ Exception saving shop details: ' . $e->getMessage());
            error_log('❌ Exception trace: ' . $e->getTraceAsString());
            return null;
        }
    }

    /**
     * Build shop payload from WordPress settings
     * 
     * @return array - Shop payload ready for API
     */
    public static function build_shop_payload()
    {
        $shop_id = ShopIdManager::get_shop_id();

        $payload = [
            'shopId' => $shop_id,
            'shop' => get_bloginfo('name'),
            'accessToken' => sanitize_text_field(get_option('rewardrally_app_data')['token']['access_token'] ?? ''),
            'applicationId' => sanitize_text_field(get_option('rewardrally_application_id', '')),
            'themeColor' => sanitize_text_field(get_option('rewardrally_theme_color', '#FF0000')),
            'pointConversion' => absint(get_option('rewardrally_point_conversion', 1)),
            'rewardName' => sanitize_text_field(get_option('rewardrally_reward_name', 'Points')),
            'showLoginNudge' => (bool) get_option('rewardrally_show_login_nudge', 1),
            'offsetX' => sanitize_text_field(get_option('rewardrally_offset_x', '20')),
            'desktopOffsetY' => sanitize_text_field(get_option('rewardrally_desktop_offset_y', '20')),
            'mobileOffsetY' => sanitize_text_field(get_option('rewardrally_mobile_offset_y', '0')),
            'allowedPaths' => sanitize_textarea_field(get_option('rewardrally_allowed_paths', '/')),
            'gameActions' => [
                'primary' => sanitize_text_field(get_option('rewardrally_game_action_1', '')),
                'secondary' => sanitize_text_field(get_option('rewardrally_game_action_2', '')),
            ],
            'discountRules' => json_decode(get_option('rewardrally_discount_rules', '[]'), true),
            'rewardRules' => json_decode(get_option('rewardrally_reward_rules', '[]'), true),
            'createdBy' => get_current_user_id(),
        ];

        error_log('📋 Built shop payload: ' . json_encode($payload));
        return $payload;
    }

    /**
     * Sync shop details to API
     * Fetches existing shop and updates it with current WordPress settings
     * 
     * @param string|null $access_token - Optional API access token for authentication
     * @return array|null - Updated shop data or null on failure
     */
    public static function sync_shop_to_api($access_token = null)
    {
        error_log('🔄 Syncing shop details to API...');

        $shop_id = ShopIdManager::get_shop_id();
        $payload = self::build_shop_payload();

        // Fetch existing shop first
        $existing_shop = self::fetch_shop_details($shop_id, $access_token);

        // Save/update
        $result = self::save_shop_details($shop_id, $payload, $existing_shop, $access_token);

        if ($result) {
            error_log('✅ Shop sync successful - Updated shop _id: ' . ($result['_id'] ?? 'unknown'));
            // Store the synced data
            update_option('rewardrally_shop_details', wp_json_encode($result));
        } else {
            error_log('❌ Shop sync failed');
        }

        return $result;
    }
}
