<?php
/**
 * Elementor integration (works with Elementor free).
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Elementor class.
 */
class COBW_Elementor {

	/**
	 * Instance.
	 *
	 * @var COBW_Elementor
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Elementor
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
		add_action( 'elementor/elements/categories_registered', array( $this, 'category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'widgets' ) );
		add_action( 'elementor/preview/enqueue_styles', array( $this, 'preview_assets' ) );
	}

	/**
	 * Widget category.
	 *
	 * @param object $manager Elements manager.
	 */
	public function category( $manager ) {
		$manager->add_category(
			'cobw',
			array(
				'title' => __( 'Vortiqo Chat Order', 'vortiqo-chat-order' ),
				'icon'  => 'eicon-cart',
			)
		);
	}

	/**
	 * Register widgets.
	 *
	 * @param object $manager Widgets manager.
	 */
	public function widgets( $manager ) {
		require_once COBW_PATH . 'includes/elementor/class-cobw-el-base.php';
		require_once COBW_PATH . 'includes/elementor/class-cobw-el-widgets.php';
		$manager->register( new COBW_El_Catalog() );
		$manager->register( new COBW_El_Product() );
		$manager->register( new COBW_El_Categories() );
		$manager->register( new COBW_El_Basket() );
		$manager->register( new COBW_El_Basket_Button() );
	}

	/**
	 * Load plugin styles inside the Elementor preview.
	 */
	public function preview_assets() {
		COBW_Frontend::instance()->enqueue();
	}
}
