<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HWAM_Frontend {

	private $plugin;

	public function __construct( $plugin ) {
		$this->plugin = $plugin;

		add_shortcode( 'hwam_assets', array( $this, 'shortcode_assets' ) );
	}

	public function shortcode_assets() {
		if ( ! is_user_logged_in() ) {
			return __( 'Devi essere loggato per visualizzare gli asset.', 'hw-asset-manager' );
		}

		global $wpdb;

		$assets = $wpdb->get_results(
			"SELECT * FROM {$wpdb->prefix}hwam_assets ORDER BY updated_at DESC",
			ARRAY_A
		);

		ob_start();
		?>
		<table class="hwam-frontend-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'ID', 'hw-asset-manager' ); ?></th>
					<th><?php esc_html_e( 'Nome', 'hw-asset-manager' ); ?></th>
					<th><?php esc_html_e( 'Lifecycle', 'hw-asset-manager' ); ?></th>
					<th><?php esc_html_e( 'Stato', 'hw-asset-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ( $assets as $asset ) : ?>
					<tr>
						<td><?php echo esc_html( $asset['numeric_id'] ); ?></td>
						<td><?php echo esc_html( $asset['title'] ); ?></td>
						<td><?php echo esc_html( $asset['lifecycle'] ); ?></td>
						<td>
							<?php
							if ( $asset['flag_urgent'] ) {
								echo '<strong style="color:red;">URGENTE</strong>';
							} elseif ( $asset['flag_attention'] ) {
								echo '<strong style="color:#e6b800;">ATTENZIONE</strong>';
							} else {
								echo '—';
							}
							?>
						</td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		return ob_get_clean();
	}
}
