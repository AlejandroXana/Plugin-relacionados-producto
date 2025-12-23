<?php
/**
 * Admin page class
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the admin help page
 */
class XPM_VR_Admin {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_styles' ) );
    }

    /**
     * Add admin menu page
     */
    public function add_admin_menu() {
        add_menu_page(
            __( 'XPM Visual Relations', 'xpm-visual-relations' ),
            __( 'XPM Relations', 'xpm-visual-relations' ),
            'manage_options',
            'xpm-visual-relations',
            array( $this, 'render_help_page' ),
            'dashicons-grid-view',
            30
        );
    }

    /**
     * Enqueue admin styles
     *
     * @param string $hook Current admin page hook.
     */
    public function enqueue_admin_styles( $hook ) {
        if ( 'toplevel_page_xpm-visual-relations' !== $hook ) {
            return;
        }

        wp_add_inline_style( 'wp-admin', $this->get_admin_styles() );
    }

    /**
     * Get inline admin styles
     *
     * @return string CSS styles.
     */
    private function get_admin_styles() {
        return '
            .xpm-vr-help-wrap {
                max-width: 900px;
                margin: 20px 0;
            }
            .xpm-vr-help-header {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: #fff;
                padding: 30px;
                border-radius: 8px;
                margin-bottom: 30px;
            }
            .xpm-vr-help-header h1 {
                margin: 0 0 10px;
                color: #fff;
                font-size: 28px;
            }
            .xpm-vr-help-header p {
                margin: 0;
                opacity: 0.9;
                font-size: 15px;
            }
            .xpm-vr-shortcode-card {
                background: #fff;
                border: 1px solid #ddd;
                border-radius: 8px;
                padding: 24px;
                margin-bottom: 20px;
            }
            .xpm-vr-shortcode-card h2 {
                margin: 0 0 8px;
                font-size: 18px;
                color: #1d2327;
            }
            .xpm-vr-shortcode-card .description {
                color: #646970;
                margin-bottom: 16px;
            }
            .xpm-vr-shortcode-card code {
                display: inline-block;
                background: #f0f0f1;
                padding: 8px 14px;
                border-radius: 4px;
                font-size: 14px;
                color: #1d2327;
                margin: 4px 0;
            }
            .xpm-vr-shortcode-card .params {
                margin-top: 16px;
                padding-top: 16px;
                border-top: 1px solid #f0f0f1;
            }
            .xpm-vr-shortcode-card .params h4 {
                margin: 0 0 10px;
                font-size: 13px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #646970;
            }
            .xpm-vr-shortcode-card .param-item {
                display: flex;
                margin-bottom: 8px;
                font-size: 13px;
            }
            .xpm-vr-shortcode-card .param-name {
                font-weight: 600;
                min-width: 100px;
                color: #1d2327;
            }
            .xpm-vr-shortcode-card .param-desc {
                color: #646970;
            }
            .xpm-vr-context-badge {
                display: inline-block;
                background: #e7f5e8;
                color: #1e7e34;
                padding: 4px 10px;
                border-radius: 4px;
                font-size: 12px;
                font-weight: 500;
                margin-left: 10px;
            }
            .xpm-vr-example {
                background: #f6f7f7;
                border-radius: 6px;
                padding: 16px;
                margin-top: 16px;
            }
            .xpm-vr-example h4 {
                margin: 0 0 10px;
                font-size: 13px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                color: #646970;
            }
            .xpm-vr-copy-btn {
                background: #2271b1;
                color: #fff;
                border: none;
                padding: 6px 12px;
                border-radius: 4px;
                font-size: 12px;
                cursor: pointer;
                margin-left: 10px;
                vertical-align: middle;
            }
            .xpm-vr-copy-btn:hover {
                background: #135e96;
            }
        ';
    }

    /**
     * Render the help page
     */
    public function render_help_page() {
        ?>
        <div class="wrap xpm-vr-help-wrap">
            <div class="xpm-vr-help-header">
                <h1><?php esc_html_e( 'XPM Visual Relations', 'xpm-visual-relations' ); ?></h1>
                <p><?php esc_html_e( 'Shortcodes para visualizar relaciones entre productos, ambientes y proyectos.', 'xpm-visual-relations' ); ?></p>
            </div>

            <!-- Shortcode 1: Environment Products -->
            <div class="xpm-vr-shortcode-card">
                <h2>
                    [xpm_environment_products]
                    <span class="xpm-vr-context-badge"><?php esc_html_e( 'En Ambientes', 'xpm-visual-relations' ); ?></span>
                </h2>
                <p class="description">
                    <?php esc_html_e( 'Muestra un grid con los productos relacionados a un ambiente.', 'xpm-visual-relations' ); ?>
                </p>
                <code>[xpm_environment_products]</code>
                <button class="xpm-vr-copy-btn" onclick="navigator.clipboard.writeText('[xpm_environment_products]')">
                    <?php esc_html_e( 'Copiar', 'xpm-visual-relations' ); ?>
                </button>

                <div class="params">
                    <h4><?php esc_html_e( 'Parametros', 'xpm-visual-relations' ); ?></h4>
                    <div class="param-item">
                        <span class="param-name">id</span>
                        <span class="param-desc"><?php esc_html_e( 'ID del ambiente. Si no se especifica, usa el post actual.', 'xpm-visual-relations' ); ?></span>
                    </div>
                    <div class="param-item">
                        <span class="param-name">columns</span>
                        <span class="param-desc"><?php esc_html_e( 'Numero de columnas (2-4). Por defecto: 3', 'xpm-visual-relations' ); ?></span>
                    </div>
                </div>

                <div class="xpm-vr-example">
                    <h4><?php esc_html_e( 'Ejemplos', 'xpm-visual-relations' ); ?></h4>
                    <code>[xpm_environment_products columns="4"]</code><br>
                    <code>[xpm_environment_products id="123" columns="2"]</code>
                </div>
            </div>

            <!-- Shortcode 2: Project Products -->
            <div class="xpm-vr-shortcode-card">
                <h2>
                    [xpm_project_products]
                    <span class="xpm-vr-context-badge"><?php esc_html_e( 'En Proyectos', 'xpm-visual-relations' ); ?></span>
                </h2>
                <p class="description">
                    <?php esc_html_e( 'Muestra un grid con los productos relacionados a un proyecto.', 'xpm-visual-relations' ); ?>
                </p>
                <code>[xpm_project_products]</code>
                <button class="xpm-vr-copy-btn" onclick="navigator.clipboard.writeText('[xpm_project_products]')">
                    <?php esc_html_e( 'Copiar', 'xpm-visual-relations' ); ?>
                </button>

                <div class="params">
                    <h4><?php esc_html_e( 'Parametros', 'xpm-visual-relations' ); ?></h4>
                    <div class="param-item">
                        <span class="param-name">id</span>
                        <span class="param-desc"><?php esc_html_e( 'ID del proyecto. Si no se especifica, usa el post actual.', 'xpm-visual-relations' ); ?></span>
                    </div>
                    <div class="param-item">
                        <span class="param-name">columns</span>
                        <span class="param-desc"><?php esc_html_e( 'Numero de columnas (2-4). Por defecto: 3', 'xpm-visual-relations' ); ?></span>
                    </div>
                </div>

                <div class="xpm-vr-example">
                    <h4><?php esc_html_e( 'Ejemplos', 'xpm-visual-relations' ); ?></h4>
                    <code>[xpm_project_products columns="4"]</code><br>
                    <code>[xpm_project_products id="456" columns="2"]</code>
                </div>
            </div>

            <!-- Shortcode 3: Product Environments -->
            <div class="xpm-vr-shortcode-card">
                <h2>
                    [xpm_product_environments]
                    <span class="xpm-vr-context-badge"><?php esc_html_e( 'En Productos', 'xpm-visual-relations' ); ?></span>
                </h2>
                <p class="description">
                    <?php esc_html_e( 'Muestra un grid con los ambientes relacionados a un producto.', 'xpm-visual-relations' ); ?>
                </p>
                <code>[xpm_product_environments]</code>
                <button class="xpm-vr-copy-btn" onclick="navigator.clipboard.writeText('[xpm_product_environments]')">
                    <?php esc_html_e( 'Copiar', 'xpm-visual-relations' ); ?>
                </button>

                <div class="params">
                    <h4><?php esc_html_e( 'Parametros', 'xpm-visual-relations' ); ?></h4>
                    <div class="param-item">
                        <span class="param-name">id</span>
                        <span class="param-desc"><?php esc_html_e( 'ID del producto. Si no se especifica, usa el post actual.', 'xpm-visual-relations' ); ?></span>
                    </div>
                    <div class="param-item">
                        <span class="param-name">columns</span>
                        <span class="param-desc"><?php esc_html_e( 'Numero de columnas (2-4). Por defecto: 3', 'xpm-visual-relations' ); ?></span>
                    </div>
                </div>

                <div class="xpm-vr-example">
                    <h4><?php esc_html_e( 'Ejemplos', 'xpm-visual-relations' ); ?></h4>
                    <code>[xpm_product_environments columns="2"]</code><br>
                    <code>[xpm_product_environments id="789"]</code>
                </div>
            </div>

            <!-- Shortcode 4: Product Projects -->
            <div class="xpm-vr-shortcode-card">
                <h2>
                    [xpm_product_projects]
                    <span class="xpm-vr-context-badge"><?php esc_html_e( 'En Productos', 'xpm-visual-relations' ); ?></span>
                </h2>
                <p class="description">
                    <?php esc_html_e( 'Muestra un grid con los proyectos relacionados a un producto.', 'xpm-visual-relations' ); ?>
                </p>
                <code>[xpm_product_projects]</code>
                <button class="xpm-vr-copy-btn" onclick="navigator.clipboard.writeText('[xpm_product_projects]')">
                    <?php esc_html_e( 'Copiar', 'xpm-visual-relations' ); ?>
                </button>

                <div class="params">
                    <h4><?php esc_html_e( 'Parametros', 'xpm-visual-relations' ); ?></h4>
                    <div class="param-item">
                        <span class="param-name">id</span>
                        <span class="param-desc"><?php esc_html_e( 'ID del producto. Si no se especifica, usa el post actual.', 'xpm-visual-relations' ); ?></span>
                    </div>
                    <div class="param-item">
                        <span class="param-name">columns</span>
                        <span class="param-desc"><?php esc_html_e( 'Numero de columnas (2-4). Por defecto: 3', 'xpm-visual-relations' ); ?></span>
                    </div>
                </div>

                <div class="xpm-vr-example">
                    <h4><?php esc_html_e( 'Ejemplos', 'xpm-visual-relations' ); ?></h4>
                    <code>[xpm_product_projects columns="4"]</code><br>
                    <code>[xpm_product_projects id="101"]</code>
                </div>
            </div>

        </div>
        <?php
    }
}