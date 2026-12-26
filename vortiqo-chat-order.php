<?php
/**
 * Plugin Name:       Vortiqo Chat Order
 * Description:       A lightweight product catalog with an order basket that sends complete orders to your WhatsApp. No WooCommerce needed. Works with any theme, Gutenberg, Elementor and shortcodes.
 * Version:           1.0.0
 * Requires at least: 5.8
 * Requires PHP:      7.4
 * Author:            Sibtain Shah (Sync Vortex Technologies)
 * Author URI:        https://syncvortex.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       vortiqo-chat-order
 * Domain Path:       /languages
 *
 * WhatsApp is a trademark of WhatsApp LLC. This plugin is not affiliated with or endorsed by WhatsApp LLC or Meta Platforms, Inc.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'COBW_VERSION', '1.0.0' );
define( 'COBW_FILE', __FILE__ );
define( 'COBW_PATH', plugin_dir_path( __FILE__ ) );
define( 'COBW_URL', plugin_dir_url( __FILE__ ) );
define( 'COBW_BASENAME', plugin_basename( __FILE__ ) );

require_once COBW_PATH . 'includes/functions.php';
require_once COBW_PATH . 'includes/class-cobw-settings.php';
require_once COBW_PATH . 'includes/class-cobw-post-types.php';
require_once COBW_PATH . 'includes/class-cobw-product-meta.php';
require_once COBW_PATH . 'includes/class-cobw-frontend.php';
require_once COBW_PATH . 'includes/class-cobw-orders.php';
require_once COBW_PATH . 'includes/class-cobw-importer.php';
require_once COBW_PATH . 'includes/class-cobw-blocks.php';
require_once COBW_PATH . 'includes/class-cobw-elementor.php';

/**
 * Start the plugin.
 */
function cobw_init() {
	COBW_Settings::instance();
	COBW_Post_Types::instance();
	COBW_Product_Meta::instance();
	COBW_Frontend::instance();
	COBW_Orders::instance();
	if ( is_admin() ) {
		COBW_Importer::instance();
	}
	COBW_Blocks::instance();
	COBW_Elementor::instance();
}
add_action( 'plugins_loaded', 'cobw_init' );

/**
 * Activation: register post types and flush rewrite rules once.
 */
function cobw_activate() {
	COBW_Post_Types::register();
	if ( false === get_option( COBW_Settings::OPTION ) ) {
		add_option( COBW_Settings::OPTION, COBW_Settings::defaults() );
	}
	add_option( 'cobw_order_counter', 1000 );
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'cobw_activate' );

/**
 * Deactivation: clean rewrite rules.
 */
function cobw_deactivate() {
	flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'cobw_deactivate' );
