<?php
/**
 * Shared base for Elementor widgets.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;

/**
 * Base widget with shared style controls (mapped to CSS variables).
 */
abstract class COBW_El_Base extends \Elementor\Widget_Base {

	/**
	 * Categories.
	 *
	 * @return array
	 */
	public function get_categories() {
		return array( 'cobw' );
	}

	/**
	 * Keywords.
	 *
	 * @return array
	 */
	public function get_keywords() {
		return array( 'whatsapp', 'catalog', 'product', 'basket', 'shop', 'order' );
	}

	/**
	 * Style dependencies.
	 *
	 * @return array
	 */
	public function get_style_depends() {
		return array( 'cobw-frontend' );
	}

	/**
	 * Script dependencies.
	 *
	 * @return array
	 */
	public function get_script_depends() {
		return array( 'cobw-frontend' );
	}

	/**
	 * Common style section: colors, corners, spacing.
	 *
	 * @param bool $grid Whether to include grid spacing.
	 */
	protected function style_controls( $grid = true ) {
		$this->start_controls_section(
			'cobw_style',
			array(
				'label' => __( 'Colors & shape', 'vortiqo-chat-order' ),
				'tab'   => Controls_Manager::TAB_STYLE,
			)
		);

		$colors = array(
			'primary'      => __( 'Main button color', 'vortiqo-chat-order' ),
			'primary-text' => __( 'Main button text', 'vortiqo-chat-order' ),
			'wa'           => __( 'WhatsApp button color', 'vortiqo-chat-order' ),
			'wa-text'      => __( 'WhatsApp button text', 'vortiqo-chat-order' ),
			'bg'           => __( 'Card background', 'vortiqo-chat-order' ),
			'text'         => __( 'Card text', 'vortiqo-chat-order' ),
			'price'        => __( 'Price color', 'vortiqo-chat-order' ),
			'accent'       => __( 'Sale badge color', 'vortiqo-chat-order' ),
			'border'       => __( 'Border color', 'vortiqo-chat-order' ),
		);
		foreach ( $colors as $var => $label ) {
			$this->add_control(
				'cobw_c_' . str_replace( '-', '_', $var ),
				array(
					'label'     => $label,
					'type'      => Controls_Manager::COLOR,
					'selectors' => array( '{{WRAPPER}} .cobw-root' => '--cobw-' . $var . ': {{VALUE}};' ),
				)
			);
		}

		$this->add_responsive_control(
			'cobw_radius',
			array(
				'label'      => __( 'Corner roundness', 'vortiqo-chat-order' ),
				'type'       => Controls_Manager::SLIDER,
				'size_units' => array( 'px' ),
				'range'      => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
				'selectors'  => array( '{{WRAPPER}} .cobw-root' => '--cobw-radius: {{SIZE}}{{UNIT}};' ),
			)
		);

		if ( $grid ) {
			$this->add_responsive_control(
				'cobw_gap',
				array(
					'label'      => __( 'Space between cards', 'vortiqo-chat-order' ),
					'type'       => Controls_Manager::SLIDER,
					'size_units' => array( 'px' ),
					'range'      => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
					'selectors'  => array( '{{WRAPPER}} .cobw-root' => '--cobw-gap: {{SIZE}}{{UNIT}};' ),
				)
			);
		}

		$this->add_control(
			'cobw_scale',
			array(
				'label'     => __( 'Text size', 'vortiqo-chat-order' ),
				'type'      => Controls_Manager::SLIDER,
				'range'     => array( 'px' => array( 'min' => 0.7, 'max' => 1.5, 'step' => 0.05 ) ),
				'selectors' => array( '{{WRAPPER}} .cobw-root' => '--cobw-font-scale: {{SIZE}};' ),
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'cobw_title_typo',
				'label'    => __( 'Product name font', 'vortiqo-chat-order' ),
				'selector' => '{{WRAPPER}} .cobw-card__title, {{WRAPPER}} .cobw-single__title',
			)
		);

		$this->add_group_control(
			\Elementor\Group_Control_Typography::get_type(),
			array(
				'name'     => 'cobw_btn_typo',
				'label'    => __( 'Button font', 'vortiqo-chat-order' ),
				'selector' => '{{WRAPPER}} .cobw-btn',
			)
		);

		$this->end_controls_section();
	}

	/**
	 * Yes/no helper.
	 *
	 * @param mixed $v Value.
	 * @return string
	 */
	protected function yn( $v ) {
		return 'yes' === $v ? 'yes' : 'no';
	}
}
