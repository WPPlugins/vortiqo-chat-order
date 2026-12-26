<?php
/**
 * Catalog template.
 *
 * Override: copy to yourtheme/vortiqo-chat-order/catalog.php
 *
 * @package Vortiqo_Chat_Order
 *
 * @var array  $products    Products.
 * @var array  $categories  WP_Term list for the filter.
 * @var bool   $show_search Show search.
 * @var bool   $show_filter Show filter.
 * @var bool   $show_sort   Show sort.
 * @var string $current_cat Current category slug.
 * @var string $search      Search text.
 * @var string $orderby     Current sort.
 * @var array  $sorts       Sort options.
 * @var string $base_url    Catalog URL without filters.
 * @var string $pagination  Pagination HTML.
 * @var string $style       Inline CSS variables.
 * @var string $class       Extra class.
 * @var int    $found       Number of products found.
 * @var bool   $filtered    Whether visitor filters are active.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Keep other query args (e.g. ?page_id=) when submitting the toolbar form.
$cobw_hidden = array();
$cobw_query  = wp_parse_url( $base_url, PHP_URL_QUERY );
if ( $cobw_query ) {
	wp_parse_str( $cobw_query, $cobw_hidden );
}
$cobw_action = strtok( $base_url, '?' );
?>
<div class="cobw-root cobw-catalog <?php echo esc_attr( $class ); ?>" style="<?php echo esc_attr( $style ); ?>">

	<?php do_action( 'cobw_before_catalog' ); ?>

	<?php if ( $show_search || $show_sort ) : ?>
		<form class="cobw-toolbar" method="get" action="<?php echo esc_url( $cobw_action ); ?>" role="search">
			<?php
			foreach ( $cobw_hidden as $cobw_k => $cobw_v ) {
				if ( is_scalar( $cobw_v ) ) {
					printf( '<input type="hidden" name="%s" value="%s" />', esc_attr( $cobw_k ), esc_attr( $cobw_v ) );
				}
			}
			if ( $current_cat ) {
				printf( '<input type="hidden" name="cobw_cat" value="%s" />', esc_attr( $current_cat ) );
			}
			?>
			<?php if ( $show_search ) : ?>
				<div class="cobw-search">
					<label class="screen-reader-text cobw-sr" for="cobw-q-<?php echo esc_attr( md5( $style . $class ) ); ?>"><?php esc_html_e( 'Search products', 'vortiqo-chat-order' ); ?></label>
					<input type="search" id="cobw-q-<?php echo esc_attr( md5( $style . $class ) ); ?>" name="cobw_q" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search products…', 'vortiqo-chat-order' ); ?>" />
					<button type="submit" class="cobw-search__btn" aria-label="<?php esc_attr_e( 'Search', 'vortiqo-chat-order' ); ?>"><?php echo wp_kses( cobw_icon( 'search' ), cobw_allowed_html() ); ?></button>
				</div>
			<?php endif; ?>

			<?php if ( $show_sort ) : ?>
				<div class="cobw-sort">
					<label class="screen-reader-text cobw-sr" for="cobw-sort-<?php echo esc_attr( md5( $style . $class ) ); ?>"><?php esc_html_e( 'Sort products', 'vortiqo-chat-order' ); ?></label>
					<select id="cobw-sort-<?php echo esc_attr( md5( $style . $class ) ); ?>" name="cobw_sort" data-cobw-autosubmit>
						<?php foreach ( $sorts as $cobw_key => $cobw_label ) : ?>
							<option value="<?php echo esc_attr( $cobw_key ); ?>" <?php selected( $orderby, $cobw_key ); ?>><?php echo esc_html( $cobw_label ); ?></option>
						<?php endforeach; ?>
					</select>
					<button type="submit" data-cobw-nojs><?php esc_html_e( 'Apply', 'vortiqo-chat-order' ); ?></button>
				</div>
			<?php endif; ?>
		</form>
	<?php endif; ?>

	<?php if ( $show_filter ) : ?>
		<nav class="cobw-filter" aria-label="<?php esc_attr_e( 'Product categories', 'vortiqo-chat-order' ); ?>">
			<ul>
				<li><a href="<?php echo esc_url( add_query_arg( array( 'cobw_q' => $search ? $search : false ), $base_url ) ); ?>" class="cobw-pill<?php echo '' === $current_cat ? ' is-active' : ''; ?>" <?php echo '' === $current_cat ? 'aria-current="true"' : ''; ?>><?php esc_html_e( 'All', 'vortiqo-chat-order' ); ?></a></li>
				<?php foreach ( $categories as $cobw_term ) : ?>
					<li><a href="<?php echo esc_url( add_query_arg( array( 'cobw_cat' => $cobw_term->slug, 'cobw_q' => $search ? $search : false ), $base_url ) ); ?>" class="cobw-pill<?php echo $current_cat === $cobw_term->slug ? ' is-active' : ''; ?>" <?php echo $current_cat === $cobw_term->slug ? 'aria-current="true"' : ''; ?>><?php echo esc_html( $cobw_term->name ); ?></a></li>
				<?php endforeach; ?>
			</ul>
		</nav>
	<?php endif; ?>

	<?php if ( $filtered ) : ?>
		<p class="cobw-results">
			<?php
			/* translators: %d number of products */
			echo esc_html( sprintf( _n( '%d product found', '%d products found', $found, 'vortiqo-chat-order' ), $found ) );
			?>
			<a href="<?php echo esc_url( $base_url ); ?>"><?php esc_html_e( 'Clear filters', 'vortiqo-chat-order' ); ?></a>
		</p>
	<?php endif; ?>

	<?php if ( $products ) : ?>
		<ul class="cobw-grid">
			<?php
			foreach ( $products as $cobw_product ) {
				echo wp_kses( COBW_Frontend::card( $cobw_product ), cobw_allowed_html() );
			}
			?>
		</ul>
	<?php else : ?>
		<p class="cobw-empty"><?php esc_html_e( 'No products found.', 'vortiqo-chat-order' ); ?></p>
	<?php endif; ?>

	<?php if ( $pagination ) : ?>
		<nav class="cobw-pagination" aria-label="<?php esc_attr_e( 'Catalog pages', 'vortiqo-chat-order' ); ?>">
			<?php echo wp_kses_post( $pagination ); ?>
		</nav>
	<?php endif; ?>

	<?php do_action( 'cobw_after_catalog' ); ?>
</div>
