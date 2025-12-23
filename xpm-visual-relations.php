<?php

/**
 * Plugin Name: XPM Visual Relations
 * Plugin URI: https://example.com/xpm-visual-relations
 * Description: Visualiza las relaciones entre productos, ambientes y proyectos de XPM mediante shortcodes con grid responsive.
 * Version: 1.0.0
 * Author: XPM Team
 * Author URI: https://example.com
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: xpm-visual-relations
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Plugin constants
 */
define( 'XPM_VR_VERSION', '1.0.0' );
define( 'XPM_VR_PATH', plugin_dir_path( __FILE__ ) );
define( 'XPM_VR_URL', plugin_dir_url( __FILE__ ) );
define( 'XPM_VR_BASENAME', plugin_basename( __FILE__ ) );

/**
 * Check if XPM WooCommerce Integration is active
 *
 * @return bool
 */
function xpm_vr_check_dependencies() {
    // Check if the main XPM plugin class exists
    if ( ! class_exists( 'XPM_WC' ) ) {
        return false;
    }
    return true;
}

/**
 * Display admin notice if dependencies are not met
 */
function xpm_vr_admin_notice_missing_dependency() {
    ?>
    <div class="notice notice-error">
        <p>
            <strong><?php esc_html_e( 'XPM Visual Relations', 'xpm-visual-relations' ); ?></strong>:
            <?php esc_html_e( 'Este plugin requiere que XPM WooCommerce Integration esté instalado y activo.', 'xpm-visual-relations' ); ?>
        </p>
    </div>
    <?php
}

/**
 * Autoloader for plugin classes
 *
 * @param string $class_name The class name to load.
 */
function xpm_vr_autoloader( $class_name ) {
    // Only autoload our classes (XPM_VR or XPM_VR_*)
    if ( $class_name !== 'XPM_VR' && strpos( $class_name, 'XPM_VR_' ) !== 0 ) {
        return;
    }

    // Convert class name to file name
    $file_name = 'class-' . strtolower( str_replace( '_', '-', $class_name ) ) . '.php';
    $file_path = XPM_VR_PATH . 'includes/' . $file_name;

    if ( file_exists( $file_path ) ) {
        require_once $file_path;
    }
}
spl_autoload_register( 'xpm_vr_autoloader' );

/**
 * Initialize the plugin
 */
function xpm_vr_init() {
    // Check dependencies
    if ( ! xpm_vr_check_dependencies() ) {
        add_action( 'admin_notices', 'xpm_vr_admin_notice_missing_dependency' );
        return;
    }

    // Initialize the main plugin class
    XPM_VR::get_instance();
}
add_action( 'plugins_loaded', 'xpm_vr_init' );

/**
 * Plugin activation hook
 */
function xpm_vr_activate() {
    // Include plugin.php if not already loaded (needed for is_plugin_active)
    if ( ! function_exists( 'is_plugin_active' ) ) {
        include_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    // Check if the XPM WC plugin is active
    $xpm_wc_plugin = 'Plugin-Sincronizaci-n/xpm-woocommerce-integration.php';

    if ( ! is_plugin_active( $xpm_wc_plugin ) && ! is_plugin_active_for_network( $xpm_wc_plugin ) ) {
        // Plugin will still activate but will show admin notice
        // This avoids fatal errors during activation
        set_transient( 'xpm_vr_activation_notice', true, 30 );
    }
}
register_activation_hook( __FILE__, 'xpm_vr_activate' );

/**
 * Show activation notice if dependency missing
 */
function xpm_vr_activation_notice() {
    if ( get_transient( 'xpm_vr_activation_notice' ) ) {
        delete_transient( 'xpm_vr_activation_notice' );
        ?>
        <div class="notice notice-warning is-dismissible">
            <p>
                <strong><?php esc_html_e( 'XPM Visual Relations', 'xpm-visual-relations' ); ?></strong>:
                <?php esc_html_e( 'Por favor, activa primero XPM WooCommerce Integration para que los shortcodes funcionen correctamente.', 'xpm-visual-relations' ); ?>
            </p>
        </div>
        <?php
    }
}
add_action( 'admin_notices', 'xpm_vr_activation_notice' );