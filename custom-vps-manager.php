<?php
/**
 * Plugin Name: Custom VPS Manager
 * Description: Hosting lifecycle management for Standard VPS and game-server services.
 * Version: 0.1.0
 * Requires at least: 6.4
 * Requires PHP: 8.0
 * Author: Henno
 * Text Domain: custom-vps-manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'CUSTOM_VPS_MANAGER_VERSION', '0.1.0' );
define( 'CUSTOM_VPS_MANAGER_FILE', __FILE__ );
define( 'CUSTOM_VPS_MANAGER_PATH', plugin_dir_path( __FILE__ ) );

require_once CUSTOM_VPS_MANAGER_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'Custom_VPS_Manager_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Custom_VPS_Manager_Plugin', 'deactivate' ) );

Custom_VPS_Manager_Plugin::instance();
