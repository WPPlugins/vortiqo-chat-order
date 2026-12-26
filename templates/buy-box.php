<?php
/**
 * Options, quantity and order buttons for a product.
 *
 * Override: copy to yourtheme/vortiqo-chat-order/buy-box.php
 * Keep the data-cobw-* attributes: the script relies on them.
 *
 * @package Vortiqo_Chat_Order
 *
 * @var array $product Product data.
 * @var array $args    options, qty, add, order (bool), text (string).
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cobw_js       = cobw_product_js( $product );
$cobw_has_opts = ! empty( $product['options'] );
$cobw_uid      = 'cobw-' . $product['id'] . '-' . wp_rand( 1000, 99999 );
$cobw_stock    = cobw_stock_statuses();

$cobw_add_text = $args['text'] ? $args['text'] : cobw_label( 'label_add', __( 'Add to basket', 'vortiqo-chat-order' ) );
if ( $cobw_has_opts && ! $args['options'] && ! $args['text'] ) {
	$cobw_add_text = cobw_label( 'label_choose', __( 'Choose options', 'vortiqo-chat-order' ) );
}
$cobw_order_text = $args['text'] && ! $args['add'] ? $args['text'] : cobw_label( 'label_order_now', __( 'Order on WhatsApp', 'vortiqo-chat-order' ) );
?>
<div class="cobw-buy<?php echo $args['options'] ? ' cobw-buy--full' : ''; ?>" data-cobw-product="<?php echo esc_attr( wp_json_encode( $cobw_js ) ); ?>">

	<?php if ( $args['options'] && $cobw_has_opts ) : ?>
		<div class="cobw-options">
			<?php foreach ( $product['options'] as $cobw_i => $cobw_group ) : ?>
				<div class="cobw-field">
					<label for="<?php echo esc_attr( $cobw_uid . '-o' . $cobw_i ); ?>"><?php echo esc_html( $cobw_group['name'] ); ?><?php echo $cobw_group['required'] ? ' <span class="cobw-req" aria-hidden="true">*</span>' : ''; ?></label>
					<select id="<?php echo esc_attr( $cobw_uid . '-o' . $cobw_i ); ?>" data-cobw-option="<?php echo esc_attr( $cobw_i ); ?>" <?php echo $cobw_group['required'] ? 'required aria-required="true"' : ''; ?>>
						<option value=""><?php echo $cobw_group['required'] ? esc_html__( 'Select…', 'vortiqo-chat-order' ) : esc_html__( 'None', 'vortiqo-chat-order' ); ?></option>
						<?php foreach ( $cobw_group['values'] as $cobw_v ) : ?>
							<option value="<?php echo esc_attr( $cobw_v['label'] ); ?>">
								<?php
								echo esc_html( $cobw_v['label'] );
								if ( 0.0 !== (float) $cobw_v['add'] && '' !== $product['price'] ) {
									echo esc_html( ' (' . ( $cobw_v['add'] > 0 ? '+' : '−' ) . cobw_format_price( abs( $cobw_v['add'] ) ) . ')' );
								}
								?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>

	<?php if ( $product['can_order'] ) : ?>
		<div class="cobw-buy__row">
			<?php if ( $args['qty'] ) : ?>
				<div class="cobw-qty" data-cobw-qty-wrap>
					<button type="button" class="cobw-qty__btn" data-cobw-step="-1" aria-label="<?php esc_attr_e( 'Decrease quantity', 'vortiqo-chat-order' ); ?>">−</button>
					<label class="screen-reader-text cobw-sr" for="<?php echo esc_attr( $cobw_uid . '-qty' ); ?>"><?php esc_html_e( 'Quantity', 'vortiqo-chat-order' ); ?></label>
					<input type="number" id="<?php echo esc_attr( $cobw_uid . '-qty' ); ?>" class="cobw-qty__input" data-cobw-qty value="<?php echo esc_attr( $product['min_qty'] ); ?>" min="<?php echo esc_attr( $product['min_qty'] ); ?>" <?php echo $product['max_qty'] ? 'max="' . esc_attr( $product['max_qty'] ) . '"' : ''; ?> step="1" inputmode="numeric" />
					<button type="button" class="cobw-qty__btn" data-cobw-step="1" aria-label="<?php esc_attr_e( 'Increase quantity', 'vortiqo-chat-order' ); ?>">+</button>
				</div>
			<?php endif; ?>

			<?php if ( $args['add'] && '1' === cobw_opt( 'enable_basket' ) ) : ?>
				<button type="button" class="<?php echo esc_attr( COBW_Frontend::btn_class( 'cobw-btn--primary' ) ); ?>" data-cobw-action="add">
					<?php echo wp_kses( cobw_icon( 'basket' ), cobw_allowed_html() ); ?>
					<span><?php echo esc_html( $cobw_add_text ); ?></span>
				</button>
			<?php endif; ?>

			<?php if ( $args['order'] ) : ?>
				<button type="button" class="<?php echo esc_attr( COBW_Frontend::btn_class( 'cobw-btn--wa' ) ); ?>" data-cobw-action="order">
					<?php echo wp_kses( cobw_icon( 'whatsapp' ), cobw_allowed_html() ); ?>
					<span><?php echo esc_html( $cobw_order_text ); ?></span>
				</button>
			<?php endif; ?>
		</div>
	<?php else : ?>
		<p class="cobw-stock-note"><?php echo esc_html( cobw_label( 'label_out_of_stock', $cobw_stock['outofstock'] ) ); ?></p>
	<?php endif; ?>
</div>
