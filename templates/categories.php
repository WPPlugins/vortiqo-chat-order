<?php
/**
 * Category grid for [cobw_categories].
 *
 * Override: copy to yourtheme/vortiqo-chat-order/categories.php
 *
 * @package Vortiqo_Chat_Order
 *
 * @var WP_Term[] $terms      Terms.
 * @var int       $columns    Columns.
 * @var bool      $show_count Show product count.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="cobw-root cobw-cats" style="<?php echo esc_attr( '--cobw-cols:' . (int) $columns . ';' ); ?>">
	<ul class="cobw-grid cobw-grid--cats">
		<?php foreach ( $terms as $cobw_term ) : ?>
			<?php
			$cobw_img = (int) get_term_meta( $cobw_term->term_id, 'cobw_image', true );
			if ( ! $cobw_img ) {
				$cobw_first = get_posts(
					array(
						'post_type'      => 'cobw_product',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'no_found_rows'  => true,
						'meta_key'       => '_thumbnail_id', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'tax_query'      => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query
							array(
								'taxonomy' => 'cobw_category',
								'terms'    => $cobw_term->term_id,
							),
						),
					)
				);
				$cobw_img   = $cobw_first ? (int) get_post_thumbnail_id( $cobw_first[0] ) : 0;
			}
			?>
			<li class="cobw-cat-card cobw-card--<?php echo esc_attr( cobw_opt( 'card_style' ) ); ?>">
				<a href="<?php echo esc_url( COBW_Frontend::category_url( $cobw_term ) ); ?>">
					<span class="cobw-card__media">
						<?php
						if ( $cobw_img ) {
							echo wp_get_attachment_image( $cobw_img, cobw_opt( 'image_size' ), false, array( 'class' => 'cobw-card__img', 'alt' => '', 'loading' => 'lazy' ) );
						} else {
							echo '<span class="cobw-card__placeholder" aria-hidden="true"></span>';
						}
						?>
					</span>
					<span class="cobw-cat-card__name"><?php echo esc_html( $cobw_term->name ); ?></span>
					<?php if ( $show_count ) : ?>
						<span class="cobw-cat-card__count">
							<?php
							/* translators: %d number of products */
							echo esc_html( sprintf( _n( '%d product', '%d products', $cobw_term->count, 'vortiqo-chat-order' ), $cobw_term->count ) );
							?>
						</span>
					<?php endif; ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</div>
