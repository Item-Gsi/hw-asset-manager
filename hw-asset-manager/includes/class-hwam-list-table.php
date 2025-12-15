<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

class HWAM_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'asset',
				'plural'   => 'assets',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'            => '<input type="checkbox" />',
			'numeric_id'    => __( 'ID', 'hw-asset-manager' ),
			'title'         => __( 'Nome', 'hw-asset-manager' ),
			'lifecycle'     => __( 'Lifecycle', 'hw-asset-manager' ),
			'flags'         => __( 'Stato', 'hw-asset-manager' ),
			'updated_at'    => __( 'Ultimo aggiornamento', 'hw-asset-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf(
			'<input type="checkbox" name="asset_id[]" value="%d" />',
			$item['id']
		);
	}

	public function prepare_items() {
		global $wpdb;

		$per_page = 20;
		$current_page = $this->get_pagenum();
		$offset = ( $current_page - 1 ) * $per_page;

		$where = '1=1';

		if ( ! empty( $_GET['lifecycle'] ) ) {
			$where .= $wpdb->prepare(
				' AND lifecycle = %s',
				sanitize_text_field( $_GET['lifecycle'] )
			);
		}

		$total_items = $wpdb->get_var(
			"SELECT COUNT(*) FROM {$wpdb->prefix}hwam_assets WHERE $where"
		);

		$items = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}hwam_assets
				WHERE $where
				ORDER BY updated_at DESC
				LIMIT %d OFFSET %d",
				$per_page,
				$offset
			),
			ARRAY_A
		);

		$this->items = $items;

		$this->set_pagination_args(
			array(
				'total_items' => $total_items,
				'per_page'    => $per_page,
				'total_pages' => ceil( $total_items / $per_page ),
			)
		);
	}

	public function column_title( $item ) {
		$edit_url = admin_url( 'admin.php?page=hwam_add_asset&id=' . $item['id'] );

		$actions = array(
			'edit' => sprintf(
				'<a href="%s">%s</a>',
				esc_url( $edit_url ),
				__( 'Modifica', 'hw-asset-manager' )
			),
		);

		return sprintf(
			'<strong>%1$s</strong> %2$s',
			esc_html( $item['title'] ),
			$this->row_actions( $actions )
		);
	}

	public function column_flags( $item ) {
		if ( $item['flag_urgent'] ) {
			return '<span style="color:#fff;background:#d63638;padding:4px 8px;border-radius:3px;">URGENTE</span>';
		}

		if ( $item['flag_attention'] ) {
			return '<span style="color:#000;background:#ffeb3b;padding:4px 8px;border-radius:3px;">ATTENZIONE</span>';
		}

		return '—';
	}

	public function column_default( $item, $column_name ) {
		return esc_html( $item[ $column_name ] ?? '—' );
	}

	protected function get_bulk_actions() {
		return array();
	}

	public function extra_tablenav( $which ) {
		if ( 'top' !== $which ) {
			return;
		}
		?>
		<div class="alignleft actions">
			<select name="lifecycle">
				<option value=""><?php esc_html_e( 'Tutti i lifecycle', 'hw-asset-manager' ); ?></option>
				<?php
				foreach ( array( 'acquistato', 'assegnato', 'riassegnato', 'aggiornato', 'dismesso' ) as $state ) {
					printf(
						'<option value="%1$s"%2$s>%1$s</option>',
						esc_attr( $state ),
						selected( $_GET['lifecycle'] ?? '', $state, false )
					);
				}
				?>
			</select>
			<?php submit_button( __( 'Filtra', 'hw-asset-manager' ), '', 'filter_action', false ); ?>
		</div>
		<?php
	}
}
