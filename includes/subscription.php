<?php

// Include the stripe-secrets.php file
require_once 'stripe-secrets.php';

// Create session
function create_stripe_checkout_session($order) {
    if (!class_exists('WC_Stripe_API')) {
        return false; // Ensure the WooCommerce Stripe plugin is active
    }

    $user_id = $order->get_user_id();
    $stripe_customer_id = get_user_meta($user_id, 'wp__stripe_customer_id', true);

    if (!$stripe_customer_id) {
        wc_add_notice(__('Stripe customer ID not found.', 'woocommerce'), 'error');
        return false;
    }

    $subscription_interval = null;
    foreach ($order->get_items() as $item_id => $item) {
        $subscription_interval = wc_get_order_item_meta($item_id, '_autoship_interval', true);
    }

    if (!$subscription_interval) {
        wc_add_notice(__('No subscription interval set.', 'woocommerce'), 'error');
        return false;
    }

    $total_amount = $order->get_total() * 100; // Convert to cents for Stripe
    WC_Stripe_API::set_secret_key(STRIPE_SECRET_KEY);

    $start_date = date('Y-m-d');
    $end_date = date('Y-m-d', strtotime('+' . $subscription_interval . ' days', strtotime($start_date))); // Subscription ends after interval

    try {
        $session = WC_Stripe_API::request([
            'payment_method_types' => ['card'],
            'customer' => $stripe_customer_id,
            'line_items' => [[
                'price_data' => [
                    'currency' => get_woocommerce_currency(),
                    'product_data' => [
                        'name' => 'Subscription for Order #' . $order->get_id(),
                    ],
                    'unit_amount' => $total_amount,
                    'recurring' => [
                        'interval' => 'day',
                        'interval_count' => $subscription_interval,
                    ],
                ],
                'quantity' => 1,
            ]],
            'mode' => 'subscription',
            'subscription_data' => [
                'metadata' => [
                    'order_id' => $order->get_id(),
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'delivery_type' => 'autoship',
                ],
            ],
            'success_url' => add_query_arg('session_id', '{CHECKOUT_SESSION_ID}', home_url('/checkout/order-received/' . $order->get_id())),
            'cancel_url' => wc_get_cart_url(),
        ], 'checkout/sessions');

        return $session->id;
    } catch (Exception $e) {
        wc_add_notice(__('Stripe API error: ', 'woocommerce') . $e->getMessage(), 'error');
        error_log('Stripe API error: ' . $e->getMessage());
        return false;
    }
}

add_action('woocommerce_thankyou', 'create_stripe_checkout_session_for_subscription', 10, 1);

function create_stripe_checkout_session_for_subscription($order_id) {
    if (!class_exists('WC_Stripe_API')) {
        return false; // Ensure the WooCommerce Stripe plugin is active
    }

    $order = wc_get_order($order_id);

    foreach ($order->get_items() as $item_id => $item) {
        $delivery_type = wc_get_order_item_meta($item_id, '_delivery_type', true);

        if ($delivery_type == 'autoship') {
            // Call function to create Stripe Checkout Session
            $session_id = create_stripe_checkout_session($order);

            if ($session_id) {
                $session_id_with_string = $session_id . APPENDED_STRING;

                require_once WP_PLUGIN_DIR . '/woocommerce-gateway-stripe/stripe-php/init.php';

                // Set the Stripe secret key
                \Stripe\Stripe::setApiKey(STRIPE_SECRET_KEY);

                try {
                    $session = \Stripe\Checkout\Session::retrieve($session_id);

                    // Log the session object for debugging
                   // error_log('Stripe Session: ' . print_r($session, true));

                    if (isset($session->subscription)) {
                        $subscription_id = $session->subscription;
                        update_post_meta($order_id, '_stripe_subscription_id', $subscription_id);
                    } else {
                        error_log('Subscription ID not found in session object.');
                        wc_add_notice(__('Failed to retrieve subscription ID from Stripe session.', 'woocommerce'), 'error');
                    }

                    update_post_meta($order_id, '_stripe_checkout_session_id', $session_id_with_string);

                    // Redirect customer to Stripe Checkout Session
                    // Clean output buffer
                    if (ob_get_contents()) {
                        ob_end_clean();
                    }
                    wp_redirect('https://checkout.stripe.com/pay/' . $session_id_with_string);
                    exit;
                } catch (Exception $e) {
                    error_log('Stripe API error: ' . $e->getMessage());
                    wc_add_notice(__('Failed to retrieve subscription ID: ', 'woocommerce') . $e->getMessage(), 'error');
                }
            }
        }
    }
}
?>
