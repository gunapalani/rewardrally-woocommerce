<?php
/**
 * Webhook Logs Admin Page
 *
 * @package RewardrallyWoocommerce\Admin
 */

namespace RewardrallyWoocommerce\Admin;

use RewardrallyWoocommerce\Api\Webhooks;

/**
 * Webhook Logs Page class.
 */
class WebhookLogs {
	/**
	 * Constructor.
	 *
	 * @since 1.0.0
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_webhook_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_webhook_logs_styles' ) );
	}

	/**
	 * Register webhook logs menu.
	 *
	 * @since 1.0.0
	 */
	public function register_webhook_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'Webhook Logs', 'rewardrally-woocommerce' ),
			__( 'Webhook Logs', 'rewardrally-woocommerce' ),
			'manage_woocommerce',
			'rewardrally-webhook-logs',
			array( $this, 'render_webhook_logs_page' )
		);
	}

	/**
	 * Enqueue styles for webhook logs page.
	 *
	 * @param string $hook The current page hook.
	 * @since 1.0.0
	 */
	public function enqueue_webhook_logs_styles( $hook ) {
		if ( 'woocommerce_page_rewardrally-webhook-logs' === $hook ) {
			?>
			<style>
				.rewardrally-webhook-logs {
					background: #fff;
					padding: 20px;
					border-radius: 5px;
					box-shadow: 0 1px 1px rgba(0,0,0,0.04);
				}
				.webhook-logs-header {
					display: flex;
					justify-content: space-between;
					align-items: center;
					margin-bottom: 20px;
				}
				.webhook-logs-header h1 {
					margin: 0;
				}
				.webhook-logs-actions {
					display: flex;
					gap: 10px;
				}
				.webhook-logs-table {
					width: 100%;
					border-collapse: collapse;
					margin-bottom: 20px;
				}
				.webhook-logs-table thead {
					background-color: #f9f9f9;
				}
				.webhook-logs-table th,
				.webhook-logs-table td {
					padding: 10px;
					text-align: left;
					border-bottom: 1px solid #ddd;
				}
				.webhook-logs-table th {
					font-weight: bold;
					background-color: #f5f5f5;
				}
				.webhook-logs-table tbody tr:hover {
					background-color: #f5f5f5;
				}
				.webhook-event-type {
					font-weight: 500;
					padding: 4px 8px;
					border-radius: 3px;
					background-color: #f0f0f0;
				}
				.webhook-event-type.created {
					background-color: #c8e6c9;
					color: #2e7d32;
				}
				.webhook-event-type.updated {
					background-color: #bbdefb;
					color: #1565c0;
				}
				.no-logs {
					background-color: #fff3cd;
					border: 1px solid #ffeaa7;
					padding: 15px;
					border-radius: 3px;
					color: #856404;
				}
				.btn {
					padding: 8px 16px;
					border-radius: 3px;
					cursor: pointer;
					border: none;
					font-size: 14px;
				}
				.btn-primary {
					background-color: #0073aa;
					color: white;
				}
				.btn-primary:hover {
					background-color: #005a87;
				}
				.btn-danger {
					background-color: #dc3545;
					color: white;
				}
				.btn-danger:hover {
					background-color: #c82333;
				}
				.log-details {
					background: #f9f9f9;
					padding: 15px;
					border-radius: 4px;
					margin-top: 20px;
					border-left: 4px solid #0073aa;
				}
				.log-details h3 {
					margin-top: 0;
				}
				.log-details pre {
					background: #fff;
					padding: 10px;
					border: 1px solid #ddd;
					border-radius: 3px;
					overflow-x: auto;
				}
			</style>
			<?php
		}
	}

	/**
	 * Render webhook logs page.
	 *
	 * @since 1.0.0
	 */
	public function render_webhook_logs_page() {
		// Handle clear logs action
		if ( isset( $_POST['clear_logs'] ) && isset( $_POST['_wpnonce'] ) ) {
			if ( wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'clear_webhook_logs' ) ) {
				Webhooks::clear_logs();
				?>
				<div class="notice notice-success"><p><?php esc_html_e( 'Webhook logs cleared successfully!', 'rewardrally-woocommerce' ); ?></p></div>
				<?php
			}
		}

		$logs = Webhooks::get_logs();
		?>
		<div class="rewardrally-webhook-logs">
			<div class="webhook-logs-header">
				<h1><?php esc_html_e( 'Webhook Logs', 'rewardrally-woocommerce' ); ?></h1>
				<div class="webhook-logs-actions">
					<?php if ( ! empty( $logs ) ) : ?>
						<form method="post" style="display: inline;">
							<?php wp_nonce_field( 'clear_webhook_logs' ); ?>
							<button type="submit" name="clear_logs" class="btn btn-danger" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to clear all logs?', 'rewardrally-woocommerce' ); ?>');">
								<?php esc_html_e( 'Clear Logs', 'rewardrally-woocommerce' ); ?>
							</button>
						</form>
					<?php endif; ?>
				</div>
			</div>

			<?php if ( empty( $logs ) ) : ?>
				<div class="no-logs">
					<?php esc_html_e( 'No webhook events have been logged yet. Create or update an order to see events appear here.', 'rewardrally-woocommerce' ); ?>
				</div>
			<?php else : ?>
				<table class="webhook-logs-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Event Type', 'rewardrally-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Order #', 'rewardrally-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Amount', 'rewardrally-woocommerce' ); ?></th>
							<th><?php esc_html_e( 'Timestamp', 'rewardrally-woocommerce' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $logs as $log ) : ?>
							<tr>
								<td>
									<?php
									$event_type = $log['event_type'];
									$event_class = strpos( $event_type, 'created' ) !== false ? 'created' : 'updated';
									?>
									<span class="webhook-event-type <?php echo esc_attr( $event_class ); ?>">
										<?php echo esc_html( $event_type ); ?>
									</span>
								</td>
								<td><?php echo esc_html( '#' . $log['order_number'] ); ?></td>
								<td><?php echo esc_html( wc_price( $log['total'] ) ); ?></td>
								<td><?php echo esc_html( $log['timestamp'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>

				<div class="log-details">
					<h3><?php esc_html_e( 'How to Use Webhook Data', 'rewardrally-woocommerce' ); ?></h3>
					<p><?php esc_html_e( 'The webhooks system automatically logs order creation and update events. You can access this data in the following ways:', 'rewardrally-woocommerce' ); ?></p>
					<ul>
						<li>
							<strong><?php esc_html_e( 'WooCommerce Logs:', 'rewardrally-woocommerce' ); ?></strong>
							<?php esc_html_e( 'Check WooCommerce → Status → Logs and look for "rewardrally-webhooks" entries.', 'rewardrally-woocommerce' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'PHP Error Log:', 'rewardrally-woocommerce' ); ?></strong>
							<?php esc_html_e( 'If WP_DEBUG is enabled, webhook data is logged to your PHP error log.', 'rewardrally-woocommerce' ); ?>
						</li>
						<li>
							<strong><?php esc_html_e( 'Custom Hook:', 'rewardrally-woocommerce' ); ?></strong>
							<?php esc_html_e( 'Use the custom hooks to process webhook data in your code:', 'rewardrally-woocommerce' ); ?>
							<pre>add_action( 'rewardrally_webhook_order_created', function( $order_data, $order ) {
    // Your code here
    error_log( 'New order created: ' . wp_json_encode( $order_data ) );
}, 10, 2 );</pre>
						</li>
					</ul>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}
}
