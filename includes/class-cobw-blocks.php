<?php
/**
 * Gutenberg blocks (server rendered, no build step).
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Blocks class.
 */
class COBW_Blocks {

	/**
	 * Instance.
	 *
	 * @var COBW_Blocks
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Blocks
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
		add_action( 'init', array( $this, 'register' ), 20 );
		add_filter( 'block_categories_all', array( $this, 'category' ) );
	}

	/**
	 * Block inserter category.
	 *
	 * @param array $cats Categories.
	 * @return array
	 */
	public function category( $cats ) {
		array_unshift(
			$cats,
			array(
				'slug'  => 'cobw',
				'title' => __( 'Vortiqo Chat Order', 'vortiqo-chat-order' ),
				'icon'  => null,
			)
		);
		return $cats;
	}

	/**
	 * Register blocks.
	 */
	public function register() {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		wp_register_script(
			'cobw-blocks',
			COBW_URL . 'assets/js/blocks.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-server-side-render', 'wp-i18n' ),
			COBW_VERSION,
			true
		);
		wp_register_style( 'cobw-blocks-editor', COBW_URL . 'assets/css/frontend.css', array(), COBW_VERSION );
		if ( is_admin() ) {
			wp_add_inline_style( 'cobw-blocks-editor', COBW_Frontend::instance()->inline_css() . '.cobw-root .cobw-card__actions,.cobw-root .cobw-toolbar,.cobw-root .cobw-filter,.cobw-root .cobw-buy{pointer-events:none}' );
			add_action( 'enqueue_block_editor_assets', array( $this, 'editor_data' ) );
		}

		$bool = array( 'type' => 'boolean' );
		$str  = array(
			'type'    => 'string',
			'default' => '',
		);
		$num  = array(
			'type'    => 'number',
			'default' => 0,
		);

		$common = array(
			'editor_script' => 'cobw-blocks',
			'editor_style'  => 'cobw-blocks-editor',
		);

		register_block_type(
			'cobw/catalog',
			$common + array(
				'attributes'      => array(
					'category'   => $str,
					'ids'        => $str,
					'columns'    => $num,
					'perPage'    => $num,
					'limit'      => $num,
					'orderby'    => $str,
					'search'     => array_merge( $bool, array( 'default' => true ) ),
					'filter'     => array_merge( $bool, array( 'default' => true ) ),
					'sort'       => array_merge( $bool, array( 'default' => true ) ),
					'pagination' => array_merge( $bool, array( 'default' => true ) ),
					'featured'   => array_merge( $bool, array( 'default' => false ) ),
					'onSale'     => array_merge( $bool, array( 'default' => false ) ),
					'className'  => $str,
				),
				'render_callback' => array( $this, 'render_catalog' ),
			)
		);

		register_block_type(
			'cobw/product',
			$common + array(
				'attributes'      => array(
					'id'        => $num,
					'className' => $str,
				),
				'render_callback' => array( $this, 'render_product' ),
			)
		);

		register_block_type(
			'cobw/basket',
			$common + array(
				'attributes'      => array( 'className' => $str ),
				'render_callback' => array( $this, 'render_basket' ),
			)
		);

		register_block_type(
			'cobw/basket-button',
			$common + array(
				'attributes'      => array(
					'text'      => $str,
					'showTotal' => array_merge( $bool, array( 'default' => false ) ),
					'className' => $str,
				),
				'render_callback' => array( $this, 'render_basket_button' ),
			)
		);

		register_block_type(
			'cobw/categories',
			$common + array(
				'attributes'      => array(
					'columns'   => array(
						'type'    => 'number',
						'default' => 4,
					),
					'showCount' => array_merge( $bool, array( 'default' => true ) ),
					'className' => $str,
				),
				'render_callback' => array( $this, 'render_categories' ),
			)
		);
	}

	/**
	 * Data for the editor: categories and products to choose from.
	 */
	public function editor_data() {
		$cats  = array();
		$terms = get_terms(
			array(
				'taxonomy'   => 'cobw_category',
				'hide_empty' => false,
			)
		);
		if ( is_array( $terms ) ) {
			foreach ( $terms as $t ) {
				$cats[] = array(
					'value' => $t->slug,
					'label' => $t->name,
				);
			}
		}
		$products = array();
		foreach ( get_posts(
			array(
				'post_type'      => 'cobw_product',
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		) as $p ) {
			$products[] = array(
				'value' => $p->ID,
				'label' => html_entity_decode( get_the_title( $p ), ENT_QUOTES, 'UTF-8' ),
			);
		}
		wp_localize_script(
			'cobw-blocks',
			'cobwBlocks',
			array(
				'categories' => $cats,
				'products'   => $products,
				'sorts'      => cobw_sort_options(),
				'settings'   => admin_url( 'edit.php?post_type=cobw_product&page=cobw-settings' ),
			)
		);
	}

	/**
	 * Wrap output with block class names.
	 *
	 * @param string $html Html.
	 * @param array  $atts Attributes.
	 * @return string
	 */
	private function wrap( $html, $atts ) {
		if ( '' === $html ) {
			return '';
		}
		$class = ! empty( $atts['className'] ) ? ' ' . esc_attr( $atts['className'] ) : '';
		return '<div class="wp-block-cobw' . $class . '">' . $html . '</div>';
	}

	/**
	 * Yes/no from bool.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	private function yn( $v ) {
		return $v ? 'yes' : 'no';
	}

	/**
	 * Catalog block.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public function render_catalog( $a ) {
		$atts = array(
			'category'   => $a['category'],
			'ids'        => $a['ids'],
			'search'     => $this->yn( $a['search'] ),
			'filter'     => $this->yn( $a['filter'] ),
			'sort'       => $this->yn( $a['sort'] ),
			'pagination' => $this->yn( $a['pagination'] ),
			'featured'   => $this->yn( $a['featured'] ),
			'on_sale'    => $this->yn( $a['onSale'] ),
		);
		if ( ! empty( $a['columns'] ) ) {
			$atts['columns'] = (int) $a['columns'];
		}
		if ( ! empty( $a['perPage'] ) ) {
			$atts['per_page'] = (int) $a['perPage'];
		}
		if ( ! empty( $a['limit'] ) ) {
			$atts['limit'] = (int) $a['limit'];
		}
		if ( ! empty( $a['orderby'] ) ) {
			$atts['orderby'] = $a['orderby'];
		}
		return $this->wrap( COBW_Frontend::instance()->sc_catalog( $atts ), $a );
	}

	/**
	 * Product block.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public function render_product( $a ) {
		if ( empty( $a['id'] ) ) {
			return ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ? '<p>' . esc_html__( 'Choose a product in the block settings.', 'vortiqo-chat-order' ) . '</p>' : '';
		}
		return $this->wrap( COBW_Frontend::instance()->sc_product( array( 'id' => (int) $a['id'] ) ), $a );
	}

	/**
	 * Basket block.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public function render_basket( $a ) {
		if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
			return '<div class="cobw-root cobw-basket-inline"><p class="cobw-basket__empty">' . esc_html__( 'The basket and checkout form will appear here.', 'vortiqo-chat-order' ) . '</p></div>';
		}
		return $this->wrap( COBW_Frontend::instance()->sc_basket(), $a );
	}

	/**
	 * Basket button block.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public function render_basket_button( $a ) {
		return $this->wrap(
			COBW_Frontend::instance()->sc_basket_button(
				array(
					'text'       => $a['text'],
					'show_total' => $this->yn( $a['showTotal'] ),
				)
			),
			$a
		);
	}

	/**
	 * Categories block.
	 *
	 * @param array $a Attributes.
	 * @return string
	 */
	public function render_categories( $a ) {
		return $this->wrap(
			COBW_Frontend::instance()->sc_categories(
				array(
					'columns'    => (int) $a['columns'],
					'show_count' => $this->yn( $a['showCount'] ),
				)
			),
			$a
		);
	}
}
