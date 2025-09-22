<?php



add_action('init', 'add_subscription_orders_endpoint');
function add_subscription_orders_endpoint() {
    add_rewrite_endpoint('subscription-orders', EP_ROOT | EP_PAGES);
}

add_filter('query_vars', 'subscription_orders_query_vars');
function subscription_orders_query_vars($vars) {
    $vars[] = 'subscription-orders';
    return $vars;
}

add_filter('woocommerce_account_menu_items', 'add_subscription_orders_link_my_account');
function add_subscription_orders_link_my_account($items) {
    // Insert the new endpoint after the 'orders' tab
    $new_items = [];
    foreach ($items as $key => $item) {
        $new_items[$key] = $item;
        if ('orders' === $key) {
            $new_items['subscription-orders'] = __('Subscription Orders', 'woocommerce');
        }
    }
    return $new_items;
}



add_action('woocommerce_account_subscription-orders_endpoint', 'subscription_orders_content');
function subscription_orders_content() {
    // Get current user ID
     // Get current user ID
     $user_id = get_current_user_id();

     // Fetch orders for the current user
     $args = array(
         'customer_id' => $user_id,
         'limit' => -1,
         'orderby' => 'date',
         'order' => 'DESC',
     );
    $orders = wc_get_orders($args);
    if (!empty($orders)) {
        echo '<h3>' . __('Your Scheduled Orders', 'woocommerce') . '</h3>';
        echo '<table class="shop_table shop_table_responsive my_account_orders">';
        echo '<thead><tr>';
        echo '<th class="order-number"><span class="nobr">' . __('Order', 'woocommerce') . '</span></th>';
        echo '<th class="order-number"><span class="nobr">' . __('Customer Email', 'woocommerce') . '</span></th>';
        echo '<th class="order-date"><span class="nobr">' . __('Start Date', 'woocommerce') . '</span></th>';
        echo '<th class="order-date"><span class="nobr">' . __('Subscription Cycle', 'woocommerce') . '</span></th>';
        echo '<th class="order-date"><span class="nobr">' . __('Next Occurrence Date', 'woocommerce') . '</span></th>';
        echo '<th class="order-status"><span class="nobr">' . __('Status', 'woocommerce') . '</span></th>';
        echo '<th class="order-total"><span class="nobr">' . __('Total', 'woocommerce') . '</span></th>';
        echo '<th class="order-actions"><span class="nobr">' . __('Actions', 'woocommerce') . '</span></th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($orders as $order) {
            foreach ($order->get_items() as $item_id => $item) {
                $delivery_type = wc_get_order_item_meta($item_id, '_delivery_type', true);
                if ($delivery_type === 'autoship') {
                    $order = wc_get_order($order);
                    echo '<tr>';
                    echo '<td class="order-number" data-title="' . __('Order Number', 'woocommerce') . '">';
                    echo '<a href="' . $order->get_view_order_url() . '">#' . $order->get_order_number() . '</a>';
                    echo '</td>';
                    // Get customer email
                    $customer_email = '';
                    if ($order->get_user_id()) {
                        $user_info = get_userdata($order->get_user_id());
                        if ($user_info) {
                            $customer_email = $user_info->user_email;
                        }
                    } else {
                        $customer_email = $order->get_billing_email();
                    }

                    echo '<td class="order-customer-email" data-title="' . __('Customer Email', 'woocommerce') . '">';
                    echo '<a href="mailto:' . $customer_email . '">' . $customer_email . '</a>';
                    echo '</td>';
                    echo '<td class="order-date" data-title="' . __('Date', 'woocommerce') . '">';
                    echo '<time datetime="' . $order->get_date_created()->date('c') . '">' . $order->get_date_created()->date('Y-m-d') . '</time>';
                    echo '</td>';

                    echo '<td>';
                    foreach ($order->get_items() as $item_id => $item) {
                        // Fetch item meta data
                        $meta_value = wc_get_order_item_meta($item_id, '_autoship_interval', true);
                        echo $meta_value .' Day' .'<br>';
                    }
                    echo '</td>';

                    echo '<td>';
                    foreach ($order->get_items() as $item_id => $item) {
                        // Fetch item meta data
                        $meta_value = wc_get_order_item_meta($item_id, '_subscription_end_date', true);
                        echo $meta_value .'<br>';
                    }
                    echo '</td>';
                    
                    echo '<td class="order-status" data-title="' . __('Status', 'woocommerce') . '">';
                    echo wc_get_order_status_name($order->get_status());
                    echo '</td>';
                    echo '<td class="order-total" data-title="' . __('Total', 'woocommerce') . '">';
                    echo $order->get_formatted_order_total();
                    echo '</td>';
                    echo '<td class="order-actions" data-title="' . __('Actions', 'woocommerce') . '">';

                    echo '<a href="' . $order->get_view_order_url() . '" class="button">' . __('View', 'woocommerce') . '</a>';
                    $order_id = $order->get_id();
                    $is_paused = get_post_meta($order_id, '_subscription_paused', true);
            
                    $button_text = $is_paused ? 'Resume' : 'Pause';
                    $button_action = $is_paused ? 'resume' : 'pause';
                    echo '<a href="javascript:void(0)" class="button toggle-subscription-user" data-order-id="' . $order_id . '" data-action="' . $button_action . '">' . $button_text . '</a>';
                    echo '<button class="button cancel-subscription-user" data-order-id="' . $order->get_id() . '">Cancel Subscription</button>';
                    echo '</td>';
                    echo '</tr>';
                }
            }
        }

        echo '</tbody>';
        echo '</table>';
    } else {
        echo '<p>' . __('You have no scheduled orders.', 'woocommerce') . '</p>';
    }
    $nonce = wp_create_nonce('cancel_subscription_user');
    ?>
    
  

<script type="text/javascript">
    var ajaxurl = "<?php echo admin_url('admin-ajax.php'); ?>";
    var cancelSubscriptionNonce = "<?php echo wp_create_nonce('cancel_subscription_user'); ?>";

    jQuery(document).ready(function($) {
        // Handle subscription pause/resume
        $('.toggle-subscription-user').on('click', function() {
            var orderId = $(this).data('order-id');
            var action = $(this).data('action');
            var button = $(this);

            var nonce = action === 'pause' ? '<?php echo wp_create_nonce("pause_subscription_user"); ?>' : '<?php echo wp_create_nonce("resume_subscription_user"); ?>';

            $.ajax({
                url: ajaxurl,
                type: 'POST',
                data: {
                    action: action === 'pause' ? 'pause_subscription_user' : 'resume_subscription_user',
                    order_id: orderId,
                    _ajax_nonce: nonce
                },
                success: function(response) {
                    if (response.success) {
                        $("#orderDetailsContainer").html('<p>Subscription ' + action + 'd successfully.</p>');
                        button.text(action === 'pause' ? 'Resume' : 'Pause');
                        button.data('action', action === 'pause' ? 'resume' : 'pause');
                    } else {
                        $("#orderDetailsContainer").html('<p>Failed to ' + action + ' subscription: ' + response.data + '</p>');
                    }
                    $(".modal").toggle();
                },
                error: function(xhr, status, error) {
                    console.error('Error:', error);
                    $("#orderDetailsContainer").html('<p>Failed to ' + action + ' subscription. Please try again.</p>');
                    $(".modal").toggle();
                }
            });
        });

        // Handle subscription cancellation
        $('.cancel-subscription-user').on('click', function() {
            var orderId = $(this).data('order-id');

            if (confirm('Are you sure you want to cancel this subscription?')) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'cancel_subscription_user',
                        order_id: orderId,
                        _ajax_nonce: cancelSubscriptionNonce
                    },
                    success: function(response) {
                        if (response.success) {
                            alert("Subscription cancelled successfully.");
                            $("#orderDetailsContainer").html('<p>Subscription cancelled successfully.</p>');
                            $('tr[data-order-id="' + orderId + '"]').remove(); // Remove the row from the table
                            
                        } else {
                            $("#orderDetailsContainer").html('<p>Failed to cancel subscription: ' + response.data + '</p>');
                        }
                        $(".modal").toggle();
                    },
                    error: function(xhr, status, error) {
                        console.error('Error:', error);
                       
                           $("#orderDetailsContainer").html('<p>Failed to cancel subscription.</p>');
                        $(".modal").toggle();
                    }
                });
            }
        });

        // Close modal
        $('.close-modal').on('click', function() {
            $(".modal").toggle();
            $("#orderDetailsContainer").empty();
        });
    });
</script>

    <?php
}

add_action('wp_ajax_resume_subscription_user', 'resume_subscription_user');
function resume_subscription_user() {
    check_ajax_referer('resume_subscription_user');

    if (!is_user_logged_in()) {
        wp_send_json_error(__('You do not have permission to access this page.', 'woocommerce'));
    }


    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

    // Debugging: Log the order ID
    error_log('Order ID: ' . $order_id);

    // Get the order object
    $order = wc_get_order($order_id);
    if (!$order) {
        wp_send_json_error(__('Order not found.', 'woocommerce'));
    }
    
    $user_id = $order->get_user_id();
    
    if ($order->get_user_id() !== $user_id) {
        wp_send_json_error(__('You do not have permission to cancel this order.', 'woocommerce'));
    }
    $customer_id = get_user_meta($user_id, 'wp__stripe_customer_id', true);

    if (!$customer_id) {
        wp_send_json_error(__('Stripe customer ID not found for this order.', 'woocommerce'));
    }

    // Include the Stripe PHP SDK
    require_once WP_PLUGIN_DIR . '/woocommerce-gateway-stripe/stripe-php/init.php';

    // Set the Stripe secret key
    $secret_key = '';
    $stripe = new \Stripe\StripeClient($secret_key);

    try {
        // List all subscriptions for the customer and find the relevant one
        $subscriptions = $stripe->subscriptions->all(['customer' => $customer_id]);
        $subscription_id = null;
        foreach ($subscriptions->data as $subscription) {
            if ($subscription->metadata->order_id == $order_id) {
                $subscription_id = $subscription->id;
                break;
            }
        }

        if ($subscription_id) {
            // Resume the Stripe subscription
            $stripe->subscriptions->update(
                $subscription->id,
                [
                     'pause_collection' => '',
                    
                ]
            );

            // Optional: Update order meta to indicate the subscription is resumed
            delete_post_meta($order_id, '_subscription_paused');

            // Send success response
            wp_send_json_success();
        } else {
            wp_send_json_error(__('No subscriptions found for this customer.', 'woocommerce'));
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
}


add_action('wp_ajax_pause_subscription_user', 'pause_subscription_user');
function pause_subscription_user() {
    check_ajax_referer('pause_subscription_user');

    
    if (!is_user_logged_in()) {
        wp_send_json_error(__('You do not have permission to access this page.', 'woocommerce'));
    }

    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

    // Debugging: Log the order ID
    error_log('Order ID: ' . $order_id);

    // Get the order object
    $order = wc_get_order($order_id);
    if (!$order) {
        wp_send_json_error(__('Order not found.', 'woocommerce'));
    }
    $user_id = $order->get_user_id();
    
    
    if ($order->get_user_id() !== $user_id) {
        wp_send_json_error(__('You do not have permission to cancel this order.', 'woocommerce'));
    }
    // Get the Stripe customer ID from the order meta
    //$customer_id = get_post_meta($order_id, '_stripe_customer_id', true);
    $customer_id = get_user_meta($user_id, 'wp__stripe_customer_id', true);

    if (!$customer_id) {
        wp_send_json_error(__('Stripe customer ID not found for this order.', 'woocommerce'));
    }

    // Include the Stripe PHP SDK
    require_once WP_PLUGIN_DIR . '/woocommerce-gateway-stripe/stripe-php/init.php';

    // Set the Stripe secret key
    $secret_key = '';
    $stripe = new \Stripe\StripeClient($secret_key);

       try {
        // List all subscriptions for the customer and find the relevant one
       
        $subscriptions = $stripe->subscriptions->all(['customer' => $customer_id]);
        // Find the relevant subscription
        $subscription_id = null;
        foreach ($subscriptions->data as $subscription) {
            if ($subscription->metadata->order_id == $order_id) {
                $subscription_id = $subscription->id;
                break;
            }
        }

        if ($subscription_id) {
            // Cancel the Stripe subscription
            $stripe->subscriptions->update(
                $subscription->id,
                
                ['pause_collection' => 
                ['behavior' => 'mark_uncollectible']
                ]
                
                
            );
// Optional: Update order meta to indicate the subscription is paused
update_post_meta($order_id, '_subscription_paused', true);

            // Send success response
            wp_send_json_success();
        }


       else {
            wp_send_json_error(__('No subscriptions found for this customer.', 'woocommerce'));
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
    
}


add_action('wp_ajax_cancel_subscription_user', 'cancel_subscription_user');
function cancel_subscription_user() {
    check_ajax_referer('cancel_subscription_user');

    if (!is_user_logged_in()) {
        wp_send_json_error(__('You do not have permission to access this page.', 'woocommerce'));
    }


    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;

    // Debugging: Log the order ID
    error_log('Order ID: ' . $order_id);

    // Get the order object
    $order = wc_get_order($order_id);
    if (!$order) {
        wp_send_json_error(__('Order not found.', 'woocommerce'));
    }
    $user_id = $order->get_user_id();
    
    if ($order->get_user_id() !== $user_id) {
        wp_send_json_error(__('You do not have permission to cancel this order.', 'woocommerce'));
    }
    $customer_id = get_user_meta($user_id, 'wp__stripe_customer_id', true);

    if (!$customer_id) {
        wp_send_json_error(__('Stripe customer ID not found for this order.', 'woocommerce'));
    }

    // Include the Stripe PHP SDK
    require_once WP_PLUGIN_DIR . '/woocommerce-gateway-stripe/stripe-php/init.php';

    // Set the Stripe secret key
    $secret_key = '';
    $stripe = new \Stripe\StripeClient($secret_key);

    try {
        // Retrieve all subscriptions for the customer
        $subscriptions = $stripe->subscriptions->all(['customer' => $customer_id]);

        // Find the relevant subscription
        $subscription_id = null;
        foreach ($subscriptions->data as $subscription) {
            if ($subscription->metadata->order_id == $order_id) {
                $subscription_id = $subscription->id;
                break;
            }
        }

        if ($subscription_id) {
            // Cancel the Stripe subscription
            $stripe->subscriptions->cancel($subscription_id, []);

            // Remove the subscription ID and other metadata from the order
            delete_post_meta($order_id, '_stripe_subscription_id');
            delete_post_meta($order_id, '_stripe_payment_intent');
            delete_post_meta($order_id, '_stripe_checkout_session_id');

            // Optionally delete the entire order
            wp_delete_post($order_id, true);

            // Send success response
            wp_send_json_success();
        } else {
            wp_send_json_error(__('Subscription ID not found for this order.', 'woocommerce'));
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
}

?>
<div class="modal" style="display: none;">
    <div class="modal-content">
        <button type="button" class="close-modal"><i class="bi bi-x"></i></button>
        <div class="modal-body">
            <div id="orderDetailsContainer"></div>
        </div>
    </div>
</div>




