<?php

/**
 * Webhooks Handler for WooCommerce Orders
 *
 * @package RewardrallyWoocommerce\Api
 */

namespace RewardrallyWoocommerce\Api;

use WC_Order;

/**
 * Webhooks class to handle order creation and updates.
 */
class Webhooks
{
    const RR_API_BASE = 'https://stage-gamificationapi.rewardrally.in/';

    /**
     * Constructor.
     *
     * @since 1.0.0
     */
    public function __construct()
    {
        // Hook into order creation
        add_action('woocommerce_new_order', array($this, 'handle_order_created'), 10, 1);

        // Hook into order status changes
        add_action('woocommerce_order_status_changed', array($this, 'handle_order_updated'), 10, 3);
    }

    /**
     * Handle new order creation.
     *
     * @param int $order_id Order ID.
     * @since 1.0.0
     */
    public function handle_order_created($order_id)
    {
        $order = wc_get_order($order_id);

        if (! $order) {
            return;
        }

        $order_data = $this->get_order_data($order);

        // Log the order data
        $this->log_order_data('order_created', $order_data);

        // Get shop ID from settings
        $shop_id = get_option('rewardrally_shop_id');
        if (!$shop_id) {
            $this->log_order_data('order_created_error', ['message' => 'Shop ID not found']);
            return;
        }

        // Fetch shop details and trigger game action
        $this->trigger_order_game_action($order_data, $shop_id);

        // Trigger custom hook for other plugins to hook into
        do_action('rewardrally_webhook_order_created', $order_data, $order);
    }

    /**
     * Trigger game action for order creation.
     *
     * @param array  $order_data Order data.
     * @param string $shop_id Shop ID.
     * @since 1.0.0
     */
    private function trigger_order_game_action($order_data, $shop_id)
    {
        try {
            // Fetch shop details from API
            $shop_details = $this->fetch_shop_details($shop_id);

            if (!$shop_details || !isset($shop_details['rrToken'])) {
                $this->log_order_data('order_game_action_error', ['message' => 'Failed to fetch shop details or rrToken']);
                return;
            }

            $user_id = $order_data['customer']['user_id'];
            $order_total = $order_data['total'];
            $point_conversion = isset($shop_details['pointCoversion']) ? $shop_details['pointCoversion'] : 1;

            // Calculate points: order total / pointCoversion
            $points = intval($order_total / $point_conversion);

            if ($points <= 0) {
                $this->log_order_data('order_game_action_skipped', ['message' => 'Calculated points is 0 or less']);
                return;
            }

            // Skip if no registered user (user_id <= 0)
            if ($user_id <= 0) {
                $this->log_order_data('order_game_action_skipped', ['message' => 'Order from anonymous user']);
                return;
            }

            // Check if order game action is configured
            if (!isset($shop_details['gameActions']['order'])) {
                $this->log_order_data('order_game_action_error', ['message' => 'Order game action not configured']);
                return;
            }

            // Prepare game action payload
            $game_action_payload = array(
                'gameActionId' => $shop_details['gameActions']['order'],
                'userId' => (string) $user_id,
                'point' => $points,
                'correspondingUserId' => '',
                'correspondingUserApplicationId' => ''
            );

            // Trigger game action via API
            $this->trigger_game_action_api(
                $shop_details['rrToken'],
                $game_action_payload
            );

            $this->log_order_data('order_game_action_triggered', array(
                'user_id' => $user_id,
                'order_id' => $order_data['order_id'],
                'order_total' => $order_total,
                'point_conversion' => $point_conversion,
                'points_calculated' => $points,
                'game_action_id' => $shop_details['gameActions']['order'],
            ));

        } catch (\Exception $e) {
            $this->log_order_data('order_game_action_exception', array(
                'message' => $e->getMessage(),
                'order_id' => $order_data['order_id'],
            ));
        }
    }

    /**
     * Fetch shop details from RewardRally API.
     *
     * @param string $shop_id Shop ID.
     * @return array|false Shop details or false on failure.
     * @since 1.0.0
     */
    private function fetch_shop_details($shop_id)
    {
        try {
            $url = self::RR_API_BASE . 'v1/shopify/shopId/' . urlencode($shop_id);

            $response = wp_remote_get($url, array(
                'timeout' => 10,
                'headers' => array(
                    'Content-Type' => 'application/json',
                ),
            ));

            if (is_wp_error($response)) {
                $this->log_order_data('fetch_shop_details_error', array(
                    'message' => $response->get_error_message(),
                    'shop_id' => $shop_id,
                ));
                return false;
            }

            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if (!$data || !isset($data['data'])) {
                return false;
            }

            return $data['data'];

        } catch (\Exception $e) {
            $this->log_order_data('fetch_shop_details_exception', array(
                'message' => $e->getMessage(),
                'shop_id' => $shop_id,
            ));
            return false;
        }
    }

    /**
     * Trigger game action via RewardRally API.
     *
     * @param string $rr_token Authorization token.
     * @param array  $payload Game action payload.
     * @return bool Success or failure.
     * @since 1.0.0
     */
    private function trigger_game_action_api($rr_token, $payload)
    {
        try {
            $url = self::RR_API_BASE . 'userCompletedGame/triggerGameAction';

            $response = wp_remote_post($url, array(
                'timeout' => 10,
                'headers' => array(
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $rr_token,
                ),
                'body' => wp_json_encode($payload),
            ));

            if (is_wp_error($response)) {
                $this->log_order_data('trigger_game_action_error', array(
                    'message' => $response->get_error_message(),
                    'payload' => $payload,
                ));
                return false;
            }

            $status_code = wp_remote_retrieve_response_code($response);
            $body = wp_remote_retrieve_body($response);
            $data = json_decode($body, true);

            if ($status_code >= 200 && $status_code < 300) {
                $this->log_order_data('trigger_game_action_success', array(
                    'payload' => $payload,
                    'response' => $data,
                ));
                return true;
            } else {
                $this->log_order_data('trigger_game_action_failed', array(
                    'status_code' => $status_code,
                    'payload' => $payload,
                    'response' => $data,
                ));
                return false;
            }

        } catch (\Exception $e) {
            $this->log_order_data('trigger_game_action_exception', array(
                'message' => $e->getMessage(),
                'payload' => $payload,
            ));
            return false;
        }
    }


    /**
     * Handle order status change.
     *
     * @param int    $order_id Order ID.
     * @param string $old_status Old status.
     * @param string $new_status New status.
     * @since 1.0.0
     */
    public function handle_order_updated($order_id, $old_status, $new_status)
    {
        $order = wc_get_order($order_id);

        if (! $order) {
            return;
        }

        $order_data = $this->get_order_data($order);
        $order_data['old_status'] = $old_status;
        $order_data['new_status'] = $new_status;

        // Log the order data
        $this->log_order_data('order_updated', $order_data);

        // Trigger custom hook for other plugins to hook into
        do_action('rewardrally_webhook_order_updated', $order_data, $order, $old_status, $new_status);
    }

    /**
     * Extract comprehensive order data with user info.
     *
     * @param WC_Order $order Order object.
     * @return array Order data.
     * @since 1.0.0
     */
    private function get_order_data(WC_Order $order)
    {
        $order_id = $order->get_id();
        $user_id = $order->get_customer_id();

        // Get user info if customer is registered
        $user_data = array();
        if ($user_id > 0) {
            $user = get_userdata($user_id);
            if ($user) {
                $user_data = array(
                    'id'       => $user->ID,
                    'username' => $user->user_login,
                    'email'    => $user->user_email,
                    'first_name' => $user->first_name,
                    'last_name'  => $user->last_name,
                );
            }
        }

        // Basic order info
        $order_data = array(
            'timestamp'           => current_time('c'),
            'order_id'            => $order_id,
            'order_number'        => $order->get_order_number(),
            'order_key'           => $order->get_order_key(),
            'status'              => $order->get_status(),
            'currency'            => $order->get_currency(),
            'total'               => (float) $order->get_total(),
            'subtotal'            => (float) $order->get_subtotal(),
            'total_tax'           => (float) $order->get_total_tax(),
            'total_shipping'      => (float) $order->get_total_shipping(),
            'total_discount'      => (float) $order->get_total_discount(),
            'payment_method'      => $order->get_payment_method(),
            'payment_method_title' => $order->get_payment_method_title(),
        );

        // Customer info
        $order_data['customer'] = array(
            'user_id'  => $user_id,
            'email'    => $order->get_billing_email(),
            'phone'    => $order->get_billing_phone(),
            'user'     => $user_data,
        );

        // Billing address
        $order_data['billing'] = array(
            'first_name' => $order->get_billing_first_name(),
            'last_name'  => $order->get_billing_last_name(),
            'company'    => $order->get_billing_company(),
            'address_1'  => $order->get_billing_address_1(),
            'address_2'  => $order->get_billing_address_2(),
            'city'       => $order->get_billing_city(),
            'state'      => $order->get_billing_state(),
            'postcode'   => $order->get_billing_postcode(),
            'country'    => $order->get_billing_country(),
        );

        // Shipping address
        $order_data['shipping'] = array(
            'first_name' => $order->get_shipping_first_name(),
            'last_name'  => $order->get_shipping_last_name(),
            'company'    => $order->get_shipping_company(),
            'address_1'  => $order->get_shipping_address_1(),
            'address_2'  => $order->get_shipping_address_2(),
            'city'       => $order->get_shipping_city(),
            'state'      => $order->get_shipping_state(),
            'postcode'   => $order->get_shipping_postcode(),
            'country'    => $order->get_shipping_country(),
        );

        // Order items
        $order_items = array();
        foreach ($order->get_items('line_item') as $item) {
            $product = $item->get_product();
            $order_items[] = array(
                'product_id'  => $item->get_product_id(),
                'variation_id' => $item->get_variation_id(),
                'name'        => $item->get_name(),
                'sku'         => $product ? $product->get_sku() : '',
                'quantity'    => (int) $item->get_quantity(),
                'price'       => (float) $item->get_total(),
                'tax'         => (float) $item->get_total_tax(),
            );
        }
        $order_data['items'] = $order_items;

        // Order dates
        $order_data['dates'] = array(
            'created'  => $order->get_date_created() ? $order->get_date_created()->format('c') : '',
            'modified' => $order->get_date_modified() ? $order->get_date_modified()->format('c') : '',
        );

        return $order_data;
    }

    /**
     * Log order data to file.
     *
     * @param string $event_type Type of event (order_created or order_updated).
     * @param array  $data Order data.
     * @since 1.0.0
     */
    private function log_order_data($event_type, $data)
    {
        // Log using WooCommerce logger
        if (function_exists('wc_get_logger')) {
            $logger = wc_get_logger();
            $logger->info(
                'Order ' . $event_type . ' - Order #' . $data['order_id'] . ' - Customer User ID: ' . $data['customer']['user_id'],
                array(
                    'source' => 'rewardrally-order-webhook',
                    'event'  => $event_type,
                    'order_id' => $data['order_id'],
                    'customer_id' => $data['customer']['user_id'],
                    'data'   => $data,
                )
            );
        }

        // If WP_DEBUG is enabled, also log to PHP error log
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log('[Rewardrally Order Webhook] ' . $event_type . ': ' . wp_json_encode($data));
        }
    }
}
