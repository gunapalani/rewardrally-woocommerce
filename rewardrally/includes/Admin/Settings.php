<?php

/**
 * Admin Settings Page for RewardRally WooCommerce Plugin
 * 
 * Refactored to use component-based architecture with separated concerns:
 * - AJAX handlers in /AJAX directory
 * - Utility classes in /Utilities directory
 * - CSS in /Assets/css directory
 * - JavaScript in /Assets/js directory
 */

namespace RewardrallyWoocommerce\Admin;

use RewardrallyWoocommerce\Admin\AJAX\StoreDataHandler;
use RewardrallyWoocommerce\Admin\AJAX\AppDataHandler;
use RewardrallyWoocommerce\Admin\AJAX\ShopConfigHandler;
use RewardrallyWoocommerce\Admin\AJAX\ShopDetailsHandler;
use RewardrallyWoocommerce\Admin\Utilities\ShopIdManager;
use RewardrallyWoocommerce\Admin\Utilities\DataManager;
use RewardrallyWoocommerce\Admin\Utilities\SettingsRegistry;

if (!defined('ABSPATH')) {
    exit;
}

class Settings
{

    public function __construct()
    {
        add_action('admin_menu', [$this, 'add_settings_page']);
        add_action('admin_init', [$this, 'register_settings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_styles']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_scripts']);

        // AJAX handlers delegated to separate classes
        add_action('wp_ajax_rewardrally_save_store_data', [StoreDataHandler::class, 'handle_save_store_data']);
        add_action('wp_ajax_rewardrally_save_app_data', [AppDataHandler::class, 'handle_save_app_data']);
        add_action('wp_ajax_rewardrally_clear_shop_config', [ShopConfigHandler::class, 'handle_clear_shop_config']);

        // Shop details handler singleton initialization
        new ShopDetailsHandler();
    }

    /**
     * Add settings page under WooCommerce menu
     */
    public function add_settings_page()
    {
        add_submenu_page(
            'woocommerce',
            'RewardRally Settings',
            'RewardRally',
            'manage_woocommerce',
            'rewardrally-settings',
            [$this, 'render_settings_page']
        );
    }

    /**
     * Register all settings using dedicated registry class
     */
    public function register_settings()
    {
        SettingsRegistry::register_settings();
    }

    /**
     * Enqueue admin CSS files
     */
    public function enqueue_admin_styles()
    {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'woocommerce_page_rewardrally-settings') {
            // Get the base URL of the plugin using plugin_dir_url
            $plugin_file = dirname(dirname(dirname(__FILE__))) . '/rewardrally-woocommerce.php';
            $plugin_url = plugin_dir_url($plugin_file);
            $css_url = $plugin_url . 'includes/Admin/Assets/css/';

            wp_enqueue_style('rewardrally-spinner', $css_url . 'spinner-loader.css', [], '1.0.0');
            wp_enqueue_style('rewardrally-error-card', $css_url . 'error-card.css', [], '1.0.0');
            wp_enqueue_style('rewardrally-settings-form', $css_url . 'settings-form.css', [], '1.0.0');
        }
    }

    /**
     * Enqueue admin JavaScript files
     */
    public function enqueue_admin_scripts()
    {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'woocommerce_page_rewardrally-settings') {
            // Get the base URL of the plugin using plugin_dir_url
            $plugin_file = dirname(dirname(dirname(__FILE__))) . '/rewardrally-woocommerce.php';
            $plugin_url = plugin_dir_url($plugin_file);
            $js_url = $plugin_url . 'includes/Admin/Assets/js/';

            wp_enqueue_script('rewardrally-shop-verification', $js_url . 'shop-verification.js', [], '1.0.0', true);
            wp_enqueue_script('rewardrally-game-actions', $js_url . 'game-actions.js', ['rewardrally-shop-verification'], '1.0.0', true);
            wp_enqueue_script('rewardrally-form-handlers', $js_url . 'form-handlers.js', ['rewardrally-game-actions'], '1.0.0', true);
            wp_enqueue_script('rewardrally-shop-details', $js_url . 'shop-details.js', ['rewardrally-form-handlers'], '1.0.0', true);

            // Localize variables for AJAX calls
            wp_localize_script('rewardrally-shop-details', 'rewardrally', [
                'ajaxUrl' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('rewardrally_shop_nonce'),
            ]);
        }
    }

    /**
     * Get shop ID - delegates to ShopIdManager
     */
    public function get_shop_id()
    {
        return ShopIdManager::get_shop_id();
    }

    /**
     * Get full store data - delegates to DataManager
     */
    public function get_store_data()
    {
        return DataManager::get_store_data();
    }

    /**
     * Render settings page HTML
     */
    public function render_settings_page()
    {
        $shop_id = $this->get_shop_id();
        $store_data = $this->get_store_data();
?>
        <div class="wrap">
            <h1>RewardRally Settings</h1>

            <!-- Inject shop ID and game actions into window -->
            <script>
                window.rewardallyShopId = '<?php echo esc_js($shop_id); ?>';
                window.rewardallyGameActions = {
                    saved1: '<?php echo esc_js(get_option('rewardrally_game_action_1', '')); ?>',
                    saved2: '<?php echo esc_js(get_option('rewardrally_game_action_2', '')); ?>'
                };
                console.log('💾 Saved Game Actions:', window.rewardallyGameActions);
            </script>

            <!-- Shop Verification Section -->
            <div id="shop-verification-container" class="rewardrally-verification-section">
                <div id="shop-loading" class="shop-loading-state">
                    <div class="spinner"></div>
                    <p>Verifying shop configuration...</p>
                </div>
            </div>

            <form method="post" action="options.php" id="rewardrally-settings-form" style="display: none;">
                <?php settings_fields('rewardrally_settings_group'); ?>
                <?php wp_nonce_field('rewardrally_nonce', 'rewardrally_nonce'); ?>

                <div class="rewardrally-settings-container">

                    <!-- Basic Settings Section -->
                    <div class="settings-section">
                        <h2 class="section-title">Basic Settings</h2>

                        <table class="form-table">
                            <!-- Point Conversion -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_point_conversion">Points Conversion Rate</label>
                                </th>
                                <td>
                                    <input
                                        type="number"
                                        id="rewardrally_point_conversion"
                                        name="rewardrally_point_conversion"
                                        value="<?php echo esc_attr(get_option('rewardrally_point_conversion', 1)); ?>"
                                        min="0"
                                        step="1"
                                        required />
                                    <p class="description">How many points per rupee spent (e.g., 1 = 1 point per rupee)</p>
                                </td>
                            </tr>

                            <!-- Theme Color -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_theme_color">Theme Color</label>
                                </th>
                                <td>
                                    <input
                                        type="color"
                                        id="rewardrally_theme_color"
                                        name="rewardrally_theme_color"
                                        value="<?php echo esc_attr(get_option('rewardrally_theme_color', '#FF0000')); ?>" />
                                    <p class="description">Primary color for the widget</p>
                                </td>
                            </tr>

                            <!-- Reward Name -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_reward_name">Reward Currency Name</label>
                                </th>
                                <td>
                                    <input
                                        type="text"
                                        id="rewardrally_reward_name"
                                        name="rewardrally_reward_name"
                                        value="<?php echo esc_attr(get_option('rewardrally_reward_name', 'Rewards')); ?>"
                                        placeholder="Points, Coins, Stars, etc."
                                        required />
                                    <p class="description">Name for your reward currency</p>
                                </td>
                            </tr>

                            <!-- Show Login Nudge -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_show_login_nudge">Show Login Prompt</label>
                                </th>
                                <td>
                                    <input
                                        type="checkbox"
                                        id="rewardrally_show_login_nudge"
                                        name="rewardrally_show_login_nudge"
                                        value="1"
                                        <?php checked(get_option('rewardrally_show_login_nudge', 1), 1); ?> />
                                    <label for="rewardrally_show_login_nudge">Show login prompt to guest users</label>
                                    <p class="description">Display a message prompting guests to login to earn points</p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Widget Positioning Section -->
                    <div class="settings-section">
                        <h2 class="section-title">Widget Positioning</h2>

                        <table class="form-table">
                            <!-- Widget Position -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_widget_position">Widget Position</label>
                                </th>
                                <td>
                                    <select id="rewardrally_widget_position" name="rewardrally_widget_position">
                                        <?php
                                        $positions = [
                                            'top-left' => 'Top Left',
                                            'top-right' => 'Top Right',
                                            'bottom-left' => 'Bottom Left',
                                            'bottom-right' => 'Bottom Right',
                                        ];
                                        $current_position = get_option('rewardrally_widget_position', 'bottom-right');
                                        foreach ($positions as $value => $label) {
                                            echo '<option value="' . esc_attr($value) . '" ' . selected($current_position, $value, false) . '>' . esc_html($label) . '</option>';
                                        }
                                        ?>
                                    </select>
                                    <p class="description">Where the widget appears on the page</p>
                                </td>
                            </tr>

                            <!-- Offset X -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_offset_x">Horizontal Offset</label>
                                </th>
                                <td>
                                    <input
                                        type="number"
                                        id="rewardrally_offset_x"
                                        name="rewardrally_offset_x"
                                        value="<?php echo esc_attr(get_option('rewardrally_offset_x', '20')); ?>"
                                        placeholder="20" />
                                    <p class="description">Distance from left/right edge in pixels</p>
                                </td>
                            </tr>

                            <!-- Desktop Offset Y -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_desktop_offset_y">Desktop Vertical Offset</label>
                                </th>
                                <td>
                                    <input
                                        type="number"
                                        id="rewardrally_desktop_offset_y"
                                        name="rewardrally_desktop_offset_y"
                                        value="<?php echo esc_attr(get_option('rewardrally_desktop_offset_y', '20')); ?>"
                                        placeholder="20" />
                                    <p class="description">Distance from top/bottom edge on desktop in pixels</p>
                                </td>
                            </tr>

                            <!-- Mobile Offset Y -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_mobile_offset_y">Mobile Vertical Offset</label>
                                </th>
                                <td>
                                    <input
                                        type="number"
                                        id="rewardrally_mobile_offset_y"
                                        name="rewardrally_mobile_offset_y"
                                        value="<?php echo esc_attr(get_option('rewardrally_mobile_offset_y', '0')); ?>"
                                        placeholder="0" />
                                    <p class="description">Distance from top/bottom edge on mobile in pixels</p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Trigger Settings Section -->
                    <div class="settings-section">
                        <h2 class="section-title">Reward Triggers</h2>

                        <table class="form-table">
                            <!-- Reward Trigger -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_reward_trigger">Award Points On Event</label>
                                </th>
                                <td>
                                    <select id="rewardrally_reward_trigger" name="rewardrally_reward_trigger">
                                        <?php
                                        $triggers = [
                                            'orderCreate' => 'Order Created',
                                            'orderFulfilled' => 'Order Fulfilled',
                                            'deliveryFulfilled' => 'Delivery Fulfilled',
                                        ];
                                        $current_trigger = get_option('rewardrally_reward_trigger', 'orderCreate');
                                        foreach ($triggers as $value => $label) {
                                            echo '<option value="' . esc_attr($value) . '" ' . selected($current_trigger, $value, false) . '>' . esc_html($label) . '</option>';
                                        }
                                        ?>
                                    </select>
                                    <p class="description">Event that triggers point awarding</p>
                                </td>
                            </tr>

                            <!-- Allowed Paths -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_allowed_paths">Allowed Paths</label>
                                </th>
                                <td>
                                    <textarea
                                        id="rewardrally_allowed_paths"
                                        name="rewardrally_allowed_paths"
                                        rows="4"
                                        placeholder="/&#10;/shop&#10;/products"><?php echo esc_textarea(get_option('rewardrally_allowed_paths', '/')); ?></textarea>
                                    <p class="description">Pages where widget appears (one per line). Use "/" for all pages</p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Game Actions Section -->
                    <div class="settings-section">
                        <h2 class="section-title">Game Actions</h2>
                        <p class="section-description">Configure game actions for your loyalty program</p>

                        <table class="form-table">
                            <!-- Game Action 1 -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_game_action_1">Order</label>
                                </th>
                                <td>
                                    <select id="rewardrally_game_action_1" name="rewardrally_game_action_1">
                                        <option value="">-- Select a Game Action --</option>
                                    </select>
                                    <p class="description">Game action triggered on order events</p>
                                </td>
                            </tr>

                            <!-- Game Action 2 -->
                            <tr>
                                <th scope="row">
                                    <label for="rewardrally_game_action_2">Welcome</label>
                                </th>
                                <td>
                                    <select id="rewardrally_game_action_2" name="rewardrally_game_action_2">
                                        <option value="">-- Select a Game Action --</option>
                                    </select>
                                    <p class="description">Game action for welcome bonuses</p>
                                </td>
                            </tr>
                        </table>
                    </div>

                    <!-- Discount Rules Section -->
                    <div class="settings-section">
                        <h2 class="section-title">Discount Rules</h2>
                        <p class="section-description">Define how points convert to discounts</p>

                        <div id="discount-rules-container">
                            <?php
                            $discount_rules = json_decode(get_option('rewardrally_discount_rules', '[]'), true);
                            if (!empty($discount_rules)) {
                                foreach ($discount_rules as $index => $rule) {
                                    $this->render_discount_rule_row($index, $rule);
                                }
                            }
                            ?>
                        </div>
                        <button type="button" class="button button-secondary" onclick="addDiscountRule()">+ Add Discount Rule</button>
                        <input type="hidden" id="rewardrally_discount_rules" name="rewardrally_discount_rules" value="<?php echo esc_attr(get_option('rewardrally_discount_rules', '[]')); ?>">
                    </div>

                    <!-- Reward Rules Section -->
                    <div class="settings-section">
                        <h2 class="section-title">Reward Rules</h2>
                        <p class="section-description">Define earned and redeemable rewards</p>

                        <div id="reward-rules-container">
                            <?php
                            $reward_rules = json_decode(get_option('rewardrally_reward_rules', '[]'), true);
                            if (!empty($reward_rules)) {
                                foreach ($reward_rules as $index => $rule) {
                                    $this->render_reward_rule_row($index, $rule);
                                }
                            }
                            ?>
                        </div>
                        <button type="button" class="button button-secondary" onclick="addRewardRule()">+ Add Reward Rule</button>
                        <input type="hidden" id="rewardrally_reward_rules" name="rewardrally_reward_rules" value="<?php echo esc_attr(get_option('rewardrally_reward_rules', '[]')); ?>">
                    </div>

                </div>

                <?php submit_button(); ?>
            </form>
        </div>
    <?php
    }

    /**
     * Render a discount rule row (helper method)
     */
    private function render_discount_rule_row($index, $rule)
    {
    ?>
        <div class="discount-rule" data-index="<?php echo $index; ?>">
            <h4>Discount Rule <?php echo $index + 1; ?></h4>
            <div class="rule-row">
                <div class="form-group">
                    <label>Coins Required</label>
                    <input type="number" class="discount-coins" value="<?php echo esc_attr($rule['coins'] ?? ''); ?>" placeholder="100" min="0">
                </div>
                <div class="form-group">
                    <label>Min Cart Value</label>
                    <input type="number" class="discount-min-cart" value="<?php echo esc_attr($rule['minCartValue'] ?? ''); ?>" placeholder="500" min="0" step="0.01">
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Discount Amount/Percent</label>
                    <input type="number" class="discount-value" value="<?php echo esc_attr($rule['discount'] ?? ''); ?>" placeholder="10" min="0" step="0.01">
                </div>
                <div class="form-group">
                    <label>Discount Type</label>
                    <select class="discount-type">
                        <option value="Amount" <?php selected($rule['discountType'] ?? '', 'Amount'); ?>>Amount (₹)</option>
                        <option value="Percent" <?php selected($rule['discountType'] ?? '', 'Percent'); ?>>Percent (%)</option>
                    </select>
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Rule Name</label>
                    <input type="text" class="discount-name" value="<?php echo esc_attr($rule['ruleName'] ?? ''); ?>" placeholder="e.g., 10% off">
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="discount-desc" placeholder="Describe this discount rule" rows="2"><?php echo esc_textarea($rule['description'] ?? ''); ?></textarea>
                </div>
            </div>
            <button type="button" class="remove-rule" onclick="removeRule(this)">Remove Rule</button>
        </div>
    <?php
    }

    /**
     * Render a reward rule row (helper method)
     */
    private function render_reward_rule_row($index, $rule)
    {
        $steps = isset($rule['steps']) ? implode("\n", $rule['steps']) : '';
    ?>
        <div class="reward-rule" data-index="<?php echo $index; ?>">
            <h4>Reward Rule <?php echo $index + 1; ?></h4>
            <div class="rule-row">
                <div class="form-group">
                    <label>Title</label>
                    <input type="text" class="reward-title" value="<?php echo esc_attr($rule['title'] ?? ''); ?>" placeholder="e.g., Buy Product">
                </div>
                <div class="form-group">
                    <label>Type</label>
                    <select class="reward-type">
                        <option value="earn" <?php selected($rule['type'] ?? '', 'earn'); ?>>Earn</option>
                        <option value="redeem" <?php selected($rule['type'] ?? '', 'redeem'); ?>>Redeem</option>
                    </select>
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Description</label>
                    <textarea class="reward-desc" placeholder="What users do to earn/redeem" rows="2"><?php echo esc_textarea($rule['description'] ?? ''); ?></textarea>
                </div>
            </div>
            <div class="rule-row full">
                <div class="form-group">
                    <label>Steps (one per line)</label>
                    <textarea class="reward-steps" placeholder="Step 1\nStep 2\nStep 3" rows="3"><?php echo esc_textarea($steps); ?></textarea>
                </div>
            </div>
            <div class="rule-row">
                <div class="form-group">
                    <label>Icon URL (optional)</label>
                    <input type="url" class="reward-icon" value="<?php echo esc_attr($rule['icon'] ?? ''); ?>" placeholder="https://...">
                </div>
            </div>
            <button type="button" class="remove-rule" onclick="removeRule(this)">Remove Rule</button>
        </div>
<?php
    }
}
