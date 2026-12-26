<?php
/**
 * Category archive for classic themes (used when no catalog page is set).
 *
 * Override: copy to yourtheme/vortiqo-chat-order/taxonomy-cobw_category.php
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

get_header();

$cobw_term = get_queried_object();
?>
<main id="primary" class="site-main cobw-archive">
	<div class="cobw-archive__inner">
		<header class="page-header cobw-archive__header">
			<h1 class="page-title"><?php echo esc_html( $cobw_term->name ); ?></h1>
			<?php if ( ! empty( $cobw_term->description ) ) : ?>
				<div class="archive-description"><?php echo wp_kses_post( wpautop( $cobw_term->description ) ); ?></div>
			<?php endif; ?>
		</header>
		<?php echo do_shortcode( '[cobw_catalog category="' . esc_attr( $cobw_term->slug ) . '"]' ); ?>
	</div>
</main>
<?php
get_footer();
