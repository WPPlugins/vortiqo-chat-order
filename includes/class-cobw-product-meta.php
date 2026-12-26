<?php
/**
 * Product details meta box and admin columns.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Product meta class.
 */
class COBW_Product_Meta {

	/**
	 * Instance.
	 *
	 * @var COBW_Product_Meta
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Product_Meta
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		add_action( 'add_meta_boxes_cobw_product', array( $this, 'add_boxes' ) );
		add_action( 'save_post_cobw_product', array( $this, 'save' ), 10, 2 );
		add_filter( 'manage_cobw_product_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_cobw_product_posts_custom_column', array( $this, 'column' ), 10, 2 );
		add_filter( 'manage_edit-cobw_product_sortable_columns', array( $this, 'sortable' ) );
		add_action( 'pre_get_posts', array( $this, 'admin_sort' ) );
		add_filter( 'enter_title_here', array( $this, 'title_placeholder' ), 10, 2 );
	}

	/**
	 * Title placeholder.
	 *
	 * @param string  $text Text.
	 * @param WP_Post $post Post.
	 * @return string
	 */
	public function title_placeholder( $text, $post ) {
		if ( 'cobw_product' === $post->post_type ) {
			return __( 'Product name', 'vortiqo-chat-order' );
		}
		return $text;
	}

	/**
	 * Add meta boxes.
	 */
	public function add_boxes() {
		add_meta_box( 'cobw_product_data', __( 'Product details', 'vortiqo-chat-order' ), array( $this, 'render_data' ), 'cobw_product', 'normal', 'high' );
		add_meta_box( 'cobw_product_gallery', __( 'Product gallery', 'vortiqo-chat-order' ), array( $this, 'render_gallery' ), 'cobw_product', 'side', 'low' );
	}

	/**
	 * Render details box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_data( $post ) {
		wp_nonce_field( 'cobw_save_product', 'cobw_product_nonce' );
		$m = function ( $key ) use ( $post ) {
			return get_post_meta( $post->ID, $key, true );
		};

		$options = $m( '_cobw_options' );
		$options = is_array( $options ) ? $options : array();
		$symbol  = cobw_opt( 'currency_symbol' );
		?>
		<div class="cobw-meta">
			<div class="cobw-meta-grid">
				<p>
					<label for="cobw_price"><?php echo esc_html( sprintf( /* translators: %s currency */ __( 'Regular price (%s)', 'vortiqo-chat-order' ), $symbol ) ); ?></label>
					<input type="text" inputmode="decimal" id="cobw_price" name="cobw_price" value="<?php echo esc_attr( $m( '_cobw_price' ) ); ?>" placeholder="<?php esc_attr_e( 'Empty = price on request', 'vortiqo-chat-order' ); ?>" />
				</p>
				<p>
					<label for="cobw_sale_price"><?php echo esc_html( sprintf( /* translators: %s currency */ __( 'Sale price (%s)', 'vortiqo-chat-order' ), $symbol ) ); ?></label>
					<input type="text" inputmode="decimal" id="cobw_sale_price" name="cobw_sale_price" value="<?php echo esc_attr( $m( '_cobw_sale_price' ) ); ?>" placeholder="<?php esc_attr_e( 'Optional', 'vortiqo-chat-order' ); ?>" />
				</p>
				<p>
					<label for="cobw_sku"><?php esc_html_e( 'SKU / product code', 'vortiqo-chat-order' ); ?></label>
					<input type="text" id="cobw_sku" name="cobw_sku" value="<?php echo esc_attr( $m( '_cobw_sku' ) ); ?>" />
				</p>
				<p>
					<label for="cobw_stock"><?php esc_html_e( 'Availability', 'vortiqo-chat-order' ); ?></label>
					<select id="cobw_stock" name="cobw_stock">
						<?php foreach ( cobw_stock_statuses() as $key => $label ) : ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $m( '_cobw_stock' ), $key ); ?>><?php echo esc_html( $label ); ?></option>
						<?php endforeach; ?>
					</select>
				</p>
				<p>
					<label for="cobw_badge"><?php esc_html_e( 'Badge text', 'vortiqo-chat-order' ); ?></label>
					<input type="text" id="cobw_badge" name="cobw_badge" value="<?php echo esc_attr( $m( '_cobw_badge' ) ); ?>" placeholder="<?php esc_attr_e( 'e.g. New, Best seller', 'vortiqo-chat-order' ); ?>" />
				</p>
				<p>
					<label for="cobw_min_qty"><?php esc_html_e( 'Minimum quantity', 'vortiqo-chat-order' ); ?></label>
					<input type="number" min="1" step="1" id="cobw_min_qty" name="cobw_min_qty" value="<?php echo esc_attr( $m( '_cobw_min_qty' ) ? $m( '_cobw_min_qty' ) : 1 ); ?>" />
				</p>
				<p>
					<label for="cobw_max_qty"><?php esc_html_e( 'Maximum quantity', 'vortiqo-chat-order' ); ?></label>
					<input type="number" min="0" step="1" id="cobw_max_qty" name="cobw_max_qty" value="<?php echo esc_attr( $m( '_cobw_max_qty' ) ); ?>" placeholder="<?php esc_attr_e( 'No limit', 'vortiqo-chat-order' ); ?>" />
				</p>
				<p class="cobw-meta-check">
					<label><input type="checkbox" name="cobw_featured" value="1" <?php checked( '1', $m( '_cobw_featured' ) ); ?> /> <?php esc_html_e( 'Featured product', 'vortiqo-chat-order' ); ?></label>
				</p>
			</div>

			<h4><?php esc_html_e( 'Options (size, color, fabric…)', 'vortiqo-chat-order' ); ?></h4>
			<p class="description"><?php esc_html_e( 'Write values separated by commas or one per line. To change the price for a value add "| +amount" or "| -amount", for example: Large | +200', 'vortiqo-chat-order' ); ?></p>

			<div class="cobw-options-list" data-next="<?php echo esc_attr( count( $options ) ); ?>">
				<?php
				foreach ( array_values( $options ) as $i => $opt ) {
					$this->option_row( $i, $opt );
				}
				?>
			</div>
			<script type="text/template" id="tmpl-cobw-option-row">
				<?php $this->option_row( '__i__', array() ); ?>
			</script>
			<p><button type="button" class="button cobw-add-option"><?php esc_html_e( '+ Add option', 'vortiqo-chat-order' ); ?></button></p>
		</div>
		<?php
	}

	/**
	 * One option row.
	 *
	 * @param int|string $i   Index.
	 * @param array      $opt Values.
	 */
	private function option_row( $i, $opt ) {
		$name     = isset( $opt['name'] ) ? $opt['name'] : '';
		$values   = isset( $opt['values'] ) ? $opt['values'] : '';
		$required = ! isset( $opt['required'] ) || '1' === (string) $opt['required'];
		?>
		<div class="cobw-option-row">
			<span class="cobw-option-handle dashicons dashicons-menu" aria-hidden="true"></span>
			<input type="text" name="cobw_options[<?php echo esc_attr( $i ); ?>][name]" value="<?php echo esc_attr( $name ); ?>" placeholder="<?php esc_attr_e( 'Option name, e.g. Size', 'vortiqo-chat-order' ); ?>" class="cobw-option-name" />
			<textarea name="cobw_options[<?php echo esc_attr( $i ); ?>][values]" rows="2" placeholder="<?php esc_attr_e( 'Small, Medium, Large | +200', 'vortiqo-chat-order' ); ?>" class="cobw-option-values"><?php echo esc_textarea( $values ); ?></textarea>
			<label class="cobw-option-req"><input type="checkbox" name="cobw_options[<?php echo esc_attr( $i ); ?>][required]" value="1" <?php checked( $required ); ?> /> <?php esc_html_e( 'Required', 'vortiqo-chat-order' ); ?></label>
			<button type="button" class="button-link cobw-remove-option" aria-label="<?php esc_attr_e( 'Remove option', 'vortiqo-chat-order' ); ?>"><span class="dashicons dashicons-trash" aria-hidden="true"></span></button>
		</div>
		<?php
	}

	/**
	 * Gallery box.
	 *
	 * @param WP_Post $post Post.
	 */
	public function render_gallery( $post ) {
		$ids = get_post_meta( $post->ID, '_cobw_gallery', true );
		$ids = is_array( $ids ) ? array_filter( array_map( 'absint', $ids ) ) : array();
		?>
		<div class="cobw-gallery">
			<ul class="cobw-gallery__list">
				<?php foreach ( $ids as $id ) : ?>
					<li data-id="<?php echo esc_attr( $id ); ?>">
						<?php echo wp_get_attachment_image( $id, 'thumbnail' ); ?>
						<button type="button" class="cobw-gallery__remove" aria-label="<?php esc_attr_e( 'Remove image', 'vortiqo-chat-order' ); ?>">&times;</button>
					</li>
				<?php endforeach; ?>
			</ul>
			<input type="hidden" name="cobw_gallery" class="cobw-gallery__ids" value="<?php echo esc_attr( implode( ',', $ids ) ); ?>" />
			<p><button type="button" class="button cobw-gallery__add"><?php esc_html_e( 'Add gallery images', 'vortiqo-chat-order' ); ?></button></p>
			<p class="description"><?php esc_html_e( 'Extra images shown on the product page. Drag to reorder.', 'vortiqo-chat-order' ); ?></p>
		</div>
		<?php
	}

	/**
	 * Save product.
	 *
	 * @param int     $post_id Post.
	 * @param WP_Post $post    Post object.
	 */
	public function save( $post_id, $post ) {
		if ( ! isset( $_POST['cobw_product_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobw_product_nonce'] ) ), 'cobw_save_product' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( wp_is_post_revision( $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$price = isset( $_POST['cobw_price'] ) ? cobw_sanitize_price( wp_unslash( $_POST['cobw_price'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by cobw_sanitize_price.
		$sale  = isset( $_POST['cobw_sale_price'] ) ? cobw_sanitize_price( wp_unslash( $_POST['cobw_sale_price'] ) ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- sanitized by cobw_sanitize_price.
		$stock = isset( $_POST['cobw_stock'] ) ? sanitize_key( wp_unslash( $_POST['cobw_stock'] ) ) : 'instock';
		$stock = array_key_exists( $stock, cobw_stock_statuses() ) ? $stock : 'instock';

		update_post_meta( $post_id, '_cobw_price', $price );
		update_post_meta( $post_id, '_cobw_sale_price', $sale );
		update_post_meta( $post_id, '_cobw_sku', isset( $_POST['cobw_sku'] ) ? sanitize_text_field( wp_unslash( $_POST['cobw_sku'] ) ) : '' );
		update_post_meta( $post_id, '_cobw_stock', $stock );
		update_post_meta( $post_id, '_cobw_badge', isset( $_POST['cobw_badge'] ) ? sanitize_text_field( wp_unslash( $_POST['cobw_badge'] ) ) : '' );
		update_post_meta( $post_id, '_cobw_featured', ! empty( $_POST['cobw_featured'] ) ? '1' : '0' );
		update_post_meta( $post_id, '_cobw_min_qty', isset( $_POST['cobw_min_qty'] ) ? max( 1, absint( $_POST['cobw_min_qty'] ) ) : 1 );
		update_post_meta( $post_id, '_cobw_max_qty', isset( $_POST['cobw_max_qty'] ) ? absint( $_POST['cobw_max_qty'] ) : 0 );

		// Active price, used for sorting.
		$active = ( '' !== $sale && ( '' === $price || (float) $sale < (float) $price ) ) ? $sale : $price;
		update_post_meta( $post_id, '_cobw_active_price', '' === $active ? 0 : (float) $active );
		update_post_meta( $post_id, '_cobw_on_sale', ( '' !== $sale && '' !== $price && (float) $sale < (float) $price ) ? '1' : '0' );

		// Options.
		$clean = array();
		if ( isset( $_POST['cobw_options'] ) && is_array( $_POST['cobw_options'] ) ) {
			foreach ( wp_unslash( $_POST['cobw_options'] ) as $row ) { // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- each value sanitized below.
				$name = isset( $row['name'] ) ? sanitize_text_field( $row['name'] ) : '';
				$vals = isset( $row['values'] ) ? sanitize_textarea_field( $row['values'] ) : '';
				if ( '' === $name || '' === trim( $vals ) ) {
					continue;
				}
				$clean[] = array(
					'name'     => $name,
					'values'   => $vals,
					'required' => ! empty( $row['required'] ) ? '1' : '0',
				);
			}
		}
		update_post_meta( $post_id, '_cobw_options', $clean );

		// Gallery.
		$gallery = isset( $_POST['cobw_gallery'] ) ? sanitize_text_field( wp_unslash( $_POST['cobw_gallery'] ) ) : '';
		$gallery = array_values( array_filter( array_map( 'absint', explode( ',', $gallery ) ) ) );
		update_post_meta( $post_id, '_cobw_gallery', $gallery );
	}

	/**
	 * List columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'title' === $key ) {
				$new['cobw_thumb'] = '<span class="dashicons dashicons-format-image" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Image', 'vortiqo-chat-order' ) . '</span>';
			}
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['cobw_price'] = __( 'Price', 'vortiqo-chat-order' );
				$new['cobw_stock'] = __( 'Availability', 'vortiqo-chat-order' );
				$new['cobw_sku']   = __( 'SKU', 'vortiqo-chat-order' );
				$new['cobw_feat']  = '<span class="dashicons dashicons-star-filled" aria-hidden="true"></span><span class="screen-reader-text">' . esc_html__( 'Featured', 'vortiqo-chat-order' ) . '</span>';
			}
		}
		return $new;
	}

	/**
	 * Column output.
	 *
	 * @param string $column  Column.
	 * @param int    $post_id Post.
	 */
	public function column( $column, $post_id ) {
		switch ( $column ) {
			case 'cobw_thumb':
				$p = cobw_get_product( $post_id );
				if ( $p && $p['image_id'] ) {
					echo wp_get_attachment_image( $p['image_id'], array( 48, 48 ) );
				}
				break;
			case 'cobw_price':
				$p = cobw_get_product( $post_id );
				if ( $p ) {
					echo wp_kses_post( cobw_price_html( $p ) );
				}
				break;
			case 'cobw_stock':
				$stock    = get_post_meta( $post_id, '_cobw_stock', true );
				$statuses = cobw_stock_statuses();
				$stock    = isset( $statuses[ $stock ] ) ? $stock : 'instock';
				echo '<span class="cobw-stock cobw-stock--' . esc_attr( $stock ) . '">' . esc_html( $statuses[ $stock ] ) . '</span>';
				break;
			case 'cobw_sku':
				echo esc_html( get_post_meta( $post_id, '_cobw_sku', true ) );
				break;
			case 'cobw_feat':
				echo '1' === get_post_meta( $post_id, '_cobw_featured', true ) ? '<span class="dashicons dashicons-star-filled cobw-star" aria-label="' . esc_attr__( 'Featured', 'vortiqo-chat-order' ) . '"></span>' : '';
				break;
		}
	}

	/**
	 * Sortable columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function sortable( $columns ) {
		$columns['cobw_price'] = 'cobw_price';
		$columns['cobw_sku']   = 'cobw_sku';
		return $columns;
	}

	/**
	 * Sort in admin.
	 *
	 * @param WP_Query $query Query.
	 */
	public function admin_sort( $query ) {
		if ( ! is_admin() || ! $query->is_main_query() || 'cobw_product' !== $query->get( 'post_type' ) ) {
			return;
		}
		$orderby = $query->get( 'orderby' );
		if ( 'cobw_price' === $orderby ) {
			$query->set( 'meta_key', '_cobw_active_price' );
			$query->set( 'orderby', 'meta_value_num' );
		} elseif ( 'cobw_sku' === $orderby ) {
			$query->set( 'meta_key', '_cobw_sku' );
			$query->set( 'orderby', 'meta_value' );
		}
	}
}
