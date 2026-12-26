<?php
/**
 * Post types and taxonomy.
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post types class.
 */
class COBW_Post_Types {

	/**
	 * Instance.
	 *
	 * @var COBW_Post_Types
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Post_Types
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
		add_action( 'init', array( __CLASS__, 'register' ), 5 );
		add_action( 'cobw_category_add_form_fields', array( $this, 'term_image_add' ) );
		add_action( 'cobw_category_edit_form_fields', array( $this, 'term_image_edit' ) );
		add_action( 'created_cobw_category', array( $this, 'term_image_save' ) );
		add_action( 'edited_cobw_category', array( $this, 'term_image_save' ) );
		add_filter( 'manage_edit-cobw_category_columns', array( $this, 'term_columns' ) );
		add_filter( 'manage_cobw_category_custom_column', array( $this, 'term_column' ), 10, 3 );
	}

	/**
	 * Register post types and taxonomy.
	 */
	public static function register() {
		$single = '1' === cobw_opt( 'single_pages' );

		register_post_type(
			'cobw_product',
			array(
				'labels'              => array(
					'name'               => __( 'Products', 'vortiqo-chat-order' ),
					'singular_name'      => __( 'Product', 'vortiqo-chat-order' ),
					'menu_name'          => __( 'Vortiqo Chat Order', 'vortiqo-chat-order' ),
					'all_items'          => __( 'All Products', 'vortiqo-chat-order' ),
					'add_new'            => __( 'Add Product', 'vortiqo-chat-order' ),
					'add_new_item'       => __( 'Add New Product', 'vortiqo-chat-order' ),
					'edit_item'          => __( 'Edit Product', 'vortiqo-chat-order' ),
					'new_item'           => __( 'New Product', 'vortiqo-chat-order' ),
					'view_item'          => __( 'View Product', 'vortiqo-chat-order' ),
					'search_items'       => __( 'Search Products', 'vortiqo-chat-order' ),
					'not_found'          => __( 'No products found.', 'vortiqo-chat-order' ),
					'not_found_in_trash' => __( 'No products found in Trash.', 'vortiqo-chat-order' ),
					'featured_image'     => __( 'Main product image', 'vortiqo-chat-order' ),
					'set_featured_image' => __( 'Set main product image', 'vortiqo-chat-order' ),
				),
				'public'              => $single,
				'publicly_queryable'  => $single,
				'exclude_from_search' => ! $single,
				'show_ui'             => true,
				'show_in_menu'        => true,
				'show_in_nav_menus'   => $single,
				'show_in_rest'        => true,
				'menu_icon'           => 'data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAyMCAyMCI+PHBhdGggZmlsbD0iYmxhY2siIGZpbGwtcnVsZT0iZXZlbm9kZCIgZD0iTTQgMmgxMmEzIDMgMCAwIDEgMyAzdjdhMyAzIDAgMCAxLTMgM0g5bC0zLjUgMy4yYy0uNC40LTEgLjEtMS0uNFYxNUg0YTMgMyAwIDAgMS0zLTNWNWEzIDMgMCAwIDEgMy0zem0wIDEuNkExLjQgMS40IDAgMCAwIDIuNiA1djdjMCAuOC42IDEuNCAxLjQgMS40aDIuMXYyLjFsMi4zLTIuMUgxNmMuOCAwIDEuNC0uNiAxLjQtMS40VjVjMC0uOC0uNi0xLjQtMS40LTEuNEg0ek00LjYgNWgybC40IDEuMmg4LjRsLTEuMyA0LjNIOC4xTDYuMyA2LjJINC42em0zLjkgNS45YS45NS45NSAwIDEgMSAwIDEuOS45NS45NSAwIDAgMSAwLTEuOXptNC40IDBhLjk1Ljk1IDAgMSAxIDAgMS45Ljk1Ljk1IDAgMCAxIDAtMS45eiIvPjwvc3ZnPgo=',
				'menu_position'       => 26,
				'supports'            => array( 'title', 'editor', 'excerpt', 'thumbnail', 'page-attributes' ),
				'has_archive'         => false,
				'rewrite'             => array(
					'slug'       => cobw_opt( 'product_slug' ),
					'with_front' => false,
				),
				'capability_type'     => 'post',
				'map_meta_cap'        => true,
			)
		);

		register_taxonomy(
			'cobw_category',
			'cobw_product',
			array(
				'labels'            => array(
					'name'          => __( 'Product Categories', 'vortiqo-chat-order' ),
					'singular_name' => __( 'Product Category', 'vortiqo-chat-order' ),
					'menu_name'     => __( 'Categories', 'vortiqo-chat-order' ),
					'add_new_item'  => __( 'Add New Category', 'vortiqo-chat-order' ),
					'edit_item'     => __( 'Edit Category', 'vortiqo-chat-order' ),
					'search_items'  => __( 'Search Categories', 'vortiqo-chat-order' ),
					'not_found'     => __( 'No categories found.', 'vortiqo-chat-order' ),
				),
				'hierarchical'      => true,
				'public'            => $single,
				'show_ui'           => true,
				'show_admin_column' => true,
				'show_in_rest'      => true,
				'show_in_nav_menus' => $single,
				'rewrite'           => array(
					'slug'         => cobw_opt( 'category_slug' ),
					'with_front'   => false,
					'hierarchical' => true,
				),
			)
		);

		register_post_type(
			'cobw_order',
			array(
				'labels'          => array(
					'name'          => __( 'Orders', 'vortiqo-chat-order' ),
					'singular_name' => __( 'Order', 'vortiqo-chat-order' ),
					'menu_name'     => __( 'Orders', 'vortiqo-chat-order' ),
					'all_items'     => __( 'Orders', 'vortiqo-chat-order' ),
					'edit_item'     => __( 'Order details', 'vortiqo-chat-order' ),
					'search_items'  => __( 'Search Orders', 'vortiqo-chat-order' ),
					'not_found'     => __( 'No orders yet. Orders appear here when customers send their basket on WhatsApp.', 'vortiqo-chat-order' ),
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => 'edit.php?post_type=cobw_product',
				'show_in_rest'    => false,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'capabilities'    => array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => true,
				'rewrite'         => false,
			)
		);
	}

	/**
	 * Category image: add form.
	 */
	public function term_image_add() {
		wp_nonce_field( 'cobw_term_image', 'cobw_term_nonce' );
		?>
		<div class="form-field">
			<label><?php esc_html_e( 'Category image', 'vortiqo-chat-order' ); ?></label>
			<?php $this->image_picker( 0 ); ?>
		</div>
		<?php
	}

	/**
	 * Category image: edit form.
	 *
	 * @param WP_Term $term Term.
	 */
	public function term_image_edit( $term ) {
		$image_id = (int) get_term_meta( $term->term_id, 'cobw_image', true );
		?>
		<tr class="form-field">
			<th scope="row"><label><?php esc_html_e( 'Category image', 'vortiqo-chat-order' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'cobw_term_image', 'cobw_term_nonce' ); ?>
				<?php $this->image_picker( $image_id ); ?>
			</td>
		</tr>
		<?php
	}

	/**
	 * Image picker markup.
	 *
	 * @param int $image_id Attachment.
	 */
	private function image_picker( $image_id ) {
		?>
		<div class="cobw-single-image">
			<div class="cobw-single-image__preview"><?php echo $image_id ? wp_get_attachment_image( $image_id, 'thumbnail' ) : ''; ?></div>
			<input type="hidden" name="cobw_image" value="<?php echo esc_attr( $image_id ? $image_id : '' ); ?>" />
			<button type="button" class="button cobw-single-image__pick"><?php esc_html_e( 'Choose image', 'vortiqo-chat-order' ); ?></button>
			<button type="button" class="button-link cobw-single-image__clear"><?php esc_html_e( 'Remove', 'vortiqo-chat-order' ); ?></button>
		</div>
		<?php
	}

	/**
	 * Save category image.
	 *
	 * @param int $term_id Term.
	 */
	public function term_image_save( $term_id ) {
		if ( ! isset( $_POST['cobw_term_nonce'] ) || ! wp_verify_nonce( sanitize_key( wp_unslash( $_POST['cobw_term_nonce'] ) ), 'cobw_term_image' ) ) {
			return;
		}
		if ( ! current_user_can( 'manage_categories' ) ) {
			return;
		}
		$image = isset( $_POST['cobw_image'] ) ? absint( $_POST['cobw_image'] ) : 0;
		if ( $image ) {
			update_term_meta( $term_id, 'cobw_image', $image );
		} else {
			delete_term_meta( $term_id, 'cobw_image' );
		}
	}

	/**
	 * Category list columns.
	 *
	 * @param array $columns Columns.
	 * @return array
	 */
	public function term_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			if ( 'name' === $key ) {
				$new['cobw_image'] = __( 'Image', 'vortiqo-chat-order' );
			}
			$new[ $key ] = $label;
		}
		return $new;
	}

	/**
	 * Category image column.
	 *
	 * @param string $content Content.
	 * @param string $column  Column.
	 * @param int    $term_id Term.
	 * @return string
	 */
	public function term_column( $content, $column, $term_id ) {
		if ( 'cobw_image' === $column ) {
			$image = (int) get_term_meta( $term_id, 'cobw_image', true );
			if ( $image ) {
				$content = wp_get_attachment_image( $image, array( 40, 40 ) );
			}
		}
		return $content;
	}
}
