<?php

/**
 * Settings Registry
 */

namespace RewardrallyWoocommerce\Admin\Utilities;

if (!defined('ABSPATH')) {
    exit;
}

class SettingsRegistry
{

    /**
     * Register all settings
     */
    public static function register_settings()
    {
        // Basic Settings
        register_setting('rewardrally_settings_group', 'rewardrally_point_conversion', [
            'type' => 'number',
            'sanitize_callback' => 'absint',
            'default' => 1
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_theme_color', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '#FF0000'
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_reward_name', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'Points'
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_show_login_nudge', [
            'type' => 'boolean',
            'sanitize_callback' => function ($value) {
                return $value ? 1 : 0;
            },
            'default' => 1
        ]);

        // Widget Positioning Settings
        register_setting('rewardrally_settings_group', 'rewardrally_widget_position', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'bottom-right'
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_offset_x', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '20'
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_desktop_offset_y', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '20'
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_mobile_offset_y', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => '0'
        ]);

        // Trigger Settings
        register_setting('rewardrally_settings_group', 'rewardrally_reward_trigger', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => 'order_created'
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_allowed_paths', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_textarea_field',
            'default' => '/'
        ]);

        // Game Actions Settings
        register_setting('rewardrally_settings_group', 'rewardrally_game_action_1', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_game_action_2', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ]);

        // API Settings
        register_setting('rewardrally_settings_group', 'rewardrally_api_url', [
            'type' => 'string',
            'sanitize_callback' => 'esc_url_raw',
            'default' => ''
        ]);

        register_setting('rewardrally_settings_group', 'rewardrally_api_key', [
            'type' => 'string',
            'sanitize_callback' => 'sanitize_text_field',
            'default' => ''
        ]);

        // Discount Rules
        register_setting('rewardrally_settings_group', 'rewardrally_discount_rules', [
            'type' => 'string',
            'sanitize_callback' => [DataManager::class, 'sanitize_json'],
            'default' => '[]'
        ]);

        // Reward Rules
        register_setting('rewardrally_settings_group', 'rewardrally_reward_rules', [
            'type' => 'string',
            'sanitize_callback' => [DataManager::class, 'sanitize_json'],
            'default' => '[]'
        ]);
    }
}
