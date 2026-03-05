<?php
/**
 * Checkout Integration - Display user coins and redemption option
 */

namespace RewardrallyWoocommerce\Frontend;

use RewardrallyWoocommerce\Admin\Settings;

if (!defined('ABSPATH')) {
    exit;
}

class Checkout {
    
    // Hardcoded for now - will be replaced with API call
    private $user_coins = 5000; // Example: user has 5000 coins
    private $coin_value = 1; // 1 coin = ₹1 discount (configurable)
    
    public function __construct() {
        // Log initialization
        error_log('✅ RewardRally Checkout class initialized');
        
        // Inject unique shop ID into storefront
        add_action('wp_head', [$this, 'inject_shop_id']);
        
        // Use multiple hooks for maximum compatibility
        add_action('woocommerce_checkout_before_customer_details', [$this, 'display_coins_redemption'], 1);
        add_action('woocommerce_before_checkout_form', [$this, 'display_coins_redemption'], 1);
        
        // Handle coin redemption
        add_action('wp_footer', [$this, 'enqueue_checkout_script']);
        
        // Process redemption on order creation
        add_action('woocommerce_checkout_process', [$this, 'process_coin_redemption']);
        add_action('woocommerce_checkout_order_processed', [$this, 'save_coin_redemption']);
    }

    /**
     * Inject shop ID and configuration into storefront
     */
    public function inject_shop_id() {
        if (is_admin()) {
            return;
        }

        // Get shop ID from Settings class (same for all users)
        $settings = new Settings();
        $shop_id = $settings->get_shop_id();

        echo "<script>
            window.rewardallyShopId = '" . esc_js($shop_id) . "';
        </script>";
    }

    /**
     * Display coins and redemption checkbox at checkout
     */
    public function display_coins_redemption() {
        // Only display on checkout page
        if (!is_checkout() || is_admin()) {
            return;
        }
        
        if (!is_user_logged_in()) {
            error_log('❌ User not logged in');
            return;
        }

        $user_id = get_current_user_id();
        $coins = $this->get_user_coins($user_id);
        error_log('👤 User ID: ' . $user_id . ', Coins: ' . $coins);
        
        $redemption_value = $coins * $this->coin_value;

        // If user has no coins, show 0
        if ($coins <= 0) {
            error_log('ℹ️ User has no coins, still showing widget with 0 value');
            // Still show widget even if no coins
        }

        error_log('✅ Displaying coins widget with ' . $coins . ' coins');
        ?>
        <div id="rewardrally-coins-section" class="woocommerce-info" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; margin-bottom: 25px; border-radius: 8px; border: none; display: flex; justify-content: space-between; align-items: center;">
            <div style="flex: 1;">
                <h3 style="margin: 0 0 10px 0; font-size: 18px; color: white;">💎 Redeem Your Coins</h3>
                <p style="margin: 0 0 8px 0; font-size: 14px; color: rgba(255,255,255,0.9);">
                    Available: <strong><?php echo number_format($coins); ?> coins</strong>
                </p>
            </div>
            <div style="text-align: right;">
                <p style="margin: 0 0 8px 0; font-size: 12px; color: rgba(255,255,255,0.9);">Discount Value</p>
                <p style="margin: 0; font-size: 28px; font-weight: bold; color: white;">₹<?php echo number_format($redemption_value, 2); ?></p>
            </div>
        </div>

        <div id="rewardrally-coins-checkbox" style="background: white; padding: 20px; border: 2px solid #667eea; border-radius: 8px; margin-bottom: 25px;">
            <label style="display: flex; align-items: center; gap: 12px; cursor: pointer; margin-bottom: 10px;">
                <input 
                    type="checkbox" 
                    id="rewardrally-redeem-coins" 
                    name="redeem_coins"
                    value="1"
                    style="width: 20px; height: 20px; cursor: pointer; margin: 0;"
                />
                <span style="color: #333; font-size: 14px; font-weight: 500;">
                    ✓ Apply ₹<?php echo number_format($redemption_value, 2); ?> discount to my order
                </span>
            </label>
            <p style="margin: 8px 0 0 32px; color: #666; font-size: 12px;">
                Your coins will be deducted from your account after order confirmation
            </p>
            <input type="hidden" id="rewardrally-coin-discount" name="rewardrally_coin_discount" value="0" />
            <input type="hidden" id="rewardrally-coins-used" name="rewardrally_coins_used" value="0" />
        </div>
        <?php
    }

    /**
     * Get user coins from database
     * TODO: Replace this with API call to fetch actual balance
     */
    private function get_user_coins($user_id) {
        // Hardcoded for now - will fetch from API later
        $user_coins = get_user_meta($user_id, 'rewardrally_coins', true);
        
        if (!$user_coins) {
            // Return hardcoded example for demo
            return $this->user_coins;
        }
        
        return intval($user_coins);
    }

    /**
     * Enqueue checkout JavaScript
     */
    public function enqueue_checkout_script() {
        if (!is_checkout()) {
            return;
        }

        ?>
        <script>
        document.addEventListener('DOMContentLoaded', function() {
            const redeemCheckbox = document.getElementById('rewardrally-redeem-coins');
            const coinDiscountInput = document.getElementById('rewardrally-coin-discount');
            const coinsUsedInput = document.getElementById('rewardrally-coins-used');
            
            if (!redeemCheckbox) return;

            // Get the coin redemption value from the label
            const labelText = redeemCheckbox.parentElement.querySelector('span').textContent;
            const discountMatch = labelText.match(/₹([\d,]+(?:\.\d{2})?)/);
            const discountAmount = discountMatch ? parseFloat(discountMatch[1].replace(/,/g, '')) : 0;

            redeemCheckbox.addEventListener('change', function() {
                if (this.checked) {
                    coinDiscountInput.value = discountAmount;
                    coinsUsedInput.value = '1';
                    console.log('✅ Coins redeemed: ₹' + discountAmount);
                } else {
                    coinDiscountInput.value = 0;
                    coinsUsedInput.value = '0';
                    console.log('❌ Coin redemption cancelled');
                }

                // Trigger checkout update to recalculate totals
                jQuery(document.body).trigger('update_checkout');
            });
        });
        </script>

        <style>
            #rewardrally-checkout-section {
                animation: slideIn 0.3s ease-in;
            }

            @keyframes slideIn {
                from {
                    opacity: 0;
                    transform: translateY(-10px);
                }
                to {
                    opacity: 1;
                    transform: translateY(0);
                }
            }

            #rewardrally-redeem-coins:checked + span {
                color: #28a745;
                font-weight: 600;
            }

            #rewardrally-checkout-section input[type="checkbox"]:hover {
                background: #f0f0f0;
            }
        </style>
        <?php
    }

    /**
     * Validate coin redemption on checkout
     */
    public function process_coin_redemption() {
        if (!isset($_POST['redeem_coins']) || $_POST['redeem_coins'] != 1) {
            return;
        }

        if (!is_user_logged_in()) {
            wc_add_notice(__('Please log in to redeem coins.', 'rewardrally-woocommerce'), 'error');
            return;
        }

        $user_id = get_current_user_id();
        $coins = $this->get_user_coins($user_id);

        if ($coins <= 0) {
            wc_add_notice(__('You do not have any coins to redeem.', 'rewardrally-woocommerce'), 'error');
        }
    }

    /**
     * Save coin redemption to order
     */
    public function save_coin_redemption($order_id) {
        if (!isset($_POST['redeem_coins']) || $_POST['redeem_coins'] != 1) {
            return;
        }

        $order = wc_get_order($order_id);
        $user_id = $order->get_customer_id();
        $coins = $this->get_user_coins($user_id);
        $discount_amount = $coins * $this->coin_value;

        // Save metadata
        $order->update_meta_data('rewardrally_coins_redeemed', $coins);
        $order->update_meta_data('rewardrally_discount_amount', $discount_amount);
        $order->save();

        // Log the redemption
        do_action('rewardrally_coins_redeemed', $user_id, $order_id, $coins, $discount_amount);

        // TODO: Call API to deduct coins from user account
        // update_user_meta($user_id, 'rewardrally_coins', max(0, $coins - $coins_used));
    }
}
