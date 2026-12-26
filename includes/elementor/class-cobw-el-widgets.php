<?php
/**
 * Elementor widgets.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * Category options for selects.
 *
 * @return array
 */
function cobw_el_categories() {
	$out   = array( '' => __( 'All categories', 'vortiqo-chat-order' ) );
	$terms = get_terms(
		array(
			'taxonomy'   => 'cobw_category',
			'hide_empty' => false,
		)
	);
	if ( is_array( $terms ) ) {
		foreach ( $terms as $t ) {
			$out[ $t->slug ] = $t->name;
		}
	}
	return $out;
}

/**
 * Catalog widget.
 */
class COBW_El_Catalog extends COBW_El_Base {

	/** @return string */
	public function get_name() {
		return 'cobw_catalog';
	}

	/** @return string */
	public function get_title() {
		return __( 'Vortiqo Chat Order Catalog', 'vortiqo-chat-order' );
	}

	/** @return string */
	public function get_icon() {
		return 'eicon-products';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'cobw_content', array( 'label' => __( 'Products', 'vortiqo-chat-order' ) ) );

		$this->add_control(
			'category',
			array(
				'label'    => __( 'Categories', 'vortiqo-chat-order' ),
				'type'     => Controls_Manager::SELECT2,
				'multiple' => true,
				'options'  => array_slice( cobw_el_categories(), 1, null, true ),
				'description' => __( 'Empty = all categories.', 'vortiqo-chat-order' ),
			)
		);
		$this->add_control(
			'ids',
			array(
				'label'       => __( 'Only these product IDs', 'vortiqo-chat-order' ),
				'type'        => Controls_Manager::TEXT,
				'placeholder' => '12,15,18',
			)
		);
		$this->add_control( 'featured', array( 'label' => __( 'Featured only', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER ) );
		$this->add_control( 'on_sale', array( 'label' => __( 'On sale only', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER ) );
		$this->add_control(
			'orderby',
			array(
				'label'   => __( 'Sorting', 'vortiqo-chat-order' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array( '' => __( 'Default from settings', 'vortiqo-chat-order' ) ) + cobw_sort_options(),
				'default' => '',
			)
		);
		$this->end_controls_section();

		$this->start_controls_section( 'cobw_layout', array( 'label' => __( 'Layout', 'vortiqo-chat-order' ) ) );
		$this->add_responsive_control(
			'columns',
			array(
				'label'          => __( 'Columns', 'vortiqo-chat-order' ),
				'type'           => Controls_Manager::NUMBER,
				'min'            => 1,
				'max'            => 6,
				'default'        => (int) cobw_opt( 'columns' ),
				'tablet_default' => (int) cobw_opt( 'columns_tablet' ),
				'mobile_default' => (int) cobw_opt( 'columns_mobile' ),
			)
		);
		$this->add_control( 'per_page', array( 'label' => __( 'Products per page', 'vortiqo-chat-order' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 100, 'default' => (int) cobw_opt( 'per_page' ) ) );
		$this->add_control( 'limit', array( 'label' => __( 'Show only this many (no pages)', 'vortiqo-chat-order' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'max' => 100, 'default' => 0, 'description' => __( '0 = off', 'vortiqo-chat-order' ) ) );
		$this->add_control( 'search', array( 'label' => __( 'Search box', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER, 'default' => '1' === cobw_opt( 'show_search' ) ? 'yes' : '' ) );
		$this->add_control( 'filter', array( 'label' => __( 'Category filter', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER, 'default' => '1' === cobw_opt( 'show_filter' ) ? 'yes' : '' ) );
		$this->add_control( 'sort', array( 'label' => __( 'Sorting dropdown', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER, 'default' => '1' === cobw_opt( 'show_sort' ) ? 'yes' : '' ) );
		$this->add_control( 'pagination', array( 'label' => __( 'Pagination', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->end_controls_section();

		$this->style_controls( true );
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s    = $this->get_settings_for_display();
		$cats = isset( $s['category'] ) ? (array) $s['category'] : array();
		$atts = array(
			'category'       => implode( ',', array_filter( $cats ) ),
			'ids'            => isset( $s['ids'] ) ? $s['ids'] : '',
			'featured'       => $this->yn( isset( $s['featured'] ) ? $s['featured'] : '' ),
			'on_sale'        => $this->yn( isset( $s['on_sale'] ) ? $s['on_sale'] : '' ),
			'columns'        => ! empty( $s['columns'] ) ? (int) $s['columns'] : cobw_opt( 'columns' ),
			'columns_tablet' => ! empty( $s['columns_tablet'] ) ? (int) $s['columns_tablet'] : cobw_opt( 'columns_tablet' ),
			'columns_mobile' => ! empty( $s['columns_mobile'] ) ? (int) $s['columns_mobile'] : cobw_opt( 'columns_mobile' ),
			'per_page'       => ! empty( $s['per_page'] ) ? (int) $s['per_page'] : cobw_opt( 'per_page' ),
			'limit'          => ! empty( $s['limit'] ) ? (int) $s['limit'] : '',
			'search'         => $this->yn( isset( $s['search'] ) ? $s['search'] : '' ),
			'filter'         => $this->yn( isset( $s['filter'] ) ? $s['filter'] : '' ),
			'sort'           => $this->yn( isset( $s['sort'] ) ? $s['sort'] : '' ),
			'pagination'     => $this->yn( isset( $s['pagination'] ) ? $s['pagination'] : '' ),
		);
		if ( ! empty( $s['orderby'] ) ) {
			$atts['orderby'] = $s['orderby'];
		}
		echo wp_kses( COBW_Frontend::instance()->sc_catalog( $atts ), cobw_allowed_html() );
	}
}

/**
 * Single product widget.
 */
class COBW_El_Product extends COBW_El_Base {

	/** @return string */
	public function get_name() {
		return 'cobw_product';
	}

	/** @return string */
	public function get_title() {
		return __( 'Vortiqo Chat Order Single Product', 'vortiqo-chat-order' );
	}

	/** @return string */
	public function get_icon() {
		return 'eicon-single-product';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$options = array();
		foreach ( get_posts(
			array(
				'post_type'      => 'cobw_product',
				'posts_per_page' => 300,
				'orderby'        => 'title',
				'order'          => 'ASC',
				'no_found_rows'  => true,
			)
		) as $p ) {
			$options[ $p->ID ] = get_the_title( $p );
		}
		$this->start_controls_section( 'cobw_content', array( 'label' => __( 'Product', 'vortiqo-chat-order' ) ) );
		$this->add_control(
			'product_id',
			array(
				'label'   => __( 'Choose product', 'vortiqo-chat-order' ),
				'type'    => Controls_Manager::SELECT2,
				'options' => $options,
			)
		);
		$this->add_control(
			'display',
			array(
				'label'   => __( 'Show', 'vortiqo-chat-order' ),
				'type'    => Controls_Manager::SELECT,
				'options' => array(
					'full'  => __( 'Full product (gallery, details, buttons)', 'vortiqo-chat-order' ),
					'add'   => __( 'Only "Add to basket" button', 'vortiqo-chat-order' ),
					'order' => __( 'Only "Order on WhatsApp" button', 'vortiqo-chat-order' ),
				),
				'default' => 'full',
			)
		);
		$this->add_control(
			'text',
			array(
				'label'     => __( 'Button text', 'vortiqo-chat-order' ),
				'type'      => Controls_Manager::TEXT,
				'condition' => array( 'display!' => 'full' ),
			)
		);
		$this->end_controls_section();
		$this->style_controls( false );
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s  = $this->get_settings_for_display();
		$id = ! empty( $s['product_id'] ) ? (int) $s['product_id'] : 0;
		if ( ! $id ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<p>' . esc_html__( 'Choose a product in the widget settings.', 'vortiqo-chat-order' ) . '</p>';
			}
			return;
		}
		$fe   = COBW_Frontend::instance();
		$atts = array(
			'id'   => $id,
			'text' => isset( $s['text'] ) ? $s['text'] : '',
		);
		switch ( isset( $s['display'] ) ? $s['display'] : 'full' ) {
			case 'add':
				$html = $fe->sc_add_button( $atts );
				break;
			case 'order':
				$html = $fe->sc_order_button( $atts );
				break;
			default:
				$html = $fe->sc_product( array( 'id' => $id ) );
		}
		echo wp_kses( $html, cobw_allowed_html() );
	}
}

/**
 * Categories widget.
 */
class COBW_El_Categories extends COBW_El_Base {

	/** @return string */
	public function get_name() {
		return 'cobw_categories';
	}

	/** @return string */
	public function get_title() {
		return __( 'Vortiqo Chat Order Categories', 'vortiqo-chat-order' );
	}

	/** @return string */
	public function get_icon() {
		return 'eicon-gallery-grid';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'cobw_content', array( 'label' => __( 'Categories', 'vortiqo-chat-order' ) ) );
		$this->add_control( 'columns', array( 'label' => __( 'Columns', 'vortiqo-chat-order' ), 'type' => Controls_Manager::NUMBER, 'min' => 1, 'max' => 6, 'default' => 4 ) );
		$this->add_control( 'show_count', array( 'label' => __( 'Show product count', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER, 'default' => 'yes' ) );
		$this->add_control( 'limit', array( 'label' => __( 'Maximum categories (0 = all)', 'vortiqo-chat-order' ), 'type' => Controls_Manager::NUMBER, 'min' => 0, 'default' => 0 ) );
		$this->end_controls_section();
		$this->style_controls( true );
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		echo wp_kses( COBW_Frontend::instance()->sc_categories(
			array(
				'columns'    => isset( $s['columns'] ) ? (int) $s['columns'] : 4,
				'show_count' => $this->yn( isset( $s['show_count'] ) ? $s['show_count'] : '' ),
				'limit'      => isset( $s['limit'] ) ? (int) $s['limit'] : 0,
			)
		), cobw_allowed_html() );
	}
}

/**
 * Inline basket widget.
 */
class COBW_El_Basket extends COBW_El_Base {

	/** @return string */
	public function get_name() {
		return 'cobw_basket';
	}

	/** @return string */
	public function get_title() {
		return __( 'Vortiqo Chat Order Basket & Checkout', 'vortiqo-chat-order' );
	}

	/** @return string */
	public function get_icon() {
		return 'eicon-cart-medium';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->style_controls( false );
	}

	/**
	 * Render.
	 */
	protected function render() {
		echo wp_kses( COBW_Frontend::instance()->sc_basket(), cobw_allowed_html() );
	}
}

/**
 * Basket button widget (for headers built with Elementor).
 */
class COBW_El_Basket_Button extends COBW_El_Base {

	/** @return string */
	public function get_name() {
		return 'cobw_basket_button';
	}

	/** @return string */
	public function get_title() {
		return __( 'Vortiqo Chat Order Basket Button', 'vortiqo-chat-order' );
	}

	/** @return string */
	public function get_icon() {
		return 'eicon-cart';
	}

	/**
	 * Controls.
	 */
	protected function register_controls() {
		$this->start_controls_section( 'cobw_content', array( 'label' => __( 'Button', 'vortiqo-chat-order' ) ) );
		$this->add_control( 'text', array( 'label' => __( 'Text', 'vortiqo-chat-order' ), 'type' => Controls_Manager::TEXT ) );
		$this->add_control( 'show_total', array( 'label' => __( 'Show total', 'vortiqo-chat-order' ), 'type' => Controls_Manager::SWITCHER ) );
		$this->add_control(
			'color',
			array(
				'label'     => __( 'Text color', 'vortiqo-chat-order' ),
				'type'      => Controls_Manager::COLOR,
				'selectors' => array( '{{WRAPPER}} .cobw-basket-link' => 'color: {{VALUE}};' ),
			)
		);
		$this->add_control(
			'hide_text',
			array(
				'label'        => __( 'Icon only', 'vortiqo-chat-order' ),
				'type'         => Controls_Manager::SWITCHER,
				'selectors'    => array( '{{WRAPPER}} .cobw-basket-link__text' => 'position:absolute;width:1px;height:1px;overflow:hidden;clip:rect(0,0,0,0);' ),
				'return_value' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	/**
	 * Render.
	 */
	protected function render() {
		$s = $this->get_settings_for_display();
		echo wp_kses( COBW_Frontend::instance()->sc_basket_button(
			array(
				'text'       => isset( $s['text'] ) ? $s['text'] : '',
				'show_total' => $this->yn( isset( $s['show_total'] ) ? $s['show_total'] : '' ),
			)
		), cobw_allowed_html() );
	}
}
