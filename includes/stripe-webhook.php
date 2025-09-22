<?php
require_once WP_PLUGIN_DIR . '/woocommerce-gateway-stripe/stripe-php/init.php';

$stripe = new \Stripe\StripeClient('');

// You can find your endpoint's secret in your webhook settings
$endpoint_secret = '';

$payload = @file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
$event = null;

try {
    $event = \Stripe\Webhook::constructEvent(
        $payload, $sig_header, $endpoint_secret
    );
} catch (\UnexpectedValueException $e) {
    // Invalid payload
    http_response_code(400);
    exit();
} catch (\Stripe\Exception\SignatureVerificationException $e) {
    // Invalid signature
    http_response_code(400);
    exit();
}

// Handle the event
switch ($event['type']) {
    case 'checkout.session.completed':
        $session = $event['data']['object'];
        
        // Retrieve the subscription
        $subscription_id = $session['subscription'];
        $order_id = $session['metadata']['order_id'];

        if ($order_id && $subscription_id) {
            update_post_meta($order_id, '_stripe_subscription_id', $subscription_id);
            // Optionally, you can store other information as needed
        }

        break;
    // Handle other event types as needed
    default:
        echo 'Received unknown event type ' . $event['type'];
}

http_response_code(200);
?>
