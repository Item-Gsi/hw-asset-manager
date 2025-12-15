<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HWAM_Admin {

	private $plugin;

	public function __construct( $plugin ) {
		$this->plugin = $plugin;

		add_action( 'admin_menu', array( $this, 'menu' ) );
		add_action( 'admin_post_hwam_save_asset', array( $this, 'save_asset' ) );
		add_action( 'admin_post_hwam_delete_asset', array( $this, 'delete_asset' ) );
	}

	/**
	 * Admin menu
	 */
	public function menu() {
		add_menu_page(
			__( 'Asset Hardware', 'hw-asset-manager' ),
			__( 'Asset Hardware', 'hw-asset-manager' ),
			'view_hwam_assets',
			'hwam_assets',
			array( $this, 'list_page' ),
			'dashicons-desktop',
			26
		);

		add_submenu_page(
			'hwam_assets',
			__( 'Aggiungi Asset', 'hw-asset-manager' ),
			__( 'Aggiungi Asset', 'hw-asset-manager' ),
			'edit_hwam_assets',
			'hwam_add_asset',
			array( $this, 'edit_page' )
		);
	}

	/**
	 * List page
	 */
	public function list_page() {
		if ( ! current_user_can( 'view_hwam_assets' ) ) {
			wp_die( __( 'Accesso negato', 'hw-asset-manager' ) );
		}

		$table = new HWAM_List_Table();
		$table->prepare_items();

		echo '<div class="wrap"><h1>' . esc_html__( 'Asset Hardware', 'hw-asset-manager' ) . '</h1>';
		$table->display();
		echo '</div>';
	}

	/**
	 * Add / Edit asset page
	 */
	public function edit_page() {
		if ( ! current_user_can( 'edit_hwam_assets' ) ) {
			wp_die( __( 'Accesso negato', 'hw-asset-manager' ) );
		}

		global $wpdb;

		$asset_id = isset( $_GET['id'] ) ? intval( $_GET['id'] ) : 0;
		$table = $wpdb->prefix . 'hwam_assets';

		$asset = null;
		if ( $asset_id ) {
			$asset = $wpdb->get_row(
				$wpdb->prepare( "SELECT * FROM $table WHERE id = %d", $asset_id ),
				ARRAY_A
			);
		}

		$data = $asset ? maybe_unserialize( $asset['data'] ) : array();
		$docs = isset( $data['docs'] ) ? (array) $data['docs'] : array();
		$maint = isset( $data['maintenance'] ) ? (array) $data['maintenance'] : array();

		?>
		<div class="wrap">
			<h1><?php echo $asset ? esc_html__( 'Modifica Asset', 'hw-asset-manager' ) : esc_html__( 'Nuovo Asset', 'hw-asset-manager' ); ?></h1>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<?php wp_nonce_field( 'hwam_save_asset', 'hwam_nonce' ); ?>
				<input type="hidden" name="action" value="hwam_save_asset">
				<input type="hidden" name="asset_id" value="<?php echo esc_attr( $asset_id ); ?>">

				<table class="form-table">

					<tr>
						<th><?php esc_html_e( 'Nome Asset', 'hw-asset-manager' ); ?></th>
						<td><input type="text" name="title" class="regular-text" required value="<?php echo esc_attr( $asset['title'] ?? '' ); ?>"></td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Lifecycle', 'hw-asset-manager' ); ?></th>
						<td>
							<select name="lifecycle">
								<?php
								$states = array( 'acquistato', 'assegnato', 'riassegnato', 'aggiornato', 'dismesso' );
								foreach ( $states as $state ) {
									printf(
										'<option value="%1$s"%2$s>%1$s</option>',
										esc_attr( $state ),
										selected( $asset['lifecycle'] ?? '', $state, false )
									);
								}
								?>
							</select>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Fatture / Documenti', 'hw-asset-manager' ); ?></th>
						<td>
							<button type="button" class="button hwam-media" data-target="docs"><?php esc_html_e( 'Seleziona file', 'hw-asset-manager' ); ?></button>
							<div class="hwam-media-list">
								<?php foreach ( $docs as $id ) : ?>
									<input type="hidden" name="docs[]" value="<?php echo esc_attr( $id ); ?>">
									<?php echo esc_html( get_the_title( $id ) ); ?><br>
								<?php endforeach; ?>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Manutenzione', 'hw-asset-manager' ); ?></th>
						<td>
							<button type="button" class="button hwam-media" data-target="maintenance"><?php esc_html_e( 'Aggiungi file manutenzione', 'hw-asset-manager' ); ?></button>
							<div class="hwam-media-list">
								<?php foreach ( $maint as $id ) : ?>
									<input type="hidden" name="maintenance[]" value="<?php echo esc_attr( $id ); ?>">
									<?php echo esc_html( get_the_title( $id ) ); ?><br>
								<?php endforeach; ?>
							</div>
						</td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Urgente', 'hw-asset-manager' ); ?></th>
						<td><input type="checkbox" name="flag_urgent" value="1" <?php checked( $asset['flag_urgent'] ?? 0, 1 ); ?>></td>
					</tr>

					<tr>
						<th><?php esc_html_e( 'Attenzione', 'hw-asset-manager' ); ?></th>
						<td><input type="checkbox" name="flag_attention" value="1" <?php checked( $asset['flag_attention'] ?? 0, 1 ); ?>></td>
					</tr>

				</table>

				<p class="submit">
					<button type="submit" class="button button-primary"><?php esc_html_e( 'Salva Asset', 'hw-asset-manager' ); ?></button>
				</p>
			</form>
		</div>
		<?php
	}

	/**
	 * Save asset
	 */
	public function save_asset() {
		if ( ! current_user_can( 'edit_hwam_assets' ) ) {
			wp_die( __( 'Accesso negato', 'hw-asset-manager' ) );
		}

		check_admin_referer( 'hwam_save_asset', 'hwam_nonce' );

		global $wpdb;

		$table = $wpdb->prefix . 'hwam_assets';
		$asset_id = intval( $_POST['asset_id'] ?? 0 );

		$data = array(
			'docs'        => array_map( 'intval', $_POST['docs'] ?? array() ),
			'maintenance' => array_map( 'intval', $_POST['maintenance'] ?? array() ),
		);

		$row = array(
			'title'          => sanitize_text_field( $_POST['title'] ),
			'lifecycle'      => sanitize_text_field( $_POST['lifecycle'] ),
			'flag_urgent'    => isset( $_POST['flag_urgent'] ) ? 1 : 0,
			'flag_attention' => isset( $_POST['flag_attention'] ) ? 1 : 0,
			'data'           => maybe_serialize( $data ),
			'updated_at'     => current_time( 'mysql' ),
		);

		if ( $asset_id ) {
			$wpdb->update( $table, $row, array( 'id' => $asset_id ) );
			$this->plugin->logger->log( $asset_id, get_current_user_id(), 'update', $row );
		} else {
			$row['numeric_id'] = time();
			$row['created_at'] = current_time( 'mysql' );
			$wpdb->insert( $table, $row );
			$asset_id = $wpdb->insert_id;
			$this->plugin->logger->log( $asset_id, get_current_user_id(), 'create', $row );
		}

		wp_redirect( admin_url( 'admin.php?page=hwam_assets' ) );
		exit;
	}

	public function delete_asset() {}
}
