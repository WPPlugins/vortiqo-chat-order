<?php
/**
 * Settings: schema, defaults, sanitizing and the admin settings page.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Settings class.
 */
class COBW_Settings {

	const OPTION = 'cobw_settings';

	/**
	 * Instance.
	 *
	 * @var COBW_Settings
	 */
	private static $instance = null;

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private static $cache = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Settings
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'admin_init', array( $this, 'register' ) );
		add_action( 'admin_menu', array( $this, 'menu' ), 20 );
		add_action( 'admin_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'update_option_' . self::OPTION, array( $this, 'after_update' ), 10, 2 );
		add_action( 'init', array( $this, 'maybe_flush' ), 99 );
		add_filter( 'plugin_action_links_' . COBW_BASENAME, array( $this, 'action_links' ) );
	}

	/**
	 * Tabs of the settings page.
	 *
	 * @return array
	 */
	public static function tabs() {
		return array(
			'general'  => __( 'WhatsApp & Currency', 'vortiqo-chat-order' ),
			'catalog'  => __( 'Catalog', 'vortiqo-chat-order' ),
			'basket'   => __( 'Basket & Checkout', 'vortiqo-chat-order' ),
			'message'  => __( 'Message', 'vortiqo-chat-order' ),
			'labels'   => __( 'Texts', 'vortiqo-chat-order' ),
			'style'    => __( 'Design', 'vortiqo-chat-order' ),
			'advanced' => __( 'Advanced', 'vortiqo-chat-order' ),
			'help'     => __( 'Shortcodes & Help', 'vortiqo-chat-order' ),
		);
	}

	/**
	 * Field schema. Every setting is defined here once.
	 *
	 * @return array
	 */
	public static function fields() {
		$fields = array(
			// General.
			'agents'               => array(
				'tab'     => 'general',
				'type'    => 'agents',
				'label'   => __( 'WhatsApp numbers', 'vortiqo-chat-order' ),
				'desc'    => __( 'Full international number with country code, digits only. Example: 923001234567. Add more numbers for sales agents or branches.', 'vortiqo-chat-order' ),
				'default' => array(
					array(
						'label'  => __( 'Sales', 'vortiqo-chat-order' ),
						'number' => '',
					),
				),
			),
			'agent_mode'           => array(
				'tab'     => 'general',
				'type'    => 'select',
				'label'   => __( 'When there are several numbers', 'vortiqo-chat-order' ),
				'options' => array(
					'first'  => __( 'Always use the first number', 'vortiqo-chat-order' ),
					'random' => __( 'Rotate randomly (share orders between agents)', 'vortiqo-chat-order' ),
					'choose' => __( 'Let the customer choose at checkout', 'vortiqo-chat-order' ),
				),
				'default' => 'first',
			),
			'link_type'            => array(
				'tab'     => 'general',
				'type'    => 'select',
				'label'   => __( 'WhatsApp link type', 'vortiqo-chat-order' ),
				'options' => array(
					'auto' => __( 'Automatic (app on phones, WhatsApp Web on computers)', 'vortiqo-chat-order' ),
					'wame' => __( 'Always wa.me link', 'vortiqo-chat-order' ),
					'web'  => __( 'Always WhatsApp Web', 'vortiqo-chat-order' ),
				),
				'default' => 'auto',
			),
			'currency_symbol'      => array(
				'tab'     => 'general',
				'type'    => 'text',
				'label'   => __( 'Currency symbol', 'vortiqo-chat-order' ),
				'default' => '$',
				'class'   => 'small-text',
			),
			'currency_position'    => array(
				'tab'     => 'general',
				'type'    => 'select',
				'label'   => __( 'Currency position', 'vortiqo-chat-order' ),
				'options' => array(
					'before'       => __( 'Before ($99)', 'vortiqo-chat-order' ),
					'before_space' => __( 'Before with space ($ 99)', 'vortiqo-chat-order' ),
					'after'        => __( 'After (99$)', 'vortiqo-chat-order' ),
					'after_space'  => __( 'After with space (99 $)', 'vortiqo-chat-order' ),
				),
				'default' => 'before',
			),
			'decimals'             => array(
				'tab'     => 'general',
				'type'    => 'number',
				'label'   => __( 'Decimals', 'vortiqo-chat-order' ),
				'min'     => 0,
				'max'     => 4,
				'default' => 2,
			),
			'thousand_sep'         => array(
				'tab'     => 'general',
				'type'    => 'text',
				'label'   => __( 'Thousand separator', 'vortiqo-chat-order' ),
				'default' => ',',
				'class'   => 'small-text',
				'raw'     => true,
			),
			'decimal_sep'          => array(
				'tab'     => 'general',
				'type'    => 'text',
				'label'   => __( 'Decimal separator', 'vortiqo-chat-order' ),
				'default' => '.',
				'class'   => 'small-text',
				'raw'     => true,
			),

			// Catalog.
			'per_page'             => array(
				'tab'     => 'catalog',
				'type'    => 'number',
				'label'   => __( 'Products per page', 'vortiqo-chat-order' ),
				'min'     => 1,
				'max'     => 200,
				'default' => 12,
			),
			'columns'              => array(
				'tab'     => 'catalog',
				'type'    => 'number',
				'label'   => __( 'Columns on desktop', 'vortiqo-chat-order' ),
				'min'     => 1,
				'max'     => 6,
				'default' => 3,
			),
			'columns_tablet'       => array(
				'tab'     => 'catalog',
				'type'    => 'number',
				'label'   => __( 'Columns on tablet', 'vortiqo-chat-order' ),
				'min'     => 1,
				'max'     => 4,
				'default' => 2,
			),
			'columns_mobile'       => array(
				'tab'     => 'catalog',
				'type'    => 'number',
				'label'   => __( 'Columns on mobile', 'vortiqo-chat-order' ),
				'min'     => 1,
				'max'     => 3,
				'default' => 2,
			),
			'orderby'              => array(
				'tab'     => 'catalog',
				'type'    => 'select',
				'label'   => __( 'Default sorting', 'vortiqo-chat-order' ),
				'options' => cobw_sort_options(),
				'default' => 'menu_order',
			),
			'show_search'          => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show search box', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'show_filter'          => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show category filter', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'show_sort'            => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show sorting dropdown', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'show_price'           => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show prices', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'show_category'        => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show category name on cards', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'show_excerpt'         => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show short description on cards', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'show_sku'             => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show SKU / product code', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'card_order_now'       => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show "Order on WhatsApp" button on cards', 'vortiqo-chat-order' ),
				'desc'    => __( 'A direct one-product order, next to the basket button.', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'image_ratio'          => array(
				'tab'     => 'catalog',
				'type'    => 'select',
				'label'   => __( 'Image shape', 'vortiqo-chat-order' ),
				'options' => array(
					'1/1'  => __( 'Square (1:1)', 'vortiqo-chat-order' ),
					'4/5'  => __( 'Portrait (4:5)', 'vortiqo-chat-order' ),
					'3/4'  => __( 'Tall portrait (3:4)', 'vortiqo-chat-order' ),
					'4/3'  => __( 'Landscape (4:3)', 'vortiqo-chat-order' ),
					'16/9' => __( 'Wide (16:9)', 'vortiqo-chat-order' ),
					'auto' => __( 'Original image shape', 'vortiqo-chat-order' ),
				),
				'default' => '1/1',
			),
			'image_fit'            => array(
				'tab'     => 'catalog',
				'type'    => 'select',
				'label'   => __( 'Image fit', 'vortiqo-chat-order' ),
				'options' => array(
					'cover'   => __( 'Fill the box (crop)', 'vortiqo-chat-order' ),
					'contain' => __( 'Show whole image', 'vortiqo-chat-order' ),
				),
				'default' => 'cover',
			),
			'image_size'           => array(
				'tab'     => 'catalog',
				'type'    => 'select',
				'label'   => __( 'Card image size', 'vortiqo-chat-order' ),
				'options' => array(
					'medium'       => __( 'Medium', 'vortiqo-chat-order' ),
					'medium_large' => __( 'Medium large', 'vortiqo-chat-order' ),
					'large'        => __( 'Large', 'vortiqo-chat-order' ),
					'full'         => __( 'Full size', 'vortiqo-chat-order' ),
				),
				'default' => 'medium_large',
			),
			'catalog_page'         => array(
				'tab'     => 'catalog',
				'type'    => 'page',
				'label'   => __( 'Main catalog page', 'vortiqo-chat-order' ),
				'desc'    => __( 'The page where you placed the catalog. Used for "Back to catalog" links and category links, so they open inside your page design.', 'vortiqo-chat-order' ),
				'default' => 0,
			),
			'single_pages'         => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Enable product pages', 'vortiqo-chat-order' ),
				'desc'    => __( 'Each product gets its own page with gallery, options and description.', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'single_layout'        => array(
				'tab'     => 'catalog',
				'type'    => 'select',
				'label'   => __( 'Product page layout', 'vortiqo-chat-order' ),
				'options' => array(
					'columns' => __( 'Gallery left, details right', 'vortiqo-chat-order' ),
					'stacked' => __( 'Gallery on top, details below', 'vortiqo-chat-order' ),
				),
				'default' => 'columns',
			),
			'single_order_now'     => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Show "Order on WhatsApp" button on product pages', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'hide_theme_image'     => array(
				'tab'     => 'catalog',
				'type'    => 'checkbox',
				'label'   => __( 'Hide the theme\'s featured image on product pages', 'vortiqo-chat-order' ),
				'desc'    => __( 'Most themes show the main image above the content. The plugin already shows it in the gallery, so this avoids showing it twice.', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'related_count'        => array(
				'tab'     => 'catalog',
				'type'    => 'number',
				'label'   => __( 'Related products on product pages', 'vortiqo-chat-order' ),
				'desc'    => __( 'Set 0 to hide.', 'vortiqo-chat-order' ),
				'min'     => 0,
				'max'     => 12,
				'default' => 4,
			),
			'product_slug'         => array(
				'tab'     => 'catalog',
				'type'    => 'slug',
				'label'   => __( 'Product URL base', 'vortiqo-chat-order' ),
				'desc'    => __( 'Example: yoursite.com/item/red-shawl/', 'vortiqo-chat-order' ),
				'default' => 'item',
			),
			'category_slug'        => array(
				'tab'     => 'catalog',
				'type'    => 'slug',
				'label'   => __( 'Category URL base', 'vortiqo-chat-order' ),
				'default' => 'item-category',
			),

			// Basket.
			'enable_basket'        => array(
				'tab'     => 'basket',
				'type'    => 'checkbox',
				'label'   => __( 'Enable the basket', 'vortiqo-chat-order' ),
				'desc'    => __( 'Turn off to use only direct "Order on WhatsApp" buttons.', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'floating_show'        => array(
				'tab'     => 'basket',
				'type'    => 'select',
				'label'   => __( 'Floating basket button', 'vortiqo-chat-order' ),
				'options' => array(
					'all'     => __( 'Show on every page', 'vortiqo-chat-order' ),
					'catalog' => __( 'Only on pages with the catalog or products', 'vortiqo-chat-order' ),
					'items'   => __( 'Only when the basket has items', 'vortiqo-chat-order' ),
					'none'    => __( 'Hide (use the [cobw_basket_button] shortcode instead)', 'vortiqo-chat-order' ),
				),
				'default' => 'all',
			),
			'floating_position'    => array(
				'tab'     => 'basket',
				'type'    => 'select',
				'label'   => __( 'Floating button position', 'vortiqo-chat-order' ),
				'options' => array(
					'right' => __( 'Bottom right', 'vortiqo-chat-order' ),
					'left'  => __( 'Bottom left', 'vortiqo-chat-order' ),
				),
				'default' => 'right',
			),
			'floating_offset_x'    => array(
				'tab'     => 'basket',
				'type'    => 'number',
				'label'   => __( 'Distance from side (px)', 'vortiqo-chat-order' ),
				'min'     => 0,
				'max'     => 300,
				'default' => 20,
			),
			'floating_offset_y'    => array(
				'tab'     => 'basket',
				'type'    => 'number',
				'label'   => __( 'Distance from bottom (px)', 'vortiqo-chat-order' ),
				'desc'    => __( 'Raise it if your theme has a "back to top" button or chat widget in the same corner.', 'vortiqo-chat-order' ),
				'min'     => 0,
				'max'     => 300,
				'default' => 20,
			),
			'drawer_side'          => array(
				'tab'     => 'basket',
				'type'    => 'select',
				'label'   => __( 'Basket panel opens from', 'vortiqo-chat-order' ),
				'options' => array(
					'right' => __( 'Right', 'vortiqo-chat-order' ),
					'left'  => __( 'Left', 'vortiqo-chat-order' ),
				),
				'default' => 'right',
			),
			'open_on_add'          => array(
				'tab'     => 'basket',
				'type'    => 'checkbox',
				'label'   => __( 'Open the basket after adding a product', 'vortiqo-chat-order' ),
				'desc'    => __( 'If off, a small notice is shown instead.', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'checkout_fields'      => array(
				'tab'     => 'basket',
				'type'    => 'checkout_fields',
				'label'   => __( 'Customer details form', 'vortiqo-chat-order' ),
				'desc'    => __( 'Choose which details to ask before the order is sent. Turn all off to send the order straight away.', 'vortiqo-chat-order' ),
				'default' => array(
					'name'    => array( 'enabled' => '1', 'required' => '1', 'label' => '' ),
					'phone'   => array( 'enabled' => '1', 'required' => '1', 'label' => '' ),
					'email'   => array( 'enabled' => '0', 'required' => '0', 'label' => '' ),
					'address' => array( 'enabled' => '1', 'required' => '1', 'label' => '' ),
					'city'    => array( 'enabled' => '1', 'required' => '0', 'label' => '' ),
					'note'    => array( 'enabled' => '1', 'required' => '0', 'label' => '' ),
				),
			),
			'delivery_fee'         => array(
				'tab'     => 'basket',
				'type'    => 'price',
				'label'   => __( 'Delivery charge', 'vortiqo-chat-order' ),
				'desc'    => __( 'Leave 0 for free delivery or "to be confirmed".', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'free_delivery_over'   => array(
				'tab'     => 'basket',
				'type'    => 'price',
				'label'   => __( 'Free delivery for orders over', 'vortiqo-chat-order' ),
				'desc'    => __( '0 = no free delivery offer.', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'delivery_zones'       => array(
				'tab'     => 'basket',
				'type'    => 'textarea',
				'label'   => __( 'Delivery areas (optional)', 'vortiqo-chat-order' ),
				'desc'    => __( 'One area per line as "Area name | charge". When filled, the customer picks their area and that charge is used. Example: Lahore | 200', 'vortiqo-chat-order' ),
				'default' => '',
				'rows'    => 5,
			),
			'min_order'            => array(
				'tab'     => 'basket',
				'type'    => 'price',
				'label'   => __( 'Minimum order amount', 'vortiqo-chat-order' ),
				'desc'    => __( '0 = no minimum.', 'vortiqo-chat-order' ),
				'default' => '0',
			),
			'save_orders'          => array(
				'tab'     => 'basket',
				'type'    => 'checkbox',
				'label'   => __( 'Save orders in WordPress', 'vortiqo-chat-order' ),
				'desc'    => __( 'Keep a copy of every basket order under Vortiqo Chat Order > Orders, with status and CSV export.', 'vortiqo-chat-order' ),
				'default' => '1',
			),
			'order_email'          => array(
				'tab'         => 'basket',
				'type'        => 'email',
				'label'       => __( 'Email me each new order', 'vortiqo-chat-order' ),
				'desc'        => __( 'Optional. A copy of every saved order is emailed here. Leave empty to turn off.', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => 'you@example.com',
			),
			'clear_after_send'     => array(
				'tab'     => 'basket',
				'type'    => 'checkbox',
				'label'   => __( 'Empty the basket after the order is sent', 'vortiqo-chat-order' ),
				'default' => '1',
			),

			// Message.
			'message_template'     => array(
				'tab'     => 'message',
				'type'    => 'textarea',
				'label'   => __( 'Basket order message', 'vortiqo-chat-order' ),
				'desc'    => __( 'Placeholders: {site_name} {order_id} {items} {item_count} {subtotal} {delivery} {total} {customer_name} {customer_phone} {customer_email} {customer_address} {customer_city} {customer_note} {date}. A line whose placeholders are all empty is left out. Use *bold* and _italic_ like in WhatsApp.', 'vortiqo-chat-order' ),
				'default' => "Hello {site_name}! I'd like to place an order.\n\n*Order {order_id}*\n{items}\n\nSubtotal: {subtotal}\nDelivery: {delivery}\n*Total: {total}*\n\nName: {customer_name}\nPhone: {customer_phone}\nEmail: {customer_email}\nAddress: {customer_address}\nCity/Area: {customer_city}\nNote: {customer_note}",
				'rows'    => 14,
			),
			'item_template'        => array(
				'tab'     => 'message',
				'type'    => 'text',
				'label'   => __( 'Line for each product', 'vortiqo-chat-order' ),
				'desc'    => __( 'Placeholders: {qty} {name} {options} {sku} {price} {line_total} {url}', 'vortiqo-chat-order' ),
				'default' => '• {qty} × {name}{options} = {line_total}',
				'class'   => 'large-text',
			),
			'direct_template'      => array(
				'tab'     => 'message',
				'type'    => 'textarea',
				'label'   => __( 'Direct order message (one product)', 'vortiqo-chat-order' ),
				'desc'    => __( 'Used by the "Order on WhatsApp" buttons. Placeholders: {site_name} {name} {qty} {options} {sku} {price} {line_total} {url}', 'vortiqo-chat-order' ),
				'default' => "Hello {site_name}! I'd like to order:\n\n*{name}*{options}\nQuantity: {qty}\nPrice: {line_total}\nCode: {sku}\n\n{url}",
				'rows'    => 8,
			),

			// Texts.
			'label_add'            => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Add to basket button', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Add to basket', 'vortiqo-chat-order' ),
			),
			'label_choose'         => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Button for products with options', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Choose options', 'vortiqo-chat-order' ),
			),
			'label_order_now'      => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Direct order button', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Order on WhatsApp', 'vortiqo-chat-order' ),
			),
			'label_basket'         => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Basket title', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Your basket', 'vortiqo-chat-order' ),
			),
			'label_checkout'       => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Checkout button', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Continue', 'vortiqo-chat-order' ),
			),
			'label_send'           => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Send order button', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Send order on WhatsApp', 'vortiqo-chat-order' ),
			),
			'label_empty'          => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Empty basket text', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Your basket is empty.', 'vortiqo-chat-order' ),
			),
			'label_price_request'  => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Shown when a product has no price', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Price on request', 'vortiqo-chat-order' ),
			),
			'label_out_of_stock'   => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Out of stock', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Out of stock', 'vortiqo-chat-order' ),
			),
			'label_thanks'         => array(
				'tab'         => 'labels',
				'type'        => 'text',
				'label'       => __( 'Message after sending', 'vortiqo-chat-order' ),
				'default'     => '',
				'placeholder' => __( 'Thank you! Please press Send in WhatsApp to complete your order.', 'vortiqo-chat-order' ),
				'class'       => 'large-text',
			),

			// Design.
			'css_mode'             => array(
				'tab'     => 'style',
				'type'    => 'select',
				'label'   => __( 'Styling mode', 'vortiqo-chat-order' ),
				'desc'    => __( '"Blend with theme" keeps layout but uses your theme\'s fonts, buttons and colors where possible. "No styles" is for developers who style everything themselves.', 'vortiqo-chat-order' ),
				'options' => array(
					'full'    => __( 'Full design (recommended)', 'vortiqo-chat-order' ),
					'minimal' => __( 'Blend with theme', 'vortiqo-chat-order' ),
					'none'    => __( 'No styles', 'vortiqo-chat-order' ),
				),
				'default' => 'full',
			),
			'primary_color'        => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Main button color', 'vortiqo-chat-order' ),
				'default' => '#1f8f4e',
			),
			'primary_text'         => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Main button text color', 'vortiqo-chat-order' ),
				'default' => '#ffffff',
			),
			'whatsapp_color'       => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'WhatsApp button color', 'vortiqo-chat-order' ),
				'default' => '#25d366',
			),
			'whatsapp_text'        => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'WhatsApp button text color', 'vortiqo-chat-order' ),
				'default' => '#0b3d1f',
			),
			'accent_color'         => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Sale badge color', 'vortiqo-chat-order' ),
				'default' => '#d93025',
			),
			'price_color'          => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Price color', 'vortiqo-chat-order' ),
				'default' => '',
				'desc'    => __( 'Empty = theme text color.', 'vortiqo-chat-order' ),
			),
			'card_bg'              => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Card & panel background', 'vortiqo-chat-order' ),
				'default' => '#ffffff',
			),
			'text_color'           => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Card & panel text color', 'vortiqo-chat-order' ),
				'default' => '#1d2327',
			),
			'border_color'         => array(
				'tab'     => 'style',
				'type'    => 'color',
				'label'   => __( 'Border color', 'vortiqo-chat-order' ),
				'default' => '#e3e5e8',
			),
			'card_style'           => array(
				'tab'     => 'style',
				'type'    => 'select',
				'label'   => __( 'Card style', 'vortiqo-chat-order' ),
				'options' => array(
					'shadow' => __( 'Soft shadow', 'vortiqo-chat-order' ),
					'border' => __( 'Thin border', 'vortiqo-chat-order' ),
					'flat'   => __( 'Flat (no border)', 'vortiqo-chat-order' ),
				),
				'default' => 'shadow',
			),
			'button_style'         => array(
				'tab'     => 'style',
				'type'    => 'select',
				'label'   => __( 'Button style', 'vortiqo-chat-order' ),
				'options' => array(
					'filled'  => __( 'Filled', 'vortiqo-chat-order' ),
					'outline' => __( 'Outline', 'vortiqo-chat-order' ),
				),
				'default' => 'filled',
			),
			'radius'               => array(
				'tab'     => 'style',
				'type'    => 'number',
				'label'   => __( 'Corner roundness (px)', 'vortiqo-chat-order' ),
				'min'     => 0,
				'max'     => 40,
				'default' => 10,
			),
			'gap'                  => array(
				'tab'     => 'style',
				'type'    => 'number',
				'label'   => __( 'Space between cards (px)', 'vortiqo-chat-order' ),
				'min'     => 0,
				'max'     => 60,
				'default' => 20,
			),
			'font_scale'           => array(
				'tab'     => 'style',
				'type'    => 'number',
				'label'   => __( 'Text size (%)', 'vortiqo-chat-order' ),
				'min'     => 70,
				'max'     => 150,
				'default' => 100,
			),
			'floating_size'        => array(
				'tab'     => 'style',
				'type'    => 'number',
				'label'   => __( 'Floating button size (px)', 'vortiqo-chat-order' ),
				'min'     => 36,
				'max'     => 90,
				'default' => 58,
			),
			'z_index'              => array(
				'tab'     => 'style',
				'type'    => 'number',
				'label'   => __( 'Layer order (z-index)', 'vortiqo-chat-order' ),
				'desc'    => __( 'Raise this if a sticky header or popup covers the basket.', 'vortiqo-chat-order' ),
				'min'     => 1,
				'max'     => 2147483000,
				'default' => 99990,
			),

			// Advanced.
			'load_assets'          => array(
				'tab'     => 'advanced',
				'type'    => 'select',
				'label'   => __( 'Load scripts and styles', 'vortiqo-chat-order' ),
				'desc'    => __( 'Choose "Every page" if your page builder or theme loads content in a way the plugin cannot detect.', 'vortiqo-chat-order' ),
				'options' => array(
					'auto'   => __( 'Automatically, only where needed', 'vortiqo-chat-order' ),
					'always' => __( 'Every page', 'vortiqo-chat-order' ),
				),
				'default' => 'auto',
			),
			'rate_limit'           => array(
				'tab'     => 'advanced',
				'type'    => 'number',
				'label'   => __( 'Max saved orders per visitor per hour', 'vortiqo-chat-order' ),
				'desc'    => __( 'Spam protection for the order log. WhatsApp sending is never blocked.', 'vortiqo-chat-order' ),
				'min'     => 1,
				'max'     => 500,
				'default' => 15,
			),
			'delete_data'          => array(
				'tab'     => 'advanced',
				'type'    => 'checkbox',
				'label'   => __( 'Delete all plugin data when uninstalling', 'vortiqo-chat-order' ),
				'desc'    => __( 'Removes settings, products, categories and saved orders when you delete the plugin.', 'vortiqo-chat-order' ),
				'default' => '0',
			),
		);

		/**
		 * Filter the settings schema so add-ons can add their own settings.
		 *
		 * @param array $fields Fields.
		 */
		return apply_filters( 'cobw_settings_fields', $fields );
	}

	/**
	 * Default values.
	 *
	 * @return array
	 */
	public static function defaults() {
		$out = array();
		foreach ( self::fields() as $key => $field ) {
			$out[ $key ] = $field['default'];
		}
		return $out;
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @return array
	 */
	public static function all() {
		if ( null === self::$cache ) {
			$saved       = get_option( self::OPTION, array() );
			$saved       = is_array( $saved ) ? $saved : array();
			self::$cache = array_merge( self::defaults(), $saved );
		}
		return self::$cache;
	}

	/**
	 * Get one setting.
	 *
	 * @param string $key Key.
	 * @return mixed
	 */
	public static function get( $key ) {
		$all = self::all();
		return isset( $all[ $key ] ) ? $all[ $key ] : null;
	}

	/**
	 * Reset cache (after saving).
	 */
	public static function flush_cache() {
		self::$cache = null;
	}

	/**
	 * Register setting.
	 */
	public function register() {
		register_setting(
			'cobw_settings_group',
			self::OPTION,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize' ),
				'default'           => self::defaults(),
			)
		);
	}

	/**
	 * Sanitize all settings.
	 *
	 * @param mixed $input Raw input.
	 * @return array
	 */
	public function sanitize( $input ) {
		$input = is_array( $input ) ? $input : array();
		$out   = array();

		foreach ( self::fields() as $key => $field ) {
			$raw = isset( $input[ $key ] ) ? $input[ $key ] : null;

			switch ( $field['type'] ) {
				case 'checkbox':
					$out[ $key ] = ! empty( $raw ) ? '1' : '0';
					break;

				case 'number':
					$num = is_numeric( $raw ) ? (int) $raw : (int) $field['default'];
					if ( isset( $field['min'] ) ) {
						$num = max( (int) $field['min'], $num );
					}
					if ( isset( $field['max'] ) ) {
						$num = min( (int) $field['max'], $num );
					}
					$out[ $key ] = $num;
					break;

				case 'price':
					$out[ $key ] = cobw_sanitize_price( $raw );
					if ( '' === $out[ $key ] ) {
						$out[ $key ] = '0';
					}
					break;

				case 'email':
					$out[ $key ] = sanitize_email( is_string( $raw ) ? wp_unslash( $raw ) : '' );
					break;

				case 'page':
					$page_id     = absint( $raw );
					$out[ $key ] = ( $page_id && 'page' === get_post_type( $page_id ) ) ? $page_id : 0;
					break;

				case 'select':
					$raw         = is_string( $raw ) ? $raw : '';
					$out[ $key ] = array_key_exists( $raw, $field['options'] ) ? $raw : $field['default'];
					break;

				case 'color':
					$color       = sanitize_hex_color( is_string( $raw ) ? $raw : '' );
					$out[ $key ] = $color ? $color : '';
					break;

				case 'slug':
					$slug        = sanitize_title( is_string( $raw ) ? $raw : '' );
					$out[ $key ] = '' !== $slug ? $slug : $field['default'];
					break;

				case 'textarea':
					$out[ $key ] = sanitize_textarea_field( is_string( $raw ) ? wp_unslash( $raw ) : '' );
					break;

				case 'css':
					$out[ $key ] = wp_strip_all_tags( is_string( $raw ) ? wp_unslash( $raw ) : '' );
					break;

				case 'agents':
					$out[ $key ] = array();
					if ( is_array( $raw ) ) {
						foreach ( $raw as $row ) {
							$number = isset( $row['number'] ) ? cobw_sanitize_phone( $row['number'] ) : '';
							if ( '' === $number ) {
								continue;
							}
							$out[ $key ][] = array(
								'label'  => isset( $row['label'] ) ? sanitize_text_field( wp_unslash( $row['label'] ) ) : '',
								'number' => $number,
							);
						}
					}
					break;

				case 'checkout_fields':
					$out[ $key ] = array();
					foreach ( $field['default'] as $name => $def ) {
						$row                  = isset( $raw[ $name ] ) && is_array( $raw[ $name ] ) ? $raw[ $name ] : array();
						$out[ $key ][ $name ] = array(
							'enabled'  => ! empty( $row['enabled'] ) ? '1' : '0',
							'required' => ! empty( $row['required'] ) ? '1' : '0',
							'label'    => isset( $row['label'] ) ? sanitize_text_field( wp_unslash( $row['label'] ) ) : '',
						);
					}
					break;

				case 'text':
				default:
					if ( ! empty( $field['raw'] ) ) {
						// Separators may be a single space; keep it but strip tags.
						$out[ $key ] = is_string( $raw ) ? substr( str_replace( array( '<', '>', '"' ), '', wp_unslash( $raw ) ), 0, 3 ) : '';
					} else {
						$out[ $key ] = sanitize_text_field( is_string( $raw ) ? wp_unslash( $raw ) : '' );
					}
					break;
			}
		}

		self::flush_cache();
		return $out;
	}

	/**
	 * After update: flush rewrite rules when slugs changed.
	 *
	 * @param mixed $old Old value.
	 * @param mixed $new New value.
	 */
	public function after_update( $old, $new ) {
		self::flush_cache();
		$old = is_array( $old ) ? $old : array();
		foreach ( array( 'product_slug', 'category_slug', 'single_pages' ) as $key ) {
			$a = isset( $old[ $key ] ) ? $old[ $key ] : '';
			$b = isset( $new[ $key ] ) ? $new[ $key ] : '';
			if ( $a !== $b ) {
				update_option( 'cobw_flush_rewrite', 1 );
				break;
			}
		}
	}

	/**
	 * Flush rewrite rules when flagged.
	 */
	public function maybe_flush() {
		if ( get_option( 'cobw_flush_rewrite' ) ) {
			delete_option( 'cobw_flush_rewrite' );
			flush_rewrite_rules();
		}
	}

	/**
	 * Settings link on plugins screen.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public function action_links( $links ) {
		$url = admin_url( 'edit.php?post_type=cobw_product&page=cobw-settings' );
		array_unshift( $links, '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Settings', 'vortiqo-chat-order' ) . '</a>' );
		return $links;
	}

	/**
	 * Admin menu.
	 */
	public function menu() {
		add_submenu_page(
			'edit.php?post_type=cobw_product',
			__( 'Catalog Settings', 'vortiqo-chat-order' ),
			__( 'Settings', 'vortiqo-chat-order' ),
			'manage_options',
			'cobw-settings',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Admin assets.
	 *
	 * @param string $hook Hook.
	 */
	public function assets( $hook ) {
		$screen = get_current_screen();
		$ours   = $screen && ( false !== strpos( $hook, 'cobw-settings' ) || in_array( $screen->post_type, array( 'cobw_product', 'cobw_order' ), true ) );
		if ( ! $ours ) {
			return;
		}
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_style( 'cobw-admin', COBW_URL . 'assets/css/admin.css', array(), COBW_VERSION );
		wp_enqueue_media();
		wp_enqueue_script( 'cobw-admin', COBW_URL . 'assets/js/admin.js', array( 'jquery', 'wp-color-picker', 'jquery-ui-sortable' ), COBW_VERSION, true );
		wp_localize_script(
			'cobw-admin',
			'cobwAdmin',
			array(
				'chooseImages' => __( 'Choose gallery images', 'vortiqo-chat-order' ),
				'useImages'    => __( 'Use these images', 'vortiqo-chat-order' ),
				'remove'       => __( 'Remove', 'vortiqo-chat-order' ),
			)
		);
	}

	/**
	 * Field labels for checkout fields.
	 *
	 * @return array
	 */
	public static function checkout_field_names() {
		return array(
			'name'    => __( 'Name', 'vortiqo-chat-order' ),
			'phone'   => __( 'Phone', 'vortiqo-chat-order' ),
			'email'   => __( 'Email', 'vortiqo-chat-order' ),
			'address' => __( 'Address', 'vortiqo-chat-order' ),
			'city'    => __( 'City / Area', 'vortiqo-chat-order' ),
			'note'    => __( 'Order note', 'vortiqo-chat-order' ),
		);
	}

	/**
	 * Render settings page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$values = self::all();
		$tabs   = self::tabs();
		$fields = self::fields();
		$agents = cobw_get_agents();
		?>
		<div class="wrap cobw-settings-wrap">
			<h1><?php esc_html_e( 'Vortiqo Chat Order Settings', 'vortiqo-chat-order' ); ?></h1>

			<?php if ( empty( $agents ) ) : ?>
				<div class="notice notice-warning inline"><p><?php esc_html_e( 'Add your WhatsApp number in the first tab so customers can send orders.', 'vortiqo-chat-order' ); ?></p></div>
			<?php endif; ?>

			<nav class="nav-tab-wrapper cobw-tabs">
				<?php foreach ( $tabs as $id => $label ) : ?>
					<a href="#<?php echo esc_attr( $id ); ?>" class="nav-tab" data-tab="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<form method="post" action="options.php" class="cobw-settings-form">
				<?php settings_fields( 'cobw_settings_group' ); ?>

				<?php foreach ( $tabs as $tab_id => $tab_label ) : ?>
					<div class="cobw-tab-panel" data-panel="<?php echo esc_attr( $tab_id ); ?>">
						<?php if ( 'help' === $tab_id ) : ?>
							<?php $this->render_help(); ?>
						<?php else : ?>
							<table class="form-table" role="presentation">
								<?php
								foreach ( $fields as $key => $field ) {
									if ( $field['tab'] !== $tab_id ) {
										continue;
									}
									$this->render_field( $key, $field, isset( $values[ $key ] ) ? $values[ $key ] : $field['default'] );
								}
								?>
							</table>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>

				<?php submit_button(); ?>
			</form>
			<p class="cobw-credit">
				<?php
				printf(
					/* translators: 1: author name, 2: company link */
					esc_html__( 'Vortiqo Chat Order by %1$s · %2$s', 'vortiqo-chat-order' ),
					'Sibtain Shah',
					wp_kses_post( '<a href="https://syncvortex.com/" target="_blank" rel="noopener noreferrer">Sync Vortex Technologies</a>' )
				);
				?>
			</p>
		</div>
		<?php
	}

	/**
	 * Render one field row.
	 *
	 * @param string $key   Key.
	 * @param array  $field Field.
	 * @param mixed  $value Value.
	 */
	private function render_field( $key, $field, $value ) {
		$name = self::OPTION . '[' . $key . ']';
		$id   = 'cobw-' . $key;
		?>
		<tr>
			<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $field['label'] ); ?></label></th>
			<td>
				<?php
				switch ( $field['type'] ) {
					case 'checkbox':
						printf(
							'<label><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /> %4$s</label>',
							esc_attr( $id ),
							esc_attr( $name ),
							checked( '1', $value, false ),
							esc_html__( 'Yes', 'vortiqo-chat-order' )
						);
						break;

					case 'number':
						printf(
							'<input type="number" class="small-text" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="1" />',
							esc_attr( $id ),
							esc_attr( $name ),
							esc_attr( $value ),
							esc_attr( isset( $field['min'] ) ? $field['min'] : '' ),
							esc_attr( isset( $field['max'] ) ? $field['max'] : '' )
						);
						break;

					case 'price':
						printf(
							'<input type="text" inputmode="decimal" class="regular-text cobw-price-input" id="%1$s" name="%2$s" value="%3$s" />',
							esc_attr( $id ),
							esc_attr( $name ),
							esc_attr( $value )
						);
						break;

					case 'select':
						printf( '<select id="%1$s" name="%2$s">', esc_attr( $id ), esc_attr( $name ) );
						foreach ( $field['options'] as $opt => $label ) {
							printf( '<option value="%1$s" %2$s>%3$s</option>', esc_attr( $opt ), selected( $value, $opt, false ), esc_html( $label ) );
						}
						echo '</select>';
						break;

					case 'page':
						wp_dropdown_pages(
							array(
								'name'              => esc_attr( $name ),
								'id'                => esc_attr( $id ),
								'selected'          => (int) $value,
								'show_option_none'  => esc_html__( '— Select a page —', 'vortiqo-chat-order' ),
								'option_none_value' => '0',
							)
						);
						break;

					case 'color':
						printf(
							'<input type="text" class="cobw-color" id="%1$s" name="%2$s" value="%3$s" data-default-color="%4$s" />',
							esc_attr( $id ),
							esc_attr( $name ),
							esc_attr( $value ),
							esc_attr( $field['default'] )
						);
						break;

					case 'textarea':
					case 'css':
						printf(
							'<textarea class="large-text %5$s" id="%1$s" name="%2$s" rows="%3$d">%4$s</textarea>',
							esc_attr( $id ),
							esc_attr( $name ),
							isset( $field['rows'] ) ? (int) $field['rows'] : 5,
							esc_textarea( $value ),
							'css' === $field['type'] ? 'code' : ''
						);
						break;

					case 'agents':
						$this->render_agents( $name, $value );
						break;

					case 'checkout_fields':
						$this->render_checkout_fields( $name, $value, $field['default'] );
						break;

					case 'slug':
					case 'text':
					default:
						printf(
							'<input type="text" class="%1$s" id="%2$s" name="%3$s" value="%4$s" placeholder="%5$s" />',
							esc_attr( isset( $field['class'] ) ? $field['class'] : 'regular-text' ),
							esc_attr( $id ),
							esc_attr( $name ),
							esc_attr( $value ),
							esc_attr( isset( $field['placeholder'] ) ? $field['placeholder'] : '' )
						);
						break;
				}

				if ( ! empty( $field['desc'] ) ) {
					echo '<p class="description">' . esc_html( $field['desc'] ) . '</p>';
				}
				?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Agents repeater.
	 *
	 * @param string $name  Input name.
	 * @param array  $value Rows.
	 */
	private function render_agents( $name, $value ) {
		$value = is_array( $value ) && ! empty( $value ) ? $value : array(
			array(
				'label'  => '',
				'number' => '',
			),
		);
		?>
		<div class="cobw-repeater" data-name="<?php echo esc_attr( $name ); ?>">
			<div class="cobw-repeater-rows">
				<?php foreach ( array_values( $value ) as $i => $row ) : ?>
					<div class="cobw-repeater-row">
						<input type="text" name="<?php echo esc_attr( $name . '[' . $i . '][label]' ); ?>" value="<?php echo esc_attr( $row['label'] ); ?>" placeholder="<?php esc_attr_e( 'Label, e.g. Sales or Karachi branch', 'vortiqo-chat-order' ); ?>" data-field="label" />
						<input type="text" inputmode="tel" name="<?php echo esc_attr( $name . '[' . $i . '][number]' ); ?>" value="<?php echo esc_attr( $row['number'] ); ?>" placeholder="923001234567" data-field="number" />
						<button type="button" class="button cobw-repeater-remove" aria-label="<?php esc_attr_e( 'Remove number', 'vortiqo-chat-order' ); ?>">&times;</button>
					</div>
				<?php endforeach; ?>
			</div>
			<button type="button" class="button cobw-repeater-add"><?php esc_html_e( '+ Add number', 'vortiqo-chat-order' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Checkout fields table.
	 *
	 * @param string $name     Input name.
	 * @param array  $value    Values.
	 * @param array  $defaults Defaults.
	 */
	private function render_checkout_fields( $name, $value, $defaults ) {
		$value  = is_array( $value ) ? $value : array();
		$labels = self::checkout_field_names();
		?>
		<table class="widefat striped cobw-fields-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Field', 'vortiqo-chat-order' ); ?></th>
					<th><?php esc_html_e( 'Show', 'vortiqo-chat-order' ); ?></th>
					<th><?php esc_html_e( 'Required', 'vortiqo-chat-order' ); ?></th>
					<th><?php esc_html_e( 'Custom label', 'vortiqo-chat-order' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php
				foreach ( $defaults as $field => $def ) :
					$row = isset( $value[ $field ] ) ? wp_parse_args( $value[ $field ], $def ) : $def;
					?>
					<tr>
						<td><strong><?php echo esc_html( $labels[ $field ] ); ?></strong></td>
						<td><input type="checkbox" name="<?php echo esc_attr( $name . '[' . $field . '][enabled]' ); ?>" value="1" <?php checked( '1', $row['enabled'] ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s field name */ __( 'Show %s', 'vortiqo-chat-order' ), $labels[ $field ] ) ); ?>" /></td>
						<td><input type="checkbox" name="<?php echo esc_attr( $name . '[' . $field . '][required]' ); ?>" value="1" <?php checked( '1', $row['required'] ); ?> aria-label="<?php echo esc_attr( sprintf( /* translators: %s field name */ __( '%s is required', 'vortiqo-chat-order' ), $labels[ $field ] ) ); ?>" /></td>
						<td><input type="text" class="regular-text" name="<?php echo esc_attr( $name . '[' . $field . '][label]' ); ?>" value="<?php echo esc_attr( $row['label'] ); ?>" placeholder="<?php echo esc_attr( $labels[ $field ] ); ?>" /></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
	}

	/**
	 * Help tab.
	 */
	private function render_help() {
		$codes = array(
			'[cobw_catalog]'                                    => __( 'The full catalog with search, category filter, sorting and pagination.', 'vortiqo-chat-order' ),
			'[cobw_catalog category="shawls" columns="4" per_page="8"]' => __( 'Only one category (use the category slug; separate several with commas), with custom columns and count.', 'vortiqo-chat-order' ),
			'[cobw_catalog ids="12,15,18" search="no" filter="no" sort="no" pagination="no"]' => __( 'Hand-picked products without the toolbar, e.g. for a home page section.', 'vortiqo-chat-order' ),
			'[cobw_catalog featured="yes" limit="4"]'           => __( 'Featured products only.', 'vortiqo-chat-order' ),
			'[cobw_catalog on_sale="yes"]'                      => __( 'Products that have a sale price.', 'vortiqo-chat-order' ),
			'[cobw_product id="12"]'                            => __( 'One product shown with gallery, options and buttons.', 'vortiqo-chat-order' ),
			'[cobw_add_button id="12"]'                         => __( 'Only the "Add to basket" button for a product.', 'vortiqo-chat-order' ),
			'[cobw_order_button id="12" text="Buy now"]'        => __( 'Only the direct "Order on WhatsApp" button for a product.', 'vortiqo-chat-order' ),
			'[cobw_basket]'                                     => __( 'The basket and checkout shown inside a page (a full basket page).', 'vortiqo-chat-order' ),
			'[cobw_basket_button]'                              => __( 'A basket button with item count, e.g. for your header or menu.', 'vortiqo-chat-order' ),
			'[cobw_categories columns="4"]'                     => __( 'A grid of your product categories with images.', 'vortiqo-chat-order' ),
		);
		?>
		<h2><?php esc_html_e( 'Quick start', 'vortiqo-chat-order' ); ?></h2>
		<ol class="cobw-help-steps">
			<li><?php esc_html_e( 'Add your WhatsApp number in the "WhatsApp & Currency" tab and save.', 'vortiqo-chat-order' ); ?></li>
			<li><?php esc_html_e( 'Add products under Vortiqo Chat Order > Add Product (title, image, price, options).', 'vortiqo-chat-order' ); ?></li>
			<li><?php esc_html_e( 'Create a page and add the "Product Catalog" block, the Elementor "Vortiqo Chat Order Catalog" widget, or the [cobw_catalog] shortcode.', 'vortiqo-chat-order' ); ?></li>
		</ol>

		<h2><?php esc_html_e( 'Shortcodes', 'vortiqo-chat-order' ); ?></h2>
		<table class="widefat striped cobw-help-table">
			<tbody>
				<?php foreach ( $codes as $code => $text ) : ?>
					<tr>
						<td><code><?php echo esc_html( $code ); ?></code></td>
						<td><?php echo esc_html( $text ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<p class="description"><?php esc_html_e( 'Catalog options: category, ids, exclude, featured, on_sale, columns, columns_tablet, columns_mobile, per_page, limit, orderby (menu_order, date, price_asc, price_desc, title), search, filter, sort, pagination (yes/no), class.', 'vortiqo-chat-order' ); ?></p>

		<h2><?php esc_html_e( 'Make it match your theme', 'vortiqo-chat-order' ); ?></h2>
		<ul class="cobw-help-list">
			<li><?php esc_html_e( 'Use the Design tab for colors, corners, card style and text size. "Blend with theme" mode uses your theme fonts and button look.', 'vortiqo-chat-order' ); ?></li>
			<li><?php esc_html_e( 'Every color and size is also a CSS variable (for example --cobw-primary, --cobw-radius) you can change in Appearance > Customize > Additional CSS or the Site Editor.', 'vortiqo-chat-order' ); ?></li>
			<li><?php esc_html_e( 'Developers: copy any file from the plugin\'s /templates folder into yourtheme/vortiqo-chat-order/ to change the HTML safely. Updates will not overwrite it.', 'vortiqo-chat-order' ); ?></li>
		</ul>
		<?php
	}
}
