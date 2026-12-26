<?php
/**
 * Floating basket button, basket panel, options popup and notices (printed in the footer).
 *
 * Override: copy to yourtheme/vortiqo-chat-order/basket-drawer.php
 * Keep the data-cobw-* attributes: the script relies on them.
 *
 * @package Vortiqo_Chat_Order
 *
 * @var bool   $show_fab    Show floating button.
 * @var string $fab_side    left|right.
 * @var string $drawer_side left|right.
 * @var bool   $basket      Basket enabled.
 * @var bool   $only_items  Show button only when basket has items.
 * @var string $title       Basket title.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cobw-root cobw-footer">
	<?php if ( $show_fab ) : ?>
		<button type="button" class="cobw-fab cobw-fab--<?php echo esc_attr( $fab_side ); ?>" data-cobw-open data-cobw-fab <?php echo $only_items ? 'data-cobw-only-items hidden' : ''; ?> aria-haspopup="dialog">
			<?php echo wp_kses( cobw_icon( 'basket' ), cobw_allowed_html() ); ?>
			<span class="cobw-sr"><?php echo esc_html( $title ); ?></span>
			<span class="cobw-count" data-cobw-count>0</span>
		</button>
	<?php endif; ?>

	<?php if ( $basket ) : ?>
		<div class="cobw-overlay" data-cobw-overlay hidden></div>
		<div class="cobw-drawer cobw-drawer--<?php echo esc_attr( $drawer_side ); ?>" data-cobw-drawer role="dialog" aria-modal="true" aria-labelledby="cobw-drawer-title" hidden>
			<div class="cobw-drawer__head">
				<h2 id="cobw-drawer-title" class="cobw-drawer__title"><?php echo esc_html( $title ); ?></h2>
				<button type="button" class="cobw-icon-btn" data-cobw-close aria-label="<?php esc_attr_e( 'Close', 'vortiqo-chat-order' ); ?>"><?php echo wp_kses( cobw_icon( 'close' ), cobw_allowed_html() ); ?></button>
			</div>
			<div class="cobw-drawer__body" data-cobw-basket="drawer"></div>
		</div>
	<?php endif; ?>

	<div class="cobw-modal" data-cobw-modal role="dialog" aria-modal="true" aria-labelledby="cobw-modal-title" hidden>
		<div class="cobw-modal__box">
			<button type="button" class="cobw-icon-btn cobw-modal__close" data-cobw-modal-close aria-label="<?php esc_attr_e( 'Close', 'vortiqo-chat-order' ); ?>"><?php echo wp_kses( cobw_icon( 'close' ), cobw_allowed_html() ); ?></button>
			<div data-cobw-modal-body></div>
		</div>
	</div>

	<div class="cobw-toast" data-cobw-toast role="status" aria-live="polite"></div>
</div>
