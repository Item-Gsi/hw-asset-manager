<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class HWAM_Plugin {

	public $admin;
	public $frontend;
	public $logger;

	public function run() {
		$this->logger = new HWAM_Logger();
		$this->admin = new HWAM_Admin( $this );
		$this->frontend = new HWAM_Frontend( $this );

		add_action( 'init', array( $this, 'register_roles' ) );
	}

	public static function activate() {
		global $wpdb;

		$table = $wpdb->prefix . 'hwam_assets';
		$charset = $wpdb->get_charset_collate();

		$sql = "CREATE TABLE $table (
			id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
			numeric_id BIGINT NOT NULL,
			title VARCHAR(255) NOT NULL,
			data LONGTEXT NOT NULL,
			flag_urgent TINYINT(1) DEFAULT 0,
			flag_attention TINYINT(1) DEFAULT 0,
			lifecycle VARCHAR(50) NOT NULL,
			created_at DATETIME NOT NULL,
			updated_at DATETIME NOT NULL,
			PRIMARY KEY (id)
		) $charset;";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		dbDelta( $sql );

		HWAM_Logger::create_table();

		self::add_roles();
	}

	public static function deactivate() {}

	private static function add_roles() {
		add_role(
			'hwam_manager',
			__( 'HW Asset Manager', 'hw-asset-manager' ),
			array(
				'read' => true,
				'view_hwam_assets' => true,
				'edit_hwam_assets' => true,
			)
		);

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( 'view_hwam_assets' );
			$admin->add_cap( 'edit_hwam_assets' );
			$admin->add_cap( 'manage_hwam_settings' );
		}
	}

	public function register_roles() {}
}
