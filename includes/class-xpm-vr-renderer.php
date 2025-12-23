<?php
/**
 * Renderer class for grid output
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles HTML rendering of grids and cards
 */
class XPM_VR_Renderer {

    /**
     * Placeholder image URL
     *
     * @var string
     */
    private $placeholder_image = '';

    /**
     * Constructor
     */
    public function __construct() {
        // Use a simple SVG placeholder
        $this->placeholder_image = 'data:image/svg+xml,' . rawurlencode(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 300" fill="#e0e0e0">
                <rect width="400" height="300"/>
                <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" font-family="sans-serif" font-size="24" fill="#999">Sin imagen</text>
            </svg>'
        );
    }

    /**
     * Render empty state message
     *
     * @param string $message Message to display.
     * @return string HTML output.
     */
    public function render_empty( $message ) {
        return sprintf(
            '<div class="xpm-vr-empty">
                <p>%s</p>
            </div>',
            esc_html( $message )
        );
    }

    /**
     * Render grid of items
     *
     * @param array  $items   Array of items to render.
     * @param int    $columns Number of columns.
     * @param string $type    Type of items (products, environments, projects).
     * @return string HTML output.
     */
    public function render_grid( $items, $columns, $type = 'items' ) {
        if ( empty( $items ) ) {
            return '';
        }

        $cards_html = '';
        foreach ( $items as $item ) {
            $cards_html .= $this->render_card( $item );
        }

        return sprintf(
            '<div class="xpm-vr-grid xpm-vr-grid--%s xpm-vr-grid--cols-%d">
                %s
            </div>',
            esc_attr( $type ),
            absint( $columns ),
            $cards_html
        );
    }

    /**
     * Render single card
     *
     * @param array $item Item data (id, title, permalink, thumbnail).
     * @return string HTML output.
     */
    private function render_card( $item ) {
        $thumbnail = ! empty( $item['thumbnail'] ) ? $item['thumbnail'] : $this->placeholder_image;

        return sprintf(
            '<article class="xpm-vr-card">
                <a href="%s" class="xpm-vr-card__link">
                    <div class="xpm-vr-card__image-wrapper">
                        <img src="%s" alt="%s" class="xpm-vr-card__image" loading="lazy">
                        <div class="xpm-vr-card__overlay"></div>
                    </div>
                    <div class="xpm-vr-card__content">
                        <h3 class="xpm-vr-card__title">%s</h3>
                    </div>
                </a>
            </article>',
            esc_url( $item['permalink'] ),
            esc_url( $thumbnail ),
            esc_attr( $item['title'] ),
            esc_html( $item['title'] )
        );
    }
}