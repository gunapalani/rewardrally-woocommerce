<?php

/**
 * Data Manager
 */

namespace RewardrallyWoocommerce\Admin\Utilities;

if (!defined('ABSPATH')) {
    exit;
}

class DataManager
{

    /**
     * Get full store data from saved options
     */
    public static function get_store_data()
    {
        $stored_store_data = get_option('rewardrally_store_data');
        if (!empty($stored_store_data)) {
            return json_decode($stored_store_data, true);
        }
        return null;
    }

    /**
     * Sanitize JSON input
     */
    public static function sanitize_json($value)
    {
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (is_array($decoded)) {
                return wp_json_encode($decoded);
            }
        }
        return '[]';
    }
}
