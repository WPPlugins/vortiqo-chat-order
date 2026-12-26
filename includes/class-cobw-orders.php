<?php
/**
 * Orders: REST endpoint that builds the WhatsApp message, the order log and CSV export.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Orders class.
 */
class COBW_Orders {

	/**
	 * Instance.
	 *
	 * @var COBW_Orders
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Orders
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Order statuses.
	 *
	 * @return array
	 */
	public static function statuses() {
		return apply_filters(
			'cobw_order_statuses',
			array(
				'new'       => __( 'New', 'vortiqo-chat-order' ),
				'confirmed' => __( 'Confirmed', 'vortiqo-chat-order' ),
				'shipped'   => __( 'Shipped', 'vortiqo-chat-order' ),
				'completed' => __( 'Completed', 'vortiqo-chat-order' ),
				'cancelled' => __( 'Cancelled', 'vortiqo-chat-order' ),
			)
		);
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'routes' ) );

		add_filter( 'manage_cobw_order_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_cobw_order_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'row_actions' ), 10, 2 );
		add_action( 'restrict_manage_posts', array( $this, 'filters' ) );
		add_action( 'pre_get_posts', array( $this, 'filter_query' ) );
		add_action( 'add_meta_boxes_cobw_order', array( $this, 'boxes' ) );
		add_action( 'save_post_cobw_order', array( $this, 'save' ), 10, 2 );
		add_action( 'admin_post_cobw_export_orders', array( $this, 'export' ) );
		add_action( 'admin_menu', array( $this, 'menu_bubble' ), 99 );
		add_filter( 'bulk_actions-edit-cobw_order', array( $this, 'bulk_actions' ) );
		add_filter( 'handle_bulk_actions-edit-cobw_order', array( $this, 'handle_bulk' ), 10, 3 );
		add_action( 'manage_posts_extra_tablenav', array( $this, 'export_button' ) );
	}

	/* -----------------------------------------------------------------
	 * REST
	 * -------------------------------------------------------------- */

	/**
	 * Register routes.
	 */
	public function routes() {
		register_rest_route(
			'cobw/v1',
			'/order',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'create' ),
				// Public on purpose: shop visitors are not logged in. Input is validated and saving is rate limited.
				'permission_callback' => '__return_true',
				'args'                => array(
					'items'    => array(
						'type'     => 'array',
						'required' => true,
					),
					'customer' => array(
						'type'    => 'object',
						'default' => array(),
					),
					'zone'     => array(
						'type'    => 'integer',
						'default' => -1,
					),
					'agent'    => array(
						'type'    => 'integer',
						'default' => -1,
					),
					'website'  => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Build the order, save it if enabled, and return the WhatsApp message.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function create( $request ) {
		// Honeypot: real visitors never fill this hidden field.
		if ( '' !== (string) $request->get_param( 'website' ) ) {
			return new WP_Error( 'cobw_spam', __( 'Your order could not be sent.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
		}
		if ( '1' !== cobw_opt( 'enable_basket' ) ) {
			return new WP_Error( 'cobw_disabled', __( 'The basket is turned off.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
		}

		$agents = cobw_get_agents();
		if ( ! $agents ) {
			return new WP_Error( 'cobw_no_number', __( 'Ordering is not set up yet. Please contact the shop.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
		}

		// Items.
		$lines = $this->build_lines( (array) $request->get_param( 'items' ) );
		if ( is_wp_error( $lines ) ) {
			return $lines;
		}

		$subtotal = 0.0;
		$unpriced = false;
		$count    = 0;
		foreach ( $lines as $line ) {
			$count += $line['qty'];
			if ( null === $line['unit'] ) {
				$unpriced = true;
			} else {
				$subtotal += $line['total'];
			}
		}

		$min = (float) cobw_opt( 'min_order' );
		if ( $min > 0 && $subtotal < $min ) {
			/* translators: %s amount */
			return new WP_Error( 'cobw_min', sprintf( __( 'The minimum order is %s.', 'vortiqo-chat-order' ), cobw_format_price( $min ) ), array( 'status' => 400 ) );
		}

		// Customer.
		$customer = $this->clean_customer( (array) $request->get_param( 'customer' ) );
		$zones    = cobw_delivery_zones();
		$zone_i   = (int) $request->get_param( 'zone' );
		if ( $zones ) {
			if ( isset( $zones[ $zone_i ] ) ) {
				$customer['city'] = $zones[ $zone_i ]['name'];
			} else {
				// With delivery areas the area decides the charge, so it is always required.
				return new WP_Error( 'cobw_field', __( 'Please choose your delivery area.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
			}
		}
		$check = $this->validate_customer( $customer );
		if ( is_wp_error( $check ) ) {
			return $check;
		}

		// Delivery.
		$fee  = ( $zones && isset( $zones[ $zone_i ] ) ) ? (float) $zones[ $zone_i ]['fee'] : (float) cobw_opt( 'delivery_fee' );
		$free = (float) cobw_opt( 'free_delivery_over' );
		$free_applied = false;
		if ( $free > 0 && $subtotal >= $free && $fee > 0 ) {
			$fee          = 0.0;
			$free_applied = true;
		}
		$total = $subtotal + $fee;

		if ( $free_applied ) {
			$delivery_text = __( 'Free', 'vortiqo-chat-order' );
		} elseif ( $fee > 0 ) {
			$delivery_text = cobw_format_price( $fee );
		} else {
			$delivery_text = '';
		}

		// Agent.
		$agent_i = 0;
		$mode    = cobw_opt( 'agent_mode' );
		if ( 'choose' === $mode && isset( $agents[ (int) $request->get_param( 'agent' ) ] ) ) {
			$agent_i = (int) $request->get_param( 'agent' );
		} elseif ( 'random' === $mode ) {
			$agent_i = wp_rand( 0, count( $agents ) - 1 );
		}
		$agent = $agents[ $agent_i ];

		// Save.
		$order_id     = 0;
		$order_number = '';
		if ( '1' === cobw_opt( 'save_orders' ) && $this->under_rate_limit() ) {
			$order_number = (string) $this->next_number();
			$order_id     = wp_insert_post(
				array(
					'post_type'   => 'cobw_order',
					'post_status' => 'publish',
					/* translators: 1: order number, 2: customer name */
					'post_title'  => sprintf( __( 'Order #%1$s %2$s', 'vortiqo-chat-order' ), $order_number, $customer['name'] ? '– ' . $customer['name'] : '' ),
				),
				true
			);
			if ( is_wp_error( $order_id ) ) {
				$order_id     = 0;
				$order_number = '';
			}
		}
		if ( '' === $order_number ) {
			$order_number = strtoupper( substr( base_convert( (string) ( time() . wp_rand( 10, 99 ) ), 10, 36 ), -6 ) );
		}

		// Message.
		$items_text = array();
		foreach ( $lines as $line ) {
			$items_text[] = cobw_fill_template(
				cobw_opt( 'item_template' ),
				array(
					'qty'        => $line['qty'],
					'name'       => $line['name'],
					'options'    => $line['options_text'] ? ' (' . $line['options_text'] . ')' : '',
					'sku'        => $line['sku'],
					'price'      => null === $line['unit'] ? cobw_label( 'label_price_request', __( 'Price on request', 'vortiqo-chat-order' ) ) : cobw_format_price( $line['unit'] ),
					'line_total' => null === $line['unit'] ? cobw_label( 'label_price_request', __( 'Price on request', 'vortiqo-chat-order' ) ) : cobw_format_price( $line['total'] ),
					'url'        => $line['url'],
				)
			);
		}

		$total_text = cobw_format_price( $total );
		if ( $unpriced ) {
			$total_text .= ' + ' . __( 'items with price on request', 'vortiqo-chat-order' );
		}

		$vars = array(
			'site_name'        => html_entity_decode( get_bloginfo( 'name' ), ENT_QUOTES, 'UTF-8' ),
			'order_id'         => '#' . $order_number,
			'items'            => implode( "\n", $items_text ),
			'item_count'       => $count,
			'subtotal'         => cobw_format_price( $subtotal ),
			'delivery'         => $delivery_text,
			'total'            => $total_text,
			'customer_name'    => $customer['name'],
			'customer_phone'   => $customer['phone'],
			'customer_email'   => $customer['email'],
			'customer_address' => $customer['address'],
			'customer_city'    => $customer['city'],
			'customer_note'    => $customer['note'],
			'date'             => wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ) ),
		);

		/**
		 * Filter placeholder values for the order message.
		 *
		 * @param array $vars  Values.
		 * @param array $lines Order lines.
		 */
		$vars    = apply_filters( 'cobw_message_vars', $vars, $lines );
		$message = apply_filters( 'cobw_whatsapp_message', cobw_fill_template( cobw_opt( 'message_template' ), $vars ), $vars, $lines );

		if ( $order_id ) {
			update_post_meta( $order_id, '_cobw_number', $order_number );
			update_post_meta( $order_id, '_cobw_status', 'new' );
			update_post_meta( $order_id, '_cobw_items', $lines );
			update_post_meta( $order_id, '_cobw_customer', $customer );
			update_post_meta(
				$order_id,
				'_cobw_totals',
				array(
					'subtotal' => $subtotal,
					'delivery' => $fee,
					'free'     => $free_applied,
					'total'    => $total,
					'unpriced' => $unpriced,
					'count'    => $count,
				)
			);
			update_post_meta( $order_id, '_cobw_total', $total );
			update_post_meta( $order_id, '_cobw_message', $message );
			update_post_meta( $order_id, '_cobw_agent', $agent );

			/**
			 * Fires after an order is saved.
			 *
			 * @param int    $order_id Order post ID.
			 * @param array  $lines    Lines.
			 * @param array  $customer Customer.
			 * @param string $message  WhatsApp message.
			 */
			do_action( 'cobw_order_created', $order_id, $lines, $customer, $message );

			$this->notify( $order_number, $message );
		}

		return rest_ensure_response(
			array(
				'ok'      => true,
				'order'   => $order_number,
				'number'  => $agent['number'],
				'message' => $message,
				'total'   => $total,
			)
		);
	}

	/**
	 * Validate and price the basket lines on the server.
	 *
	 * @param array $items Raw items.
	 * @return array|WP_Error
	 */
	private function build_lines( $items ) {
		if ( ! $items ) {
			return new WP_Error( 'cobw_empty', __( 'Your basket is empty.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
		}
		$items = array_slice( $items, 0, 100 );
		$lines = array();

		foreach ( $items as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$id      = isset( $item['id'] ) ? absint( $item['id'] ) : 0;
			$product = $id ? cobw_get_product( $id ) : null;
			if ( ! $product || 'publish' !== get_post_status( $id ) ) {
				continue;
			}
			if ( ! $product['can_order'] ) {
				/* translators: %s product name */
				return new WP_Error( 'cobw_stock', sprintf( __( '%s is out of stock. Please remove it from your basket.', 'vortiqo-chat-order' ), $product['name'] ), array( 'status' => 400 ) );
			}

			$qty = isset( $item['qty'] ) ? absint( $item['qty'] ) : 1;
			$qty = max( $product['min_qty'], $qty );
			if ( $product['max_qty'] ) {
				$qty = min( $product['max_qty'], $qty );
			}
			$qty = min( $qty, 9999 );

			// Options: match by group name and value label.
			$chosen = array();
			$raw    = isset( $item['options'] ) && is_array( $item['options'] ) ? $item['options'] : array();
			$add    = 0.0;
			foreach ( $product['options'] as $group ) {
				$picked = '';
				foreach ( $raw as $r ) {
					if ( is_array( $r ) && isset( $r['name'], $r['value'] ) && (string) $r['name'] === $group['name'] ) {
						$picked = (string) $r['value'];
					}
				}
				$found = null;
				foreach ( $group['values'] as $v ) {
					if ( $v['label'] === $picked ) {
						$found = $v;
						break;
					}
				}
				if ( null === $found ) {
					if ( $group['required'] ) {
						/* translators: 1: option name, 2: product name */
						return new WP_Error( 'cobw_option', sprintf( __( 'Please choose %1$s for %2$s.', 'vortiqo-chat-order' ), $group['name'], $product['name'] ), array( 'status' => 400 ) );
					}
					continue;
				}
				$add     += (float) $found['add'];
				$chosen[] = array(
					'name'  => $group['name'],
					'value' => $found['label'],
				);
			}

			$unit = '' === $product['price'] ? null : max( 0, (float) $product['price'] + $add );

			$opt_text = array();
			foreach ( $chosen as $c ) {
				$opt_text[] = $c['name'] . ': ' . $c['value'];
			}

			$lines[] = array(
				'id'           => $id,
				'name'         => html_entity_decode( $product['name'], ENT_QUOTES, 'UTF-8' ),
				'sku'          => $product['sku'],
				'url'          => $product['url'],
				'qty'          => $qty,
				'options'      => $chosen,
				'options_text' => implode( ', ', $opt_text ),
				'unit'         => $unit,
				'total'        => null === $unit ? null : $unit * $qty,
			);
		}

		if ( ! $lines ) {
			return new WP_Error( 'cobw_empty', __( 'The products in your basket are no longer available.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
		}
		return $lines;
	}

	/**
	 * Clean customer input.
	 *
	 * @param array $raw Raw.
	 * @return array
	 */
	private function clean_customer( $raw ) {
		$out = array();
		foreach ( array( 'name', 'phone', 'email', 'address', 'city', 'note' ) as $key ) {
			$value = isset( $raw[ $key ] ) && is_scalar( $raw[ $key ] ) ? (string) $raw[ $key ] : '';
			if ( ! $this->field_enabled( $key ) ) {
				$value = '';
			}
			switch ( $key ) {
				case 'email':
					$out[ $key ] = sanitize_email( $value );
					break;
				case 'address':
				case 'note':
					$out[ $key ] = mb_substr( sanitize_textarea_field( $value ), 0, 1000 );
					break;
				case 'phone':
					$out[ $key ] = mb_substr( preg_replace( '/[^0-9+\-\s()]/', '', sanitize_text_field( $value ) ), 0, 30 );
					break;
				default:
					$out[ $key ] = mb_substr( sanitize_text_field( $value ), 0, 200 );
			}
		}
		return $out;
	}

	/**
	 * Whether a checkout field is enabled.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	private function field_enabled( $key ) {
		$conf = cobw_opt( 'checkout_fields' );
		return isset( $conf[ $key ]['enabled'] ) && '1' === $conf[ $key ]['enabled'];
	}

	/**
	 * Whether a checkout field is required.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	private function field_required( $key ) {
		$conf = cobw_opt( 'checkout_fields' );
		return $this->field_enabled( $key ) && isset( $conf[ $key ]['required'] ) && '1' === $conf[ $key ]['required'];
	}

	/**
	 * Validate required customer fields.
	 *
	 * @param array $customer Customer.
	 * @return true|WP_Error
	 */
	private function validate_customer( $customer ) {
		$names = COBW_Settings::checkout_field_names();
		foreach ( $customer as $key => $value ) {
			if ( $this->field_required( $key ) && '' === trim( $value ) ) {
				/* translators: %s field name */
				return new WP_Error( 'cobw_field', sprintf( __( 'Please fill in: %s', 'vortiqo-chat-order' ), $names[ $key ] ), array( 'status' => 400 ) );
			}
		}
		if ( '' !== $customer['phone'] && strlen( preg_replace( '/\D/', '', $customer['phone'] ) ) < 6 ) {
			return new WP_Error( 'cobw_field', __( 'Please enter a valid phone number.', 'vortiqo-chat-order' ), array( 'status' => 400 ) );
		}
		return true;
	}

	/**
	 * Simple per-visitor rate limit for saving orders.
	 *
	 * @return bool
	 */
	private function under_rate_limit() {
		$ip    = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$key   = 'cobw_rl_' . md5( $ip );
		$count = (int) get_transient( $key );
		if ( $count >= (int) cobw_opt( 'rate_limit' ) ) {
			return false;
		}
		set_transient( $key, $count + 1, HOUR_IN_SECONDS );
		return true;
	}

	/**
	 * Next order number.
	 *
	 * @return int
	 */
	private function next_number() {
		$n = (int) get_option( 'cobw_order_counter', 1000 ) + 1;
		update_option( 'cobw_order_counter', $n, false );
		return $n;
	}

	/**
	 * Email the shop owner a copy, if set.
	 *
	 * @param string $number  Order number.
	 * @param string $message Message.
	 */
	private function notify( $number, $message ) {
		$to = cobw_opt( 'order_email' );
		if ( ! $to || ! is_email( $to ) ) {
			return;
		}
		/* translators: 1: site name, 2: order number */
		$subject = sprintf( __( '[%1$s] New WhatsApp order #%2$s', 'vortiqo-chat-order' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ), $number );
		$body    = $message . "\n\n" . admin_url( 'edit.php?post_type=cobw_order' );
		wp_mail( $to, $subject, $body );
	}

	/* -----------------------------------------------------------------
	 * Admin
	 * -------------------------------------------------------------- */

	/**
	 * Columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		return array(
			'cb'            => isset( $columns['cb'] ) ? $columns['cb'] : '',
			'title'         => __( 'Order', 'vortiqo-chat-order' ),
			'cobw_customer' => __( 'Customer', 'vortiqo-chat-order' ),
			'cobw_items'    => __( 'Items', 'vortiqo-chat-order' ),
			'cobw_total'    => __( 'Total', 'vortiqo-chat-order' ),
			'cobw_status'   => __( 'Status', 'vortiqo-chat-order' ),
			'date'          => __( 'Date', 'vortiqo-chat-order' ),
		);
	}

	/**
	 * Column output.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post.
	 */
	public function column( $column, $post_id ) {
		switch ( $column ) {
			case 'cobw_customer':
				$c = (array) get_post_meta( $post_id, '_cobw_customer', true );
				if ( ! empty( $c['name'] ) ) {
					echo '<strong>' . esc_html( $c['name'] ) . '</strong><br>';
				}
				if ( ! empty( $c['phone'] ) ) {
					$digits = cobw_sanitize_phone( $c['phone'] );
					echo '<a href="' . esc_url( 'https://wa.me/' . $digits ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $c['phone'] ) . '</a>';
				}
				if ( ! empty( $c['city'] ) ) {
					echo '<br><span class="description">' . esc_html( $c['city'] ) . '</span>';
				}
				break;
			case 'cobw_items':
				$items = (array) get_post_meta( $post_id, '_cobw_items', true );
				$names = array();
				foreach ( $items as $item ) {
					if ( isset( $item['name'], $item['qty'] ) ) {
						$names[] = (int) $item['qty'] . ' × ' . $item['name'];
					}
				}
				echo esc_html( wp_trim_words( implode( ', ', $names ), 14 ) );
				break;
			case 'cobw_total':
				$t = (array) get_post_meta( $post_id, '_cobw_totals', true );
				if ( isset( $t['total'] ) ) {
					echo esc_html( cobw_format_price( $t['total'] ) );
				}
				break;
			case 'cobw_status':
				$s        = get_post_meta( $post_id, '_cobw_status', true );
				$statuses = self::statuses();
				$s        = isset( $statuses[ $s ] ) ? $s : 'new';
				echo '<span class="cobw-status cobw-status--' . esc_attr( $s ) . '">' . esc_html( $statuses[ $s ] ) . '</span>';
				break;
		}
	}

	/**
	 * Row actions.
	 *
	 * @param array   $actions Actions.
	 * @param WP_Post $post    Post.
	 * @return array
	 */
	public function row_actions( $actions, $post ) {
		if ( 'cobw_order' === $post->post_type ) {
			unset( $actions['inline hide-if-no-js'], $actions['view'] );
			if ( isset( $actions['edit'] ) ) {
				$actions['edit'] = '<a href="' . esc_url( get_edit_post_link( $post->ID ) ) . '">' . esc_html__( 'View details', 'vortiqo-chat-order' ) . '</a>';
			}
		}
		return $actions;
	}

	/**
	 * Status filter dropdown.
	 *
	 * @param string $post_type Post type.
	 */
	public function filters( $post_type ) {
		if ( 'cobw_order' !== $post_type ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$current = isset( $_GET['cobw_status'] ) ? sanitize_key( wp_unslash( $_GET['cobw_status'] ) ) : '';
		echo '<label class="screen-reader-text" for="cobw_status_filter">' . esc_html__( 'Filter by status', 'vortiqo-chat-order' ) . '</label>';
		echo '<select name="cobw_status" id="cobw_status_filter"><option value="">' . esc_html__( 'All statuses', 'vortiqo-chat-order' ) . '</option>';
		foreach ( self::statuses() as $key => $label ) {
			printf( '<option value="%s" %s>%s</option>', esc_attr( $key ), selected( $current, $key, false ), esc_html( $label ) );
		}
		echo '</select>';
	}

	/**
	 * Apply status filter.
	 *
	 * @param WP_Query $query Query.
	 */
	public function filter_query( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'cobw_order' !== $query->get( 'post_type' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['cobw_status'] ) ? sanitize_key( wp_unslash( $_GET['cobw_status'] ) ) : '';
		if ( $status && array_key_exists( $status, self::statuses() ) ) {
			$query->set(
				'meta_query',
				array(
					array(
						'key'   => '_cobw_status',
						'value' => $status,
					),
				)
			);
		}
	}

	/**
	 * Export button above the list.
	 *
	 * @param string $which top|bottom.
	 */
	public function export_button( $which ) {
		$screen = get_current_screen();
		if ( 'top' !== $which || ! $screen || 'edit-cobw_order' !== $screen->id ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status = isset( $_GET['cobw_status'] ) ? sanitize_key( wp_unslash( $_GET['cobw_status'] ) ) : '';
		$url    = wp_nonce_url(
			add_query_arg(
				array(
					'action'      => 'cobw_export_orders',
					'cobw_status' => $status,
				),
				admin_url( 'admin-post.php' )
			),
			'cobw_export'
		);
		echo '<div class="alignleft actions"><a class="button" href="' . esc_url( $url ) . '">' . esc_html__( 'Export CSV', 'vortiqo-chat-order' ) . '</a></div>';
	}

	/**
	 * CSV export.
	 */
	public function export() {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'You are not allowed to export orders.', 'vortiqo-chat-order' ) );
		}
		check_admin_referer( 'cobw_export' );

		$status = isset( $_GET['cobw_status'] ) ? sanitize_key( wp_unslash( $_GET['cobw_status'] ) ) : '';
		$args   = array(
			'post_type'      => 'cobw_order',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => 'date',
			'order'          => 'DESC',
			'fields'         => 'ids',
		);
		if ( $status && array_key_exists( $status, self::statuses() ) ) {
			$args['meta_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
				array(
					'key'   => '_cobw_status',
					'value' => $status,
				),
			);
		}
		$ids = get_posts( $args );

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=whatsapp-orders-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- UTF-8 BOM so Excel shows non-English text correctly.
		fputcsv( $out, array( 'Order', 'Date', 'Status', 'Name', 'Phone', 'Email', 'Address', 'City', 'Note', 'Items', 'Subtotal', 'Delivery', 'Total', 'Sent to' ) );

		$statuses = self::statuses();
		foreach ( $ids as $id ) {
			$c     = wp_parse_args( (array) get_post_meta( $id, '_cobw_customer', true ), array_fill_keys( array( 'name', 'phone', 'email', 'address', 'city', 'note' ), '' ) );
			$t     = wp_parse_args( (array) get_post_meta( $id, '_cobw_totals', true ), array( 'subtotal' => 0, 'delivery' => 0, 'total' => 0 ) );
			$items = array();
			foreach ( (array) get_post_meta( $id, '_cobw_items', true ) as $item ) {
				if ( isset( $item['name'], $item['qty'] ) ) {
					$items[] = $item['qty'] . ' x ' . $item['name'] . ( ! empty( $item['options_text'] ) ? ' (' . $item['options_text'] . ')' : '' );
				}
			}
			$s     = get_post_meta( $id, '_cobw_status', true );
			$agent = (array) get_post_meta( $id, '_cobw_agent', true );
			$row   = array(
				get_post_meta( $id, '_cobw_number', true ),
				get_the_date( 'Y-m-d H:i', $id ),
				isset( $statuses[ $s ] ) ? $statuses[ $s ] : $s,
				$c['name'],
				$c['phone'],
				$c['email'],
				$c['address'],
				$c['city'],
				$c['note'],
				implode( '; ', $items ),
				$t['subtotal'],
				$t['delivery'],
				$t['total'],
				isset( $agent['number'] ) ? $agent['number'] : '',
			);
			// Prevent spreadsheet formula injection.
			$row = array_map(
				function ( $v ) {
					$v = (string) $v;
					return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) && ! is_numeric( $v ) ) ? "'" . $v : $v;
				},
				$row
			);
			fputcsv( $out, $row );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}

	/**
	 * Bulk status actions.
	 *
	 * @param array $actions Actions.
	 * @return array
	 */
	public function bulk_actions( $actions ) {
		unset( $actions['edit'] );
		foreach ( self::statuses() as $key => $label ) {
			/* translators: %s status */
			$actions[ 'cobw_mark_' . $key ] = sprintf( __( 'Mark as %s', 'vortiqo-chat-order' ), $label );
		}
		return $actions;
	}

	/**
	 * Handle bulk status change.
	 *
	 * @param string $redirect Redirect URL.
	 * @param string $action   Action.
	 * @param array  $ids      Post IDs.
	 * @return string
	 */
	public function handle_bulk( $redirect, $action, $ids ) {
		if ( 0 !== strpos( $action, 'cobw_mark_' ) ) {
			return $redirect;
		}
		$status = substr( $action, 10 );
		if ( ! array_key_exists( $status, self::statuses() ) ) {
			return $redirect;
		}
		foreach ( $ids as $id ) {
			if ( current_user_can( 'edit_post', $id ) ) {
				update_post_meta( $id, '_cobw_status', $status );
			}
		}
		return $redirect;
	}

	/**
	 * Show number of new orders next to the menu item.
	 */
	public function menu_bubble() {
		global $submenu;
		$key = 'edit.php?post_type=cobw_product';
		if ( empty( $submenu[ $key ] ) ) {
			return;
		}
		$count = wp_cache_get( 'cobw_new_orders', 'cobw' );
		if ( false === $count ) {
			$q     = new WP_Query(
				array(
					'post_type'      => 'cobw_order',
					'post_status'    => 'publish',
					'posts_per_page' => 1,
					'fields'         => 'ids',
					'meta_key'       => '_cobw_status', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
					'meta_value'     => 'new', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
				)
			);
			$count = (int) $q->found_posts;
			wp_cache_set( 'cobw_new_orders', $count, 'cobw', 60 );
		}
		if ( ! $count ) {
			return;
		}
		foreach ( $submenu[ $key ] as $i => $item ) {
			if ( isset( $item[2] ) && 'edit.php?post_type=cobw_order' === $item[2] ) {
				$submenu[ $key ][ $i ][0] .= ' <span class="awaiting-mod"><span class="pending-count">' . (int) $count . '</span></span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
			}
		}
	}

	/**
	 * Meta boxes for an order.
	 */
	public function boxes() {
		add_meta_box( 'cobw_order_details', __( 'Order details', 'vortiqo-chat-order' ), array( $this, 'render_details' ), 'cobw_order', 'normal', 'high' );
		add_meta_box( 'cobw_order_status', __( 'Status', 'vortiqo-chat-order' ), array( $this, 'render_status' ), 'cobw_order', 'side', 'high' );
		remove_meta_box( 'slugdiv', 'cobw_order', 'normal' );
	}

	/**
	 * Details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_details( $post ) {
		$items    = (array) get_post_meta( $post->ID, '_cobw_items', true );
		$c        = wp_parse_args( (array) get_post_meta( $post->ID, '_cobw_customer', true ), array_fill_keys( array( 'name', 'phone', 'email', 'address', 'city', 'note' ), '' ) );
		$t        = wp_parse_args( (array) get_post_meta( $post->ID, '_cobw_totals', true ), array( 'subtotal' => 0, 'delivery' => 0, 'total' => 0, 'free' => false, 'unpriced' => false ) );
		$agent    = (array) get_post_meta( $post->ID, '_cobw_agent', true );
		$message  = (string) get_post_meta( $post->ID, '_cobw_message', true );
		$names    = COBW_Settings::checkout_field_names();
		$digits   = cobw_sanitize_phone( $c['phone'] );
		?>
		<div class="cobw-order">
			<table class="widefat striped cobw-order-items">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Product', 'vortiqo-chat-order' ); ?></th>
						<th><?php esc_html_e( 'Qty', 'vortiqo-chat-order' ); ?></th>
						<th><?php esc_html_e( 'Price', 'vortiqo-chat-order' ); ?></th>
						<th><?php esc_html_e( 'Total', 'vortiqo-chat-order' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $items as $item ) : ?>
						<?php
						if ( ! isset( $item['name'] ) ) {
							continue;
						}
						?>
						<tr>
							<td>
								<?php if ( ! empty( $item['id'] ) && get_edit_post_link( $item['id'] ) ) : ?>
									<a href="<?php echo esc_url( get_edit_post_link( $item['id'] ) ); ?>"><strong><?php echo esc_html( $item['name'] ); ?></strong></a>
								<?php else : ?>
									<strong><?php echo esc_html( $item['name'] ); ?></strong>
								<?php endif; ?>
								<?php if ( ! empty( $item['options_text'] ) ) : ?>
									<br><span class="description"><?php echo esc_html( $item['options_text'] ); ?></span>
								<?php endif; ?>
								<?php if ( ! empty( $item['sku'] ) ) : ?>
									<br><span class="description"><?php echo esc_html( sprintf( /* translators: %s SKU */ __( 'Code: %s', 'vortiqo-chat-order' ), $item['sku'] ) ); ?></span>
								<?php endif; ?>
							</td>
							<td><?php echo (int) $item['qty']; ?></td>
							<td><?php echo null === $item['unit'] ? esc_html__( 'On request', 'vortiqo-chat-order' ) : esc_html( cobw_format_price( $item['unit'] ) ); ?></td>
							<td><?php echo null === $item['total'] ? '—' : esc_html( cobw_format_price( $item['total'] ) ); ?></td>
						</tr>
					<?php endforeach; ?>
				</tbody>
				<tfoot>
					<tr><th colspan="3"><?php esc_html_e( 'Subtotal', 'vortiqo-chat-order' ); ?></th><td><?php echo esc_html( cobw_format_price( $t['subtotal'] ) ); ?></td></tr>
					<tr><th colspan="3"><?php esc_html_e( 'Delivery', 'vortiqo-chat-order' ); ?></th><td><?php echo $t['free'] ? esc_html__( 'Free', 'vortiqo-chat-order' ) : esc_html( cobw_format_price( $t['delivery'] ) ); ?></td></tr>
					<tr><th colspan="3"><?php esc_html_e( 'Total', 'vortiqo-chat-order' ); ?></th><td><strong><?php echo esc_html( cobw_format_price( $t['total'] ) ); ?></strong><?php echo $t['unpriced'] ? '<br><span class="description">' . esc_html__( '+ items with price on request', 'vortiqo-chat-order' ) . '</span>' : ''; ?></td></tr>
				</tfoot>
			</table>

			<div class="cobw-order-cols">
				<div>
					<h3><?php esc_html_e( 'Customer', 'vortiqo-chat-order' ); ?></h3>
					<table class="cobw-order-customer">
						<?php foreach ( $names as $key => $label ) : ?>
							<?php
							if ( '' === $c[ $key ] ) {
								continue;
							}
							?>
							<tr>
								<th><?php echo esc_html( $label ); ?></th>
								<td>
									<?php
									if ( 'email' === $key ) {
										echo '<a href="' . esc_url( 'mailto:' . $c[ $key ] ) . '">' . esc_html( $c[ $key ] ) . '</a>';
									} else {
										echo nl2br( esc_html( $c[ $key ] ) );
									}
									?>
								</td>
							</tr>
						<?php endforeach; ?>
					</table>
					<?php if ( $digits ) : ?>
						<p><a class="button button-primary" href="<?php echo esc_url( 'https://wa.me/' . $digits ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Chat with customer on WhatsApp', 'vortiqo-chat-order' ); ?></a></p>
					<?php endif; ?>
					<?php if ( ! empty( $agent['number'] ) ) : ?>
						<p class="description">
							<?php
							/* translators: %s number and label */
							echo esc_html( sprintf( __( 'Sent to: %s', 'vortiqo-chat-order' ), trim( $agent['number'] . ' ' . ( ! empty( $agent['label'] ) ? '(' . $agent['label'] . ')' : '' ) ) ) );
							?>
						</p>
					<?php endif; ?>
				</div>
				<div>
					<h3><?php esc_html_e( 'WhatsApp message', 'vortiqo-chat-order' ); ?></h3>
					<textarea readonly class="large-text code" rows="14"><?php echo esc_textarea( $message ); ?></textarea>
					<p class="description"><?php esc_html_e( 'This order was saved when the customer opened WhatsApp. Check your chat to confirm they pressed Send.', 'vortiqo-chat-order' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Status box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_status( $post ) {
		wp_nonce_field( 'cobw_order_status', 'cobw_order_nonce' );
		$current = get_post_meta( $post->ID, '_cobw_status', true );
		?>
		<label for="cobw_order_status_select" class="screen-reader-text"><?php esc_html_e( 'Order status', 'vortiqo-chat-order' ); ?></label>
		<select name="cobw_order_status" id="cobw_order_status_select" class="widefat">
			<?php foreach ( self::statuses() as $key => $label ) : ?>
				<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $current, $key ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<p class="description"><?php esc_html_e( 'Press Update to save.', 'vortiqo-chat-order' ); ?></p>
		<?php
	}

	/**
	 * Save status.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['cobw_order_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobw_order_nonce'] ) ), 'cobw_order_status' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$status = isset( $_POST['cobw_order_status'] ) ? sanitize_key( wp_unslash( $_POST['cobw_order_status'] ) ) : '';
		if ( array_key_exists( $status, self::statuses() ) ) {
			update_post_meta( $post_id, '_cobw_status', $status );
			wp_cache_delete( 'cobw_new_orders', 'cobw' );
		}
	}
}
