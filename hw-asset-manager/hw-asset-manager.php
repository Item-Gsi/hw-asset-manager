<?php
/**
 * Plugin Name: Hardware Asset Manager
 * Plugin URI:  https://github.com/tuo-username/hw-asset-manager
 * Description: Gestione avanzata degli asset hardware con lifecycle, manutenzione, notifiche e logging.
 * Version:     1.0.0
 * Author:      WP Plugin Architect
 * Author URI:  https://chatgpt.com/g/g-6cqBCrKTn-wp-plugin-architect
 * Text Domain: hw-asset-manager
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'HWAM_VERSION', '1.0.0' );
define( 'HWAM_PLUGIN_FILE', __FILE__ );
define( 'HWAM_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'HWAM_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once HWAM_PLUGIN_DIR . 'includes/class-hwam-plugin.php';
require_once HWAM_PLUGIN_DIR . 'includes/class-hwam-admin.php';
require_once HWAM_PLUGIN_DIR . 'includes/class-hwam-frontend.php';
require_once HWAM_PLUGIN_DIR . 'includes/class-hwam-list-table.php';
require_once HWAM_PLUGIN_DIR . 'includes/class-hwam-logger.php';

function hwam_bootstrap() {
	$plugin = new HWAM_Plugin();
	$plugin->run();
}
add_action( 'plugins_loaded', 'hwam_bootstrap' );

register_activation_hook( __FILE__, array( 'HWAM_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'HWAM_Plugin', 'deactivate' ) );
