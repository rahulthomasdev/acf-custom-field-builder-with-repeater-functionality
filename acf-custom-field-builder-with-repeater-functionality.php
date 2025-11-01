<?php
/*
Plugin Name: ACF Custom Field Builder With Repeater Functionality
Plugin URI: https://github.com/rahulthomasdev/acf-custom-field-builder
Description: A plugin to build custom fields for Advanced Custom Fields.
License: GPL2
Version: 1.0
Author: Rahul Thomas
Text Domain: acf-custom-field-builder-with-repeater-functionality
Author URI: 
*/

if (! defined('ABSPATH')) exit;

define('ACF_FIELD_BUILDER_URL', plugin_dir_url(__FILE__));
define('ACF_FIELD_BUILDER_PATH', plugin_dir_path(__FILE__));
define('ACF_FIELD_BUILDER_VERSION', '1.0');

class ACF_Field_Builder_With_Repeater_Functionality
{

    private $option_name = 'acf_field_builder_groups';

    public function __construct()
    {
        add_action('admin_menu', [$this, 'register_admin_page']);
    }

    public function register_admin_page()
    {
        add_menu_page(
            'ACF Field Builder',
            'ACF Field Builder',
            'manage_options',
            'acf-field-builder',
            [$this, 'render_admin_page'],
            'dashicons-feedback',
            30
        );
    }

    public function get_groups()
    {
        return get_option($this->option_name, []);
    }

    public function save_groups($groups)
    {
        update_option($this->option_name, $groups);
    }

    /**
     * Recursively sanitize array values (preserves nested structure).
     *
     * @param mixed $data Input array or scalar.
     * @return mixed Sanitized array or scalar.
     */
    public function sanitize_fields_recursive($data)
    {
        if (is_array($data)) {
            // Recursively sanitize each element
            return array_map( [$this, 'sanitize_fields_recursive'], $data);
        }

        // Scalar values: sanitize
        return sanitize_text_field($data);
    }

    public function render_admin_page()
    {
        $groups = $this->get_groups();

        // Handle actions (save, delete)
        if (isset($_POST['action']) && $_POST['action'] === 'save_group') {
            check_admin_referer('acf_field_builder_save');

            $groupName = isset($_POST['group_name']) ? sanitize_text_field(wp_unslash($_POST['group_name'])) : '';
            $showGroupNameInAddButton = isset($_POST['show_group_name_add_btn']) ? sanitize_text_field(wp_unslash($_POST['show_group_name_add_btn'])) : '';
            $currentGrps = $this->get_groups();

            if (!empty($groupName) && !count(array_filter($currentGrps, function ($grp) use ($groupName) {
                return $grp['name'] === $groupName;
            }))) {
                $flds = isset($_POST['fields']) ? $this->sanitize_fields_recursive(wp_unslash($_POST['fields'])) : []; // Sanitize fields recursively
                $groups[isset($_POST['group_key']) ? sanitize_text_field(wp_unslash($_POST['group_key'])) : 'group_' . (count($groups) + 1)] = [
                    'name'   => $groupName,
                    'showGroupNameInAddButton' => $showGroupNameInAddButton,
                    'fields' => $flds,
                ];
                $this->save_groups($groups);
                echo '<div class="updated"><p>Group saved.</p></div>';
            } else {

                if (isset($_GET['edit']) && array_find($currentGrps, function ($grp) use ($groupName) {
                    return $grp['name'] === $groupName;
                })) {
                    $flds = isset($_POST['fields']) ? $this->sanitize_fields_recursive(wp_unslash($_POST['fields'])) : []; // Sanitize fields recursively
                    $groups[sanitize_text_field(wp_unslash($_GET['edit']))] = [
                        'name'   => $groupName,
                        'showGroupNameInAddButton' => $showGroupNameInAddButton,
                        'fields' => $flds,
                    ];
                    $this->save_groups($groups);
                    echo '<div class="updated"><p>Group updated.</p></div>';
                } else {
                    echo '<div class="error"><p>Group name already exists. Please try again with a different name.</p></div>';
                }
            }
        }

        if (isset($_GET['delete'])) {
            unset($groups[$_GET['delete']]);
            $this->save_groups($groups);
            echo '<div class="updated"><p>Group deleted.</p></div>';
        }

?>
        <div class="wrap">
            <h1>ACF Field Builder</h1>

            <h2>Custom Field Groups</h2>
            <table class="widefat fixed striped">
                <thead>
                    <tr>
                        <th>Group Key</th>
                        <th>Group Name</th>
                        <th>Fields Count</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($groups)): ?>
                        <?php foreach ($groups as $key => $group): ?>
                            <tr>
                                <td><?php echo esc_html($key); ?></td>
                                <td><?php echo esc_html($group['name']); ?></td>
                                <td><?php echo is_array($group['fields']) ? count($group['fields']) : 0; ?></td>
                                <td>
                                    <a href="?page=acf-field-builder&edit=<?php echo esc_attr($key); ?>">Edit</a> |
                                    <a href="?page=acf-field-builder&delete=<?php echo esc_attr($key); ?>" onclick="return confirm('Delete this group?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">No groups created yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <p><a class="button button-primary" href="?page=acf-field-builder&new=1">+ Create New Group</a></p>

            <?php
            // Edit or New Form
            if (isset($_GET['edit']) || isset($_GET['new'])) {
                $group_key = isset($_GET['edit']) ? sanitize_key(wp_unslash($_GET['edit'])) : uniqid('group_');
                $group     = $groups[$group_key] ?? ['name' => '', 'fields' => []];
            ?>
                <h2><?php echo isset($_GET['edit']) ? 'Edit Group' : 'New Group'; ?></h2>
                <form method="post" class="acf-field-builder-form">
                    <?php wp_nonce_field('acf_field_builder_save'); ?>
                    <input type="hidden" name="action" value="save_group">
                    <input type="hidden" name="group_key" value="<?php echo esc_attr($group_key); ?>">

                    <table class="form-table">
                        <tr>
                            <th><label for="group_name">Group Name</label></th>
                            <td><input type="text" name="group_name" id="group_name" value="<?php echo esc_attr($group['name']); ?>" required></td>
                        </tr>
                        <tr>
                            <th>
                                <label for="group_name">Show Group Name</label><br />
                                <label for="group_name"><i><small>Group name will be displayed on the Add Item button.</small></i></label>
                            </th>
                            <td><input type="checkbox" name="show_group_name_add_btn" id="show_group_name_add_btn" <?php echo esc_attr($group['showGroupNameInAddButton'] ? 'checked' : ''); ?>></td>
                        </tr>
                    </table>

                    <h3>Fields</h3>
                    <div id="fields-wrapper">
                        <?php
                        if (!empty($group['fields'])) {
                            foreach ($group['fields'] as $i => $field) {
                                $this->render_field_row($i, $field);
                            }
                        }
                        ?>
                    </div>

                    <div class="acf-field-builder-actions">
                        <button type="button" class="button" id="add-field">+ Add Field</button>
                        <input type="submit" class="button button-primary" value="Save Group">
                    </div>
                </form>

                <script>
                    (function($) {
                        let i = <?php echo is_array($group['fields']) ? count($group['fields']) : 0; ?>;

                        $('#add-field').on('click', function() {
                            let html = `
                            <table class="field-row" data-index="` + i + `">
                                <tr>
                                    <th>Label: </th>
                                    <td><input type="text" name="fields[` + i + `][label]" required></td>
                                </tr>
                                <tr>
                                    <th>Type: </th>
                                    <td>
                                        <select name="fields[` + i + `][type]" class="field-type" required>
                                            <option value="text">Text</option>
                                            <option value="textarea">Textarea</option>
                                            <option value="image">Image</option>
                                            <option value="wysiwyg">WYSIWYG</option>
                                            <option value="select">Select</option>
                                            <option value="checkbox">Checkbox</option>
                                            <option value="radio">Radio</option>
                                        </select>
                                    </td>
                                </tr>
                            </table>
                            `;
                            $('#fields-wrapper').append(html);
                            i++;
                        });

                        $(document).on('click', '.remove-field', function() {
                            $(this).closest('.field-row').remove();
                        });

                        $(document).on('change', '.field-type', function(e) {
                            // console.log(e.target.value);
                            if ((e.target.value == 'select' || e.target.value == 'checkbox' || e.target.value == 'radio') && !$(e.target).closest('.field-row').find('.field-options').length) {
                                $(e.target).closest('.field-row').append(`
                                    <tr>
                                        <th>Options:</th>
                                        <td>
                                        <small>Colon separated values (Example: 1:One, 2:Two, 3:Three)</small>
                                        <textarea class="field-options" name="fields[` + e.target.closest('.field-row').getAttribute('data-index') + `][options]" required style="width: 100%; height: 80px; "></textarea></td>
                                    </tr>
                                    
                                `);
                            } else {
                                if (!(e.target.value == 'select' || e.target.value == 'checkbox' || e.target.value == 'radio'))
                                    $(e.target).closest('.field-row').find('.field-options').remove();
                            }

                            // if(e.target.value == 'select'){
                            //     $(e.target).closest('.field-row').append(`
                            //         <tr class="multiple-select">
                            //             <th>Multiple Select</th>
                            //             <td style="padding-left:4px;"><input type="checkbox" name="fields[` + e.target.closest('.field-row').getAttribute('data-index') + `][multiple]"  <?php echo isset($field['multiple']) && $field['multiple'] ? 'checked' : ''; ?> ></td>
                            //         </tr>
                            //     `);
                            // }else{
                            //     $(e.target).closest('.field-row').find('.multiple-select').remove();
                            // }
                        });
                        $(document).on('ready', function() {
                            $('.field-type').trigger('change');
                        })
                    })(jQuery);
                </script>
            <?php
            }
            ?>

            <!-- Display fields struture if edit page -->
            <div class="_acfcfbwrf_return_structure">
                <h3>Return Structure</h3>
                <?php
                if (isset($group['fields']) && isset($_GET['edit'])) {
                    echo '<pre>';
                    echo 'Array(' . PHP_EOL;
                    echo '    ' . PHP_EOL;
                    foreach ($group['fields'] as $i => $field) {
                        switch ($field['type']) {
                            case 'checkbox':
                                echo '        [checkbox] => value (colon seperated string),' . PHP_EOL;
                                break;
                            case 'image':
                                echo '        [image] => attachment_id (integer),' . PHP_EOL;
                                break;
                            case 'radio':
                                echo '        [radio] => value (string),' . PHP_EOL;
                                break;
                            case 'select':
                                echo '        [select] => value (string),' . PHP_EOL;
                                break;
                            case 'wysiwyg':
                                echo '        [wysiwyg] => value (string),' . PHP_EOL;
                                break;
                            default:
                                echo '        [' . esc_html($field['type']) . '] => value (string),' . PHP_EOL;
                                break;
                        }
                    }
                    echo '    )';
                    echo '</pre>';
                }
                ?>
            </div>
        </div>
    <?php
    }

    private function render_field_row($i, $field)
    {
    ?>
        <div class="field-row" data-index="<?php echo esc_html($i); ?>">
            <table class="field-row-table">
                <tr>
                    <th>Label</th>
                    <td>
                        <input type="text" name="fields[<?php echo esc_html($i); ?>][label]" value="<?php echo esc_attr($field['label']); ?>" required>
                    </td>
                </tr>
                <tr>
                    <th>Type</th>
                    <td>
                        <select name="fields[<?php echo esc_html($i); ?>][type]" class="field-type" required>
                            <option value="text" <?php selected($field['type'], 'text'); ?>>Text</option>
                            <option value="textarea" <?php selected($field['type'], 'textarea'); ?>>Textarea</option>
                            <option value="image" <?php selected($field['type'], 'image'); ?>>Image</option>
                            <option value="wysiwyg" <?php selected($field['type'], 'wysiwyg'); ?>>WYSIWYG</option>
                            <option value="checkbox" <?php selected($field['type'], 'checkbox'); ?>>Checkbox</option>
                            <option value="radio" <?php selected($field['type'], 'radio'); ?>>Radio</option>
                            <option value="select" <?php selected($field['type'], 'select'); ?>>Select</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th>Actions</th>
                    <td>
                        <button type="button" class="remove-field button">Remove</button>
                    </td>
                </tr>
                <?php if ($field['type'] == 'select' || $field['type'] == 'checkbox' || $field['type'] == 'radio') { ?>
                    <tr>
                        <th>Options</th>
                        <td>
                            <small>Colon separated values (Example: 1:One, 2:Two, 3:Three)</small>
                            <textarea class="field-options" name="fields[<?php echo esc_html($i); ?>][options]" required style="width: 100%; height: 80px;"><?php echo esc_textarea($field['options']); ?></textarea>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>
<?php
    }
}

new ACF_Field_Builder_With_Repeater_Functionality();

include_once __DIR__ . '/init-fields.php';
