<?php
/**
 * Product card in the catalog grid.
 *
 * Override: copy to yourtheme/vortiqo-chat-order/product-card.php
 *
 * @package Vortiqo_Chat_Order
 *
 * @var array $product Product data.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cobw_tag    = tag_escape( apply_filters( 'cobw_card_title_tag', 'h3' ) );
$cobw_url    = $product['url'];
$cobw_save   = ( $product['on_sale'] && (float) $product['regular'] > 0 ) ? round( 100 - ( (float) $product['sale'] / (float) $product['regular'] * 100 ) ) : 0;
$cobw_stock  = cobw_stock_statuses();
$cobw_card   = 'cobw-card cobw-card--' . cobw_opt( 'card_style' ) . ( $product['can_order'] ? '' : ' is-out-of-stock' );
?>
<li class="<?php echo esc_attr( $cobw_card ); ?>">
	<div class="cobw-card__media">
		<?php if ( $cobw_url ) : ?>
			<a href="<?php echo esc_url( $cobw_url ); ?>" tabindex="-1" aria-hidden="true">
		<?php endif; ?>
		<?php
		if ( $product['image_id'] ) {
			echo wp_get_attachment_image(
				$product['image_id'],
				cobw_opt( 'image_size' ),
				false,
				array(
					'class'   => 'cobw-card__img',
					'loading' => 'lazy',
					'alt'     => esc_attr( $product['name'] ),
				)
			);
		} else {
			echo '<span class="cobw-card__placeholder" aria-hidden="true"></span>';
		}
		?>
		<?php if ( $cobw_url ) : ?>
			</a>
		<?php endif; ?>

		<div class="cobw-badges">
			<?php if ( $cobw_save > 0 ) : ?>
				<span class="cobw-badge cobw-badge--sale">-<?php echo esc_html( $cobw_save ); ?>%</span>
			<?php endif; ?>
			<?php if ( $product['badge'] ) : ?>
				<span class="cobw-badge"><?php echo esc_html( $product['badge'] ); ?></span>
			<?php endif; ?>
			<?php if ( ! $product['can_order'] ) : ?>
				<span class="cobw-badge cobw-badge--out"><?php echo esc_html( cobw_label( 'label_out_of_stock', $cobw_stock['outofstock'] ) ); ?></span>
			<?php endif; ?>
		</div>
	</div>

	<div class="cobw-card__body">
		<?php if ( '1' === cobw_opt( 'show_category' ) && $product['terms'] ) : ?>
			<span class="cobw-card__cat"><?php echo esc_html( $product['terms'][0]->name ); ?></span>
		<?php endif; ?>

		<<?php echo esc_attr( $cobw_tag ); ?> class="cobw-card__title">
			<?php if ( $cobw_url ) : ?>
				<a href="<?php echo esc_url( $cobw_url ); ?>"><?php echo esc_html( $product['name'] ); ?></a>
			<?php else : ?>
				<?php echo esc_html( $product['name'] ); ?>
			<?php endif; ?>
		</<?php echo esc_attr( $cobw_tag ); ?>>

		<?php if ( '1' === cobw_opt( 'show_sku' ) && $product['sku'] ) : ?>
			<span class="cobw-card__sku"><?php echo esc_html( sprintf( /* translators: %s SKU */ __( 'Code: %s', 'vortiqo-chat-order' ), $product['sku'] ) ); ?></span>
		<?php endif; ?>

		<?php if ( '1' === cobw_opt( 'show_excerpt' ) && $product['excerpt'] ) : ?>
			<p class="cobw-card__excerpt"><?php echo esc_html( $product['excerpt'] ); ?></p>
		<?php endif; ?>

		<?php if ( '1' === cobw_opt( 'show_price' ) ) : ?>
			<div class="cobw-card__price"><?php echo wp_kses_post( cobw_price_html( $product ) ); ?></div>
		<?php endif; ?>

		<div class="cobw-card__actions">
			<?php
			echo wp_kses( COBW_Frontend::buy_box(
				$product,
				array(
					'options' => false,
					'qty'     => false,
					'add'     => '1' === cobw_opt( 'enable_basket' ),
					'order'   => '1' === cobw_opt( 'card_order_now' ) || '1' !== cobw_opt( 'enable_basket' ),
				)
			), cobw_allowed_html() );
			?>
		</div>
	</div>
</li>
