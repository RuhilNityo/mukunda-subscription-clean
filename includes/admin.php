<?php
// Enqueue admin-script.js on the frontend
function enqueue_frontend_script() {
    wp_enqueue_script( 'frontend-script', plugin_dir_url( __FILE__ ) . 'js/admin-script.js', array( 'jquery' ), '1.0', true );
}
add_action( 'wp_enqueue_scripts', 'enqueue_frontend_script' );



// Add menu item for the Subscription plugin
function mukunda_subscription_menu() {
    // Add top-level menu item
    add_menu_page(
        'Subscription',       // Page title
        'Subscription',       // Menu title
        'manage_options',     // Capability required to access menu
        'mukunda-subscription-settings', // Menu slug
        'mukunda_subscription_settings_page', // Function to render the settings page
        'dashicons-money',    // Menu icon
        30                    // Menu position
    );

    // Add submenu item for Settings
    add_submenu_page(
        'mukunda-subscription-settings', // Parent menu slug
        'Settings',           // Page title
        'Settings',           // Menu title
        'manage_options',     // Capability required to access submenu
        'mukunda-subscription-settings', // Menu slug
        'mukunda_subscription_settings_page' // Function to render the settings page
    );

    // Add submenu item for Scheduled Orders List
    add_submenu_page(
        'mukunda-subscription-settings', // Parent menu slug
        'Scheduled Orders List', // Page title
        'Scheduled Orders',      // Menu title
        'manage_options',        // Capability required to access submenu
        'mukunda-subscription-scheduled-orders', // Menu slug
        'mukunda_subscription_scheduled_orders_page' // Function to render the scheduled orders page
    );
}
add_action( 'admin_menu', 'mukunda_subscription_menu' );

// Render the settings page
function mukunda_subscription_settings_page() {
    echo "This is Subscription Setting Page";
}

// Render the scheduled orders page
function mukunda_subscription_scheduled_orders_page() {
    // Check if the user has the required capability
    if (!current_user_can('manage_options')) {
        return;
    }
    global $wpdb;
    
    // Fetch orders
    $args = array(
        'limit' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    );
    $orders = wc_get_orders($args);

    // Display orders in a table
    echo '<div class="wrap">';
    echo '<h1>' . __('Scheduled Orders List', 'woocommerce') . '</h1>';
    echo '<table class="wp-list-table widefat fixed striped">';
    echo '<thead>';
    echo '<tr>';
    echo '<th>' . __('Order ID', 'woocommerce') . '</th>';
    // echo '<th>' . __('Customer Name', 'woocommerce') . '</th>';
    echo '<th>' . __('Customer Email', 'woocommerce') . '</th>';
    echo '<th>' . __('Status', 'woocommerce') . '</th>';
    echo '<th>' . __('Subscription Start Date', 'woocommerce') . '</th>';
    echo '<th>' . __('Subscription Cycle', 'woocommerce') . '</th>';
    echo '<th>' . __('Subscription End Date', 'woocommerce') . '</th>';
    echo '<th>' . __('Price', 'woocommerce') . '</th>';
    echo '<th>' . __('Quantity', 'woocommerce') . '</th>';
    echo '<th width="210px">' . __('Action', 'woocommerce') . '</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    foreach ($orders as $order) {
        $is_autoship_order = false;

        foreach ($order->get_items() as $item_id => $item) {
            $delivery_type = wc_get_order_item_meta($item_id, '_delivery_type', true);
            if ($delivery_type === 'autoship') {
                $is_autoship_order = true;
                break;
            }
        }

        if ($is_autoship_order) {
            echo '<tr>';
            echo '<td>' . $order->get_id() . '</td>';
            // echo '<td>' . $order->get_formatted_billing_full_name() . '</td>';
            echo '<td>' . $order->get_billing_email() . '</td>';
            echo '<td>' . wc_get_order_status_name($order->get_status()) . '</td>';
            echo '<td>';
            foreach ($order->get_items() as $item_id => $item) {
                $meta_value = wc_get_order_item_meta($item_id, '_subscription_start_date', true);
                echo $meta_value . '<br>';
            }
            echo '</td>';
            echo '<td>';
            foreach ($order->get_items() as $item_id => $item) {
                $meta_value = wc_get_order_item_meta($item_id, '_autoship_interval', true);
                echo $meta_value . ' Days<br>';
            }
            echo '</td>';
            echo '<td>';
            foreach ($order->get_items() as $item_id => $item) {
                $meta_value = wc_get_order_item_meta($item_id, '_subscription_end_date', true);
                echo $meta_value . '<br>';
            }
            echo '</td>';
            echo '<td>' . $order->get_formatted_order_total() . '</td>';
            echo '<td>';
            foreach ($order->get_items() as $item_id => $item) {
                echo $item->get_quantity() . '<br>';
            }
            echo '</td>';

            $order_id = $order->get_id();
            $is_paused = get_post_meta($order_id, '_subscription_paused', true);

            $button_text = $is_paused ? 'Resume' : 'Pause';
            $button_action = $is_paused ? 'resume' : 'pause';
            // echo '<td>';
            echo '<td><a class="button" href="' . admin_url('post.php?post=' . $order->get_id() . '&action=edit') . '">Edit</a>
                      <button class="button toggle-subscription" data-order-id="' . $order_id . '" data-action="' . $button_action . '">' . $button_text . '</button>
                      <button class="button cancel-subscription" data-order-id="' . $order->get_id() . '">Cancel</button>';
            // </td>';
            // echo '<td></td>';
            // echo '<td></td>';
            echo '</td>';
            echo '</tr>';
        }
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
    ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
        $('.toggle-subscription').on('click', function() {
        var orderId = $(this).data('order-id');
        var action = $(this).data('action');
        var button = $(this);

        var nonce = action === 'pause' ? '<?php echo wp_create_nonce("pause_subscription"); ?>' : '<?php echo wp_create_nonce("resume_subscription"); ?>';

        $.ajax({
            url: ajaxurl,
            type: 'POST',
            data: {
                action: action === 'pause' ? 'pause_subscription' : 'resume_subscription',
                order_id: orderId,
                _ajax_nonce: nonce
            },
            success: function(response) {
                if (response.success) {
                    alert('Subscription ' + action + 'd successfully.');
                    button.text(action === 'pause' ? 'Resume' : 'Pause');
                    button.data('action', action === 'pause' ? 'resume' : 'pause');
                } else {
                    alert('Failed to ' + action + ' subscription: ' + response.data);
                }
            }
        });
    });
});

    </script>

<script type="text/javascript">
    jQuery(document).ready(function($) {
        $('.cancel-subscription').on('click', function() {
            
            var orderId = $(this).data('order-id');
            var button = $(this);

            if (confirm('Are you sure you want to cancel this subscription?')) {
                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    data: {
                        action: 'cancel_subscription',
                        order_id: orderId,
                        _ajax_nonce: '<?php echo wp_create_nonce("cancel_subscription"); ?>'
                    },
                    success: function(response) {
                        if (response.success) {
                            alert('Subscription cancelled successfully.');
                            $('tr[data-order-id="' + orderId + '"]').remove(); // Remove the row from the table

                        } else {
                            alert('Failed to cancel subscription: ' + response.data);
                        }
                    }
                });
            }
        });
    });
</script>


<?php
    
}
add_action('wp_ajax_resume_subscription', 'resume_subscription');
function resume_subscription() {
    check_ajax_referer('resume_subscription');

    if (!current_user_can('manage_woocommerce')) {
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


add_action('wp_ajax_pause_subscription', 'pause_subscription');
function pause_subscription() {
    check_ajax_referer('pause_subscription');

    
    // Check user capabilities
    if (!current_user_can('manage_woocommerce')) {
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



add_action('wp_ajax_cancel_subscription', 'cancel_subscription');
function cancel_subscription() {
    // Verify the nonce for security
    check_ajax_referer('cancel_subscription');

    // Check user capabilities
    if (!current_user_can('manage_woocommerce')) {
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
        // Send error response with exception message
        wp_send_json_error($e->getMessage());
    }
}




// Add custom subscription tab to product data
function autoship_product_subscription_tab($tabs) {
    $tabs['autoship'] = array(
        'label'  => __('Subscription', 'autoship'),
        'target' => 'autoship_product_data',
        'class'  => array('show_if_simple', 'show_if_variable')
    );
    return $tabs;
}
add_filter('woocommerce_product_data_tabs', 'autoship_product_subscription_tab', 12, 1);




// Add content to the custom subscription tab
function autoship_product_subscription_tab_content() {
    global $post;
    $_product = wc_get_product($post->ID);
    $tab_classes = apply_filters('autoship_product_custom_fields_options_tab_classes', 'show_if_simple show_if_variable', $_product);
    ?>
    <div id="autoship_product_data" class="panel woocommerce_options_panel">
        <div class="options_group <?php echo $tab_classes; ?>">
            <?php do_action('woocommerce_product_options_autoship_product_data'); ?>
            <p class="form-field mukunda_price_field">
                <label for="mukunda_price_field">Price</label>
                <input type="text" class="short" name="mukunda_price_field" id="mukunda_price_field" placeholder="Enter price" value="<?php echo get_post_meta($post->ID, '_mukunda_price_field', true); ?>">
            </p>
            
            <?php for ($i = 1; $i <= 3; $i++) : ?>
                <p class="form-field">
                    <label for="frequency_type_<?php echo $i; ?>">Frequency Type <?php echo $i; ?></label>
                    <select name="frequency_type_<?php echo $i; ?>" id="frequency_type_<?php echo $i; ?>">
                        <option value="Days" <?php selected(get_post_meta($post->ID, '_frequency_type_' . $i, true), 'Days'); ?>>Days</option>
                        <option value="Week" <?php selected(get_post_meta($post->ID, '_frequency_type_' . $i, true), 'Week'); ?>>Week</option>
                        <option value="Month" <?php selected(get_post_meta($post->ID, '_frequency_type_' . $i, true), 'Month'); ?>>Month</option>
                    </select>
                </p>
                <p class="form-field mukunda_subscription_days_field">
                    <label for="mukunda_subscription_days_field_<?php echo $i; ?>">Frequency Value <?php echo $i; ?></label>
                    <input type="text" class="short" name="mukunda_subscription_days_field_<?php echo $i; ?>" id="mukunda_subscription_days_field_<?php echo $i; ?>" placeholder="Enter frequency value" value="<?php echo get_post_meta($post->ID, '_mukunda_subscription_days_field_' . $i, true); ?>">
                </p>
            <?php endfor; ?>
        </div>
    </div>
    <?php
}
add_action('woocommerce_product_data_panels', 'autoship_product_subscription_tab_content');



// Save custom data when the product is saved


function autoship_save_subscription_data($post_id) {
        // Save the price field
        if (isset($_POST['mukunda_price_field'])) {
            update_post_meta($post_id, '_mukunda_price_field', sanitize_text_field($_POST['mukunda_price_field']));
        }
    

    for ($i = 1; $i <= 3; $i++) {
        $frequency_type = isset($_POST['frequency_type_' . $i]) ? sanitize_text_field($_POST['frequency_type_' . $i]) : '';
        $frequency_value = isset($_POST['mukunda_subscription_days_field_' . $i]) ? sanitize_text_field($_POST['mukunda_subscription_days_field_' . $i]) : '';

        update_post_meta($post_id, '_frequency_type_' . $i, $frequency_type);
        update_post_meta($post_id, '_mukunda_subscription_days_field_' . $i, $frequency_value);
    }
}
add_action('woocommerce_process_product_meta', 'autoship_save_subscription_data');



// Display custom radio buttons on the product page
// Display custom radio buttons on the product page
function display_delivery_type_radio_buttons() {
    global $product;
    $delivery_type = get_post_meta(get_the_ID(), '_delivery_type', true);
    $regular_price = $product->get_regular_price();
    $mukunda_price = get_post_meta(get_the_ID(), '_mukunda_price_field', true);

    $discount_percentage = 0;
    if (!empty($regular_price) && !empty($mukunda_price)) {
        $discount_percentage = (( $regular_price - $mukunda_price ) / $regular_price) * 100;
    }

    // Fetch frequency options
    $frequency_options = get_post_meta(get_the_ID(), '_mukunda_subscription_days_field_1', true);
    $frequency_options2 = get_post_meta(get_the_ID(), '_mukunda_subscription_days_field_2', true);
    $frequency_options3 = get_post_meta(get_the_ID(), '_mukunda_subscription_days_field_3', true);
    
    $frequency_options = explode("\n", $frequency_options); // Split by new line
    $frequency_options2 = explode("\n", $frequency_options2); 
    $frequency_options3 = explode("\n", $frequency_options3); 
    $frequency_type = get_post_meta(get_the_ID(), '_frequency_type_1', true);
    

    ?>
    <div>
        <input type="radio" name="delivery_type" id="delivery_type_one_time" value="one_time" <?php checked($delivery_type, 'one_time'); ?> />
        <label for="delivery_type_one_time"><?php _e('DELIVER ONE TIME ONLY', 'text-domain'); ?></label>
    </div>
    <div>
        <input type="radio" name="delivery_type" id="delivery_type_autoship" value="autoship" <?php checked($delivery_type, 'autoship'); ?> />
        <label for="delivery_type_autoship"><?php _e('SUBSCRIBE WITH AUTOSHIP AND', 'text-domain'); ?></label>
        <?php if (!empty($mukunda_price)) : ?>
            <span><strong><?php echo sprintf(__('SAVE %s%%', 'text-domain'), number_format($discount_percentage, 2)); ?></strong></span>
            <span id="mukunda_price"><?php echo ": ", wc_price($mukunda_price); ?></span>
        <?php endif; ?>
        <br>
        <select name="autoship_interval" id="autoship_interval" style="display: none;">
            <?php foreach ($frequency_options as $option) : ?>
                
                <option value="<?php echo esc_attr(trim($option)); ?>">Every <?php echo esc_html(trim($option)); ?> <?php echo $frequency_type; ?></option>
            <?php endforeach; ?>
            <?php foreach ($frequency_options2 as $option) : ?>
                <option value="<?php echo esc_attr(trim($option)); ?>">Every <?php echo esc_html(trim($option)); ?> <?php echo $frequency_type; ?></option>
            <?php endforeach; ?>
            <?php foreach ($frequency_options3 as $option) : ?>
                <option value="<?php echo esc_attr(trim($option)); ?>">Every <?php echo esc_html(trim($option)); ?> <?php echo $frequency_type; ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php
}
add_action('woocommerce_before_add_to_cart_button', 'display_delivery_type_radio_buttons');



// Save delivery type and interval to cart item data
// Save custom fields data to cart item data
function save_delivery_type_to_cart($cart_item_data, $product_id, $variation_id) {
      
    if (isset($_POST['delivery_type'])) {
        $delivery_type = sanitize_text_field($_POST['delivery_type']);
        
        $cart_item_data['delivery_type'] = $delivery_type;

        if ('autoship' === $delivery_type) {
            
            $mukunda_price = get_post_meta($product_id, '_mukunda_price_field', true);
            
            $autoship_interval = isset($_POST['autoship_interval']) ? sanitize_text_field($_POST['autoship_interval']) : '';
           
            

            if ($mukunda_price) {
                $cart_item_data['mukunda_price'] = $mukunda_price;
                $cart_item_data['autoship_interval'] = $autoship_interval;

                $regular_price = floatval(get_post_meta($product_id, '_regular_price', true));
                $discount_percentage = 100 - (($mukunda_price / $regular_price) * 100);
                $cart_item_data['discount_percentage'] = $discount_percentage;
            }
        }
    }
    
    return $cart_item_data;
}
add_filter('woocommerce_add_cart_item_data', 'save_delivery_type_to_cart', 10, 3);
//add_filter('wc_ajax_woostify_single_add_to_cart', 'save_delivery_type_to_cart', 10, 3);

/// Set the item price in cart based on the selected delivery type
function set_cart_item_price($cart) {
    foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
        if (isset($cart_item['mukunda_price'])) {
            $cart_item['data']->set_price($cart_item['mukunda_price']);
        }
    }
}
add_action('woocommerce_before_calculate_totals', 'set_cart_item_price');


// Display Mukunda price and interval in cart
function display_mukunda_price_and_interval_in_cart($item_data, $cart_item) {
    if (isset($cart_item['mukunda_price'])) {
        $mukunda_price = wc_price($cart_item['mukunda_price']);
        $item_data[] = array(
            'key'   => __('Subscription Price', 'text-domain'),
            'value' => $mukunda_price,
        );
    }
    if (isset($cart_item['autoship_interval'])) {
        $interval = intval($cart_item['autoship_interval']);
        $item_data[] = array(
            'key'   => __('Autoship Interval', 'text-domain'),
            'value' => sprintf(__('%s days', 'text-domain'), $interval),
        );
    }
    if (isset($cart_item['discount_percentage'])) {
        $discount_percentage = round($cart_item['discount_percentage'], 2);
        $item_data[] = array(
            'key'   => __('Discount', 'text-domain'),
            'value' => sprintf(__('%s%% off', 'text-domain'), $discount_percentage),
        );
    }
    return $item_data;
}
add_filter('woocommerce_get_item_data', 'display_mukunda_price_and_interval_in_cart', 10, 2);






//order processing




// Save custom fields data in the order meta

// Save custom fields data in the order meta
function save_delivery_type_order_meta($item_id, $values, $cart_item_key) {
    if (isset($values['autoship_interval'])) {
        $autoship_interval = $values['autoship_interval'];
        wc_add_order_item_meta($item_id, '_autoship_interval', $autoship_interval);

        $subscription_start_date = current_time('mysql');
        $subscription_end_date = date('Y-m-d H:i:s', strtotime("+$autoship_interval days"));

        wc_add_order_item_meta($item_id, '_subscription_start_date', $subscription_start_date);
        wc_add_order_item_meta($item_id, '_subscription_end_date', $subscription_end_date);

        error_log("Subscription start date: $subscription_start_date, End date: $subscription_end_date");
    }

    if (isset($values['delivery_type'])) {
        wc_add_order_item_meta($item_id, '_delivery_type', $values['delivery_type']);
    }
    if (isset($values['mukunda_price'])) {
        wc_add_order_item_meta($item_id, '_mukunda_price', $values['mukunda_price']);
    }
}
add_action('woocommerce_add_order_item_meta', 'save_delivery_type_order_meta', 10, 3);



// Save subscription details to order meta

function save_subscription_details_to_order_meta($order_id) {
    if (isset($_POST['delivery_type']) && $_POST['delivery_type'] === 'autoship') {
        $interval = sanitize_text_field($_POST['autoship_interval']);
        $price = sanitize_text_field($_POST['mukunda_price']);

        update_post_meta($order_id, '_autoship_interval', $interval);
        update_post_meta($order_id, '_mukunda_price', $price);

        // Set the next payment date
        $next_payment_date = date('Y-m-d H:i:s', strtotime("+$interval days"));
        update_post_meta($order_id, '_next_payment_date', $next_payment_date);

        // For debugging purposes
        error_log("Order ID: $order_id, Interval: $interval, Price: $price, Next Payment Date: $next_payment_date");
    }
}
add_action('woocommerce_checkout_update_order_meta', 'save_subscription_details_to_order_meta');



// Add the column to the orders table
add_filter('manage_woocommerce_page_wc-orders_columns', 'add_wc_order_list_custom_column');
function add_wc_order_list_custom_column($columns) {
    $reordered_columns = array();

    // Insert the column after the "Status" column
    foreach ($columns as $key => $column) {
        $reordered_columns[$key] = $column;

        if ($key === 'order_status') {
            $reordered_columns['delivery_type'] = __('Delivery Type', 'theme_domain');
        }
    }

    return $reordered_columns;
}


// Populate the custom column with delivery type data
add_action('manage_woocommerce_page_wc-orders_custom_column', 'display_wc_order_list_custom_column_content', 10, 2);
function display_wc_order_list_custom_column_content($column, $order_id) {
    if ($column == 'delivery_type') {
        $order = wc_get_order($order_id);
        $delivery_type = 'One-time'; // Default to one-time

        // Check if any item in the order has autoship delivery type
        foreach ($order->get_items() as $item_id => $item) {
            $item_delivery_type = wc_get_order_item_meta($item_id, '_delivery_type', true);
            if ($item_delivery_type == 'autoship') {
                $delivery_type = 'Autoship';
                break;
            }
        }

        echo esc_html($delivery_type);
    }
}

add_filter('woocommerce_add_cart_item_data', 'save_delivery_type_to_cart', 10, 3);

// Add custom data to order item meta
function add_delivery_type_to_order_items($item, $cart_item_key, $values, $order) {
    if (isset($values['delivery_type'])) {
        $item->add_meta_data('_delivery_type', $values['delivery_type'], true);

        if ('autoship' === $values['delivery_type']) {
            if (isset($values['mukunda_price'])) {
                $item->add_meta_data('_mukunda_price', $values['mukunda_price'], true);
            }
            if (isset($values['autoship_interval'])) {
                $item->add_meta_data('_autoship_interval', $values['autoship_interval'], true);
            }
        }
    }
}
add_action('woocommerce_checkout_create_order_line_item', 'add_delivery_type_to_order_items', 10, 4);

// Save custom fields to order meta
function save_order_meta_fields($order_id) {
    if (isset($_POST['delivery_type'])) {
        update_post_meta($order_id, '_delivery_type', sanitize_text_field($_POST['delivery_type']));
    }
    if (isset($_POST['autoship_interval'])) {
        update_post_meta($order_id, '_autoship_interval', sanitize_text_field($_POST['autoship_interval']));
    }
}
add_action('woocommerce_checkout_update_order_meta', 'save_order_meta_fields');

// Display custom fields in order details
function display_custom_fields_in_order_details($order) {
    $delivery_type = get_post_meta($order->get_id(), '_delivery_type', true);
    $autoship_interval = get_post_meta($order->get_id(), '_autoship_interval', true);

    if ($delivery_type) {
        echo '<p><strong>' . __('Delivery Type') . ':</strong> ' . esc_html($delivery_type) . '</p>';
    }
    if ($autoship_interval) {
        echo '<p><strong>' . __('Autoship Interval') . ':</strong> ' . esc_html($autoship_interval) . '</p>';
    }
}
add_action('woocommerce_admin_order_data_after_order_details', 'display_custom_fields_in_order_details');

// Handle the subscription pause/resume and cancel actions via AJAX
function handle_subscription_actions() {
    check_ajax_referer('subscription_action', '_ajax_nonce');

    if (!current_user_can('manage_woocommerce')) {
        wp_send_json_error(__('You do not have permission to access this page.', 'woocommerce'));
    }

    $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
    $action = isset($_POST['action']) ? sanitize_text_field($_POST['action']) : '';

    if (!$order_id || !$action) {
        wp_send_json_error(__('Invalid request.', 'woocommerce'));
    }

    // Include the Stripe PHP SDK
    require_once WP_PLUGIN_DIR . '/woocommerce-gateway-stripe/stripe-php/init.php';
    $secret_key = '';
    $stripe = new \Stripe\StripeClient($secret_key);

    // Get the order object
    $order = wc_get_order($order_id);
    if (!$order) {
        wp_send_json_error(__('Order not found.', 'woocommerce'));
    }

    $user_id = $order->get_user_id();
    $customer_id = get_user_meta($user_id, 'wp__stripe_customer_id', true);

    if (!$customer_id) {
        wp_send_json_error(__('Stripe customer ID not found for this order.', 'woocommerce'));
    }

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
            switch ($action) {
                case 'pause_subscription':
                    $stripe->subscriptions->update($subscription_id, ['pause_collection' => ['behavior' => 'mark_uncollectible']]);
                    update_post_meta($order_id, '_subscription_paused', true);
                    break;

                case 'resume_subscription':
                    $stripe->subscriptions->update($subscription_id, ['pause_collection' => '']);
                    delete_post_meta($order_id, '_subscription_paused');
                    break;

                case 'cancel_subscription':
                    $stripe->subscriptions->cancel($subscription_id, []);
                    delete_post_meta($order_id, '_stripe_subscription_id');
                    delete_post_meta($order_id, '_stripe_payment_intent');
                    delete_post_meta($order_id, '_stripe_checkout_session_id');
                    wp_delete_post($order_id, true);
                    break;

                default:
                    wp_send_json_error(__('Invalid action.', 'woocommerce'));
            }

            wp_send_json_success();
        } else {
            wp_send_json_error(__('No subscriptions found for this customer.', 'woocommerce'));
        }
    } catch (Exception $e) {
        wp_send_json_error($e->getMessage());
    }
}
add_action('wp_ajax_subscription_action', 'handle_subscription_actions');

// Add nonce field for AJAX requests
function add_subscription_nonce() {
    $nonce = wp_create_nonce('subscription_action');
    echo '<script type="text/javascript">var subscriptionNonce = "' . $nonce . '";</script>';
}
add_action('admin_footer', 'add_subscription_nonce');



