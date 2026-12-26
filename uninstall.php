<?php
/**
 * Uninstall: remove data only if the user chose so in Settings > Advanced.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$cobw_settings = get_option( 'cobw_settings', array() );
if ( empty( $cobw_settings['delete_data'] ) || '1' !== $cobw_settings['delete_data'] ) {
	return;
}

// Products and orders.
foreach ( array( 'cobw_product', 'cobw_order' ) as $cobw_type ) {
	$cobw_ids = get_posts(
		array(
			'post_type'      => $cobw_type,
			'post_status'    => 'any',
			'posts_per_page' => -1,
			'fields'         => 'ids',
		)
	);
	foreach ( $cobw_ids as $cobw_id ) {
		wp_delete_post( $cobw_id, true );
	}
}

// Categories (taxonomy is not registered during uninstall, so query directly).
global $wpdb;
// phpcs:disable WordPress.DB.DirectDatabaseQuery
$cobw_terms = $wpdb->get_col( $wpdb->prepare( "SELECT term_id FROM {$wpdb->term_taxonomy} WHERE taxonomy = %s", 'cobw_category' ) );
foreach ( $cobw_terms as $cobw_term ) {
	$wpdb->delete( $wpdb->termmeta, array( 'term_id' => (int) $cobw_term ) );
	$wpdb->delete( $wpdb->term_relationships, array( 'term_taxonomy_id' => (int) $wpdb->get_var( $wpdb->prepare( "SELECT term_taxonomy_id FROM {$wpdb->term_taxonomy} WHERE term_id = %d AND taxonomy = %s", $cobw_term, 'cobw_category' ) ) ) );
	$wpdb->delete( $wpdb->term_taxonomy, array( 'term_id' => (int) $cobw_term, 'taxonomy' => 'cobw_category' ) );
	$wpdb->delete( $wpdb->terms, array( 'term_id' => (int) $cobw_term ) );
}
// phpcs:enable

delete_option( 'cobw_settings' );
delete_option( 'cobw_order_counter' );
delete_option( 'cobw_flush_rewrite' );
