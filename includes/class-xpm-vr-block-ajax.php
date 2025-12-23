<?php
/**
 * Block AJAX Handler
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles AJAX requests for block preview
 */
class XPM_VR_Block_Ajax {

    /**
     * Renderer instance
     *
     * @var XPM_VR_Renderer
     */
    private $renderer;

    /**
     * Constructor
     *
     * @param XPM_VR_Renderer $renderer Renderer instance.
     */
    public function __construct( XPM_VR_Renderer $renderer ) {
        $this->renderer = $renderer;

        add_action( 'wp_ajax_xpm_vr_preview_block', array( $this, 'preview_block' ) );
    }

    /**
     * Handle preview AJAX request
     */
    public function preview_block() {
        // Verify nonce
        if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( $_POST['nonce'], 'xpm_vr_preview_block' ) ) {
            wp_send_json_error( array( 'message' => __( 'Error de seguridad.', 'xpm-visual-relations' ) ) );
        }

        // Check permissions
        if ( ! current_user_can( 'edit_posts' ) ) {
            wp_send_json_error( array( 'message' => __( 'Permisos insuficientes.', 'xpm-visual-relations' ) ) );
        }

        // Get and decode config
        if ( ! isset( $_POST['config'] ) ) {
            wp_send_json_error( array( 'message' => __( 'Configuracion no proporcionada.', 'xpm-visual-relations' ) ) );
        }

        $config = json_decode( stripslashes( $_POST['config'] ), true );

        if ( ! is_array( $config ) ) {
            wp_send_json_error( array( 'message' => __( 'Configuracion invalida.', 'xpm-visual-relations' ) ) );
        }

        // Generate preview HTML
        $html = $this->render_preview( $config );

        wp_send_json_success( array( 'html' => $html ) );
    }

    /**
     * Render the preview HTML
     *
     * @param array $config Block configuration.
     * @return string HTML output.
     */
    private function render_preview( $config ) {
        $relations = isset( $config['relations'] ) ? $config['relations'] : array();
        $style     = isset( $config['style'] ) ? $config['style'] : array();
        $empty     = isset( $config['empty'] ) ? $config['empty'] : array();

        // Get enabled relations
        $enabled_relations = array_filter( $relations, function( $rel ) {
            return ! empty( $rel['enabled'] );
        } );

        if ( empty( $enabled_relations ) ) {
            return $this->renderer->render_empty( __( 'No hay relaciones configuradas.', 'xpm-visual-relations' ) );
        }

        // Collect all items from all enabled relations
        $all_items = array();

        foreach ( $enabled_relations as $relation ) {
            $items = $this->get_relation_items( $relation );
            $all_items = array_merge( $all_items, $items );
        }

        if ( empty( $all_items ) ) {
            return $this->render_empty_state( $empty );
        }

        // Remove duplicates by ID
        $unique_items = array();
        $seen_ids = array();
        $has_sample_data = false;

        foreach ( $all_items as $item ) {
            if ( ! in_array( $item['id'], $seen_ids, true ) ) {
                $unique_items[] = $item;
                $seen_ids[] = $item['id'];

                if ( ! empty( $item['is_sample'] ) ) {
                    $has_sample_data = true;
                }
            }
        }

        // Render with custom styles
        $html = $this->render_styled_grid( $unique_items, $style );

        // Add sample data notice if applicable
        if ( $has_sample_data ) {
            $notice = sprintf(
                '<div class="xpm-vr-sample-notice" style="background:#fff8e5;border:1px solid #ffcc00;border-radius:4px;padding:8px 12px;margin-bottom:12px;font-size:12px;color:#856404;display:flex;align-items:center;gap:6px;">
                    <span class="dashicons dashicons-info" style="font-size:16px;width:16px;height:16px;"></span>
                    %s
                </div>',
                esc_html__( 'Vista previa con datos de ejemplo. En el frontend se mostraran los datos reales de las relaciones.', 'xpm-visual-relations' )
            );
            $html = $notice . $html;
        }

        return $html;
    }

    /**
     * Get items for a relation
     *
     * @param array $relation Relation configuration.
     * @return array Items data.
     */
    private function get_relation_items( $relation ) {
        $type      = isset( $relation['type'] ) ? $relation['type'] : '';
        $source_id = isset( $relation['source_id'] ) ? absint( $relation['source_id'] ) : 0;

        // If source_id is 0 (dynamic), always show random sample items in preview
        // This ensures the user can see the full grid layout
        if ( 0 === $source_id ) {
            return $this->get_random_sample_items( $type );
        }

        $items = array();

        switch ( $type ) {
            case 'environment_products':
            case 'project_products':
                $items = $this->get_related_products( $source_id );
                break;

            case 'product_environments':
                $items = $this->get_related_entities( $source_id, 'xpm_environment_ids', 'environment' );
                break;

            case 'product_projects':
                $items = $this->get_related_entities( $source_id, 'xpm_project_ids', 'project' );
                break;
        }

        // If no items found for the specific source, get random sample posts
        if ( empty( $items ) ) {
            $items = $this->get_random_sample_items( $type );
        }

        return $items;
    }

    /**
     * Get random sample items for preview when no real relations exist
     *
     * @param string $type Relation type.
     * @return array Sample items data.
     */
    private function get_random_sample_items( $type ) {
        $post_type = '';
        $limit     = 6;

        // Determine which post type to get based on what the relation would return
        switch ( $type ) {
            case 'environment_products':
            case 'project_products':
                // These relations return products
                $post_type = 'product';
                break;

            case 'product_environments':
                // This relation returns environments
                $post_type = $this->get_entity_post_type( 'environment' );
                break;

            case 'product_projects':
                // This relation returns projects
                $post_type = $this->get_entity_post_type( 'project' );
                break;
        }

        if ( empty( $post_type ) ) {
            return array();
        }

        $posts = get_posts( array(
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => $limit,
            'orderby'        => 'rand',
        ) );

        if ( empty( $posts ) ) {
            return array();
        }

        $items = array();
        foreach ( $posts as $post ) {
            $thumbnail_id  = get_post_thumbnail_id( $post->ID );
            $thumbnail_url = '';

            if ( $thumbnail_id ) {
                $thumbnail = wp_get_attachment_image_src( $thumbnail_id, 'medium' );
                if ( $thumbnail ) {
                    $thumbnail_url = $thumbnail[0];
                }
            }

            $items[] = array(
                'id'        => $post->ID,
                'title'     => get_the_title( $post->ID ),
                'permalink' => get_permalink( $post->ID ),
                'thumbnail' => $thumbnail_url,
                'is_sample' => true, // Flag to indicate this is sample data
            );
        }

        return $items;
    }

    /**
     * Get a sample source ID for preview
     *
     * @param string $type Relation type.
     * @return int Post ID or 0.
     */
    private function get_sample_source_id( $type ) {
        $post_type = '';

        switch ( $type ) {
            case 'environment_products':
                $post_type = $this->get_entity_post_type( 'environment' );
                break;

            case 'project_products':
                $post_type = $this->get_entity_post_type( 'project' );
                break;

            case 'product_environments':
            case 'product_projects':
                $post_type = 'product';
                break;
        }

        if ( empty( $post_type ) ) {
            return 0;
        }

        $posts = get_posts( array(
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 1,
            'fields'         => 'ids',
        ) );

        return ! empty( $posts ) ? $posts[0] : 0;
    }

    /**
     * Get the post type slug for an entity
     *
     * @param string $entity Entity name.
     * @return string Post type slug.
     */
    private function get_entity_post_type( $entity ) {
        if ( class_exists( 'XPM_WC_Entity_Mapper' ) ) {
            $slug = XPM_WC_Entity_Mapper::get_entity_slug( $entity );
            if ( $slug ) {
                return $slug;
            }
        }

        return $entity;
    }

    /**
     * Get related products for an environment or project
     *
     * @param int $post_id Source post ID.
     * @return array Products data.
     */
    private function get_related_products( $post_id ) {
        // Try _xpm_wc_related_products first
        $product_ids = get_post_meta( $post_id, '_xpm_wc_related_products', true );

        if ( empty( $product_ids ) || ! is_array( $product_ids ) ) {
            // Fallback to xpm_products
            $xpm_ids = get_post_meta( $post_id, 'xpm_products', true );
            if ( ! empty( $xpm_ids ) && is_array( $xpm_ids ) ) {
                $product_ids = $this->resolve_xpm_product_ids( $xpm_ids );
            }
        }

        if ( empty( $product_ids ) ) {
            return array();
        }

        return $this->get_posts_data( $product_ids, 'product' );
    }

    /**
     * Get related entities for a product
     *
     * @param int    $post_id  Product post ID.
     * @param string $meta_key Meta key containing IDs.
     * @param string $entity   Entity type.
     * @return array Entities data.
     */
    private function get_related_entities( $post_id, $meta_key, $entity ) {
        $ids = get_post_meta( $post_id, $meta_key, true );

        if ( empty( $ids ) || ! is_array( $ids ) ) {
            return array();
        }

        $ids = array_filter( array_map( 'absint', $ids ) );

        if ( empty( $ids ) ) {
            return array();
        }

        $post_type = $this->get_entity_post_type( $entity );

        return $this->get_posts_data( $ids, $post_type );
    }

    /**
     * Resolve XPM product IDs to WordPress IDs
     *
     * @param array $xpm_ids XPM product IDs.
     * @return array WordPress post IDs.
     */
    private function resolve_xpm_product_ids( $xpm_ids ) {
        $wp_ids = array();

        foreach ( $xpm_ids as $xpm_id ) {
            $posts = get_posts( array(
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
            ) );

            if ( ! empty( $posts ) ) {
                $wp_ids[] = $posts[0];
            }
        }

        return $wp_ids;
    }

    /**
     * Get post data for rendering
     *
     * @param array  $post_ids  Post IDs.
     * @param string $post_type Post type.
     * @return array Posts data.
     */
    private function get_posts_data( $post_ids, $post_type ) {
        $posts_data = array();

        foreach ( $post_ids as $post_id ) {
            $post = get_post( $post_id );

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
     * Render grid with custom inline styles
     *
     * @param array $items Items to render.
     * @param array $style Style configuration.
     * @return string HTML output.
     */
    private function render_styled_grid( $items, $style ) {
        // Defaults
        $columns      = isset( $style['columns'] ) ? absint( $style['columns'] ) : 3;
        $gap          = isset( $style['gap'] ) ? absint( $style['gap'] ) : 24;
        $card_radius  = isset( $style['card_radius'] ) ? absint( $style['card_radius'] ) : 12;
        $card_shadow  = isset( $style['card_shadow'] ) ? (bool) $style['card_shadow'] : true;
        $card_bg      = isset( $style['card_bg'] ) ? sanitize_hex_color( $style['card_bg'] ) : '#ffffff';
        $image_ratio  = isset( $style['image_ratio'] ) ? sanitize_text_field( $style['image_ratio'] ) : '4:3';
        $show_title   = isset( $style['show_title'] ) ? (bool) $style['show_title'] : true;
        $title_color  = isset( $style['title_color'] ) ? sanitize_hex_color( $style['title_color'] ) : '#1a1a1a';
        $title_size   = isset( $style['title_size'] ) ? sanitize_text_field( $style['title_size'] ) : '0.95rem';
        $hover_effect = isset( $style['hover_effect'] ) ? (bool) $style['hover_effect'] : true;

        // Convert ratio to CSS aspect-ratio
        $ratio_map = array(
            '1:1'  => '1 / 1',
            '4:3'  => '4 / 3',
            '16:9' => '16 / 9',
            '3:4'  => '3 / 4',
        );
        $is_original_ratio = 'original' === $image_ratio;
        $css_ratio = $is_original_ratio ? 'auto' : ( isset( $ratio_map[ $image_ratio ] ) ? $ratio_map[ $image_ratio ] : '4 / 3' );

        // Generate unique ID for scoped styles
        $unique_id = 'xpm-vr-' . uniqid();

        // Build inline styles
        $grid_style = sprintf(
            'display:grid;grid-template-columns:repeat(%d,1fr);gap:%dpx;margin:0;padding:0;list-style:none;',
            $columns,
            $gap
        );

        $card_style = sprintf(
            'background:%s;border-radius:%dpx;overflow:hidden;%s',
            $card_bg ?: '#ffffff',
            $card_radius,
            $card_shadow ? 'box-shadow:0 2px 8px rgba(0,0,0,0.08);' : ''
        );

        $image_style = sprintf( 'aspect-ratio:%s;', $css_ratio );

        $title_style = $show_title ? sprintf(
            'color:%s;font-size:%s;',
            $title_color ?: '#1a1a1a',
            $title_size
        ) : 'display:none;';

        // Generate HTML
        ob_start();
        ?>
        <style>
            #<?php echo esc_attr( $unique_id ); ?> .xpm-vr-card {
                <?php echo esc_html( $card_style ); ?>
                <?php if ( $hover_effect ) : ?>
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                <?php endif; ?>
            }
            <?php if ( $hover_effect ) : ?>
            #<?php echo esc_attr( $unique_id ); ?> .xpm-vr-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 8px 24px rgba(0,0,0,0.12);
            }
            #<?php echo esc_attr( $unique_id ); ?> .xpm-vr-card:hover .xpm-vr-card__image {
                transform: scale(1.05);
            }
            <?php endif; ?>
            #<?php echo esc_attr( $unique_id ); ?> .xpm-vr-card__image-wrapper {
                <?php if ( ! $is_original_ratio ) : ?>
                <?php echo esc_html( $image_style ); ?>
                <?php endif; ?>
                overflow: hidden;
                background: #f5f5f5;
            }
            #<?php echo esc_attr( $unique_id ); ?> .xpm-vr-card__image {
                width: 100%;
                <?php if ( $is_original_ratio ) : ?>
                height: auto;
                object-fit: contain;
                <?php else : ?>
                height: 100%;
                object-fit: cover;
                <?php endif; ?>
                transition: transform 0.3s ease;
            }
            #<?php echo esc_attr( $unique_id ); ?> .xpm-vr-card__title {
                <?php echo esc_html( $title_style ); ?>
                margin: 0;
                padding: 16px;
                text-align: center;
                font-weight: 600;
                line-height: 1.4;
            }
        </style>
        <div id="<?php echo esc_attr( $unique_id ); ?>" class="xpm-vr-grid" style="<?php echo esc_attr( $grid_style ); ?>">
            <?php foreach ( $items as $item ) : ?>
                <div class="xpm-vr-card">
                    <a href="<?php echo esc_url( $item['permalink'] ); ?>" class="xpm-vr-card__link">
                        <div class="xpm-vr-card__image-wrapper">
                            <?php if ( ! empty( $item['thumbnail'] ) ) : ?>
                                <img src="<?php echo esc_url( $item['thumbnail'] ); ?>"
                                     alt="<?php echo esc_attr( $item['title'] ); ?>"
                                     class="xpm-vr-card__image">
                            <?php else : ?>
                                <div class="xpm-vr-card__placeholder" style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#ccc;">
                                    <span class="dashicons dashicons-format-image" style="font-size:48px;width:48px;height:48px;"></span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <?php if ( $show_title ) : ?>
                            <h3 class="xpm-vr-card__title"><?php echo esc_html( $item['title'] ); ?></h3>
                        <?php endif; ?>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render empty state based on configuration
     *
     * @param array $empty Empty state configuration.
     * @return string HTML output.
     */
    private function render_empty_state( $empty ) {
        $show_empty    = isset( $empty['show_empty'] ) ? (bool) $empty['show_empty'] : true;
        $empty_style   = isset( $empty['empty_style'] ) ? sanitize_text_field( $empty['empty_style'] ) : 'default';
        $empty_message = isset( $empty['empty_message'] ) ? sanitize_text_field( $empty['empty_message'] ) : '';

        // If not showing empty state, return empty string
        if ( ! $show_empty ) {
            return '';
        }

        // Default message if none provided
        if ( empty( $empty_message ) ) {
            $empty_message = __( 'No hay elementos para mostrar.', 'xpm-visual-relations' );
        }

        // Render based on style
        switch ( $empty_style ) {
            case 'minimal':
                return sprintf(
                    '<p class="xpm-vr-empty xpm-vr-empty--minimal" style="text-align:center;color:#666;font-size:14px;padding:20px;">%s</p>',
                    esc_html( $empty_message )
                );

            case 'card':
                return sprintf(
                    '<div class="xpm-vr-empty xpm-vr-empty--card" style="text-align:center;padding:40px 20px;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);">
                        <span class="dashicons dashicons-info-outline" style="font-size:48px;width:48px;height:48px;color:#2271b1;margin-bottom:16px;display:block;"></span>
                        <p style="margin:0;color:#666;font-size:14px;">%s</p>
                    </div>',
                    esc_html( $empty_message )
                );

            case 'hidden':
                return '';

            case 'default':
            default:
                return sprintf(
                    '<div class="xpm-vr-empty xpm-vr-empty--default" style="text-align:center;padding:40px 20px;background:#f9f9f9;border-radius:8px;border:1px dashed #ddd;">
                        <span class="dashicons dashicons-info-outline" style="font-size:32px;width:32px;height:32px;color:#999;margin-bottom:12px;display:block;"></span>
                        <p style="margin:0;color:#666;font-size:14px;">%s</p>
                    </div>',
                    esc_html( $empty_message )
                );
        }
    }
}