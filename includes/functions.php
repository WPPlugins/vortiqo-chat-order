<?php
/**
 * Helper functions.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Get a setting.
 *
 * @param string $key Key.
 * @return mixed
 */
function cobw_opt( $key ) {
	return COBW_Settings::get( $key );
}

/**
 * Sort options.
 *
 * @return array
 */
function cobw_sort_options() {
	return array(
		'menu_order' => __( 'Default order', 'vortiqo-chat-order' ),
		'date'       => __( 'Newest first', 'vortiqo-chat-order' ),
		'price_asc'  => __( 'Price: low to high', 'vortiqo-chat-order' ),
		'price_desc' => __( 'Price: high to low', 'vortiqo-chat-order' ),
		'title'      => __( 'Name: A to Z', 'vortiqo-chat-order' ),
	);
}

/**
 * Stock statuses.
 *
 * @return array
 */
function cobw_stock_statuses() {
	return array(
		'instock'    => __( 'In stock', 'vortiqo-chat-order' ),
		'outofstock' => __( 'Out of stock', 'vortiqo-chat-order' ),
		'preorder'   => __( 'Made to order', 'vortiqo-chat-order' ),
	);
}

/**
 * Sanitize a price. Returns '' for empty, otherwise a numeric string.
 *
 * @param mixed $value Value.
 * @return string
 */
function cobw_sanitize_price( $value ) {
	if ( null === $value || '' === $value || is_array( $value ) ) {
		return '';
	}
	$had_text = (bool) preg_match( '/[a-z]/i', (string) $value );
	$value    = preg_replace( '/[^0-9.,]/', '', (string) $value );
	if ( $had_text ) {
		// "Rs. 3999" should not become ".3999".
		$value = ltrim( $value, '.,' );
	}
	if ( false !== strpos( $value, ',' ) && false !== strpos( $value, '.' ) ) {
		// Both used: the last one is the decimal mark (1,250.50 or 1.250,50).
		if ( strrpos( $value, ',' ) > strrpos( $value, '.' ) ) {
			$value = str_replace( array( '.', ',' ), array( '', '.' ), $value );
		} else {
			$value = str_replace( ',', '', $value );
		}
	} elseif ( false !== strpos( $value, ',' ) ) {
		// Only commas: "2,5" is a decimal, "1,250" or "1,250,000" are thousands.
		$value = preg_match( '/^\d{1,3}(,\d{3})+$/', $value ) ? str_replace( ',', '', $value ) : str_replace( ',', '.', $value );
	}
	if ( '' === $value || ! is_numeric( $value ) ) {
		return '';
	}
	return (string) round( (float) $value, 4 );
}

/**
 * Sanitize a phone number to digits only.
 *
 * @param mixed $value Value.
 * @return string
 */
function cobw_sanitize_phone( $value ) {
	$value = is_scalar( $value ) ? (string) $value : '';
	$value = preg_replace( '/\D+/', '', $value );
	// Remove international 00 prefix.
	if ( 0 === strpos( $value, '00' ) ) {
		$value = substr( $value, 2 );
	}
	return substr( $value, 0, 20 );
}

/**
 * Format a price as plain text with currency.
 *
 * @param float|string $amount Amount.
 * @return string
 */
function cobw_format_price( $amount ) {
	$decimals = (int) cobw_opt( 'decimals' );
	$number   = number_format( (float) $amount, $decimals, (string) cobw_opt( 'decimal_sep' ), (string) cobw_opt( 'thousand_sep' ) );
	$symbol   = (string) cobw_opt( 'currency_symbol' );

	switch ( cobw_opt( 'currency_position' ) ) {
		case 'after':
			$out = $number . $symbol;
			break;
		case 'after_space':
			$out = $number . ' ' . $symbol;
			break;
		case 'before_space':
			$out = $symbol . ' ' . $number;
			break;
		case 'before':
		default:
			$out = $symbol . $number;
			break;
	}

	/**
	 * Filter a formatted price.
	 *
	 * @param string $out    Formatted price.
	 * @param float  $amount Amount.
	 */
	return apply_filters( 'cobw_format_price', $out, (float) $amount );
}

/**
 * WhatsApp numbers.
 *
 * @return array
 */
function cobw_get_agents() {
	$agents = cobw_opt( 'agents' );
	$out    = array();
	if ( is_array( $agents ) ) {
		foreach ( $agents as $agent ) {
			if ( ! empty( $agent['number'] ) ) {
				$out[] = array(
					'label'  => isset( $agent['label'] ) ? $agent['label'] : '',
					'number' => cobw_sanitize_phone( $agent['number'] ),
				);
			}
		}
	}
	return apply_filters( 'cobw_agents', $out );
}

/**
 * A customizable text label.
 *
 * @param string $key      Setting key.
 * @param string $fallback Translated default.
 * @return string
 */
function cobw_label( $key, $fallback ) {
	$value = cobw_opt( $key );
	return ( is_string( $value ) && '' !== trim( $value ) ) ? $value : $fallback;
}

/**
 * Parse product options stored in meta into a clean structure.
 *
 * Stored: array( array( 'name' => 'Size', 'values' => "Small\nLarge | +200" ) ).
 *
 * @param mixed $raw Raw meta.
 * @return array
 */
function cobw_parse_options( $raw ) {
	$out = array();
	if ( ! is_array( $raw ) ) {
		return $out;
	}
	foreach ( $raw as $group ) {
		$name = isset( $group['name'] ) ? trim( (string) $group['name'] ) : '';
		if ( '' === $name ) {
			continue;
		}
		$values = array();
		$text   = isset( $group['values'] ) ? trim( (string) $group['values'] ) : '';
		// One value per line, or comma separated on a single line.
		$lines = preg_match( '/[\r\n]/', $text ) ? preg_split( '/[\r\n]+/', $text ) : explode( ',', $text );
		foreach ( $lines as $line ) {
			$line = trim( $line );
			if ( '' === $line ) {
				continue;
			}
			$add   = 0;
			$parts = explode( '|', $line, 2 );
			$label = trim( $parts[0] );
			if ( isset( $parts[1] ) ) {
				$mod = str_replace( array( ' ', ',' ), array( '', '.' ), $parts[1] );
				if ( is_numeric( $mod ) ) {
					$add = (float) $mod;
				}
			}
			if ( '' !== $label ) {
				$values[] = array(
					'label' => $label,
					'add'   => $add,
				);
			}
		}
		if ( $values ) {
			$out[] = array(
				'name'     => $name,
				'required' => ! isset( $group['required'] ) || '1' === (string) $group['required'],
				'values'   => $values,
			);
		}
	}
	return $out;
}

/**
 * Get product data as an array.
 *
 * @param int|WP_Post $post Post.
 * @return array|null
 */
function cobw_get_product( $post ) {
	$post = get_post( $post );
	if ( ! $post || 'cobw_product' !== $post->post_type ) {
		return null;
	}

	$id      = $post->ID;
	$regular = cobw_sanitize_price( get_post_meta( $id, '_cobw_price', true ) );
	$sale    = cobw_sanitize_price( get_post_meta( $id, '_cobw_sale_price', true ) );
	$on_sale = '' !== $sale && '' !== $regular && (float) $sale < (float) $regular;
	$active  = $on_sale ? $sale : $regular;
	if ( '' === $regular && '' !== $sale ) {
		$active = $sale;
	}
	$stock = get_post_meta( $id, '_cobw_stock', true );
	$stock = array_key_exists( (string) $stock, cobw_stock_statuses() ) ? $stock : 'instock';

	$gallery = get_post_meta( $id, '_cobw_gallery', true );
	$gallery = is_array( $gallery ) ? array_values( array_filter( array_map( 'absint', $gallery ) ) ) : array();
	$thumb   = (int) get_post_thumbnail_id( $id );
	$images  = $thumb ? array_merge( array( $thumb ), array_diff( $gallery, array( $thumb ) ) ) : $gallery;

	$terms = get_the_terms( $id, 'cobw_category' );
	$terms = is_array( $terms ) ? $terms : array();

	$min_qty = max( 1, (int) get_post_meta( $id, '_cobw_min_qty', true ) );
	$max_qty = (int) get_post_meta( $id, '_cobw_max_qty', true );

	$data = array(
		'id'         => $id,
		'name'       => get_the_title( $post ),
		'url'        => cobw_opt( 'single_pages' ) === '1' ? get_permalink( $post ) : '',
		'regular'    => $regular,
		'sale'       => $sale,
		'price'      => $active,
		'on_sale'    => $on_sale,
		'sku'        => (string) get_post_meta( $id, '_cobw_sku', true ),
		'stock'      => $stock,
		'badge'      => (string) get_post_meta( $id, '_cobw_badge', true ),
		'featured'   => '1' === get_post_meta( $id, '_cobw_featured', true ),
		'options'    => cobw_parse_options( get_post_meta( $id, '_cobw_options', true ) ),
		'image_ids'  => $images,
		'image_id'   => $images ? $images[0] : 0,
		'terms'      => $terms,
		'excerpt'    => has_excerpt( $post ) ? get_the_excerpt( $post ) : wp_trim_words( wp_strip_all_tags( strip_shortcodes( $post->post_content ) ), 18 ),
		'min_qty'    => $min_qty,
		'max_qty'    => $max_qty > 0 ? max( $min_qty, $max_qty ) : 0,
		'can_order'  => 'outofstock' !== $stock,
	);

	/**
	 * Filter product data.
	 *
	 * @param array   $data Product data.
	 * @param WP_Post $post Post.
	 */
	return apply_filters( 'cobw_product_data', $data, $post );
}

/**
 * Data passed to JavaScript for one product (on buttons).
 *
 * @param array $p Product data.
 * @return array
 */
function cobw_product_js( $p ) {
	$img = $p['image_id'] ? wp_get_attachment_image_url( $p['image_id'], 'thumbnail' ) : '';
	return array(
		'id'      => $p['id'],
		'name'    => html_entity_decode( $p['name'], ENT_QUOTES, 'UTF-8' ),
		'price'   => '' === $p['price'] ? null : (float) $p['price'],
		'sku'     => $p['sku'],
		'url'     => $p['url'] ? $p['url'] : '',
		'image'   => $img ? $img : '',
		'options' => $p['options'],
		'min'     => $p['min_qty'],
		'max'     => $p['max_qty'],
	);
}

/**
 * Price HTML for a product.
 *
 * @param array $p Product data.
 * @return string
 */
function cobw_price_html( $p ) {
	if ( '' === $p['price'] ) {
		$html = '<span class="cobw-price cobw-price--request">' . esc_html( cobw_label( 'label_price_request', __( 'Price on request', 'vortiqo-chat-order' ) ) ) . '</span>';
	} elseif ( $p['on_sale'] ) {
		$html = '<span class="cobw-price"><del class="cobw-price__old" aria-label="' . esc_attr__( 'Original price', 'vortiqo-chat-order' ) . '">' . esc_html( cobw_format_price( $p['regular'] ) ) . '</del> <ins class="cobw-price__now">' . esc_html( cobw_format_price( $p['sale'] ) ) . '</ins></span>';
	} else {
		$html = '<span class="cobw-price"><span class="cobw-price__now">' . esc_html( cobw_format_price( $p['price'] ) ) . '</span></span>';
	}
	return apply_filters( 'cobw_price_html', $html, $p );
}

/**
 * Parse delivery zones.
 *
 * @return array List of array( 'name' => string, 'fee' => float ).
 */
function cobw_delivery_zones() {
	$raw   = (string) cobw_opt( 'delivery_zones' );
	$zones = array();
	foreach ( preg_split( '/[\r\n]+/', $raw ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts = explode( '|', $line, 2 );
		$name  = trim( $parts[0] );
		$fee   = isset( $parts[1] ) ? (float) cobw_sanitize_price( $parts[1] ) : (float) cobw_opt( 'delivery_fee' );
		if ( '' !== $name ) {
			$zones[] = array(
				'name' => $name,
				'fee'  => $fee,
			);
		}
	}
	return apply_filters( 'cobw_delivery_zones', $zones );
}

/**
 * Locate a template, allowing theme overrides in yourtheme/vortiqo-chat-order/.
 *
 * @param string $name Template file name.
 * @return string Path.
 */
function cobw_locate_template( $name ) {
	$name  = sanitize_file_name( $name );
	$found = locate_template( array( 'vortiqo-chat-order/' . $name ) );
	if ( ! $found ) {
		$found = COBW_PATH . 'templates/' . $name;
	}
	return apply_filters( 'cobw_locate_template', $found, $name );
}

/**
 * Render a template to a string.
 *
 * @param string $name Template file name.
 * @param array  $args Variables.
 * @return string
 */
function cobw_get_template_html( $name, $args = array() ) {
	$cobw_template_file = cobw_locate_template( $name );
	if ( ! file_exists( $cobw_template_file ) ) {
		return '';
	}
	$cobw_template_vars = $args;
	unset( $args, $name );
	ob_start();
	// Variables for the template.
	extract( $cobw_template_vars, EXTR_SKIP ); // phpcs:ignore WordPress.PHP.DontExtract.extract_extract
	include $cobw_template_file;
	return ob_get_clean();
}

/**
 * Fill a message template. Lines where every placeholder is empty are removed.
 *
 * @param string $template Template.
 * @param array  $vars     Placeholder => value (without braces).
 * @return string
 */
function cobw_fill_template( $template, $vars ) {
	$lines = preg_split( '/\r\n|\r|\n/', (string) $template );
	$out   = array();
	foreach ( $lines as $line ) {
		if ( preg_match_all( '/\{([a-z_]+)\}/', $line, $m ) ) {
			$has_value = false;
			foreach ( $m[1] as $ph ) {
				if ( isset( $vars[ $ph ] ) && '' !== trim( (string) $vars[ $ph ] ) ) {
					$has_value = true;
					break;
				}
			}
			if ( ! $has_value ) {
				continue;
			}
			$line = preg_replace_callback(
				'/\{([a-z_]+)\}/',
				function ( $match ) use ( $vars ) {
					return isset( $vars[ $match[1] ] ) ? (string) $vars[ $match[1] ] : $match[0];
				},
				$line
			);
		}
		$out[] = $line;
	}
	return trim( preg_replace( "/\n{3,}/", "\n\n", implode( "\n", $out ) ) );
}

/**
 * SVG icons (decorative).
 *
 * @param string $name Icon name.
 * @return string
 */
function cobw_icon( $name ) {
	$icons = array(
		'basket'   => '<svg class="cobw-icon" viewBox="0 0 24 24" width="24" height="24" aria-hidden="true" focusable="false"><path fill="currentColor" d="M7 18a2 2 0 1 0 0 4 2 2 0 0 0 0-4Zm10 0a2 2 0 1 0 0 4 2 2 0 0 0 0-4ZM5.2 4l.6 3H21l-2 8H7.3L4.4 2H1v2h2.6l2.9 13H19v-2H7.9l-.4-2H18.4l2.6-9H6.2L5.8 4H5.2Z"/></svg>',
		'whatsapp' => '<svg class="cobw-icon" viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" focusable="false"><path fill="currentColor" d="M12.04 2a9.9 9.9 0 0 0-8.5 14.98L2 22l5.17-1.5A9.93 9.93 0 1 0 12.04 2Zm0 18.1a8.2 8.2 0 0 1-4.2-1.15l-.3-.18-3.07.9.92-2.99-.2-.31A8.18 8.18 0 1 1 12.04 20.1Zm4.49-6.13c-.25-.12-1.46-.72-1.69-.8-.23-.08-.39-.12-.56.12-.16.25-.64.8-.78.97-.14.16-.29.18-.54.06a6.7 6.7 0 0 1-3.32-2.9c-.25-.43.25-.4.72-1.33.08-.16.04-.3-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.41-.56-.42h-.47a.9.9 0 0 0-.66.31 2.76 2.76 0 0 0-.86 2.05 4.8 4.8 0 0 0 1 2.55 10.96 10.96 0 0 0 4.2 3.7c1.56.68 2.18.74 2.96.62.48-.07 1.46-.6 1.67-1.18.2-.58.2-1.07.14-1.18-.06-.1-.22-.16-.47-.28Z"/></svg>',
		'close'    => '<svg class="cobw-icon" viewBox="0 0 24 24" width="22" height="22" aria-hidden="true" focusable="false"><path fill="currentColor" d="M18.3 5.7 12 12l6.3 6.3-1.4 1.4L10.6 13.4 4.3 19.7l-1.4-1.4L9.2 12 2.9 5.7l1.4-1.4 6.3 6.3 6.3-6.3 1.4 1.4Z"/></svg>',
		'search'   => '<svg class="cobw-icon" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true" focusable="false"><path fill="currentColor" d="M10 2a8 8 0 0 1 6.3 12.9l5.4 5.4-1.4 1.4-5.4-5.4A8 8 0 1 1 10 2Zm0 2a6 6 0 1 0 0 12 6 6 0 0 0 0-12Z"/></svg>',
	);
	return isset( $icons[ $name ] ) ? $icons[ $name ] : '';
}

/**
 * Tags and attributes allowed when plugin HTML is printed with wp_kses().
 *
 * @return array
 */
function cobw_allowed_html() {
	static $allowed = null;
	if ( null !== $allowed ) {
		return $allowed;
	}

	$common = array_fill_keys(
		array( 'class', 'id', 'style', 'title', 'role', 'hidden', 'tabindex', 'data-*', 'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-hidden', 'aria-current', 'aria-haspopup', 'aria-modal', 'aria-live', 'aria-required', 'aria-expanded', 'aria-controls' ),
		true
	);
	$extra = array(
		'a'        => array( 'href', 'target', 'rel' ),
		'button'   => array( 'type', 'name', 'value', 'disabled' ),
		'form'     => array( 'action', 'method', 'novalidate' ),
		'input'    => array( 'type', 'name', 'value', 'placeholder', 'min', 'max', 'step', 'checked', 'required', 'readonly', 'disabled', 'inputmode', 'autocomplete', 'maxlength', 'pattern' ),
		'select'   => array( 'name', 'required', 'disabled', 'autocomplete' ),
		'option'   => array( 'value', 'selected', 'disabled' ),
		'textarea' => array( 'name', 'rows', 'cols', 'placeholder', 'required', 'readonly', 'maxlength', 'autocomplete' ),
		'label'    => array( 'for' ),
		'img'      => array( 'src', 'srcset', 'sizes', 'alt', 'width', 'height', 'loading', 'decoding', 'fetchpriority' ),
		'iframe'   => array( 'src', 'width', 'height', 'allow', 'allowfullscreen', 'frameborder', 'loading', 'referrerpolicy', 'sandbox' ),
		'svg'      => array( 'viewbox', 'width', 'height', 'fill', 'focusable', 'xmlns' ),
		'path'     => array( 'd', 'fill' ),
	);

	$allowed = wp_kses_allowed_html( 'post' );
	foreach ( $extra as $tag => $attributes ) {
		$existing        = isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array();
		$allowed[ $tag ] = array_merge( $existing, $common, array_fill_keys( $attributes, true ) );
	}
	foreach ( array( 'div', 'span', 'ul', 'li', 'p', 'h2', 'h3' ) as $tag ) {
		$existing        = isset( $allowed[ $tag ] ) ? $allowed[ $tag ] : array();
		$allowed[ $tag ] = array_merge( $existing, $common );
	}

	return $allowed;
}
