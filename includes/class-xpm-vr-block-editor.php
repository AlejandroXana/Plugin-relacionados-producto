<?php
/**
 * Block Editor Metabox
 *
 * @package XPM_Visual_Relations
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

/**
 * Handles the visual block editor metabox
 */
class XPM_VR_Block_Editor {

    /**
     * Constructor
     */
    public function __construct() {
        add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
        add_action( 'save_post_' . XPM_VR_Block_CPT::POST_TYPE, array( $this, 'save_meta_box' ), 10, 2 );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    /**
     * Add the editor metaboxes
     */
    public function add_meta_box() {
        // Main editor metabox
        add_meta_box(
            'xpm_vr_block_editor',
            __( 'Editor de Bloque Visual', 'xpm-visual-relations' ),
            array( $this, 'render_meta_box' ),
            XPM_VR_Block_CPT::POST_TYPE,
            'normal',
            'high'
        );

        // Shortcode metabox in sidebar
        add_meta_box(
            'xpm_vr_block_shortcode',
            __( 'Shortcode', 'xpm-visual-relations' ),
            array( $this, 'render_shortcode_metabox' ),
            XPM_VR_Block_CPT::POST_TYPE,
            'side',
            'high'
        );
    }

    /**
     * Render the shortcode metabox
     *
     * @param WP_Post $post Current post object.
     */
    public function render_shortcode_metabox( $post ) {
        $shortcode = '[xpm_visual_block id="' . $post->ID . '"]';
        ?>
        <div class="xpm-vr-shortcode-sidebar">
            <p class="description" style="margin-bottom:10px;">
                <?php esc_html_e( 'Copia este shortcode para usar el bloque en cualquier pagina o entrada.', 'xpm-visual-relations' ); ?>
            </p>
            <div class="xpm-vr-shortcode-copy-wrapper">
                <code id="xpm-vr-shortcode-code" class="xpm-vr-shortcode-code-sidebar"><?php echo esc_html( $shortcode ); ?></code>
                <button type="button" id="xpm-vr-copy-shortcode" class="button xpm-vr-copy-btn-sidebar">
                    <span class="dashicons dashicons-clipboard"></span>
                    <?php esc_html_e( 'Copiar', 'xpm-visual-relations' ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Enqueue editor assets
     *
     * @param string $hook Current admin page.
     */
    public function enqueue_assets( $hook ) {
        global $post_type;

        if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
            return;
        }

        if ( XPM_VR_Block_CPT::POST_TYPE !== $post_type ) {
            return;
        }

        // CSS
        wp_enqueue_style(
            'xpm-vr-block-editor',
            XPM_VR_URL . 'assets/css/block-editor.css',
            array(),
            XPM_VR_VERSION
        );

        // Color picker
        wp_enqueue_style( 'wp-color-picker' );
        wp_enqueue_script( 'wp-color-picker' );

        // JavaScript
        wp_enqueue_script(
            'xpm-vr-block-editor',
            XPM_VR_URL . 'assets/js/block-editor.js',
            array( 'jquery', 'wp-color-picker' ),
            XPM_VR_VERSION,
            true
        );

        // Localize script
        wp_localize_script( 'xpm-vr-block-editor', 'xpmVrBlockEditor', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'xpm_vr_preview_block' ),
            'postId'  => get_the_ID(),
            'i18n'    => array(
                'loading'      => __( 'Cargando preview...', 'xpm-visual-relations' ),
                'noRelations'  => __( 'Selecciona al menos una relacion para ver el preview.', 'xpm-visual-relations' ),
                'error'        => __( 'Error al cargar el preview.', 'xpm-visual-relations' ),
                'copied'       => __( 'Copiado!', 'xpm-visual-relations' ),
                'selectSource' => __( 'Seleccionar...', 'xpm-visual-relations' ),
            ),
        ) );
    }

    /**
     * Render the meta box content
     *
     * @param WP_Post $post Current post object.
     */
    public function render_meta_box( $post ) {
        // Get saved config or defaults
        $config = get_post_meta( $post->ID, '_xpm_vr_block_config', true );
        if ( empty( $config ) || ! is_array( $config ) ) {
            $config = XPM_VR_Block_CPT::get_default_config();
        }

        // Nonce field
        wp_nonce_field( 'xpm_vr_block_editor_save', 'xpm_vr_block_editor_nonce' );

        // Get source options for dropdowns
        $environments = $this->get_posts_for_dropdown( 'environment' );
        $projects     = $this->get_posts_for_dropdown( 'project' );
        $products     = $this->get_posts_for_dropdown( 'product' );

        ?>
        <div class="xpm-vr-editor-wrapper">
            <!-- Left Panel: Configuration -->
            <div class="xpm-vr-editor-left">
                <!-- Relations Section -->
                <div class="xpm-vr-section" data-section="relations">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-networking"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Relaciones', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <?php $this->render_relation_field( 'environment_products', __( 'Productos de Ambiente', 'xpm-visual-relations' ), $config, $environments ); ?>
                        <?php $this->render_relation_field( 'project_products', __( 'Productos de Proyecto', 'xpm-visual-relations' ), $config, $projects ); ?>
                        <?php $this->render_relation_field( 'product_environments', __( 'Ambientes de Producto', 'xpm-visual-relations' ), $config, $products ); ?>
                        <?php $this->render_relation_field( 'product_projects', __( 'Proyectos de Producto', 'xpm-visual-relations' ), $config, $products ); ?>
                    </div>
                </div>

                <!-- Layout Section -->
                <div class="xpm-vr-section is-collapsed" data-section="layout">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-grid-view"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Diseno', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Columnas (Desktop / Tablet / Movil)', 'xpm-visual-relations' ); ?></label>
                            <div class="xpm-vr-columns-group">
                                <select name="xpm_vr_config[style][columns]" data-style="columns">
                                    <?php for ( $i = 2; $i <= 4; $i++ ) : ?>
                                        <option value="<?php echo esc_attr( $i ); ?>" <?php selected( $config['style']['columns'], $i ); ?>><?php echo esc_html( $i ); ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select name="xpm_vr_config[style][columns_tablet]" data-style="columns_tablet">
                                    <?php for ( $i = 1; $i <= 3; $i++ ) : ?>
                                        <option value="<?php echo esc_attr( $i ); ?>" <?php selected( $config['style']['columns_tablet'], $i ); ?>><?php echo esc_html( $i ); ?></option>
                                    <?php endfor; ?>
                                </select>
                                <select name="xpm_vr_config[style][columns_mobile]" data-style="columns_mobile">
                                    <?php for ( $i = 1; $i <= 2; $i++ ) : ?>
                                        <option value="<?php echo esc_attr( $i ); ?>" <?php selected( $config['style']['columns_mobile'], $i ); ?>><?php echo esc_html( $i ); ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>
                        </div>
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Espaciado', 'xpm-visual-relations' ); ?></label>
                            <div class="xpm-vr-range-wrapper">
                                <input type="range" name="xpm_vr_config[style][gap]" data-style="gap" min="8" max="48" step="4" value="<?php echo esc_attr( $config['style']['gap'] ); ?>">
                                <span class="xpm-vr-range-value"><?php echo esc_html( $config['style']['gap'] ); ?>px</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Card Section -->
                <div class="xpm-vr-section is-collapsed" data-section="cards">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-format-image"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Tarjetas', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Radio de borde', 'xpm-visual-relations' ); ?></label>
                            <div class="xpm-vr-range-wrapper">
                                <input type="range" name="xpm_vr_config[style][card_radius]" data-style="card_radius" min="0" max="24" step="2" value="<?php echo esc_attr( $config['style']['card_radius'] ); ?>">
                                <span class="xpm-vr-range-value"><?php echo esc_html( $config['style']['card_radius'] ); ?>px</span>
                            </div>
                        </div>
                        <div class="xpm-vr-field xpm-vr-field-inline">
                            <label>
                                <input type="checkbox" name="xpm_vr_config[style][card_shadow]" data-style="card_shadow" value="1" <?php checked( $config['style']['card_shadow'] ); ?>>
                                <?php esc_html_e( 'Mostrar sombra', 'xpm-visual-relations' ); ?>
                            </label>
                        </div>
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Color de fondo', 'xpm-visual-relations' ); ?></label>
                            <input type="text" name="xpm_vr_config[style][card_bg]" data-style="card_bg" value="<?php echo esc_attr( $config['style']['card_bg'] ); ?>" class="xpm-vr-color-picker">
                        </div>
                    </div>
                </div>

                <!-- Image Section -->
                <div class="xpm-vr-section is-collapsed" data-section="image">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-format-gallery"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Imagen', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Proporcion', 'xpm-visual-relations' ); ?></label>
                            <select name="xpm_vr_config[style][image_ratio]" data-style="image_ratio">
                                <option value="original" <?php selected( $config['style']['image_ratio'], 'original' ); ?>><?php esc_html_e( 'Original', 'xpm-visual-relations' ); ?></option>
                                <option value="1:1" <?php selected( $config['style']['image_ratio'], '1:1' ); ?>>1:1 (Cuadrado)</option>
                                <option value="4:3" <?php selected( $config['style']['image_ratio'], '4:3' ); ?>>4:3</option>
                                <option value="16:9" <?php selected( $config['style']['image_ratio'], '16:9' ); ?>>16:9 (Panoramico)</option>
                                <option value="3:4" <?php selected( $config['style']['image_ratio'], '3:4' ); ?>>3:4 (Vertical)</option>
                            </select>
                        </div>
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Tamano', 'xpm-visual-relations' ); ?></label>
                            <select name="xpm_vr_config[style][image_size]" data-style="image_size">
                                <option value="thumbnail" <?php selected( $config['style']['image_size'], 'thumbnail' ); ?>>Thumbnail (150px)</option>
                                <option value="medium" <?php selected( $config['style']['image_size'], 'medium' ); ?>>Medium (300px)</option>
                                <option value="medium_large" <?php selected( $config['style']['image_size'], 'medium_large' ); ?>>Medium Large (768px)</option>
                                <option value="large" <?php selected( $config['style']['image_size'], 'large' ); ?>>Large (1024px)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Title Section -->
                <div class="xpm-vr-section is-collapsed" data-section="title">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-editor-textcolor"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Titulo', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <div class="xpm-vr-field xpm-vr-field-inline">
                            <label>
                                <input type="checkbox" name="xpm_vr_config[style][show_title]" data-style="show_title" value="1" <?php checked( $config['style']['show_title'] ); ?>>
                                <?php esc_html_e( 'Mostrar titulo', 'xpm-visual-relations' ); ?>
                            </label>
                        </div>
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Color del titulo', 'xpm-visual-relations' ); ?></label>
                            <input type="text" name="xpm_vr_config[style][title_color]" data-style="title_color" value="<?php echo esc_attr( $config['style']['title_color'] ); ?>" class="xpm-vr-color-picker">
                        </div>
                        <div class="xpm-vr-field">
                            <label><?php esc_html_e( 'Tamano del titulo', 'xpm-visual-relations' ); ?></label>
                            <select name="xpm_vr_config[style][title_size]" data-style="title_size">
                                <option value="0.75rem" <?php selected( $config['style']['title_size'], '0.75rem' ); ?>>Pequeno</option>
                                <option value="0.875rem" <?php selected( $config['style']['title_size'], '0.875rem' ); ?>>Normal</option>
                                <option value="0.95rem" <?php selected( $config['style']['title_size'], '0.95rem' ); ?>>Mediano</option>
                                <option value="1.1rem" <?php selected( $config['style']['title_size'], '1.1rem' ); ?>>Grande</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Hover Section -->
                <div class="xpm-vr-section is-collapsed" data-section="hover">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-move"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Interaccion', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <div class="xpm-vr-field xpm-vr-field-inline">
                            <label>
                                <input type="checkbox" name="xpm_vr_config[style][hover_effect]" data-style="hover_effect" value="1" <?php checked( $config['style']['hover_effect'] ); ?>>
                                <?php esc_html_e( 'Efecto hover (elevacion y zoom)', 'xpm-visual-relations' ); ?>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Empty State Section -->
                <?php
                $empty_config = isset( $config['empty'] ) ? $config['empty'] : array(
                    'show_empty'    => true,
                    'empty_message' => '',
                    'empty_style'   => 'default',
                );
                ?>
                <div class="xpm-vr-section is-collapsed" data-section="empty">
                    <div class="xpm-vr-section-header">
                        <span class="dashicons dashicons-info-outline"></span>
                        <span class="xpm-vr-section-title"><?php esc_html_e( 'Sin Resultados', 'xpm-visual-relations' ); ?></span>
                        <span class="dashicons dashicons-arrow-down-alt2 xpm-vr-section-toggle"></span>
                    </div>
                    <div class="xpm-vr-section-content">
                        <div class="xpm-vr-field xpm-vr-field-inline">
                            <label>
                                <input type="checkbox" name="xpm_vr_config[empty][show_empty]" data-empty="show_empty" value="1" <?php checked( $empty_config['show_empty'] ); ?>>
                                <?php esc_html_e( 'Mostrar mensaje cuando no hay resultados', 'xpm-visual-relations' ); ?>
                            </label>
                        </div>
                        <div class="xpm-vr-field xpm-vr-empty-options <?php echo $empty_config['show_empty'] ? 'is-visible' : ''; ?>">
                            <label><?php esc_html_e( 'Estilo del mensaje', 'xpm-visual-relations' ); ?></label>
                            <select name="xpm_vr_config[empty][empty_style]" data-empty="empty_style">
                                <option value="default" <?php selected( $empty_config['empty_style'], 'default' ); ?>><?php esc_html_e( 'Por defecto (caja con borde)', 'xpm-visual-relations' ); ?></option>
                                <option value="minimal" <?php selected( $empty_config['empty_style'], 'minimal' ); ?>><?php esc_html_e( 'Minimo (solo texto)', 'xpm-visual-relations' ); ?></option>
                                <option value="card" <?php selected( $empty_config['empty_style'], 'card' ); ?>><?php esc_html_e( 'Tarjeta (con icono)', 'xpm-visual-relations' ); ?></option>
                            </select>
                        </div>
                        <div class="xpm-vr-field xpm-vr-empty-options <?php echo $empty_config['show_empty'] ? 'is-visible' : ''; ?>">
                            <label><?php esc_html_e( 'Mensaje personalizado', 'xpm-visual-relations' ); ?></label>
                            <input type="text" name="xpm_vr_config[empty][empty_message]" data-empty="empty_message" value="<?php echo esc_attr( $empty_config['empty_message'] ); ?>" placeholder="<?php esc_attr_e( 'Dejar vacio para mensaje por defecto', 'xpm-visual-relations' ); ?>">
                        </div>
                    </div>
                </div>

            </div>

            <!-- Right Panel: Preview -->
            <div class="xpm-vr-editor-right">
                <div class="xpm-vr-preview-header">
                    <span class="dashicons dashicons-visibility"></span>
                    <?php esc_html_e( 'Preview en Vivo', 'xpm-visual-relations' ); ?>
                </div>
                <div class="xpm-vr-preview-tabs">
                    <button type="button" class="xpm-vr-preview-tab is-active" data-tab="results">
                        <span class="dashicons dashicons-grid-view"></span>
                        <?php esc_html_e( 'Con Resultados', 'xpm-visual-relations' ); ?>
                    </button>
                    <button type="button" class="xpm-vr-preview-tab" data-tab="empty">
                        <span class="dashicons dashicons-info-outline"></span>
                        <?php esc_html_e( 'Sin Resultados', 'xpm-visual-relations' ); ?>
                    </button>
                </div>
                <div class="xpm-vr-preview-content" id="xpm-vr-preview" data-active-tab="results">
                    <div class="xpm-vr-preview-placeholder">
                        <span class="dashicons dashicons-welcome-view-site"></span>
                        <p><?php esc_html_e( 'Selecciona una relacion para ver el preview.', 'xpm-visual-relations' ); ?></p>
                    </div>
                </div>
                <div class="xpm-vr-preview-content xpm-vr-preview-empty-tab" id="xpm-vr-preview-empty" style="display:none;">
                    <!-- Empty state preview will be rendered here -->
                </div>
            </div>
        </div>

        <!-- Hidden field to store JSON config -->
        <input type="hidden" name="xpm_vr_config_json" id="xpm-vr-config-json" value="<?php echo esc_attr( wp_json_encode( $config ) ); ?>">
        <?php
    }

    /**
     * Render a relation field
     *
     * @param string $type    Relation type.
     * @param string $label   Field label.
     * @param array  $config  Current configuration.
     * @param array  $options Dropdown options.
     */
    private function render_relation_field( $type, $label, $config, $options ) {
        $relation = $this->find_relation_by_type( $config['relations'], $type );
        $enabled  = ! empty( $relation['enabled'] );
        $source_id = isset( $relation['source_id'] ) ? $relation['source_id'] : 0;
        ?>
        <div class="xpm-vr-relation-field" data-relation-type="<?php echo esc_attr( $type ); ?>">
            <div class="xpm-vr-relation-toggle">
                <label>
                    <input type="checkbox"
                           name="xpm_vr_relations[<?php echo esc_attr( $type ); ?>][enabled]"
                           data-relation="<?php echo esc_attr( $type ); ?>"
                           data-field="enabled"
                           value="1"
                           <?php checked( $enabled ); ?>>
                    <?php echo esc_html( $label ); ?>
                </label>
            </div>
            <div class="xpm-vr-relation-source <?php echo $enabled ? 'is-visible' : ''; ?>">
                <select name="xpm_vr_relations[<?php echo esc_attr( $type ); ?>][source_id]"
                        data-relation="<?php echo esc_attr( $type ); ?>"
                        data-field="source_id">
                    <option value="0"><?php esc_html_e( 'Post actual (dinamico)', 'xpm-visual-relations' ); ?></option>
                    <?php foreach ( $options as $id => $title ) : ?>
                        <option value="<?php echo esc_attr( $id ); ?>" <?php selected( $source_id, $id ); ?>>
                            <?php echo esc_html( $title ); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <?php
    }

    /**
     * Find a relation in config by type
     *
     * @param array  $relations Relations array.
     * @param string $type      Relation type.
     * @return array|null
     */
    private function find_relation_by_type( $relations, $type ) {
        foreach ( $relations as $relation ) {
            if ( isset( $relation['type'] ) && $relation['type'] === $type ) {
                return $relation;
            }
        }
        return null;
    }

    /**
     * Get posts for dropdown selection
     *
     * @param string $entity Entity type (environment, project, product).
     * @return array
     */
    private function get_posts_for_dropdown( $entity ) {
        $post_type = $entity;

        // Get dynamic post type from Entity Mapper
        if ( class_exists( 'XPM_WC_Entity_Mapper' ) && 'product' !== $entity ) {
            $slug = XPM_WC_Entity_Mapper::get_entity_slug( $entity );
            if ( $slug ) {
                $post_type = $slug;
            }
        }

        $posts = get_posts( array(
            'post_type'      => $post_type,
            'post_status'    => 'publish',
            'posts_per_page' => 100,
            'orderby'        => 'title',
            'order'          => 'ASC',
        ) );

        $options = array();
        foreach ( $posts as $post ) {
            $options[ $post->ID ] = $post->post_title;
        }

        return $options;
    }

    /**
     * Save meta box data
     *
     * @param int     $post_id Post ID.
     * @param WP_Post $post    Post object.
     */
    public function save_meta_box( $post_id, $post ) {
        // Verify nonce
        if ( ! isset( $_POST['xpm_vr_block_editor_nonce'] ) ||
             ! wp_verify_nonce( $_POST['xpm_vr_block_editor_nonce'], 'xpm_vr_block_editor_save' ) ) {
            return;
        }

        // Check autosave
        if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
            return;
        }

        // Check permissions
        if ( ! current_user_can( 'edit_post', $post_id ) ) {
            return;
        }

        // Build config from form data
        $config = XPM_VR_Block_CPT::get_default_config();

        // Process relations
        if ( isset( $_POST['xpm_vr_relations'] ) && is_array( $_POST['xpm_vr_relations'] ) ) {
            foreach ( $config['relations'] as &$relation ) {
                $type = $relation['type'];
                if ( isset( $_POST['xpm_vr_relations'][ $type ] ) ) {
                    $relation['enabled']   = ! empty( $_POST['xpm_vr_relations'][ $type ]['enabled'] );
                    $relation['source_id'] = absint( $_POST['xpm_vr_relations'][ $type ]['source_id'] ?? 0 );
                }
            }
        }

        // Process style options
        if ( isset( $_POST['xpm_vr_config']['style'] ) && is_array( $_POST['xpm_vr_config']['style'] ) ) {
            $style = $_POST['xpm_vr_config']['style'];

            $config['style']['columns']        = absint( $style['columns'] ?? 3 );
            $config['style']['columns_tablet'] = absint( $style['columns_tablet'] ?? 2 );
            $config['style']['columns_mobile'] = absint( $style['columns_mobile'] ?? 1 );
            $config['style']['gap']            = absint( $style['gap'] ?? 24 );
            $config['style']['card_radius']    = absint( $style['card_radius'] ?? 12 );
            $config['style']['card_shadow']    = ! empty( $style['card_shadow'] );
            $config['style']['card_bg']        = sanitize_hex_color( $style['card_bg'] ?? '#ffffff' ) ?: '#ffffff';
            $config['style']['image_ratio']    = sanitize_text_field( $style['image_ratio'] ?? '4:3' );
            $config['style']['image_size']     = sanitize_text_field( $style['image_size'] ?? 'medium' );
            $config['style']['show_title']     = ! empty( $style['show_title'] );
            $config['style']['title_color']    = sanitize_hex_color( $style['title_color'] ?? '#1a1a1a' ) ?: '#1a1a1a';
            $config['style']['title_size']     = sanitize_text_field( $style['title_size'] ?? '0.95rem' );
            $config['style']['hover_effect']   = ! empty( $style['hover_effect'] );
        }

        // Process empty state options
        if ( isset( $_POST['xpm_vr_config']['empty'] ) && is_array( $_POST['xpm_vr_config']['empty'] ) ) {
            $empty = $_POST['xpm_vr_config']['empty'];

            $config['empty']['show_empty']    = ! empty( $empty['show_empty'] );
            $config['empty']['empty_message'] = sanitize_text_field( $empty['empty_message'] ?? '' );
            $config['empty']['empty_style']   = sanitize_text_field( $empty['empty_style'] ?? 'default' );
        }

        // Save config
        update_post_meta( $post_id, '_xpm_vr_block_config', $config );
    }
}