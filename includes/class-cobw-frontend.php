<?php
/**
 * Front end: assets, shortcodes, product pages, basket.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Frontend class.
 */
class COBW_Frontend {

	/**
	 * Instance.
	 *
	 * @var COBW_Frontend
	 */
	private static $instance = null;

	/**
	 * Whether assets were enqueued on this request.
	 *
	 * @var bool
	 */
	private $enqueued = false;

	/**
	 * Whether a catalog/product was shown on this request.
	 *
	 * @var bool
	 */
	private $has_catalog = false;

	/**
	 * Whether we are rendering our own product page content.
	 *
	 * @var bool
	 */
	private $rendering = false;

	/**
	 * Get instance.
	 *
	 * @return COBW_Frontend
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
		add_action( 'init', array( $this, 'shortcodes' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'maybe_enqueue' ), 20 );
		add_action( 'wp_footer', array( $this, 'footer' ), 5 );
		add_filter( 'the_content', array( $this, 'single_content' ), 20 );
		add_filter( 'body_class', array( $this, 'body_class' ) );
		add_filter( 'has_post_thumbnail', array( $this, 'hide_theme_thumbnail' ), 10, 2 );
		add_filter( 'post_thumbnail_html', array( $this, 'hide_theme_thumbnail_html' ), 10, 2 );
		add_action( 'template_redirect', array( $this, 'category_redirect' ) );
		add_filter( 'template_include', array( $this, 'category_template' ), 99 );
	}

	/**
	 * Register shortcodes.
	 */
	public function shortcodes() {
		add_shortcode( 'cobw_catalog', array( $this, 'sc_catalog' ) );
		add_shortcode( 'cobw_product', array( $this, 'sc_product' ) );
		add_shortcode( 'cobw_add_button', array( $this, 'sc_add_button' ) );
		add_shortcode( 'cobw_order_button', array( $this, 'sc_order_button' ) );
		add_shortcode( 'cobw_basket', array( $this, 'sc_basket' ) );
		add_shortcode( 'cobw_basket_button', array( $this, 'sc_basket_button' ) );
		add_shortcode( 'cobw_categories', array( $this, 'sc_categories' ) );
	}

	/* -----------------------------------------------------------------
	 * Assets
	 * -------------------------------------------------------------- */

	/**
	 * Decide if assets are needed on this page.
	 */
	public function maybe_enqueue() {
		wp_register_style( 'cobw-frontend', COBW_URL . 'assets/css/frontend.css', array(), COBW_VERSION );
		wp_register_script( 'cobw-frontend', COBW_URL . 'assets/js/frontend.js', array(), COBW_VERSION, true );

		$need = 'always' === cobw_opt( 'load_assets' );

		if ( ! $need && '1' === cobw_opt( 'enable_basket' ) && in_array( cobw_opt( 'floating_show' ), array( 'all', 'items' ), true ) ) {
			$need = true;
		}
		if ( ! $need && ( is_singular( 'cobw_product' ) || is_tax( 'cobw_category' ) ) ) {
			$need = true;
		}
		if ( ! $need && is_singular() ) {
			$post = get_post();
			if ( $post && ( false !== strpos( $post->post_content, '[cobw_' ) || false !== strpos( $post->post_content, '<!-- wp:cobw/' ) ) ) {
				$need = true;
			}
		}

		/**
		 * Force loading plugin assets.
		 *
		 * @param bool $need Whether to load.
		 */
		if ( apply_filters( 'cobw_load_assets', $need ) ) {
			$this->enqueue();
		}
	}

	/**
	 * Enqueue assets (safe to call many times, also late from shortcodes).
	 */
	public function enqueue() {
		if ( $this->enqueued ) {
			return;
		}
		$this->enqueued = true;

		if ( ! wp_style_is( 'cobw-frontend', 'registered' ) ) {
			wp_register_style( 'cobw-frontend', COBW_URL . 'assets/css/frontend.css', array(), COBW_VERSION );
			wp_register_script( 'cobw-frontend', COBW_URL . 'assets/js/frontend.js', array(), COBW_VERSION, true );
		}

		if ( 'none' !== cobw_opt( 'css_mode' ) ) {
			wp_enqueue_style( 'cobw-frontend' );
			wp_add_inline_style( 'cobw-frontend', $this->inline_css() );
		} else {
			// Keep only the hidden-state rules so panels stay closed.
			wp_register_style( 'cobw-core', false, array(), COBW_VERSION );
			wp_enqueue_style( 'cobw-core' );
			wp_add_inline_style( 'cobw-core', '[hidden].cobw-drawer,[hidden].cobw-modal,[hidden].cobw-overlay{display:none!important}' );
		}

		wp_enqueue_script( 'cobw-frontend' );
		wp_localize_script( 'cobw-frontend', 'cobwConfig', $this->js_config() );
	}

	/**
	 * CSS variables from settings.
	 *
	 * @return string
	 */
	public function inline_css() {
		$vars = array(
			'--cobw-primary'       => cobw_opt( 'primary_color' ),
			'--cobw-primary-text'  => cobw_opt( 'primary_text' ),
			'--cobw-wa'            => cobw_opt( 'whatsapp_color' ),
			'--cobw-wa-text'       => cobw_opt( 'whatsapp_text' ),
			'--cobw-accent'        => cobw_opt( 'accent_color' ),
			'--cobw-price'         => cobw_opt( 'price_color' ),
			'--cobw-bg'            => cobw_opt( 'card_bg' ),
			'--cobw-text'          => cobw_opt( 'text_color' ),
			'--cobw-border'        => cobw_opt( 'border_color' ),
			'--cobw-radius'        => (int) cobw_opt( 'radius' ) . 'px',
			'--cobw-gap'           => (int) cobw_opt( 'gap' ) . 'px',
			'--cobw-font-scale'    => ( (int) cobw_opt( 'font_scale' ) / 100 ),
			'--cobw-fab-size'      => (int) cobw_opt( 'floating_size' ) . 'px',
			'--cobw-fab-x'         => (int) cobw_opt( 'floating_offset_x' ) . 'px',
			'--cobw-fab-y'         => (int) cobw_opt( 'floating_offset_y' ) . 'px',
			'--cobw-z'             => (int) cobw_opt( 'z_index' ),
			'--cobw-cols'          => (int) cobw_opt( 'columns' ),
			'--cobw-cols-tablet'   => (int) cobw_opt( 'columns_tablet' ),
			'--cobw-cols-mobile'   => (int) cobw_opt( 'columns_mobile' ),
			'--cobw-img-ratio'     => 'auto' === cobw_opt( 'image_ratio' ) ? 'auto' : cobw_opt( 'image_ratio' ),
			'--cobw-img-fit'       => cobw_opt( 'image_fit' ),
		);
		$css  = '.cobw-root{';
		foreach ( $vars as $name => $value ) {
			if ( '' === $value || null === $value ) {
				continue;
			}
			$css .= $name . ':' . preg_replace( '/[^#a-zA-Z0-9.\/%-]/', '', (string) $value ) . ';';
		}
		$css .= '}';
		return $css;
	}

	/**
	 * Config for JavaScript.
	 *
	 * @return array
	 */
	private function js_config() {
		$agents = array();
		foreach ( cobw_get_agents() as $agent ) {
			$agents[] = array(
				'label'  => $agent['label'],
				'number' => $agent['number'],
			);
		}

		$fields = array();
		$names  = COBW_Settings::checkout_field_names();
		$conf   = cobw_opt( 'checkout_fields' );
		foreach ( $names as $key => $default_label ) {
			$row = isset( $conf[ $key ] ) ? $conf[ $key ] : array();
			if ( empty( $row['enabled'] ) || '1' !== $row['enabled'] ) {
				continue;
			}
			$fields[] = array(
				'key'      => $key,
				'label'    => ! empty( $row['label'] ) ? $row['label'] : $default_label,
				'required' => ! empty( $row['required'] ) && '1' === $row['required'],
			);
		}

		$config = array(
			'restUrl'       => esc_url_raw( rest_url( 'cobw/v1/order' ) ),
			'siteName'      => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'basket'        => '1' === cobw_opt( 'enable_basket' ),
			'agents'        => $agents,
			'agentMode'     => cobw_opt( 'agent_mode' ),
			'linkType'      => cobw_opt( 'link_type' ),
			'currency'      => array(
				'symbol'   => cobw_opt( 'currency_symbol' ),
				'position' => cobw_opt( 'currency_position' ),
				'decimals' => (int) cobw_opt( 'decimals' ),
				'thousand' => cobw_opt( 'thousand_sep' ),
				'decimal'  => cobw_opt( 'decimal_sep' ),
			),
			'fields'        => $fields,
			'zones'         => cobw_delivery_zones(),
			'deliveryFee'   => (float) cobw_opt( 'delivery_fee' ),
			'freeOver'      => (float) cobw_opt( 'free_delivery_over' ),
			'minOrder'      => (float) cobw_opt( 'min_order' ),
			'openOnAdd'     => '1' === cobw_opt( 'open_on_add' ),
			'clearAfter'    => '1' === cobw_opt( 'clear_after_send' ),
			'floating'      => cobw_opt( 'floating_show' ),
			'itemTemplate'  => cobw_opt( 'item_template' ),
			'msgTemplate'   => cobw_opt( 'message_template' ),
			'directTpl'     => cobw_opt( 'direct_template' ),
			'blend'         => 'minimal' === cobw_opt( 'css_mode' ),
			'i18n'          => array(
				'basket'       => cobw_label( 'label_basket', __( 'Your basket', 'vortiqo-chat-order' ) ),
				'checkout'     => cobw_label( 'label_checkout', __( 'Continue', 'vortiqo-chat-order' ) ),
				'send'         => cobw_label( 'label_send', __( 'Send order on WhatsApp', 'vortiqo-chat-order' ) ),
				'empty'        => cobw_label( 'label_empty', __( 'Your basket is empty.', 'vortiqo-chat-order' ) ),
				'add'          => cobw_label( 'label_add', __( 'Add to basket', 'vortiqo-chat-order' ) ),
				'orderNow'     => cobw_label( 'label_order_now', __( 'Order on WhatsApp', 'vortiqo-chat-order' ) ),
				'thanks'       => cobw_label( 'label_thanks', __( 'Thank you! Please press Send in WhatsApp to complete your order.', 'vortiqo-chat-order' ) ),
				'priceRequest' => cobw_label( 'label_price_request', __( 'Price on request', 'vortiqo-chat-order' ) ),
				'added'        => __( 'Added to your basket', 'vortiqo-chat-order' ),
				'viewBasket'   => __( 'View basket', 'vortiqo-chat-order' ),
				'remove'       => __( 'Remove', 'vortiqo-chat-order' ),
				'qty'          => __( 'Quantity', 'vortiqo-chat-order' ),
				'decrease'     => __( 'Decrease quantity', 'vortiqo-chat-order' ),
				'increase'     => __( 'Increase quantity', 'vortiqo-chat-order' ),
				'subtotal'     => __( 'Subtotal', 'vortiqo-chat-order' ),
				'delivery'     => __( 'Delivery', 'vortiqo-chat-order' ),
				'free'         => __( 'Free', 'vortiqo-chat-order' ),
				'toConfirm'    => __( 'To be confirmed', 'vortiqo-chat-order' ),
				'total'        => __( 'Total', 'vortiqo-chat-order' ),
				'back'         => __( 'Back to basket', 'vortiqo-chat-order' ),
				'close'        => __( 'Close', 'vortiqo-chat-order' ),
				'clear'        => __( 'Empty basket', 'vortiqo-chat-order' ),
				'clearConfirm' => __( 'Remove all products from your basket?', 'vortiqo-chat-order' ),
				'required'     => __( 'Please fill in this field.', 'vortiqo-chat-order' ),
				'invalidEmail' => __( 'Please enter a valid email address.', 'vortiqo-chat-order' ),
				'invalidPhone' => __( 'Please enter a valid phone number.', 'vortiqo-chat-order' ),
				'chooseOption' => __( 'Please choose', 'vortiqo-chat-order' ),
				'selectOption' => __( 'Select…', 'vortiqo-chat-order' ),
				'minOrder'     => __( 'The minimum order is %s. Please add a little more.', 'vortiqo-chat-order' ),
				'freeLeft'     => __( 'Add %s more for free delivery.', 'vortiqo-chat-order' ),
				'freeReached'  => __( 'You get free delivery!', 'vortiqo-chat-order' ),
				'sendTo'       => __( 'Send order to', 'vortiqo-chat-order' ),
				'area'         => __( 'Delivery area', 'vortiqo-chat-order' ),
				'sending'      => __( 'Opening WhatsApp…', 'vortiqo-chat-order' ),
				'noNumber'     => __( 'Ordering is not set up yet. Please contact the shop.', 'vortiqo-chat-order' ),
				'yourDetails'  => __( 'Your details', 'vortiqo-chat-order' ),
				'items'        => __( 'items', 'vortiqo-chat-order' ),
				'item'         => __( 'item', 'vortiqo-chat-order' ),
				'maxQty'       => __( 'Maximum quantity reached.', 'vortiqo-chat-order' ),
			),
		);

		/**
		 * Filter the JavaScript configuration.
		 *
		 * @param array $config Config.
		 */
		return apply_filters( 'cobw_js_config', $config );
	}

	/**
	 * Body classes.
	 *
	 * @param array $classes Classes.
	 * @return array
	 */
	public function body_class( $classes ) {
		if ( 'minimal' === cobw_opt( 'css_mode' ) ) {
			$classes[] = 'cobw-blend';
		}
		return $classes;
	}

	/**
	 * Button CSS classes; in "blend" mode also use the theme's button classes.
	 *
	 * @param string $extra Extra classes.
	 * @return string
	 */
	public static function btn_class( $extra = '' ) {
		$class = 'cobw-btn ' . $extra;
		if ( 'minimal' === cobw_opt( 'css_mode' ) ) {
			$class .= ' wp-element-button button';
		}
		if ( 'outline' === cobw_opt( 'button_style' ) ) {
			$class .= ' cobw-btn--outline';
		}
		return trim( $class );
	}

	/* -----------------------------------------------------------------
	 * Product pages
	 * -------------------------------------------------------------- */

	/**
	 * Replace the content of a single product page.
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public function single_content( $content ) {
		if ( $this->rendering || ! is_singular( 'cobw_product' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}
		if ( get_the_ID() !== get_queried_object_id() ) {
			return $content;
		}
		$product = cobw_get_product( get_the_ID() );
		if ( ! $product ) {
			return $content;
		}
		$this->enqueue();
		$this->has_catalog = true;
		$this->rendering   = true;
		$html              = $this->render_product( $product, $content, true );
		$this->rendering   = false;
		return $html;
	}

	/**
	 * Render one product with gallery and buttons.
	 *
	 * @param array  $product Product.
	 * @param string $content Description HTML.
	 * @param bool   $is_page Whether this is the product's own page.
	 * @return string
	 */
	public function render_product( $product, $content = null, $is_page = false ) {
		if ( null === $content ) {
			$post    = get_post( $product['id'] );
			$content = $post ? apply_filters( 'cobw_product_description', wpautop( do_shortcode( $post->post_content ) ) ) : '';
		}

		$related = array();
		$count   = (int) cobw_opt( 'related_count' );
		if ( $is_page && $count > 0 ) {
			$related = $this->related( $product, $count );
		}

		$catalog_page = (int) cobw_opt( 'catalog_page' );

		return cobw_get_template_html(
			'single-product.php',
			array(
				'product'      => $product,
				'content'      => $content,
				'is_page'      => $is_page,
				'related'      => $related,
				'layout'       => cobw_opt( 'single_layout' ),
				'catalog_link' => $catalog_page ? get_permalink( $catalog_page ) : '',
			)
		);
	}

	/**
	 * Related products (same category).
	 *
	 * @param array $product Product.
	 * @param int   $count   Count.
	 * @return array
	 */
	private function related( $product, $count ) {
		$args = array(
			'post_type'           => 'cobw_product',
			'post_status'         => 'publish',
			'posts_per_page'      => $count,
			'post__not_in'        => array( $product['id'] ),
			'orderby'             => 'rand',
			'no_found_rows'       => true,
			'ignore_sticky_posts' => true,
		);
		if ( $product['terms'] ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
				array(
					'taxonomy' => 'cobw_category',
					'field'    => 'term_id',
					'terms'    => wp_list_pluck( $product['terms'], 'term_id' ),
				),
			);
		}
		$out = array();
		foreach ( get_posts( apply_filters( 'cobw_related_query_args', $args, $product ) ) as $post ) {
			$p = cobw_get_product( $post );
			if ( $p ) {
				$out[] = $p;
			}
		}
		return $out;
	}

	/**
	 * Hide theme featured image on product pages (we show our own gallery).
	 *
	 * @param bool             $has  Has thumbnail.
	 * @param int|WP_Post|null $post Post.
	 * @return bool
	 */
	public function hide_theme_thumbnail( $has, $post = null ) {
		if ( $this->rendering || is_admin() || ! $has || '1' !== cobw_opt( 'hide_theme_image' ) || ! is_singular( 'cobw_product' ) ) {
			return $has;
		}
		$post = get_post( $post );
		if ( $post && (int) $post->ID === (int) get_queried_object_id() && ! doing_action( 'wp_head' ) ) {
			return false;
		}
		return $has;
	}

	/**
	 * Remove the theme's featured image HTML on product pages.
	 *
	 * @param string $html    HTML.
	 * @param int    $post_id Post.
	 * @return string
	 */
	public function hide_theme_thumbnail_html( $html, $post_id ) {
		if ( $this->hide_theme_thumbnail( true, $post_id ) ) {
			return $html;
		}
		return '';
	}

	/**
	 * Send category archives to the catalog page when one is set.
	 */
	public function category_redirect() {
		if ( ! is_tax( 'cobw_category' ) ) {
			return;
		}
		$page = (int) cobw_opt( 'catalog_page' );
		if ( ! $page || 'publish' !== get_post_status( $page ) ) {
			return;
		}
		$term = get_queried_object();
		if ( $term instanceof WP_Term ) {
			wp_safe_redirect( add_query_arg( 'cobw_cat', $term->slug, get_permalink( $page ) ), 302 );
			exit;
		}
	}

	/**
	 * Category archive template for classic themes when no catalog page is set.
	 *
	 * @param string $template Template.
	 * @return string
	 */
	public function category_template( $template ) {
		if ( ! is_tax( 'cobw_category' ) ) {
			return $template;
		}
		if ( function_exists( 'wp_is_block_theme' ) && wp_is_block_theme() ) {
			return $template;
		}
		$theme_file = locate_template( array( 'vortiqo-chat-order/taxonomy-cobw_category.php', 'taxonomy-cobw_category.php' ) );
		if ( $theme_file ) {
			return $theme_file;
		}
		return COBW_PATH . 'templates/taxonomy-cobw_category.php';
	}

	/* -----------------------------------------------------------------
	 * Catalog
	 * -------------------------------------------------------------- */

	/**
	 * Read a request parameter (GET) safely.
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private function request( $key ) {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only public filters.
		return isset( $_GET[ $key ] ) ? sanitize_text_field( wp_unslash( $_GET[ $key ] ) ) : '';
	}

	/**
	 * Truthy shortcode value.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private function yes( $value ) {
		return in_array( strtolower( (string) $value ), array( '1', 'yes', 'true', 'on' ), true );
	}

	/**
	 * [cobw_catalog] shortcode.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_catalog( $atts ) {
		$this->enqueue();
		$this->has_catalog = true;

		$atts = shortcode_atts(
			array(
				'category'       => '',
				'ids'            => '',
				'exclude'        => '',
				'featured'       => '',
				'on_sale'        => '',
				'columns'        => cobw_opt( 'columns' ),
				'columns_tablet' => cobw_opt( 'columns_tablet' ),
				'columns_mobile' => cobw_opt( 'columns_mobile' ),
				'per_page'       => cobw_opt( 'per_page' ),
				'limit'          => '',
				'orderby'        => cobw_opt( 'orderby' ),
				'search'         => '1' === cobw_opt( 'show_search' ) ? 'yes' : 'no',
				'filter'         => '1' === cobw_opt( 'show_filter' ) ? 'yes' : 'no',
				'sort'           => '1' === cobw_opt( 'show_sort' ) ? 'yes' : 'no',
				'pagination'     => 'yes',
				'class'          => '',
			),
			$atts,
			'cobw_catalog'
		);

		$fixed_cats = array_filter( array_map( 'sanitize_title', explode( ',', (string) $atts['category'] ) ) );
		$ids        = array_filter( array_map( 'absint', explode( ',', (string) $atts['ids'] ) ) );
		$exclude    = array_filter( array_map( 'absint', explode( ',', (string) $atts['exclude'] ) ) );
		$limit      = absint( $atts['limit'] );
		$per_page   = $limit ? $limit : max( 1, absint( $atts['per_page'] ) );
		$paginate   = ! $limit && $this->yes( $atts['pagination'] ) && ! $ids;
		$show_tools = ! $ids;

		$show_search = $show_tools && $this->yes( $atts['search'] );
		$show_filter = $show_tools && $this->yes( $atts['filter'] );
		$show_sort   = $show_tools && $this->yes( $atts['sort'] );

		// Visitor filters.
		$req_cat  = $show_tools ? sanitize_title( $this->request( 'cobw_cat' ) ) : '';
		$req_q    = $show_search ? $this->request( 'cobw_q' ) : '';
		$req_sort = $show_sort ? sanitize_key( $this->request( 'cobw_sort' ) ) : '';
		$sorts    = cobw_sort_options();
		$orderby  = isset( $sorts[ $req_sort ] ) ? $req_sort : ( isset( $sorts[ $atts['orderby'] ] ) ? $atts['orderby'] : 'menu_order' );
		$paged    = $paginate ? max( 1, absint( $this->request( 'cobw_pg' ) ) ) : 1;

		$args = array(
			'post_type'           => 'cobw_product',
			'post_status'         => 'publish',
			'posts_per_page'      => $per_page,
			'paged'               => $paged,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => ! $paginate,
		);

		if ( $ids ) {
			$args['post__in'] = $ids;
			$args['orderby']  = 'post__in';
		}
		if ( $exclude ) {
			$args['post__not_in'] = $exclude; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in
		}

		$tax = array();
		if ( $fixed_cats ) {
			$tax[] = array(
				'taxonomy' => 'cobw_category',
				'field'    => 'slug',
				'terms'    => $fixed_cats,
			);
		}
		if ( $req_cat && ( ! $fixed_cats || in_array( $req_cat, $fixed_cats, true ) || $this->is_child_of_any( $req_cat, $fixed_cats ) ) ) {
			$tax[] = array(
				'taxonomy' => 'cobw_category',
				'field'    => 'slug',
				'terms'    => array( $req_cat ),
			);
		}
		if ( $tax ) {
			$args['tax_query'] = $tax; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
		}

		if ( '' !== $req_q ) {
			$args['s'] = $req_q;
		}

		$meta = array();
		if ( $this->yes( $atts['featured'] ) ) {
			$meta[] = array(
				'key'   => '_cobw_featured',
				'value' => '1',
			);
		}
		if ( $this->yes( $atts['on_sale'] ) ) {
			$meta[] = array(
				'key'   => '_cobw_on_sale',
				'value' => '1',
			);
		}

		if ( ! $ids ) {
			switch ( $orderby ) {
				case 'price_asc':
				case 'price_desc':
					$meta['cobw_price_clause'] = array(
						'key'  => '_cobw_active_price',
						'type' => 'DECIMAL(14,4)',
					);
					$args['orderby']           = array(
						'cobw_price_clause' => 'price_asc' === $orderby ? 'ASC' : 'DESC',
						'title'             => 'ASC',
					);
					break;
				case 'date':
					$args['orderby'] = array( 'date' => 'DESC' );
					break;
				case 'title':
					$args['orderby'] = array( 'title' => 'ASC' );
					break;
				default:
					$args['orderby'] = array(
						'menu_order' => 'ASC',
						'date'       => 'DESC',
					);
			}
		}
		if ( $meta ) {
			$meta['relation']   = 'AND';
			$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		}

		/**
		 * Filter catalog query arguments.
		 *
		 * @param array $args WP_Query args.
		 * @param array $atts Shortcode attributes.
		 */
		$query = new WP_Query( apply_filters( 'cobw_catalog_query_args', $args, $atts ) );

		$products = array();
		foreach ( $query->posts as $post ) {
			$p = cobw_get_product( $post );
			if ( $p ) {
				$products[] = $p;
			}
		}

		// Categories for the filter.
		$categories = array();
		if ( $show_filter ) {
			$term_args = array(
				'taxonomy'   => 'cobw_category',
				'hide_empty' => true,
				'orderby'    => 'name',
			);
			if ( $fixed_cats && 1 === count( $fixed_cats ) ) {
				// One fixed category: show its sub-categories.
				$parent              = get_term_by( 'slug', $fixed_cats[0], 'cobw_category' );
				$term_args['parent'] = $parent ? (int) $parent->term_id : 0;
			} elseif ( $fixed_cats ) {
				// Several fixed categories: let visitors switch between them.
				$term_args['slug'] = $fixed_cats;
			}
			$terms      = get_terms( $term_args );
			$categories = is_array( $terms ) ? $terms : array();
		}

		$base_url = remove_query_arg( array( 'cobw_cat', 'cobw_q', 'cobw_sort', 'cobw_pg' ) );

		$pagination = '';
		if ( $paginate && $query->max_num_pages > 1 ) {
			$pagination = paginate_links(
				array(
					'base'      => add_query_arg( 'cobw_pg', '%#%' ),
					'format'    => '',
					'current'   => $paged,
					'total'     => (int) $query->max_num_pages,
					'prev_text' => '&larr;<span class="screen-reader-text">' . esc_html__( 'Previous page', 'vortiqo-chat-order' ) . '</span>',
					'next_text' => '<span class="screen-reader-text">' . esc_html__( 'Next page', 'vortiqo-chat-order' ) . '</span>&rarr;',
					'type'      => 'list',
				)
			);
		}

		$style = sprintf(
			'--cobw-cols:%d;--cobw-cols-tablet:%d;--cobw-cols-mobile:%d;',
			max( 1, min( 6, absint( $atts['columns'] ) ) ),
			max( 1, min( 4, absint( $atts['columns_tablet'] ) ) ),
			max( 1, min( 3, absint( $atts['columns_mobile'] ) ) )
		);

		return cobw_get_template_html(
			'catalog.php',
			array(
				'products'    => $products,
				'categories'  => $categories,
				'show_search' => $show_search,
				'show_filter' => $show_filter && count( $categories ) > 0,
				'show_sort'   => $show_sort,
				'current_cat' => $req_cat,
				'search'      => $req_q,
				'orderby'     => $orderby,
				'sorts'       => $sorts,
				'base_url'    => $base_url,
				'pagination'  => $pagination,
				'style'       => $style,
				'class'       => sanitize_html_class( $atts['class'] ),
				'found'       => (int) $query->found_posts,
				'filtered'    => '' !== $req_q || '' !== $req_cat,
			)
		);
	}

	/**
	 * Whether a category slug is a child of any of the given slugs.
	 *
	 * @param string $slug    Slug.
	 * @param array  $parents Parent slugs.
	 * @return bool
	 */
	private function is_child_of_any( $slug, $parents ) {
		$term = get_term_by( 'slug', $slug, 'cobw_category' );
		if ( ! $term ) {
			return false;
		}
		foreach ( get_ancestors( $term->term_id, 'cobw_category', 'taxonomy' ) as $ancestor ) {
			$a = get_term( $ancestor, 'cobw_category' );
			if ( $a && ! is_wp_error( $a ) && in_array( $a->slug, $parents, true ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Render a product card.
	 *
	 * @param array $product Product.
	 * @return string
	 */
	public static function card( $product ) {
		return cobw_get_template_html( 'product-card.php', array( 'product' => $product ) );
	}

	/**
	 * Buttons, options and quantity for a product.
	 *
	 * @param array $product Product.
	 * @param array $args    Args: options (bool), qty (bool), add (bool), order (bool).
	 * @return string
	 */
	public static function buy_box( $product, $args = array() ) {
		$args = wp_parse_args(
			$args,
			array(
				'options' => true,
				'qty'     => true,
				'add'     => '1' === cobw_opt( 'enable_basket' ),
				'order'   => '1' === cobw_opt( 'single_order_now' ) || '1' !== cobw_opt( 'enable_basket' ),
				'text'    => '',
			)
		);
		return cobw_get_template_html(
			'buy-box.php',
			array(
				'product' => $product,
				'args'    => $args,
			)
		);
	}

	/**
	 * [cobw_product id=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_product( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'cobw_product' );
		$product = cobw_get_product( absint( $atts['id'] ) );
		if ( ! $product || 'publish' !== get_post_status( $product['id'] ) ) {
			return '';
		}
		$this->enqueue();
		$this->has_catalog = true;
		$was               = $this->rendering;
		$this->rendering   = true;
		$html              = $this->render_product( $product, null, false );
		$this->rendering   = $was;
		return $html;
	}

	/**
	 * [cobw_add_button id=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_add_button( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'      => 0,
				'text'    => '',
				'options' => 'yes',
				'qty'     => 'no',
			),
			$atts,
			'cobw_add_button'
		);
		$product = cobw_get_product( absint( $atts['id'] ) );
		if ( ! $product || 'publish' !== get_post_status( $product['id'] ) ) {
			return '';
		}
		$this->enqueue();
		$this->has_catalog = true;
		return '<div class="cobw-root cobw-inline-buy">' . self::buy_box(
			$product,
			array(
				'options' => $this->yes( $atts['options'] ),
				'qty'     => $this->yes( $atts['qty'] ),
				'add'     => true,
				'order'   => false,
				'text'    => sanitize_text_field( $atts['text'] ),
			)
		) . '</div>';
	}

	/**
	 * [cobw_order_button id=""].
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_order_button( $atts ) {
		$atts    = shortcode_atts(
			array(
				'id'      => 0,
				'text'    => '',
				'options' => 'yes',
				'qty'     => 'no',
			),
			$atts,
			'cobw_order_button'
		);
		$product = cobw_get_product( absint( $atts['id'] ) );
		if ( ! $product || 'publish' !== get_post_status( $product['id'] ) ) {
			return '';
		}
		$this->enqueue();
		$this->has_catalog = true;
		return '<div class="cobw-root cobw-inline-buy">' . self::buy_box(
			$product,
			array(
				'options' => $this->yes( $atts['options'] ),
				'qty'     => $this->yes( $atts['qty'] ),
				'add'     => false,
				'order'   => true,
				'text'    => sanitize_text_field( $atts['text'] ),
			)
		) . '</div>';
	}

	/**
	 * [cobw_basket] – inline basket.
	 *
	 * @return string
	 */
	public function sc_basket() {
		if ( '1' !== cobw_opt( 'enable_basket' ) ) {
			return '';
		}
		$this->enqueue();
		return '<div class="cobw-root cobw-basket-inline" data-cobw-basket="inline" aria-live="polite"><p data-cobw-nojs>' . esc_html__( 'Please enable JavaScript to use the basket.', 'vortiqo-chat-order' ) . '</p></div>';
	}

	/**
	 * [cobw_basket_button] – button with count for headers/menus.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_basket_button( $atts ) {
		if ( '1' !== cobw_opt( 'enable_basket' ) ) {
			return '';
		}
		$atts = shortcode_atts(
			array(
				'text'       => '',
				'show_total' => 'no',
			),
			$atts,
			'cobw_basket_button'
		);
		$this->enqueue();
		$text = '' !== $atts['text'] ? $atts['text'] : cobw_label( 'label_basket', __( 'Your basket', 'vortiqo-chat-order' ) );
		return sprintf(
			'<button type="button" class="cobw-root cobw-basket-link" data-cobw-open aria-haspopup="dialog">%1$s<span class="cobw-basket-link__text">%2$s</span><span class="cobw-count" data-cobw-count>0</span>%3$s</button>',
			cobw_icon( 'basket' ),
			esc_html( $text ),
			$this->yes( $atts['show_total'] ) ? '<span class="cobw-basket-link__total" data-cobw-total></span>' : ''
		);
	}

	/**
	 * [cobw_categories] – category grid.
	 *
	 * @param array $atts Attributes.
	 * @return string
	 */
	public function sc_categories( $atts ) {
		$atts = shortcode_atts(
			array(
				'columns'    => 4,
				'parent'     => '',
				'hide_empty' => 'yes',
				'show_count' => 'yes',
				'limit'      => 0,
			),
			$atts,
			'cobw_categories'
		);
		$this->enqueue();

		$args = array(
			'taxonomy'   => 'cobw_category',
			'hide_empty' => $this->yes( $atts['hide_empty'] ),
			'number'     => absint( $atts['limit'] ),
		);
		if ( '' !== $atts['parent'] ) {
			$parent         = is_numeric( $atts['parent'] ) ? (int) $atts['parent'] : 0;
			$args['parent'] = $parent;
			if ( ! is_numeric( $atts['parent'] ) ) {
				$term           = get_term_by( 'slug', sanitize_title( $atts['parent'] ), 'cobw_category' );
				$args['parent'] = $term ? $term->term_id : 0;
			}
		}
		$terms = get_terms( $args );
		if ( ! is_array( $terms ) || ! $terms ) {
			return '';
		}

		return cobw_get_template_html(
			'categories.php',
			array(
				'terms'      => $terms,
				'columns'    => max( 1, min( 6, absint( $atts['columns'] ) ) ),
				'show_count' => $this->yes( $atts['show_count'] ),
			)
		);
	}

	/**
	 * Link to a category inside the catalog.
	 *
	 * @param WP_Term $term Term.
	 * @return string
	 */
	public static function category_url( $term ) {
		$page = (int) cobw_opt( 'catalog_page' );
		if ( $page ) {
			return add_query_arg( 'cobw_cat', $term->slug, get_permalink( $page ) );
		}
		if ( '1' === cobw_opt( 'single_pages' ) ) {
			$link = get_term_link( $term );
			if ( ! is_wp_error( $link ) ) {
				return $link;
			}
		}
		return add_query_arg( 'cobw_cat', $term->slug );
	}

	/* -----------------------------------------------------------------
	 * Footer: floating button and basket panel
	 * -------------------------------------------------------------- */

	/**
	 * Print the floating button and the basket panel.
	 */
	public function footer() {
		if ( ! $this->enqueued ) {
			return;
		}
		$floating = cobw_opt( 'floating_show' );
		$show_fab = '1' === cobw_opt( 'enable_basket' ) && ( 'all' === $floating || 'items' === $floating || ( 'catalog' === $floating && $this->has_catalog ) );

		echo wp_kses( cobw_get_template_html(
			'basket-drawer.php',
			array(
				'show_fab'     => $show_fab,
				'fab_side'     => cobw_opt( 'floating_position' ),
				'drawer_side'  => cobw_opt( 'drawer_side' ),
				'basket'       => '1' === cobw_opt( 'enable_basket' ),
				'only_items'   => 'items' === $floating,
				'title'        => cobw_label( 'label_basket', __( 'Your basket', 'vortiqo-chat-order' ) ),
			)
		), cobw_allowed_html() );
	}
}
