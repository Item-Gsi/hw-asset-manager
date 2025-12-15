<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HWAM_Logger {

	public static function create_table() {
		global $wpdb;

		$table = $wpdb->prefix . 'hwam_logs';
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			asset_id BIGINT NOT NULL,
			user_id BIGINT NULL,
			event_type VARCHAR(50) NOT NULL,
			event_meta LONGTEXT,
			created_at DATETIME NOT NULL,
			PRIMARY KEY (id)
		) $charset;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );
	}

	public function log( $asset_id, $user_id, $type, $meta = array() ) {
		global $wpdb;

		$wpdb->insert(
			$wpdb->prefix . 'hwam_logs',
			array(
				'asset_id'   => $asset_id,
				'user_id'    => $user_id,
				'event_type' => $type,
				'event_meta' => maybe_serialize( $meta ),
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	public function get_logs_for_asset( $asset_id ) {
		global $wpdb;

		return $wpdb->get_results(
			$wpdb->prepare(
				"SELECT * FROM {$wpdb->prefix}hwam_logs WHERE asset_id = %d ORDER BY created_at DESC",
				$asset_id
			),
			ARRAY_A
		);
	}
}
