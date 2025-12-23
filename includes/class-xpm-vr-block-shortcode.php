<?php
/**
 * Block Shortcode Handler
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the [xpm_visual_block] shortcode
 */
class XPM_VR_Block_Shortcode {

    /**
     * Constructor
     */
    public function __construct() {
        add_shortcode( 'xpm_visual_block', array( $this, 'render' ) );
    }

    /**
     * Render the shortcode
     *
     * @param array $atts Shortcode attributes.
     * @return string HTML output.
     */
    public function render( $atts ) {
        $atts = shortcode_atts(
            array(
                'id' => 0,
            ),
            $atts,
            'xpm_visual_block'
        );

        $block_id = absint( $atts['id'] );

        if ( 0 === $block_id ) {
            return '';
        }

        // Get the block post
        $block = get_post( $block_id );

        if ( ! $block || XPM_VR_Block_CPT::POST_TYPE !== $block->post_type ) {
            return '';
        }

        // Get block configuration
        $config = get_post_meta( $block_id, '_xpm_vr_block_config', true );

        if ( empty( $config ) || ! is_array( $config ) ) {
            return '';
        }

        // Get enabled relations
        $relations = isset( $config['relations'] ) ? $config['relations'] : array();
        $style     = isset( $config['style'] ) ? $config['style'] : array();
        $empty     = isset( $config['empty'] ) ? $config['empty'] : array();

        $enabled_relations = array_filter( $relations, function( $rel ) {
            return ! empty( $rel['enabled'] );
        } );

        if ( empty( $enabled_relations ) ) {
            return '';
        }

        // Collect items from all enabled relations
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
        $seen_ids     = array();
        foreach ( $all_items as $item ) {
            if ( ! in_array( $item['id'], $seen_ids, true ) ) {
                $unique_items[] = $item;
                $seen_ids[]     = $item['id'];
            }
        }

        // Render the grid
        return $this->render_styled_grid( $unique_items, $style, $block_id );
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

        // If source_id is 0, use current post
        if ( 0 === $source_id ) {
            $source_id = get_the_ID();
        }

        if ( 0 === $source_id ) {
            return array();
        }

        switch ( $type ) {
            case 'environment_products':
            case 'project_products':
                return $this->get_related_products( $source_id );

            case 'product_environments':
                return $this->get_related_entities( $source_id, 'xpm_environment_ids', 'environment' );

            case 'product_projects':
                return $this->get_related_entities( $source_id, 'xpm_project_ids', 'project' );

            default:
                return array();
        }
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
     * Render grid with custom styles
     *
     * @param array $items    Items to render.
     * @param array $style    Style configuration.
     * @param int   $block_id Block post ID.
     * @return string HTML output.
     */
    private function render_styled_grid( $items, $style, $block_id ) {
        // Extract style settings with defaults
        $columns        = isset( $style['columns'] ) ? absint( $style['columns'] ) : 3;
        $columns_tablet = isset( $style['columns_tablet'] ) ? absint( $style['columns_tablet'] ) : 2;
        $columns_mobile = isset( $style['columns_mobile'] ) ? absint( $style['columns_mobile'] ) : 1;
        $gap            = isset( $style['gap'] ) ? absint( $style['gap'] ) : 24;
        $card_radius    = isset( $style['card_radius'] ) ? absint( $style['card_radius'] ) : 12;
        $card_shadow    = isset( $style['card_shadow'] ) ? (bool) $style['card_shadow'] : true;
        $card_bg        = isset( $style['card_bg'] ) ? sanitize_hex_color( $style['card_bg'] ) : '#ffffff';
        $image_ratio    = isset( $style['image_ratio'] ) ? sanitize_text_field( $style['image_ratio'] ) : '4:3';
        $image_size     = isset( $style['image_size'] ) ? sanitize_text_field( $style['image_size'] ) : 'medium';
        $show_title     = isset( $style['show_title'] ) ? (bool) $style['show_title'] : true;
        $title_color    = isset( $style['title_color'] ) ? sanitize_hex_color( $style['title_color'] ) : '#1a1a1a';
        $title_size     = isset( $style['title_size'] ) ? sanitize_text_field( $style['title_size'] ) : '0.95rem';
        $hover_effect   = isset( $style['hover_effect'] ) ? (bool) $style['hover_effect'] : true;

        // Convert ratio to CSS
        $ratio_map = array(
            '1:1'  => '1 / 1',
            '4:3'  => '4 / 3',
            '16:9' => '16 / 9',
            '3:4'  => '3 / 4',
        );
        $is_original_ratio = 'original' === $image_ratio;
        $css_ratio = $is_original_ratio ? 'auto' : ( isset( $ratio_map[ $image_ratio ] ) ? $ratio_map[ $image_ratio ] : '4 / 3' );

        // Unique class for this block
        $block_class = 'xpm-vr-block-' . $block_id;

        // Build output
        ob_start();
        ?>
        <style>
            .<?php echo esc_attr( $block_class ); ?> {
                display: grid;
                grid-template-columns: repeat(<?php echo esc_attr( $columns ); ?>, 1fr);
                gap: <?php echo esc_attr( $gap ); ?>px;
                margin: 0;
                padding: 0;
                list-style: none;
            }
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card {
                background: <?php echo esc_attr( $card_bg ?: '#ffffff' ); ?>;
                border-radius: <?php echo esc_attr( $card_radius ); ?>px;
                overflow: hidden;
                <?php if ( $card_shadow ) : ?>
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
                <?php endif; ?>
                <?php if ( $hover_effect ) : ?>
                transition: transform 0.3s ease, box-shadow 0.3s ease;
                <?php endif; ?>
            }
            <?php if ( $hover_effect ) : ?>
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.12);
            }
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card:hover .xpm-vr-card__image {
                transform: scale(1.05);
            }
            <?php endif; ?>
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card__link {
                display: block;
                text-decoration: none;
                color: inherit;
            }
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card__image-wrapper {
                position: relative;
                <?php if ( ! $is_original_ratio ) : ?>
                aspect-ratio: <?php echo esc_attr( $css_ratio ); ?>;
                <?php endif; ?>
                overflow: hidden;
                background-color: #f5f5f5;
            }
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card__image {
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
            .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card__title {
                margin: 0;
                padding: 16px;
                font-size: <?php echo esc_attr( $title_size ); ?>;
                font-weight: 600;
                color: <?php echo esc_attr( $title_color ?: '#1a1a1a' ); ?>;
                line-height: 1.4;
                text-align: center;
                <?php if ( ! $show_title ) : ?>
                display: none;
                <?php endif; ?>
            }
            /* Tablet */
            @media (max-width: 768px) {
                .<?php echo esc_attr( $block_class ); ?> {
                    grid-template-columns: repeat(<?php echo esc_attr( $columns_tablet ); ?>, 1fr);
                    gap: <?php echo esc_attr( max( 16, $gap - 8 ) ); ?>px;
                }
            }
            /* Mobile */
            @media (max-width: 480px) {
                .<?php echo esc_attr( $block_class ); ?> {
                    grid-template-columns: repeat(<?php echo esc_attr( $columns_mobile ); ?>, 1fr);
                    gap: <?php echo esc_attr( max( 12, $gap - 12 ) ); ?>px;
                }
            }
            /* Accessibility */
            @media (prefers-reduced-motion: reduce) {
                .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card,
                .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card__image {
                    transition: none;
                }
                .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card:hover {
                    transform: none;
                }
                .<?php echo esc_attr( $block_class ); ?> .xpm-vr-card:hover .xpm-vr-card__image {
                    transform: none;
                }
            }
        </style>
        <div class="xpm-vr-grid <?php echo esc_attr( $block_class ); ?>">
            <?php foreach ( $items as $item ) : ?>
                <?php
                // Get image with configured size
                $thumbnail_url = '';
                $thumbnail_id  = get_post_thumbnail_id( $item['id'] );
                if ( $thumbnail_id ) {
                    $thumbnail = wp_get_attachment_image_src( $thumbnail_id, $image_size );
                    if ( $thumbnail ) {
                        $thumbnail_url = $thumbnail[0];
                    }
                }
                ?>
                <div class="xpm-vr-card">
                    <a href="<?php echo esc_url( $item['permalink'] ); ?>" class="xpm-vr-card__link">
                        <div class="xpm-vr-card__image-wrapper">
                            <?php if ( ! empty( $thumbnail_url ) ) : ?>
                                <img src="<?php echo esc_url( $thumbnail_url ); ?>"
                                     alt="<?php echo esc_attr( $item['title'] ); ?>"
                                     class="xpm-vr-card__image"
                                     loading="lazy">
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
                    '<p class="xpm-vr-empty xpm-vr-empty--minimal">%s</p>',
                    esc_html( $empty_message )
                );

            case 'card':
                return sprintf(
                    '<div class="xpm-vr-empty xpm-vr-empty--card">
                        <p>%s</p>
                    </div>',
                    esc_html( $empty_message )
                );

            case 'hidden':
                return '';

            case 'default':
            default:
                return sprintf(
                    '<div class="xpm-vr-empty xpm-vr-empty--default">
                        <p>%s</p>
                    </div>',
                    esc_html( $empty_message )
                );
        }
    }
}