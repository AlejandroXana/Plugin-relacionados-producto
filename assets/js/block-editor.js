/**
 * XPM Visual Relations - Block Editor JavaScript
 *
 * Handles the visual block editor functionality including
 * live preview updates and form interactions.
 */

(function($) {
    'use strict';

    /**
     * Block Editor Controller
     */
    var XPMBlockEditor = {
        /**
         * Current configuration state
         */
        config: {},

        /**
         * Debounce timer
         */
        debounceTimer: null,

        /**
         * Loading state
         */
        isLoading: false,

        /**
         * Initialize the editor
         */
        init: function() {
            this.cacheElements();
            this.loadConfig();
            this.bindEvents();
            this.initColorPickers();
            this.updatePreview();
        },

        /**
         * Cache DOM elements
         */
        cacheElements: function() {
            this.$preview = $('#xpm-vr-preview');
            this.$previewEmpty = $('#xpm-vr-preview-empty');
            this.$previewTabs = $('.xpm-vr-preview-tab');
            this.$configJson = $('#xpm-vr-config-json');
            this.$copyBtn = $('#xpm-vr-copy-shortcode');
            this.$shortcodeCode = $('#xpm-vr-shortcode-code');
            this.activeTab = 'results';
        },

        /**
         * Load initial configuration
         */
        loadConfig: function() {
            try {
                this.config = JSON.parse(this.$configJson.val());
            } catch (e) {
                this.config = this.getDefaultConfig();
            }
        },

        /**
         * Get default configuration
         */
        getDefaultConfig: function() {
            return {
                relations: [
                    { type: 'environment_products', source_id: 0, enabled: false },
                    { type: 'project_products', source_id: 0, enabled: false },
                    { type: 'product_environments', source_id: 0, enabled: false },
                    { type: 'product_projects', source_id: 0, enabled: false }
                ],
                style: {
                    columns: 3,
                    columns_tablet: 2,
                    columns_mobile: 1,
                    gap: 24,
                    card_radius: 12,
                    card_shadow: true,
                    card_bg: '#ffffff',
                    image_ratio: '4:3',
                    image_size: 'medium',
                    show_title: true,
                    title_color: '#1a1a1a',
                    title_size: '0.95rem',
                    hover_effect: true
                },
                empty: {
                    show_empty: true,
                    empty_message: '',
                    empty_style: 'default'
                }
            };
        },

        /**
         * Bind event handlers
         */
        bindEvents: function() {
            var self = this;

            // Section collapse/expand
            $(document).on('click', '.xpm-vr-section-header', function(e) {
                // Don't toggle if clicking on a form element inside
                if ($(e.target).is('input, select, label')) {
                    return;
                }
                var $section = $(this).closest('.xpm-vr-section');
                // Don't collapse shortcode section
                if ($section.hasClass('xpm-vr-section-shortcode')) {
                    return;
                }
                $section.toggleClass('is-collapsed');
            });

            // Relation toggles - only one can be selected at a time
            $(document).on('change', '[data-relation][data-field="enabled"]', function() {
                var $this = $(this);
                var $field = $this.closest('.xpm-vr-relation-field');
                var $source = $field.find('.xpm-vr-relation-source');

                if ($this.is(':checked')) {
                    // Uncheck all other relations
                    $('[data-relation][data-field="enabled"]').not($this).each(function() {
                        $(this).prop('checked', false);
                        $(this).closest('.xpm-vr-relation-field')
                            .find('.xpm-vr-relation-source')
                            .removeClass('is-visible');
                    });
                    $source.addClass('is-visible');
                } else {
                    $source.removeClass('is-visible');
                }

                self.updateRelationConfig();
                self.debouncedPreview();
            });

            // Relation source changes
            $(document).on('change', '[data-relation][data-field="source_id"]', function() {
                self.updateRelationConfig();
                self.debouncedPreview();
            });

            // Style fields (select, checkbox)
            $(document).on('change', '[data-style]', function() {
                self.updateStyleConfig($(this));
                self.debouncedPreview();
            });

            // Range sliders
            $(document).on('input', 'input[type="range"][data-style]', function() {
                var value = $(this).val();
                $(this).siblings('.xpm-vr-range-value').text(value + 'px');
                self.updateStyleConfig($(this));
                self.debouncedPreview();
            });

            // Empty state toggle
            $(document).on('change', '[data-empty="show_empty"]', function() {
                var $emptyOptions = $('.xpm-vr-empty-options');
                if ($(this).is(':checked')) {
                    $emptyOptions.addClass('is-visible');
                } else {
                    $emptyOptions.removeClass('is-visible');
                }
                self.updateEmptyConfig();
                self.debouncedPreview();
            });

            // Empty state fields
            $(document).on('change input', '[data-empty]', function() {
                self.updateEmptyConfig();
                self.debouncedPreview();
            });

            // Copy shortcode button
            this.$copyBtn.on('click', function(e) {
                e.preventDefault();
                self.copyShortcode();
            });

            // Preview tab switching
            this.$previewTabs.on('click', function(e) {
                e.preventDefault();
                var tab = $(this).data('tab');
                self.switchPreviewTab(tab);
            });

            // Save config to hidden field before form submit
            $('form#post').on('submit', function() {
                self.$configJson.val(JSON.stringify(self.config));
            });
        },

        /**
         * Initialize color pickers
         */
        initColorPickers: function() {
            var self = this;

            $('.xpm-vr-color-picker').wpColorPicker({
                change: function(event, ui) {
                    var $input = $(event.target);
                    var color = ui.color.toString();
                    $input.val(color);
                    self.updateStyleConfig($input);
                    self.debouncedPreview();
                },
                clear: function(event) {
                    var $input = $(event.target);
                    self.updateStyleConfig($input);
                    self.debouncedPreview();
                }
            });
        },

        /**
         * Update relation configuration from form
         */
        updateRelationConfig: function() {
            var self = this;

            this.config.relations.forEach(function(relation, index) {
                var type = relation.type;
                var $enabled = $('[data-relation="' + type + '"][data-field="enabled"]');
                var $sourceId = $('[data-relation="' + type + '"][data-field="source_id"]');

                self.config.relations[index].enabled = $enabled.is(':checked');
                self.config.relations[index].source_id = parseInt($sourceId.val(), 10) || 0;
            });
        },

        /**
         * Update empty state configuration from form
         */
        updateEmptyConfig: function() {
            if (!this.config.empty) {
                this.config.empty = {};
            }
            this.config.empty.show_empty = $('[data-empty="show_empty"]').is(':checked');
            this.config.empty.empty_message = $('[data-empty="empty_message"]').val() || '';
            this.config.empty.empty_style = $('[data-empty="empty_style"]').val() || 'default';
        },

        /**
         * Update style configuration from a single field
         */
        updateStyleConfig: function($field) {
            var key = $field.data('style');
            var value;

            if ($field.is(':checkbox')) {
                value = $field.is(':checked');
            } else {
                value = $field.val();
                // Convert to number for numeric fields
                if (['columns', 'columns_tablet', 'columns_mobile', 'gap', 'card_radius'].indexOf(key) !== -1) {
                    value = parseInt(value, 10);
                }
            }

            this.config.style[key] = value;
        },

        /**
         * Debounced preview update
         */
        debouncedPreview: function() {
            var self = this;

            clearTimeout(this.debounceTimer);
            this.debounceTimer = setTimeout(function() {
                self.updatePreview();
                // Also update empty state preview if that tab is active
                if (self.activeTab === 'empty') {
                    self.renderEmptyStatePreview();
                }
            }, 300);
        },

        /**
         * Update preview via AJAX
         */
        updatePreview: function() {
            var self = this;

            // Check if any relation is enabled
            var hasEnabledRelation = this.config.relations.some(function(rel) {
                return rel.enabled;
            });

            if (!hasEnabledRelation) {
                this.showPlaceholder();
                return;
            }

            // Don't send multiple requests
            if (this.isLoading) {
                return;
            }

            this.isLoading = true;
            this.showLoading();

            $.ajax({
                url: xpmVrBlockEditor.ajaxUrl,
                type: 'POST',
                data: {
                    action: 'xpm_vr_preview_block',
                    nonce: xpmVrBlockEditor.nonce,
                    config: JSON.stringify(this.config)
                },
                success: function(response) {
                    self.isLoading = false;
                    self.hideLoading();

                    if (response.success && response.data.html) {
                        self.$preview.html(response.data.html);
                    } else {
                        self.showError(response.data.message || xpmVrBlockEditor.i18n.error);
                    }
                },
                error: function() {
                    self.isLoading = false;
                    self.hideLoading();
                    self.showError(xpmVrBlockEditor.i18n.error);
                }
            });
        },

        /**
         * Show placeholder state
         */
        showPlaceholder: function() {
            this.$preview.html(
                '<div class="xpm-vr-preview-placeholder">' +
                    '<span class="dashicons dashicons-welcome-view-site"></span>' +
                    '<p>' + xpmVrBlockEditor.i18n.noRelations + '</p>' +
                '</div>'
            );
        },

        /**
         * Show loading state
         */
        showLoading: function() {
            if (!this.$preview.find('.xpm-vr-preview-loading').length) {
                this.$preview.append('<div class="xpm-vr-preview-loading"></div>');
            }
        },

        /**
         * Hide loading state
         */
        hideLoading: function() {
            this.$preview.find('.xpm-vr-preview-loading').remove();
        },

        /**
         * Show error message
         */
        showError: function(message) {
            this.$preview.html(
                '<div class="xpm-vr-preview-placeholder">' +
                    '<span class="dashicons dashicons-warning"></span>' +
                    '<p>' + message + '</p>' +
                '</div>'
            );
        },

        /**
         * Copy shortcode to clipboard
         */
        copyShortcode: function() {
            var self = this;
            var shortcode = this.$shortcodeCode.text();

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(shortcode).then(function() {
                    self.showCopiedFeedback();
                });
            } else {
                // Fallback for older browsers
                var $temp = $('<input>');
                $('body').append($temp);
                $temp.val(shortcode).select();
                document.execCommand('copy');
                $temp.remove();
                this.showCopiedFeedback();
            }
        },

        /**
         * Show copied feedback
         */
        showCopiedFeedback: function() {
            var self = this;
            var $btn = this.$copyBtn;
            var originalText = $btn.html();

            $btn.addClass('copied').html(
                '<span class="dashicons dashicons-yes"></span> ' +
                xpmVrBlockEditor.i18n.copied
            );

            setTimeout(function() {
                $btn.removeClass('copied').html(originalText);
            }, 2000);
        },

        /**
         * Switch between preview tabs
         */
        switchPreviewTab: function(tab) {
            this.activeTab = tab;

            // Update tab buttons
            this.$previewTabs.removeClass('is-active');
            this.$previewTabs.filter('[data-tab="' + tab + '"]').addClass('is-active');

            // Show/hide appropriate content
            if (tab === 'results') {
                this.$preview.show();
                this.$previewEmpty.hide();
            } else {
                this.$preview.hide();
                this.$previewEmpty.show();
                this.renderEmptyStatePreview();
            }
        },

        /**
         * Render empty state preview
         */
        renderEmptyStatePreview: function() {
            var empty = this.config.empty || {};
            var showEmpty = empty.show_empty !== false;
            var emptyStyle = empty.empty_style || 'default';
            var emptyMessage = empty.empty_message || 'No hay elementos para mostrar.';

            var html = '';

            if (!showEmpty) {
                html = '<div class="xpm-vr-preview-placeholder">' +
                    '<span class="dashicons dashicons-hidden"></span>' +
                    '<p>El estado vacio esta oculto. No se mostrara nada cuando no haya resultados.</p>' +
                '</div>';
            } else {
                switch (emptyStyle) {
                    case 'minimal':
                        html = '<p class="xpm-vr-empty xpm-vr-empty--minimal" style="text-align:center;color:#666;font-size:14px;padding:20px;">' +
                            this.escapeHtml(emptyMessage) +
                        '</p>';
                        break;

                    case 'card':
                        html = '<div class="xpm-vr-empty xpm-vr-empty--card" style="text-align:center;padding:40px 20px;background:#fff;border-radius:8px;box-shadow:0 2px 8px rgba(0,0,0,0.08);">' +
                            '<span class="dashicons dashicons-info-outline" style="font-size:48px;width:48px;height:48px;color:#2271b1;margin-bottom:16px;display:block;"></span>' +
                            '<p style="margin:0;color:#666;font-size:14px;">' + this.escapeHtml(emptyMessage) + '</p>' +
                        '</div>';
                        break;

                    case 'default':
                    default:
                        html = '<div class="xpm-vr-empty xpm-vr-empty--default" style="text-align:center;padding:40px 20px;background:#f9f9f9;border-radius:8px;border:1px dashed #ddd;">' +
                            '<span class="dashicons dashicons-info-outline" style="font-size:32px;width:32px;height:32px;color:#999;margin-bottom:12px;display:block;"></span>' +
                            '<p style="margin:0;color:#666;font-size:14px;">' + this.escapeHtml(emptyMessage) + '</p>' +
                        '</div>';
                        break;
                }
            }

            this.$previewEmpty.html(html);
        },

        /**
         * Escape HTML entities
         */
        escapeHtml: function(text) {
            var div = document.createElement('div');
            div.appendChild(document.createTextNode(text));
            return div.innerHTML;
        }
    };

    // Initialize on document ready
    $(document).ready(function() {
        // Only initialize if we're on the block editor
        if ($('.xpm-vr-editor-wrapper').length) {
            XPMBlockEditor.init();
        }
    });

})(jQuery);