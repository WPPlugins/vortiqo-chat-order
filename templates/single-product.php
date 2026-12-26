<?php
/**
 * Single product (product page content, or [cobw_product]).
 *
 * Override: copy to yourtheme/vortiqo-chat-order/single-product.php
 *
 * @package Vortiqo_Chat_Order
 *
 * @var array  $product      Product data.
 * @var string $content      Description HTML.
 * @var bool   $is_page      True on the product's own page.
 * @var array  $related      Related products.
 * @var string $layout       columns|stacked.
 * @var string $catalog_link Catalog page URL or ''.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$cobw_stock_labels = cobw_stock_statuses();
$cobw_post         = get_post( $product['id'] );
$cobw_short        = ( $cobw_post && has_excerpt( $cobw_post ) ) ? get_the_excerpt( $cobw_post ) : '';
$cobw_title_tag    = $is_page ? '' : tag_escape( apply_filters( 'cobw_product_title_tag', 'h2' ) );
?>
<div class="cobw-root cobw-single cobw-single--<?php echo esc_attr( $layout ); ?>">

	<?php if ( $is_page && $catalog_link ) : ?>
		<p class="cobw-back"><a href="<?php echo esc_url( $catalog_link ); ?>">&larr; <?php esc_html_e( 'Back to catalog', 'vortiqo-chat-order' ); ?></a></p>
	<?php endif; ?>

	<div class="cobw-single__grid">
		<div class="cobw-gallery-view" data-cobw-gallery>
			<div class="cobw-gallery-view__main">
				<?php
				if ( $product['image_id'] ) {
					echo wp_get_attachment_image(
						$product['image_id'],
						'large',
						false,
						array(
							'class'         => 'cobw-gallery-view__img',
							'data-cobw-main' => '1',
							'alt'           => esc_attr( $product['name'] ),
						)
					);
				} else {
					echo '<span class="cobw-card__placeholder" aria-hidden="true"></span>';
				}
				?>
				<?php if ( $product['badge'] ) : ?>
					<div class="cobw-badges"><span class="cobw-badge"><?php echo esc_html( $product['badge'] ); ?></span></div>
				<?php endif; ?>
			</div>

			<?php if ( count( $product['image_ids'] ) > 1 ) : ?>
				<ul class="cobw-gallery-view__thumbs">
					<?php foreach ( $product['image_ids'] as $cobw_n => $cobw_img ) : ?>
						<?php
						$cobw_large = wp_get_attachment_image_src( $cobw_img, 'large' );
						if ( ! $cobw_large ) {
							continue;
						}
						?>
						<li>
							<button type="button" class="cobw-thumb<?php echo 0 === $cobw_n ? ' is-active' : ''; ?>" data-cobw-thumb="<?php echo esc_url( $cobw_large[0] ); ?>" data-cobw-srcset="<?php echo esc_attr( (string) wp_get_attachment_image_srcset( $cobw_img, 'large' ) ); ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d image number */ __( 'Show image %d', 'vortiqo-chat-order' ), $cobw_n + 1 ) ); ?>" <?php echo 0 === $cobw_n ? 'aria-current="true"' : ''; ?>>
								<?php echo wp_get_attachment_image( $cobw_img, 'thumbnail', false, array( 'alt' => '' ) ); ?>
							</button>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php endif; ?>
		</div>

		<div class="cobw-single__summary">
			<?php if ( $cobw_title_tag ) : ?>
				<<?php echo esc_attr( $cobw_title_tag ); ?> class="cobw-single__title">
					<?php if ( $product['url'] ) : ?>
						<a href="<?php echo esc_url( $product['url'] ); ?>"><?php echo esc_html( $product['name'] ); ?></a>
					<?php else : ?>
						<?php echo esc_html( $product['name'] ); ?>
					<?php endif; ?>
				</<?php echo esc_attr( $cobw_title_tag ); ?>>
			<?php endif; ?>

			<?php if ( $product['terms'] ) : ?>
				<p class="cobw-single__cats">
					<?php
					$cobw_links = array();
					foreach ( $product['terms'] as $cobw_term ) {
						$cobw_links[] = '<a href="' . esc_url( COBW_Frontend::category_url( $cobw_term ) ) . '">' . esc_html( $cobw_term->name ) . '</a>';
					}
					echo wp_kses_post( implode( ', ', $cobw_links ) );
					?>
				</p>
			<?php endif; ?>

			<?php if ( '1' === cobw_opt( 'show_price' ) ) : ?>
				<div class="cobw-single__price"><?php echo wp_kses_post( cobw_price_html( $product ) ); ?></div>
			<?php endif; ?>

			<ul class="cobw-meta-list">
				<li class="cobw-stock cobw-stock--<?php echo esc_attr( $product['stock'] ); ?>"><?php echo esc_html( 'outofstock' === $product['stock'] ? cobw_label( 'label_out_of_stock', $cobw_stock_labels['outofstock'] ) : $cobw_stock_labels[ $product['stock'] ] ); ?></li>
				<?php if ( $product['sku'] ) : ?>
					<li><?php echo esc_html( sprintf( /* translators: %s SKU */ __( 'Code: %s', 'vortiqo-chat-order' ), $product['sku'] ) ); ?></li>
				<?php endif; ?>
			</ul>

			<?php if ( $cobw_short ) : ?>
				<div class="cobw-single__short"><?php echo wp_kses_post( wpautop( $cobw_short ) ); ?></div>
			<?php endif; ?>

			<?php
			echo wp_kses( COBW_Frontend::buy_box( $product ), cobw_allowed_html() );
			?>

			<?php do_action( 'cobw_single_after_buttons', $product ); ?>
		</div>
	</div>

	<?php if ( '' !== trim( wp_strip_all_tags( (string) $content, true ) ) || false !== strpos( (string) $content, '<img' ) ) : ?>
		<div class="cobw-single__desc">
			<?php if ( ! $is_page ) : ?>
				<h3 class="cobw-section-title"><?php esc_html_e( 'Description', 'vortiqo-chat-order' ); ?></h3>
			<?php endif; ?>
			<?php echo wp_kses( $content, cobw_allowed_html() ); ?>
		</div>
	<?php endif; ?>

	<?php if ( $related ) : ?>
		<section class="cobw-related cobw-catalog">
			<h2 class="cobw-section-title"><?php esc_html_e( 'You may also like', 'vortiqo-chat-order' ); ?></h2>
			<ul class="cobw-grid">
				<?php
				foreach ( $related as $cobw_rel ) {
					echo wp_kses( COBW_Frontend::card( $cobw_rel ), cobw_allowed_html() );
				}
				?>
			</ul>
		</section>
	<?php endif; ?>
</div>
