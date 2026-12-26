<?php
/**
 * CSV import and export of products.
 *
 * Columns (header row, any order, only "name" is required):
 * name, description, short_description, price, sale_price, sku, stock, categories,
 * badge, featured, min_qty, max_qty, options, image, gallery, menu_order, status
 *
 * categories: "Shawls | Winter" (use "Parent > Child" for sub-categories)
 * options:    "Color=Maroon,Black; Size=Standard,Large|+500" (add "?" after the name to make it optional: "Gift wrap?=Yes|+150")
 * gallery:    image URLs separated by commas
 *
 * @package Vortiqo_Chat_Order
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Importer class.
 */
class COBW_Importer {

	const MAX_ROWS = 1000;

	/**
	 * Instance.
	 *
	 * @var COBW_Importer
	 */
	private static $instance = null;

	/**
	 * Get instance.
	 *
	 * @return COBW_Importer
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
		add_action( 'admin_menu', array( $this, 'menu' ), 21 );
		add_action( 'admin_post_cobw_import', array( $this, 'handle_import' ) );
		add_action( 'admin_post_cobw_export_products', array( $this, 'handle_export' ) );
		add_action( 'admin_post_cobw_sample_csv', array( $this, 'handle_sample' ) );
	}

	/**
	 * Column names.
	 *
	 * @return array
	 */
	public static function columns() {
		return array( 'name', 'description', 'short_description', 'price', 'sale_price', 'sku', 'stock', 'categories', 'badge', 'featured', 'min_qty', 'max_qty', 'options', 'image', 'gallery', 'menu_order', 'status' );
	}

	/**
	 * Menu.
	 */
	public function menu() {
		add_submenu_page(
			'edit.php?post_type=cobw_product',
			__( 'Import / Export Products', 'vortiqo-chat-order' ),
			__( 'Import / Export', 'vortiqo-chat-order' ),
			'manage_options',
			'cobw-import',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Page.
	 */
	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$result = get_transient( 'cobw_import_result_' . get_current_user_id() );
		if ( $result ) {
			delete_transient( 'cobw_import_result_' . get_current_user_id() );
		}
		?>
		<div class="wrap cobw-import-wrap">
			<h1><?php esc_html_e( 'Import / Export Products', 'vortiqo-chat-order' ); ?></h1>

			<?php if ( is_array( $result ) ) : ?>
				<div class="notice <?php echo empty( $result['errors'] ) ? 'notice-success' : 'notice-warning'; ?>">
					<p>
						<?php
						echo esc_html(
							sprintf(
								/* translators: 1: created, 2: updated, 3: skipped */
								__( 'Import finished: %1$d created, %2$d updated, %3$d skipped.', 'vortiqo-chat-order' ),
								$result['created'],
								$result['updated'],
								$result['skipped']
							)
						);
						?>
					</p>
					<?php if ( ! empty( $result['errors'] ) ) : ?>
						<ul class="cobw-import-errors">
							<?php foreach ( array_slice( $result['errors'], 0, 30 ) as $error ) : ?>
								<li><?php echo esc_html( $error ); ?></li>
							<?php endforeach; ?>
						</ul>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div class="cobw-import-grid">
				<div class="card">
					<h2><?php esc_html_e( 'Import from CSV', 'vortiqo-chat-order' ); ?></h2>
					<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" enctype="multipart/form-data">
						<input type="hidden" name="action" value="cobw_import" />
						<?php wp_nonce_field( 'cobw_import', 'cobw_import_nonce' ); ?>
						<p>
							<label for="cobw_csv"><strong><?php esc_html_e( 'CSV file', 'vortiqo-chat-order' ); ?></strong></label><br />
							<input type="file" id="cobw_csv" name="cobw_csv" accept=".csv,text/csv" required />
						</p>
						<p><label><input type="checkbox" name="cobw_update" value="1" checked /> <?php esc_html_e( 'Update existing products with the same SKU', 'vortiqo-chat-order' ); ?></label></p>
						<p><label><input type="checkbox" name="cobw_images" value="1" checked /> <?php esc_html_e( 'Download images from the image and gallery URLs', 'vortiqo-chat-order' ); ?></label></p>
						<p><label><input type="checkbox" name="cobw_draft" value="1" /> <?php esc_html_e( 'Import as drafts (check them before publishing)', 'vortiqo-chat-order' ); ?></label></p>
						<?php submit_button( __( 'Import products', 'vortiqo-chat-order' ), 'primary', 'submit', false ); ?>
						<p class="description"><?php esc_html_e( 'Downloading images can take a while. For big files import in parts of 100–200 products.', 'vortiqo-chat-order' ); ?></p>
					</form>
				</div>

				<div class="card">
					<h2><?php esc_html_e( 'Export', 'vortiqo-chat-order' ); ?></h2>
					<p><?php esc_html_e( 'Download all products as a CSV file. You can edit it in Excel or Google Sheets and import it again.', 'vortiqo-chat-order' ); ?></p>
					<p>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cobw_export_products' ), 'cobw_export_products' ) ); ?>"><?php esc_html_e( 'Export products', 'vortiqo-chat-order' ); ?></a>
						<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=cobw_sample_csv' ), 'cobw_sample_csv' ) ); ?>"><?php esc_html_e( 'Download sample CSV', 'vortiqo-chat-order' ); ?></a>
					</p>
				</div>
			</div>

			<h2><?php esc_html_e( 'CSV columns', 'vortiqo-chat-order' ); ?></h2>
			<table class="widefat striped cobw-help-table">
				<tbody>
					<tr><td><code>name</code></td><td><?php esc_html_e( 'Product name (required).', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>description</code>, <code>short_description</code></td><td><?php esc_html_e( 'Full and short description. Basic HTML is allowed.', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>price</code>, <code>sale_price</code></td><td><?php esc_html_e( 'Numbers only, e.g. 4500. Leave price empty for "Price on request".', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>sku</code></td><td><?php esc_html_e( 'Product code. Used to find and update existing products.', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>stock</code></td><td><code>instock</code>, <code>outofstock</code>, <code>preorder</code></td></tr>
					<tr><td><code>categories</code></td><td><?php esc_html_e( 'Separate with |, e.g. "Shawls | Winter". Use "Parent > Child" for sub-categories. Missing categories are created.', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>badge</code>, <code>featured</code></td><td><?php esc_html_e( 'Badge text, and yes/no for featured.', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>min_qty</code>, <code>max_qty</code></td><td><?php esc_html_e( 'Quantity limits (optional).', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>options</code></td><td><?php esc_html_e( 'Groups separated by ";", values by ",". Price change with "|+amount". Example: Color=Maroon,Black; Size=Standard,Large|+500. Add "?" after the name for an optional choice: Gift wrap?=Yes|+150', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>image</code>, <code>gallery</code></td><td><?php esc_html_e( 'Main image URL, and gallery image URLs separated by commas. Images from your own Media Library are reused when the URL matches.', 'vortiqo-chat-order' ); ?></td></tr>
					<tr><td><code>menu_order</code>, <code>status</code></td><td><?php esc_html_e( 'Sort position number, and publish or draft.', 'vortiqo-chat-order' ); ?></td></tr>
				</tbody>
			</table>
		</div>
		<?php
	}

	/* -----------------------------------------------------------------
	 * Parsing (no side effects, easy to test)
	 * -------------------------------------------------------------- */

	/**
	 * Read CSV text into rows keyed by column name.
	 *
	 * @param string $text CSV contents.
	 * @return array|WP_Error
	 */
	public static function read_csv( $text ) {
		$text = preg_replace( '/^\xEF\xBB\xBF/', '', (string) $text );
		if ( ! function_exists( 'mb_check_encoding' ) || ! mb_check_encoding( $text, 'UTF-8' ) ) {
			if ( function_exists( 'mb_convert_encoding' ) ) {
				$text = mb_convert_encoding( $text, 'UTF-8', 'Windows-1252' );
			}
		}

		$first     = strtok( $text, "\n" );
		$delimiter = ( substr_count( (string) $first, ';' ) > substr_count( (string) $first, ',' ) ) ? ';' : ',';

		$handle = fopen( 'php://temp', 'r+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $handle, $text ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		rewind( $handle );

		$header = fgetcsv( $handle, 0, $delimiter, '"', '\\' );
		if ( ! $header ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return new WP_Error( 'cobw_csv', __( 'The CSV file is empty.', 'vortiqo-chat-order' ) );
		}
		$header = array_map(
			function ( $h ) {
				return str_replace( array( ' ', '-' ), '_', strtolower( trim( (string) $h ) ) );
			},
			$header
		);
		if ( ! in_array( 'name', $header, true ) ) {
			fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
			return new WP_Error( 'cobw_csv', __( 'The CSV needs a "name" column in the first row.', 'vortiqo-chat-order' ) );
		}

		$rows = array();
		$line = 1;
		while ( ( $data = fgetcsv( $handle, 0, $delimiter, '"', '\\' ) ) !== false ) { // phpcs:ignore WordPress.CodeAnalysis.AssignmentInCondition.FoundInWhileCondition
			$line++;
			if ( array( null ) === $data || '' === trim( implode( '', $data ) ) ) {
				continue;
			}
			$row = array( '_line' => $line );
			foreach ( $header as $i => $col ) {
				$row[ $col ] = isset( $data[ $i ] ) ? trim( (string) $data[ $i ] ) : '';
			}
			$rows[] = $row;
			if ( count( $rows ) >= self::MAX_ROWS ) {
				break;
			}
		}
		fclose( $handle ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		return $rows;
	}

	/**
	 * Turn "Color=Maroon,Black; Size=Standard,Large|+500" into the stored options format.
	 *
	 * @param string $text Options text.
	 * @return array
	 */
	public static function parse_options( $text ) {
		$out = array();
		foreach ( explode( ';', (string) $text ) as $group ) {
			$parts = explode( '=', $group, 2 );
			if ( 2 !== count( $parts ) ) {
				continue;
			}
			$name     = trim( $parts[0] );
			$required = '1';
			if ( '?' === substr( $name, -1 ) ) {
				$name     = trim( substr( $name, 0, -1 ) );
				$required = '0';
			}
			$values = array();
			foreach ( explode( ',', $parts[1] ) as $value ) {
				$value = trim( $value );
				if ( '' === $value ) {
					continue;
				}
				// Normalise "Large|+500" to "Large | +500" (the format used in the product editor).
				$bits     = array_map( 'trim', explode( '|', $value, 2 ) );
				$values[] = isset( $bits[1] ) && '' !== $bits[1] ? $bits[0] . ' | ' . $bits[1] : $bits[0];
			}
			if ( '' === $name || ! $values ) {
				continue;
			}
			$out[] = array(
				'name'     => sanitize_text_field( $name ),
				'values'   => sanitize_textarea_field( implode( "\n", $values ) ),
				'required' => $required,
			);
		}
		return $out;
	}

	/**
	 * Stored options back to CSV text.
	 *
	 * @param mixed $options Stored options.
	 * @return string
	 */
	public static function options_to_text( $options ) {
		$groups = array();
		foreach ( (array) $options as $group ) {
			if ( empty( $group['name'] ) || empty( $group['values'] ) ) {
				continue;
			}
			$text   = (string) $group['values'];
			$values = preg_match( '/[\r\n]/', $text ) ? preg_split( '/[\r\n]+/', $text ) : explode( ',', $text );
			$values = array_filter(
				array_map(
					function ( $v ) {
						return str_replace( ' | ', '|', trim( $v ) );
					},
					$values
				)
			);
			$optional = isset( $group['required'] ) && '0' === (string) $group['required'];
			$groups[] = $group['name'] . ( $optional ? '?' : '' ) . '=' . implode( ',', $values );
		}
		return implode( '; ', $groups );
	}

	/**
	 * Clean one CSV row into product data.
	 *
	 * @param array $row Row.
	 * @return array|WP_Error
	 */
	public static function clean_row( $row ) {
		$get = function ( $key ) use ( $row ) {
			$v = isset( $row[ $key ] ) ? (string) $row[ $key ] : '';
			// Undo the spreadsheet-formula guard added by the exporter.
			return preg_match( "/^'[=+\\-@]/", $v ) ? substr( $v, 1 ) : $v;
		};

		$name = sanitize_text_field( $get( 'name' ) );
		if ( '' === $name ) {
			/* translators: %d line number */
			return new WP_Error( 'cobw_row', sprintf( __( 'Line %d: name is empty, skipped.', 'vortiqo-chat-order' ), isset( $row['_line'] ) ? $row['_line'] : 0 ) );
		}

		$stock = sanitize_key( $get( 'stock' ) );
		$map   = array(
			'in_stock'     => 'instock',
			'out_of_stock' => 'outofstock',
			'outofstock'   => 'outofstock',
			'0'            => 'outofstock',
			'no'           => 'outofstock',
			'preorder'     => 'preorder',
			'made_to_order' => 'preorder',
		);
		$stock = isset( $map[ $stock ] ) ? $map[ $stock ] : ( array_key_exists( $stock, cobw_stock_statuses() ) ? $stock : 'instock' );

		$cats = array();
		foreach ( explode( '|', $get( 'categories' ) ) as $path ) {
			$path = array_values( array_filter( array_map( 'trim', explode( '>', $path ) ) ) );
			if ( $path ) {
				$cats[] = array_map( 'sanitize_text_field', $path );
			}
		}

		$gallery = array();
		foreach ( explode( ',', $get( 'gallery' ) ) as $url ) {
			$url = esc_url_raw( trim( $url ) );
			if ( $url ) {
				$gallery[] = $url;
			}
		}

		$featured = strtolower( $get( 'featured' ) );
		$status   = strtolower( $get( 'status' ) );

		return array(
			'name'       => $name,
			'content'    => wp_kses_post( $get( 'description' ) ),
			'excerpt'    => wp_kses_post( $get( 'short_description' ) ),
			'price'      => cobw_sanitize_price( $get( 'price' ) ),
			'sale'       => cobw_sanitize_price( $get( 'sale_price' ) ),
			'sku'        => sanitize_text_field( $get( 'sku' ) ),
			'stock'      => $stock,
			'categories' => $cats,
			'badge'      => sanitize_text_field( $get( 'badge' ) ),
			'featured'   => in_array( $featured, array( '1', 'yes', 'true', 'y' ), true ) ? '1' : '0',
			'min_qty'    => max( 1, absint( $get( 'min_qty' ) ) ),
			'max_qty'    => absint( $get( 'max_qty' ) ),
			'options'    => self::parse_options( $get( 'options' ) ),
			'image'      => esc_url_raw( $get( 'image' ) ),
			'gallery'    => $gallery,
			'menu_order' => (int) $get( 'menu_order' ),
			'status'     => in_array( $status, array( 'draft', 'pending', 'private' ), true ) ? $status : 'publish',
			'line'       => isset( $row['_line'] ) ? (int) $row['_line'] : 0,
		);
	}

	/* -----------------------------------------------------------------
	 * Import
	 * -------------------------------------------------------------- */

	/**
	 * Handle the upload.
	 */
	public function handle_import() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to import products.', 'vortiqo-chat-order' ) );
		}
		check_admin_referer( 'cobw_import', 'cobw_import_nonce' );

		$result = array(
			'created' => 0,
			'updated' => 0,
			'skipped' => 0,
			'errors'  => array(),
		);

		$file = isset( $_FILES['cobw_csv'] ) ? $_FILES['cobw_csv'] : null; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- checked below.
		if ( ! $file || ! empty( $file['error'] ) || empty( $file['tmp_name'] ) || ! is_uploaded_file( $file['tmp_name'] ) ) {
			$result['errors'][] = __( 'No file was uploaded.', 'vortiqo-chat-order' );
		} else {
			$check = wp_check_filetype( sanitize_file_name( $file['name'] ), array( 'csv' => 'text/csv', 'txt' => 'text/plain' ) );
			if ( ! $check['ext'] ) {
				$result['errors'][] = __( 'Please upload a .csv file.', 'vortiqo-chat-order' );
			} else {
				$text = file_get_contents( $file['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local uploaded file.
				$rows = self::read_csv( $text );
				if ( is_wp_error( $rows ) ) {
					$result['errors'][] = $rows->get_error_message();
				} else {
					$result = $this->import_rows(
						$rows,
						array(
							'update' => ! empty( $_POST['cobw_update'] ),
							'images' => ! empty( $_POST['cobw_images'] ),
							'draft'  => ! empty( $_POST['cobw_draft'] ),
						)
					);
				}
			}
		}

		set_transient( 'cobw_import_result_' . get_current_user_id(), $result, 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'edit.php?post_type=cobw_product&page=cobw-import' ) );
		exit;
	}

	/**
	 * Import rows.
	 *
	 * @param array $rows Rows from read_csv().
	 * @param array $args update, images, draft (bool).
	 * @return array Result counts and errors.
	 */
	public function import_rows( $rows, $args ) {
		if ( function_exists( 'set_time_limit' ) ) {
			@set_time_limit( 600 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
		}
		if ( $args['images'] && ! function_exists( 'media_sideload_image' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$result = array(
			'created' => 0,
			'updated' => 0,
			'skipped' => 0,
			'errors'  => array(),
		);

		foreach ( $rows as $row ) {
			$p = self::clean_row( $row );
			if ( is_wp_error( $p ) ) {
				$result['skipped']++;
				$result['errors'][] = $p->get_error_message();
				continue;
			}

			$existing = 0;
			if ( $args['update'] && '' !== $p['sku'] ) {
				$found    = get_posts(
					array(
						'post_type'      => 'cobw_product',
						'post_status'    => 'any',
						'posts_per_page' => 1,
						'fields'         => 'ids',
						'meta_key'       => '_cobw_sku', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
						'meta_value'     => $p['sku'], // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
					)
				);
				$existing = $found ? (int) $found[0] : 0;
			}

			$post = array(
				'post_type'    => 'cobw_product',
				'post_title'   => $p['name'],
				'post_content' => $p['content'],
				'post_excerpt' => $p['excerpt'],
				'post_status'  => $args['draft'] ? 'draft' : $p['status'],
				'menu_order'   => $p['menu_order'],
			);
			if ( $existing ) {
				$post['ID'] = $existing;
				$id         = wp_update_post( $post, true );
			} else {
				$id = wp_insert_post( $post, true );
			}
			if ( is_wp_error( $id ) || ! $id ) {
				$result['skipped']++;
				/* translators: 1: line, 2: error */
				$result['errors'][] = sprintf( __( 'Line %1$d: %2$s', 'vortiqo-chat-order' ), $p['line'], is_wp_error( $id ) ? $id->get_error_message() : __( 'could not save.', 'vortiqo-chat-order' ) );
				continue;
			}

			$this->save_meta( $id, $p );
			$this->save_categories( $id, $p['categories'] );

			if ( $args['images'] ) {
				$this->save_images( $id, $p, $result['errors'] );
			}

			$existing ? $result['updated']++ : $result['created']++;
		}

		return $result;
	}

	/**
	 * Save product meta (same keys as the product editor).
	 *
	 * @param int   $id Post ID.
	 * @param array $p  Clean row.
	 */
	private function save_meta( $id, $p ) {
		$active = ( '' !== $p['sale'] && ( '' === $p['price'] || (float) $p['sale'] < (float) $p['price'] ) ) ? $p['sale'] : $p['price'];
		update_post_meta( $id, '_cobw_price', $p['price'] );
		update_post_meta( $id, '_cobw_sale_price', $p['sale'] );
		update_post_meta( $id, '_cobw_active_price', '' === $active ? 0 : (float) $active );
		update_post_meta( $id, '_cobw_on_sale', ( '' !== $p['sale'] && '' !== $p['price'] && (float) $p['sale'] < (float) $p['price'] ) ? '1' : '0' );
		update_post_meta( $id, '_cobw_sku', $p['sku'] );
		update_post_meta( $id, '_cobw_stock', $p['stock'] );
		update_post_meta( $id, '_cobw_badge', $p['badge'] );
		update_post_meta( $id, '_cobw_featured', $p['featured'] );
		update_post_meta( $id, '_cobw_min_qty', $p['min_qty'] );
		update_post_meta( $id, '_cobw_max_qty', $p['max_qty'] );
		update_post_meta( $id, '_cobw_options', $p['options'] );
	}

	/**
	 * Assign categories, creating them (and parents) when needed.
	 *
	 * @param int   $id    Post ID.
	 * @param array $paths List of category paths.
	 */
	private function save_categories( $id, $paths ) {
		$term_ids = array();
		foreach ( $paths as $path ) {
			$parent = 0;
			foreach ( $path as $name ) {
				$term = term_exists( $name, 'cobw_category', $parent );
				if ( ! $term ) {
					$term = wp_insert_term( $name, 'cobw_category', array( 'parent' => $parent ) );
				}
				if ( is_wp_error( $term ) ) {
					$parent = 0;
					break;
				}
				$parent = (int) ( is_array( $term ) ? $term['term_id'] : $term );
			}
			if ( $parent ) {
				$term_ids[] = $parent;
			}
		}
		wp_set_object_terms( $id, $term_ids, 'cobw_category', false );
	}

	/**
	 * Download (or reuse) images.
	 *
	 * @param int   $id     Post ID.
	 * @param array $p      Clean row.
	 * @param array $errors Errors (by reference).
	 */
	private function save_images( $id, $p, &$errors ) {
		if ( $p['image'] ) {
			$img = $this->image_id( $p['image'], $id, $p['name'] );
			if ( is_wp_error( $img ) ) {
				/* translators: 1: line, 2: error */
				$errors[] = sprintf( __( 'Line %1$d: image not added (%2$s).', 'vortiqo-chat-order' ), $p['line'], $img->get_error_message() );
			} elseif ( $img ) {
				set_post_thumbnail( $id, $img );
			}
		}
		if ( $p['gallery'] ) {
			$ids = array();
			foreach ( $p['gallery'] as $url ) {
				$img = $this->image_id( $url, $id, $p['name'] );
				if ( is_wp_error( $img ) ) {
					/* translators: 1: line, 2: error */
					$errors[] = sprintf( __( 'Line %1$d: gallery image not added (%2$s).', 'vortiqo-chat-order' ), $p['line'], $img->get_error_message() );
				} elseif ( $img ) {
					$ids[] = $img;
				}
			}
			update_post_meta( $id, '_cobw_gallery', $ids );
		}
	}

	/**
	 * Get an attachment ID for a URL: reuse one already imported, else download it.
	 *
	 * @param string $url     URL.
	 * @param int    $post_id Post.
	 * @param string $title   Title.
	 * @return int|WP_Error
	 */
	private function image_id( $url, $post_id, $title ) {
		$local = attachment_url_to_postid( $url );
		if ( $local ) {
			return $local;
		}
		$found = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'meta_key'       => '_cobw_source_url', // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_key
				'meta_value'     => $url, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_value
			)
		);
		if ( $found ) {
			return (int) $found[0];
		}
		$att = media_sideload_image( $url, $post_id, $title, 'id' );
		if ( ! is_wp_error( $att ) ) {
			update_post_meta( $att, '_cobw_source_url', $url );
		}
		return $att;
	}

	/* -----------------------------------------------------------------
	 * Export & sample
	 * -------------------------------------------------------------- */

	/**
	 * Export all products.
	 */
	public function handle_export() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to export products.', 'vortiqo-chat-order' ) );
		}
		check_admin_referer( 'cobw_export_products' );

		$rows = array();
		$ids  = get_posts(
			array(
				'post_type'      => 'cobw_product',
				'post_status'    => array( 'publish', 'draft', 'pending', 'private' ),
				'posts_per_page' => -1,
				'orderby'        => array(
					'menu_order' => 'ASC',
					'title'      => 'ASC',
				),
				'fields'         => 'ids',
			)
		);
		foreach ( $ids as $id ) {
			$post  = get_post( $id );
			$cats  = array();
			$terms = get_the_terms( $id, 'cobw_category' );
			foreach ( is_array( $terms ) ? $terms : array() as $term ) {
				$path = array( $term->name );
				foreach ( get_ancestors( $term->term_id, 'cobw_category', 'taxonomy' ) as $anc ) {
					$a = get_term( $anc, 'cobw_category' );
					if ( $a && ! is_wp_error( $a ) ) {
						array_unshift( $path, $a->name );
					}
				}
				$cats[] = implode( ' > ', $path );
			}
			$gallery = array();
			foreach ( (array) get_post_meta( $id, '_cobw_gallery', true ) as $g ) {
				$u = $g ? wp_get_attachment_url( $g ) : '';
				if ( $u ) {
					$gallery[] = $u;
				}
			}
			$thumb  = get_post_thumbnail_id( $id );
			$rows[] = array(
				$post->post_title,
				$post->post_content,
				$post->post_excerpt,
				get_post_meta( $id, '_cobw_price', true ),
				get_post_meta( $id, '_cobw_sale_price', true ),
				get_post_meta( $id, '_cobw_sku', true ),
				get_post_meta( $id, '_cobw_stock', true ),
				implode( ' | ', $cats ),
				get_post_meta( $id, '_cobw_badge', true ),
				'1' === get_post_meta( $id, '_cobw_featured', true ) ? 'yes' : 'no',
				get_post_meta( $id, '_cobw_min_qty', true ),
				get_post_meta( $id, '_cobw_max_qty', true ),
				self::options_to_text( get_post_meta( $id, '_cobw_options', true ) ),
				$thumb ? wp_get_attachment_url( $thumb ) : '',
				implode( ',', $gallery ),
				$post->menu_order,
				$post->post_status,
			);
		}
		$this->send_csv( 'catalog-products-' . gmdate( 'Y-m-d' ) . '.csv', $rows );
	}

	/**
	 * Sample file.
	 */
	public function handle_sample() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to do this.', 'vortiqo-chat-order' ) );
		}
		check_admin_referer( 'cobw_sample_csv' );
		$this->send_csv(
			'catalog-sample.csv',
			array(
				array( 'Embroidered Shawl', 'Hand embroidered wool shawl.', 'Our best seller.', '4500', '3999', 'SH-001', 'instock', 'Shawls > Winter', 'Best seller', 'yes', '1', '', 'Color=Maroon,Black,Navy; Size=Standard,Large|+500', '', '', '1', 'publish' ),
				array( 'Silk Dupatta', 'Light pure silk dupatta.', '', '2200', '', 'DP-001', 'instock', 'Dupattas', '', 'no', '1', '5', 'Gift wrap?=Yes|+150', '', '', '2', 'publish' ),
			)
		);
	}

	/**
	 * Stream a CSV download.
	 *
	 * @param string $filename File name.
	 * @param array  $rows     Rows (without header).
	 */
	private function send_csv( $filename, $rows ) {
		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=' . sanitize_file_name( $filename ) );
		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		fwrite( $out, "\xEF\xBB\xBF" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fputcsv( $out, self::columns(), ',', '"', '\\' );
		foreach ( $rows as $row ) {
			$row = array_map(
				function ( $v ) {
					$v = (string) $v;
					return ( '' !== $v && in_array( $v[0], array( '=', '+', '-', '@' ), true ) && ! is_numeric( $v ) ) ? "'" . $v : $v;
				},
				$row
			);
			fputcsv( $out, $row, ',', '"', '\\' );
		}
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		exit;
	}
}
