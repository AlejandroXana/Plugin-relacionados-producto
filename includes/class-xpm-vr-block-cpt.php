
<?php
/**
 * Block CPT Registration
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the Visual Block custom post type registration
 */
class XPM_VR_Block_CPT {

    /**
     * Post type slug
     *
     * @var string
     */
    const POST_TYPE = 'xpm_visual_block';

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
        add_filter( 'manage_' . self::POST_TYPE . '_posts_columns', array( $this, 'add_columns' ) );
        add_action( 'manage_' . self::POST_TYPE . '_posts_custom_column', array( $this, 'render_columns' ), 10, 2 );
        add_filter( 'use_block_editor_for_post_type', array( $this, 'disable_gutenberg' ), 10, 2 );
    }

    /**
     * Register the Visual Block post type
     */
    public function register_post_type() {
        $labels = array(
            'name'                  => __( 'Bloques Visuales', 'xpm-visual-relations' ),
            'singular_name'         => __( 'Bloque Visual', 'xpm-visual-relations' ),
            'menu_name'             => __( 'Bloques', 'xpm-visual-relations' ),
            'add_new'               => __( 'Crear Bloque', 'xpm-visual-relations' ),
            'add_new_item'          => __( 'Crear Nuevo Bloque', 'xpm-visual-relations' ),
            'edit_item'             => __( 'Editar Bloque', 'xpm-visual-relations' ),
            'new_item'              => __( 'Nuevo Bloque', 'xpm-visual-relations' ),
            'view_item'             => __( 'Ver Bloque', 'xpm-visual-relations' ),
            'search_items'          => __( 'Buscar Bloques', 'xpm-visual-relations' ),
            'not_found'             => __( 'No se encontraron bloques', 'xpm-visual-relations' ),
            'not_found_in_trash'    => __( 'No hay bloques en la papelera', 'xpm-visual-relations' ),
            'all_items'             => __( 'Todos los Bloques', 'xpm-visual-relations' ),
        );

        $args = array(
            'labels'              => $labels,
            'public'              => false,
            'publicly_queryable'  => false,
            'show_ui'             => true,
            'show_in_menu'        => 'xpm-visual-relations',
            'query_var'           => false,
            'rewrite'             => false,
            'capability_type'     => 'post',
            'has_archive'         => false,
            'hierarchical'        => false,
            'supports'            => array( 'title' ),
            'show_in_rest'        => false,
        );

        register_post_type( self::POST_TYPE, $args );
    }

    /**
     * Disable Gutenberg for this post type
     *
     * @param bool   $use_block_editor Whether to use block editor.
     * @param string $post_type        Post type.
     * @return bool
     */
    public function disable_gutenberg( $use_block_editor, $post_type ) {
        if ( self::POST_TYPE === $post_type ) {
            return false;
        }
        return $use_block_editor;
    }

    /**
     * Add custom columns to the post list
     *
     * @param array $columns Existing columns.
     * @return array Modified columns.
     */
    public function add_columns( $columns ) {
        $new_columns = array();

        foreach ( $columns as $key => $value ) {
            $new_columns[ $key ] = $value;

            // Add shortcode column after title
            if ( 'title' === $key ) {
                $new_columns['shortcode'] = __( 'Shortcode', 'xpm-visual-relations' );
                $new_columns['relations'] = __( 'Relaciones', 'xpm-visual-relations' );
            }
        }

        // Remove date column, add it at the end
        unset( $new_columns['date'] );
        $new_columns['date'] = __( 'Fecha', 'xpm-visual-relations' );

        return $new_columns;
    }

    /**
     * Render custom columns content
     *
     * @param string $column  Column name.
     * @param int    $post_id Post ID.
     */
    public function render_columns( $column, $post_id ) {
        switch ( $column ) {
            case 'shortcode':
                $shortcode = '[xpm_visual_block id="' . $post_id . '"]';
                echo '<code style="background:#f0f0f1;padding:4px 8px;border-radius:3px;font-size:12px;cursor:pointer;" ';
                echo 'onclick="navigator.clipboard.writeText(\'' . esc_attr( $shortcode ) . '\');this.style.background=\'#c3e6cb\';setTimeout(()=>this.style.background=\'#f0f0f1\',1000);" ';
                echo 'title="' . esc_attr__( 'Clic para copiar', 'xpm-visual-relations' ) . '">';
                echo esc_html( $shortcode );
                echo '</code>';
                break;

            case 'relations':
                $config = get_post_meta( $post_id, '_xpm_vr_block_config', true );
                if ( ! empty( $config ) && is_array( $config ) && isset( $config['relations'] ) ) {
                    $enabled = array_filter( $config['relations'], function( $rel ) {
                        return ! empty( $rel['enabled'] );
                    });
                    $types = array_column( $enabled, 'type' );
                    $labels = array(
                        'environment_products' => __( 'Ambiente > Productos', 'xpm-visual-relations' ),
                        'project_products'     => __( 'Proyecto > Productos', 'xpm-visual-relations' ),
                        'product_environments' => __( 'Producto > Ambientes', 'xpm-visual-relations' ),
                        'product_projects'     => __( 'Producto > Proyectos', 'xpm-visual-relations' ),
                    );
                    $output = array();
                    foreach ( $types as $type ) {
                        if ( isset( $labels[ $type ] ) ) {
                            $output[] = '<span style="display:inline-block;background:#e7f5e8;color:#1e7e34;padding:2px 8px;border-radius:3px;font-size:11px;margin:2px;">' . esc_html( $labels[ $type ] ) . '</span>';
                        }
                    }
                    echo wp_kses_post( implode( '', $output ) );
                } else {
                    echo '<span style="color:#999;">' . esc_html__( 'Sin configurar', 'xpm-visual-relations' ) . '</span>';
                }
                break;
        }
    }

    /**
     * Get default block configuration
     *
     * @return array Default configuration.
     */
    public static function get_default_config() {
        return array(
            'relations' => array(
                array(
                    'type'      => 'environment_products',
                    'source_id' => 0,
                    'enabled'   => false,
                ),
                array(
                    'type'      => 'project_products',
                    'source_id' => 0,
                    'enabled'   => false,
                ),
                array(
                    'type'      => 'product_environments',
                    'source_id' => 0,
                    'enabled'   => false,
                ),
                array(
                    'type'      => 'product_projects',
                    'source_id' => 0,
                    'enabled'   => false,
                ),
            ),
            'style' => array(
                'columns'        => 3,
                'columns_tablet' => 2,
                'columns_mobile' => 1,
                'gap'            => 24,
                'card_radius'    => 12,
                'card_shadow'    => true,
                'card_bg'        => '#ffffff',
                'image_ratio'    => '4:3',
                'image_size'     => 'medium',
                'show_title'     => true,
                'title_color'    => '#1a1a1a',
                'title_size'     => '0.95rem',
                'hover_effect'   => true,
            ),
            'empty' => array(
                'show_empty'    => true,
                'empty_message' => '',
                'empty_style'   => 'default',
            ),
        );
    }
}