<?php
/*
Plugin Name: Mukunda Subscription
Plugin URI: https://yourwebsite.com/
Description: A custom subscription plugin for Mukunda.
Version: 1.0
Author: Your Name
Author URI: https://yourwebsite.com/
License: GPL2
*/

// Exit if accessed directly
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}
if ( ! defined( 'Autoship_Options_Count' ) ) {
	define( 'Autoship_Options_Count', 5 );
}

// Define plugin constants
define( 'MUKUNDA_SUBSCRIPTION_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'MUKUNDA_SUBSCRIPTION_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

// Include necessary files
// require_once MUKUNDA_SUBSCRIPTION_PLUGIN_DIR . 'includes/functions.php';
// require_once MUKUNDA_SUBSCRIPTION_PLUGIN_DIR . 'includes/subscriptions.php';
require_once MUKUNDA_SUBSCRIPTION_PLUGIN_DIR . 'includes/product.php';
require_once MUKUNDA_SUBSCRIPTION_PLUGIN_DIR . 'includes/admin.php';
require_once MUKUNDA_SUBSCRIPTION_PLUGIN_DIR . 'includes/user.php';
require_once MUKUNDA_SUBSCRIPTION_PLUGIN_DIR . 'includes/subscription.php';

// Initialize the plugin
function mukunda_subscription_init() {
    // Initialization code goes here
}
add_action( 'plugins_loaded', 'mukunda_subscription_init' );

// Activate plugin
function mukunda_subscription_activate() {
    // Activation code goes here
}
register_activation_hook( __FILE__, 'mukunda_subscription_activate' );

// Deactivate plugin
function mukunda_subscription_deactivate() {
    // Deactivation code goes here
}
register_deactivation_hook( __FILE__, 'mukunda_subscription_deactivate' );

// Uninstall plugin
function mukunda_subscription_uninstall() {
    // Uninstall code goes here
}
register_uninstall_hook( __FILE__, 'mukunda_subscription_uninstall' );

