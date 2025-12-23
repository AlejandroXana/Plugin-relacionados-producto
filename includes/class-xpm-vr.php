<?php
/**
 * Main plugin class
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Main XPM Visual Relations class
 *
 * Singleton pattern implementation for the main plugin class.
 * Handles initialization and loading of all plugin components.
 */
class XPM_VR {

    /**
     * Singleton instance
     *
     * @var XPM_VR|null
     */
    private static $instance = null;

    /**
     * Shortcodes handler instance
     *
     * @var XPM_VR_Shortcodes|null
     */
    private $shortcodes = null;

    /**
     * Renderer instance
     *
     * @var XPM_VR_Renderer|null
     */
    private $renderer = null;

    /**
     * Admin instance
     *
     * @var XPM_VR_Admin|null
     */
    private $admin = null;

    /**
     * Block CPT instance
     *
     * @var XPM_VR_Block_CPT|null
     */
    private $block_cpt = null;

    /**
     * Block Editor instance
     *
     * @var XPM_VR_Block_Editor|null
     */
    private $block_editor = null;

    /**
     * Block AJAX instance
     *
     * @var XPM_VR_Block_Ajax|null
     */
    private $block_ajax = null;

    /**
     * Block Shortcode instance
     *
     * @var XPM_VR_Block_Shortcode|null
     */
    private $block_shortcode = null;

    /**
     * Get singleton instance
     *
     * @return XPM_VR
     */
    public static function get_instance() {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Constructor
     */
    private function __construct() {
        $this->init();
    }

    /**
     * Initialize plugin components
     */
    private function init() {
        // Load dependencies
        $this->load_dependencies();

        // Initialize components
        $this->renderer   = new XPM_VR_Renderer();
        $this->shortcodes = new XPM_VR_Shortcodes( $this->renderer );

        // Initialize Block AJAX (needs renderer) - only in admin
        if ( is_admin() ) {
            $this->block_ajax = new XPM_VR_Block_Ajax( $this->renderer );
        }

        // Register hooks
        $this->register_hooks();
    }

    /**
     * Load required dependencies
     */
    private function load_dependencies() {
        // Core classes
        require_once XPM_VR_PATH . 'includes/class-xpm-vr-renderer.php';
        require_once XPM_VR_PATH . 'includes/class-xpm-vr-shortcodes.php';

        // Block Visual Editor classes
        require_once XPM_VR_PATH . 'includes/class-xpm-vr-block-cpt.php';
        require_once XPM_VR_PATH . 'includes/class-xpm-vr-block-shortcode.php';

        // Initialize Block CPT (needs to be early for init hook)
        $this->block_cpt = new XPM_VR_Block_CPT();

        // Initialize Block Shortcode
        $this->block_shortcode = new XPM_VR_Block_Shortcode();

        // Load admin classes only in admin context
        if ( is_admin() ) {
            require_once XPM_VR_PATH . 'includes/class-xpm-vr-admin.php';
            require_once XPM_VR_PATH . 'includes/class-xpm-vr-block-editor.php';
            require_once XPM_VR_PATH . 'includes/class-xpm-vr-block-ajax.php';

            $this->admin        = new XPM_VR_Admin();
            $this->block_editor = new XPM_VR_Block_Editor();
        }
    }

    /**
     * Register WordPress hooks
     */
    private function register_hooks() {
        // Enqueue frontend styles
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }

    /**
     * Enqueue frontend styles
     */
    public function enqueue_styles() {
        wp_enqueue_style(
            'xpm-visual-relations',
            XPM_VR_URL . 'assets/css/xpm-visual-relations.css',
            array(),
            XPM_VR_VERSION
        );
    }

    /**
     * Get shortcodes handler
     *
     * @return XPM_VR_Shortcodes
     */
    public function get_shortcodes() {
        return $this->shortcodes;
    }

    /**
     * Get renderer
     *
     * @return XPM_VR_Renderer
     */
    public function get_renderer() {
        return $this->renderer;
    }

    /**
     * Prevent cloning
     */
    private function __clone() {}

    /**
     * Prevent unserialization
     */
    public function __wakeup() {
        throw new \Exception( 'Cannot unserialize singleton' );
    }
}