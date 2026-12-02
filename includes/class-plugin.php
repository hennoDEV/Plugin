<?php

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main plugin bootstrap.
 */
final class Custom_VPS_Manager_Plugin {
	/** @var self|null */
	private static $instance = null;

	/**
	 * Return the shared plugin instance.
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Register runtime hooks.
	 */
	private function __construct() {
		// Feature services are registered here as their implementation begins.
	}

	/**
	 * Run activation setup.
	 */
	public static function activate() {
		if ( version_compare( PHP_VERSION, '8.0', '<' ) ) {
			deactivate_plugins( plugin_basename( CUSTOM_VPS_MANAGER_FILE ) );
			wp_die(
				esc_html__( 'Custom VPS Manager requires PHP 8.0 or later.', 'custom-vps-manager' ),
				esc_html__( 'Plugin activation failed', 'custom-vps-manager' ),
				array( 'back_link' => true )
			);
		}
	}

	/**
	 * Run deactivation cleanup.
	 *
	 * Persistent hosting records will be retained when this plugin is deactivated.
	 */
	public static function deactivate() {
		// No scheduled work or persistent data exists yet.
	}
}
