<?php

if (!defined('ABSPATH')) exit;

$fieldDefinitions = get_option('acf_field_builder_groups') ?? [];

/**
 * Generic dynamic ACF field class
 */
class DynamicACFField extends \acf_field {
    public $show_in_rest = true;
    private $env;
    private $fields = [];
    private $fieldLabel = '';
    private $showGroupNameInAddButton = false;

    public function __construct($config = []) {
        $this->name = $config['name'] ?? 'dynamic_field';
        $this->label = $config['label'] ?? __('Dynamic Field', 'acf-custom-field-builder-with-repeater-functionality');
        $this->category = 'basic';
        $this->preview_image = defined('ACF_FIELD_BUILDER_URL') ? ACF_FIELD_BUILDER_URL . '/assets/images/field-preview-custom.png' : '';
        $this->description = __('Custom ACF field', 'acf-custom-field-builder-with-repeater-functionality');

        $this->fields = $config['fields'] ?? [];
        $this->fieldLabel = $config['fieldLabel'] ?? '';
        $this->showGroupNameInAddButton = $config['showGroupNameInAddButton'] ?? false;
        $this->env = ['url' => plugin_dir_url(__FILE__), 'version' => '1.0'];

        parent::__construct();
    }

    public function render_field($field) {
        $rows = is_array($field['value'] ?? null) ? $field['value'] : [];
        echo '<div class="acf-custom-repeater" data-name="' . esc_attr($field['name']) . '">';

        foreach ($rows as $index => $row) {
            $index = esc_html($index);
            echo '<div class="acf-custom-repeater-row existing-row">';
            foreach ($this->fields as $def) {
                $label = $def['label'] ?? '';
                $type  = $def['type'] ?? 'text';
                $key   = sanitize_title($label);
                $key = esc_html($key);
                $value = $row[$key] ?? '';
                $options = $def['options'] ?? [];
                $multiSelect = $def['multiple'] ?? false;

                echo '<div class="acf-field-item" style="margin-bottom:1rem;">';
                echo '<label style="display:block; margin-bottom:5px;">' . esc_html($label ). '</label>';

                switch ($type) {
                    case 'textarea':
                        echo '<textarea name="' . esc_attr($field['name']) . "[".esc_html($index)."][".esc_html($key)."]" . '" style="width:100%; height:80px;">' . esc_textarea($value) . '</textarea>';
                        break;

                    case 'wysiwyg':
                        $editor_id   = sanitize_key($field['name'] . "[".esc_html($index)."][".esc_html($key)."]");
                        $editor_name = $field['name'] . "[$index][$key]";
                        wp_editor($value, $editor_id, [
                            'textarea_name' => $editor_name,
                            'media_buttons' => false,
                            'textarea_rows' => 5,
                            'teeny'         => true,
                            'quicktags'     => true,
                        ]);
                        break;

                    case 'image':
                        $image_id  = intval($value ?? 0);
                        $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'thumbnail') : '';
                        echo '<div class="image-container" style="display: flex; flex-direction: column; gap: 8px; margin-bottom: 1rem;">';
                        echo '<input type="hidden" class="image-id" name="' . esc_attr($field['name']) . "[".esc_html($index)."][".esc_html($key)."]" . '" value="' . esc_attr($value) . '" />';
                        echo '<div class="image-preview-actions">';
                        echo '<button type="button" class="button select-image"><i class="dashicons dashicons-format-image"></i> Select Image</button>';
                        echo '<button type="button" class="button remove-image"' . (empty($value) ? ' style="display:none;"' : '') . '>Remove</button>';
                        echo '</div>';
                        echo '<img class="image-preview" src="' . esc_url($image_url ?: '') . '" style="display:' . ($image_url ? 'block' : 'none') . ';margin-top:10px;margin-bottom:1rem;" />';
                        echo '</div>';
                        break;

                    case 'checkbox':
                        if (!empty($options)) {
                            $choices = explode(',', $options);
                            foreach ($choices as $choice) {
                                [$keyChoice, $labelChoice] = array_map('trim', explode(':', $choice) + ['', '']);
                                $checked = strpos($value, $keyChoice . ";") !== false ? 'checked' : '';
                                echo '<input type="checkbox" data-key="' . esc_attr($keyChoice) . '" onclick="serializeCheckbox(this)" ' . esc_html($checked) . ' />' . esc_html($labelChoice) . '<br/>';
                            }
                            echo '<input name="' . esc_attr($field['name']) . "[".esc_html($index)."][".esc_html($key)."]" . '" class="checkboxSerialize" type="hidden" value="' . esc_attr($value) . '"/>';
                        }
                        break;

                    case 'radio':
                        if (!empty($options)) {
                            $choices = explode(',', $options);
                            foreach ($choices as $choice) {
                                [$keyChoice, $labelChoice] = array_map('trim', explode(':', $choice) + ['', '']);
                                $checked = $value === $keyChoice ? 'checked' : '';
                                echo '<label style="margin-right:10px;">' . esc_html($labelChoice) . '</label>';
                                echo '<input type="radio" name="' . esc_attr($field['name']) . "[".esc_html($index)."][".esc_html($key)."]" . '" value="' . esc_attr($keyChoice) . '" ' . esc_html($checked) . ' />';
                            }
                        }
                        break;

                    case 'select':
                        if (!empty($options)) {
                            echo '<select ' . ($multiSelect ? 'multiple' : '') . ' name="' . esc_attr($field['name']) . '[' . esc_html($index) . '][' . esc_html($key) . ']"' . '" style="width:100%;">';
                            foreach (explode(',', $options) as $choice) {
                                [$keyChoice, $labelChoice] = array_map('trim', explode(':', $choice) + ['', '']);
                                $selected = $value === $keyChoice ? 'selected' : '';
                                echo '<option value="' . esc_attr($keyChoice) . '" ' . esc_html($selected) . '>' . esc_html($labelChoice) . '</option>';
                            }
                            echo '</select>';
                        }
                        break;

                    default:
                        echo '<input type="text" name="' . esc_attr($field['name']) . '[' . esc_html($index) . '][' . esc_html($key) . ']" value="' . esc_attr($value) . '" style="width:100%;" />';
                        break;
                }

                echo '</div>';
            }

            echo '<button type="button" class="button remove-row" style="margin-top:1rem;">Remove</button>';
            echo '</div>';
        }

        echo '<button type="button" class="button add-repeater-row" style="margin-top:0rem;">Add' . ($this->showGroupNameInAddButton ? ' ' . esc_html($this->fieldLabel) : ' Item') . '</button>';
        echo '</div>';
    }
}

// Register each field dynamically using class_alias and instance config
foreach ($fieldDefinitions as $fieldDefinition) {
    $className = preg_replace('/[^A-Za-z0-9_]/', '_', $fieldDefinition['name']);

    if (!class_exists($className)) {
        class_alias(DynamicACFField::class, $className);
    }

    $instance = new $className([
        'name' => $className,
        'label' => $fieldDefinition['name'] ?? $className,
        'fields' => $fieldDefinition['fields'] ?? [],
        'fieldLabel' => $fieldDefinition['name'] ?? '',
        'showGroupNameInAddButton' => $fieldDefinition['showGroupNameInAddButton'] ?? false,
    ]);

    acf_register_field_type($instance);
}
