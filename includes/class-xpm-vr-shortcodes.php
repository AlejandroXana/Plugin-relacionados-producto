<?php
/**
 * Shortcodes handler class
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles registration and processing of all shortcodes
 */
class XPM_VR_Shortcodes {

    /**
     * Renderer instance
     *
     * @var XPM_VR_Renderer
     */
    private $renderer;

    /**
     * Default number of columns
     *
     * @var int
     */
    private $default_columns = 3;

    /**
     * Get the post type slug for an entity from XPM Entity Mapper
     *
     * @param string $entity Entity name (project, environment).
     * @return string Post type slug.
     */
    private function get_entity_post_type( $entity ) {
        // Try to get from XPM Entity Mapper if available
        if ( class_exists( 'XPM_WC_Entity_Mapper' ) ) {
            $slug = XPM_WC_Entity_Mapper::get_entity_slug( $entity );
            if ( $slug ) {
                return $slug;
            }
        }

        // Fallback to default names
        $defaults = array(
            'project'     => 'project',
            'environment' => 'environment',
        );

        return isset( $defaults[ $entity ] ) ? $defaults[ $entity ] : $entity;
    }

    /**
     * Constructor
     *
     * @param XPM_VR_Renderer $renderer Renderer instance.
     */
    public function __construct( XPM_VR_Renderer $renderer ) {
        $this->renderer = $renderer;
        $this->register_shortcodes();
    }

    /**
     * Register all shortcodes
     */
    private function register_shortcodes() {
        add_shortcode( 'xpm_environment_products', array( $this, 'environment_products' ) );
        add_shortcode( 'xpm_project_products', array( $this, 'project_products' ) );
        add_shortcode( 'xpm_product_environments', array( $this, 'product_environments' ) );
        add_shortcode( 'xpm_product_projects', array( $this, 'product_projects' ) );
    }

    /**
     * Parse shortcode attributes
     *
     * @param array  $atts      Shortcode attributes.
     * @param string $shortcode Shortcode name for defaults.
     * @return array Parsed attributes.
     */
    private function parse_atts( $atts, $shortcode = '' ) {
        $defaults = array(
            'id'      => 0,
            'columns' => $this->default_columns,
        );

        $atts = shortcode_atts( $defaults, $atts, $shortcode );

        // Sanitize
        $atts['id']      = absint( $atts['id'] );
        $atts['columns'] = absint( $atts['columns'] );

        // Validate columns (2-4)
        if ( $atts['columns'] < 2 ) {
            $atts['columns'] = 2;
        } elseif ( $atts['columns'] > 4 ) {
            $atts['columns'] = 4;
        }

        // Use current post ID if not specified
        if ( 0 === $atts['id'] ) {
            $atts['id'] = get_the_ID();
        }

        return $atts;
    }

    /**
     * Get related post IDs from meta field
     *
     * @param int    $post_id  Post ID.
     * @param string $meta_key Meta key to retrieve.
     * @return array Array of related post IDs.
     */
    private function get_related_ids( $post_id, $meta_key ) {
        $ids = get_post_meta( $post_id, $meta_key, true );

        if ( empty( $ids ) || ! is_array( $ids ) ) {
            return array();
        }

        // Filter out invalid IDs and ensure integers
        $ids = array_filter( array_map( 'absint', $ids ) );

        return $ids;
    }

    /**
     * Get product WordPress IDs from XPM IDs
     *
     * @param array $xpm_ids Array of XPM product IDs.
     * @return array Array of WordPress post IDs.
     */
    private function resolve_xpm_product_ids( $xpm_ids ) {
        if ( empty( $xpm_ids ) || ! is_array( $xpm_ids ) ) {
            return array();
        }

        $wp_ids = array();

        foreach ( $xpm_ids as $xpm_id ) {
            $args = array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => 1,
                'meta_query'     => array(
                    array(
                        'key'   => 'xpm_id',
                        'value' => $xpm_id,
                    ),
                ),
                'fields'         => 'ids',
            );

            $posts = get_posts( $args );

            if ( ! empty( $posts ) ) {
                $wp_ids[] = $posts[0];
            }
        }

        return $wp_ids;
    }

    /**
     * Get related products for environment/project
     * Tries _xpm_wc_related_products first, falls back to xpm_products
     *
     * @param int $post_id Post ID.
     * @return array Array of WordPress product IDs.
     */
    private function get_related_product_ids( $post_id ) {
        // First try the resolved WordPress IDs
        $wp_ids = $this->get_related_ids( $post_id, '_xpm_wc_related_products' );

        if ( ! empty( $wp_ids ) ) {
            return $wp_ids;
        }

        // Fallback: try xpm_products and resolve them
        $xpm_ids = get_post_meta( $post_id, 'xpm_products', true );

        if ( ! empty( $xpm_ids ) && is_array( $xpm_ids ) ) {
            return $this->resolve_xpm_product_ids( $xpm_ids );
        }

        return array();
    }

    /**
     * Get post data for rendering
     *
     * @param array  $post_ids  Array of post IDs.
     * @param string $post_type Expected post type.
     * @return array Array of post data for rendering.
     */
    private function get_posts_data( $post_ids, $post_type ) {
        if ( empty( $post_ids ) ) {
            return array();
        }

        $posts_data = array();

        foreach ( $post_ids as $post_id ) {
            $post = get_post( $post_id );

            // Skip if post doesn't exist or is not the expected type
            if ( ! $post || $post->post_type !== $post_type || 'publish' !== $post->post_status ) {
                continue;
            }

            $thumbnail_id  = get_post_thumbnail_id( $post_id );
            $thumbnail_url = '';

            if ( $thumbnail_id ) {
                $thumbnail = wp_get_attachment_image_src( $thumbnail_id, 'medium' );
                if ( $thumbnail ) {
                    $thumbnail_url = $thumbnail[0];
                }
            }

            $posts_data[] = array(
                'id'        => $post_id,
                'title'     => get_the_title( $post_id ),
                'permalink' => get_permalink( $post_id ),
                'thumbnail' => $thumbnail_url,
            );
        }

        return $posts_data;
    }

    /**
     * Shortcode: Display products related to an environment
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function environment_products( $atts ) {
        $atts = $this->parse_atts( $atts, 'xpm_environment_products' );

        // Verify the post is an environment
        $post = get_post( $atts['id'] );
        $environment_type = $this->get_entity_post_type( 'environment' );
        if ( ! $post || $environment_type !== $post->post_type ) {
            return '';
        }

        // Get related product IDs
        $product_ids = $this->get_related_product_ids( $atts['id'] );

        if ( empty( $product_ids ) ) {
            return $this->renderer->render_empty( __( 'No hay productos relacionados.', 'xpm-visual-relations' ) );
        }

        // Get products data
        $products = $this->get_posts_data( $product_ids, 'product' );

        if ( empty( $products ) ) {
            return $this->renderer->render_empty( __( 'No hay productos relacionados.', 'xpm-visual-relations' ) );
        }

        return $this->renderer->render_grid( $products, $atts['columns'], 'products' );
    }

    /**
     * Shortcode: Display products related to a project
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function project_products( $atts ) {
        $atts = $this->parse_atts( $atts, 'xpm_project_products' );

        // Verify the post is a project
        $post = get_post( $atts['id'] );
        $project_type = $this->get_entity_post_type( 'project' );
        if ( ! $post || $project_type !== $post->post_type ) {
            return '';
        }

        // Get related product IDs (tries _xpm_wc_related_products first, then xpm_products)
        $product_ids = $this->get_related_product_ids( $atts['id'] );

        if ( empty( $product_ids ) ) {
            return $this->renderer->render_empty( __( 'No hay productos relacionados.', 'xpm-visual-relations' ) );
        }

        // Get products data
        $products = $this->get_posts_data( $product_ids, 'product' );

        if ( empty( $products ) ) {
            return $this->renderer->render_empty( __( 'No hay productos relacionados.', 'xpm-visual-relations' ) );
        }

        return $this->renderer->render_grid( $products, $atts['columns'], 'products' );
    }

    /**
     * Shortcode: Display environments related to a product
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function product_environments( $atts ) {
        $atts = $this->parse_atts( $atts, 'xpm_product_environments' );

        // Verify the post is a product
        $post = get_post( $atts['id'] );
        if ( ! $post || 'product' !== $post->post_type ) {
            return '';
        }

        // Get related environment IDs
        $environment_ids = $this->get_related_ids( $atts['id'], 'xpm_environment_ids' );

        if ( empty( $environment_ids ) ) {
            return $this->renderer->render_empty( __( 'No hay ambientes relacionados.', 'xpm-visual-relations' ) );
        }

        // Get environments data
        $environment_type = $this->get_entity_post_type( 'environment' );
        $environments = $this->get_posts_data( $environment_ids, $environment_type );

        if ( empty( $environments ) ) {
            return $this->renderer->render_empty( __( 'No hay ambientes relacionados.', 'xpm-visual-relations' ) );
        }

        return $this->renderer->render_grid( $environments, $atts['columns'], 'environments' );
    }

    /**
     * Shortcode: Display projects related to a product
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function product_projects( $atts ) {
        $atts = $this->parse_atts( $atts, 'xpm_product_projects' );

        // Verify the post is a product
        $post = get_post( $atts['id'] );
        if ( ! $post || 'product' !== $post->post_type ) {
            return '';
        }

        // Get related project IDs
        $project_ids = $this->get_related_ids( $atts['id'], 'xpm_project_ids' );

        if ( empty( $project_ids ) ) {
            return $this->renderer->render_empty( __( 'No hay proyectos relacionados.', 'xpm-visual-relations' ) );
        }

        // Get projects data
        $project_type = $this->get_entity_post_type( 'project' );
        $projects = $this->get_posts_data( $project_ids, $project_type );

        if ( empty( $projects ) ) {
            return $this->renderer->render_empty( __( 'No hay proyectos relacionados.', 'xpm-visual-relations' ) );
        }

        return $this->renderer->render_grid( $projects, $atts['columns'], 'projects' );
    }
}