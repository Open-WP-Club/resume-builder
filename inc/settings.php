<?php
if (!defined('ABSPATH')) {
  exit;
}

class WP_Resume_Builder_Settings
{
  const OPTION_NAME = 'wp_resume_builder_options';
  const TABS = array('personal', 'objective', 'experience', 'education', 'skills', 'design');

  /**
   * Which tab each field belongs to. Up to 1.0.1 every field was saved under
   * "personal"; get_options() moves such fields to their own tab.
   */
  const FIELD_TABS = array(
    'disable_objective' => 'objective',
    'objective_title' => 'objective',
    'objective_text' => 'objective',
    'disable_experience' => 'experience',
    'experience_title' => 'experience',
    'experience_entries' => 'experience',
    'disable_education' => 'education',
    'education_title' => 'education',
    'education_entries' => 'education',
    'disable_skills' => 'skills',
    'skills_title' => 'skills',
    'skills' => 'skills',
    'primary_color' => 'design',
    'secondary_color' => 'design',
    'text_color' => 'design',
    'background_color' => 'design',
    'font_family' => 'design',
  );

  const FONTS = array(
    'Arial, sans-serif' => 'Arial',
    'Helvetica, sans-serif' => 'Helvetica',
    'Georgia, serif' => 'Georgia',
    'Times New Roman, serif' => 'Times New Roman',
    'Courier New, monospace' => 'Courier New'
  );

  private $options;
  private $active_tab;
  /** The tab whose fields are being printed. */
  private $current_tab;

  public function init()
  {
    add_action('admin_menu', array($this, 'add_plugin_page'));
    add_action('admin_init', array($this, 'page_init'));
    add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
  }

  /**
   * The saved resume, with fields that older versions stored under "personal" moved to their tab.
   */
  public static function get_options()
  {
    $options = get_option(self::OPTION_NAME, array());
    if (!is_array($options)) {
      return array();
    }
    if (!empty($options['personal']) && is_array($options['personal'])) {
      foreach (self::FIELD_TABS as $field => $tab) {
        if (array_key_exists($field, $options['personal'])) {
          if (!isset($options[$tab][$field])) {
            $options[$tab][$field] = $options['personal'][$field];
          }
          unset($options['personal'][$field]);
        }
      }
    }
    return $options;
  }

  public function add_plugin_page()
  {
    add_options_page(
      'WP Resume Builder',
      'Resume Builder',
      'manage_options',
      'wp-resume-builder',
      array($this, 'create_admin_page')
    );
  }

  public function enqueue_admin_scripts($hook)
  {
    if ('settings_page_wp-resume-builder' !== $hook) {
      return;
    }
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_script('wp-color-picker');
    wp_enqueue_style('wp-resume-builder-admin', WP_RESUME_BUILDER_PLUGIN_URL . 'assets/css/admin-style.css', array(), WP_RESUME_BUILDER_VERSION);
    wp_enqueue_script('wp-resume-builder-admin', WP_RESUME_BUILDER_PLUGIN_URL . 'assets/js/admin-script.js', array('jquery', 'wp-color-picker'), WP_RESUME_BUILDER_VERSION, true);
  }

  public function create_admin_page()
  {
    $this->options = self::get_options();
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only picks the visible tab.
    $tab = isset($_GET['tab']) ? sanitize_key(wp_unslash($_GET['tab'])) : 'personal';
    $this->active_tab = in_array($tab, self::TABS, true) ? $tab : 'personal';
    $labels = array(
      'personal' => 'Personal Info',
      'objective' => 'Objective',
      'experience' => 'Experience',
      'education' => 'Education',
      'skills' => 'Skills',
      'design' => 'Design',
    );
?>
    <div class="wrap">
      <h1>WP Resume Builder Settings</h1>
      <div class="wp-resume-builder-shortcode-info">
        <h2>Shortcode</h2>
        <p>Use the following shortcode to display your resume on any page or post:</p>
        <code>[wp_resume]</code>
      </div>
      <h2 class="nav-tab-wrapper">
        <?php foreach ($labels as $tab => $label) : ?>
          <a href="<?php echo esc_url('?page=wp-resume-builder&tab=' . $tab); ?>" class="nav-tab <?php echo $this->active_tab === $tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html($label); ?></a>
        <?php endforeach; ?>
      </h2>
      <form method="post" action="options.php">
        <?php
        settings_fields('wp_resume_builder_option_group');
        echo '<input type="hidden" id="wp-resume-builder-active-tab" name="wp_resume_builder_active_tab" value="' . esc_attr($this->active_tab) . '">';
        $this->render_all_tabs();
        $this->render_keep_data_field();
        submit_button();
        ?>
      </form>
    </div>
<?php
  }

  /**
   * "Keep data when the plugin is deleted", shown under every tab.
   */
  private function render_keep_data_field()
  {
    echo '<table class="form-table"><tr><th scope="row">' . esc_html__('Uninstall', 'resume-builder') . '</th><td><label>';
    echo '<input type="checkbox" name="wp_resume_builder_keep_data" value="yes" ' . checked('yes', get_option('wp_resume_builder_keep_data'), false) . ' /> ';
    echo esc_html__('Keep data when the plugin is deleted', 'resume-builder') . '</label>';
    echo '<p class="description">' . esc_html__('When unticked, deleting the plugin from the Plugins screen also removes its settings and data.', 'resume-builder') . '</p></td></tr></table>';
  }

  private function render_all_tabs()
  {
    foreach (self::TABS as $tab) {
      $this->current_tab = $tab;
      echo '<div id="wp-resume-builder-tab-' . esc_attr($tab) . '" class="wp-resume-builder-tab" style="display: ' . ($this->active_tab === $tab ? 'block' : 'none') . ';">';
      $this->render_tab($tab);
      echo '</div>';
    }
  }

  private function render_tab($tab)
  {
    switch ($tab) {
      case 'personal':
        $this->render_personal_info_fields();
        break;
      case 'objective':
        $this->render_objective_fields();
        break;
      case 'experience':
        $this->render_experience_fields();
        break;
      case 'education':
        $this->render_education_fields();
        break;
      case 'skills':
        $this->render_skills_fields();
        break;
      case 'design':
        $this->render_design_fields();
        break;
    }
  }

  private function render_personal_info_fields()
  {
    $fields = array(
      'name' => 'Name',
      'tagline' => 'Tagline',
      'email' => 'Email',
      'phone' => 'Phone',
      'website' => 'Website',
      'linkedin' => 'LinkedIn (username or profile URL)',
      'twitter' => 'Twitter / X (username or profile URL)',
      'github' => 'GitHub (username or profile URL)'
    );

    foreach ($fields as $field => $label) {
      $this->render_text_field($field, $label);
    }
  }

  private function render_objective_fields()
  {
    $this->render_checkbox_field('disable_objective', 'Disable Objective Section');
    $this->render_text_field('objective_title', 'Objective Title');
    $this->render_textarea_field('objective_text', 'Objective Text');
  }

  private function render_experience_fields()
  {
    $this->render_checkbox_field('disable_experience', 'Disable Experience Section');
    $this->render_text_field('experience_title', 'Experience Title');
    $this->render_repeater_field('experience_entries', 'Experience Entries', array(
      'title' => 'Job Title',
      'company' => 'Company',
      'dates' => 'Dates',
      'description' => 'Description'
    ));
  }

  private function render_education_fields()
  {
    $this->render_checkbox_field('disable_education', 'Disable Education Section');
    $this->render_text_field('education_title', 'Education Title');
    $this->render_repeater_field('education_entries', 'Education Entries', array(
      'degree' => 'Degree',
      'school' => 'School',
      'dates' => 'Dates',
      'description' => 'Description'
    ));
  }

  private function render_skills_fields()
  {
    $this->render_checkbox_field('disable_skills', 'Disable Skills Section');
    $this->render_text_field('skills_title', 'Skills Title');
    $this->render_textarea_field('skills', 'Skills (one per line)');
  }

  private function render_design_fields()
  {
    $this->render_color_field('primary_color', 'Primary Color (headings)');
    $this->render_color_field('secondary_color', 'Secondary Color (links and dates)');
    $this->render_color_field('text_color', 'Text Color');
    $this->render_color_field('background_color', 'Background Color');
    $this->render_select_field('font_family', 'Font Family', self::FONTS);
  }

  private function field_value($field)
  {
    return $this->options[$this->current_tab][$field] ?? '';
  }

  private function field_name($field)
  {
    return self::OPTION_NAME . '[' . $this->current_tab . '][' . $field . ']';
  }

  private function render_text_field($field, $label)
  {
    echo "<div class='wp-resume-builder-field'>";
    echo "<label for='" . esc_attr($field) . "'>" . esc_html($label) . "</label>";
    echo "<input type='text' id='" . esc_attr($field) . "' name='" . esc_attr($this->field_name($field)) . "' value='" . esc_attr($this->field_value($field)) . "' />";
    echo "</div>";
  }

  private function render_textarea_field($field, $label)
  {
    echo "<div class='wp-resume-builder-field'>";
    echo "<label for='" . esc_attr($field) . "'>" . esc_html($label) . "</label>";
    echo "<textarea id='" . esc_attr($field) . "' name='" . esc_attr($this->field_name($field)) . "'>" . esc_textarea($this->field_value($field)) . "</textarea>";
    echo "</div>";
  }

  private function render_checkbox_field($field, $label)
  {
    echo "<div class='wp-resume-builder-field'>";
    echo "<label for='" . esc_attr($field) . "'>";
    echo "<input type='checkbox' id='" . esc_attr($field) . "' name='" . esc_attr($this->field_name($field)) . "' value='1' " . checked((bool) $this->field_value($field), true, false) . " />";
    echo ' ' . esc_html($label) . '</label>';
    echo "</div>";
  }

  private function render_color_field($field, $label)
  {
    echo "<div class='wp-resume-builder-field'>";
    echo "<label for='" . esc_attr($field) . "'>" . esc_html($label) . "</label>";
    echo "<input type='text' id='" . esc_attr($field) . "' name='" . esc_attr($this->field_name($field)) . "' value='" . esc_attr($this->field_value($field)) . "' class='wp-resume-builder-color-picker' />";
    echo "</div>";
  }

  private function render_select_field($field, $label, $options)
  {
    $value = $this->field_value($field);
    echo "<div class='wp-resume-builder-field'>";
    echo "<label for='" . esc_attr($field) . "'>" . esc_html($label) . "</label>";
    echo "<select id='" . esc_attr($field) . "' name='" . esc_attr($this->field_name($field)) . "'>";
    echo "<option value=''>" . esc_html__('Theme default', 'resume-builder') . "</option>";
    foreach ($options as $option_value => $option_label) {
      echo "<option value='" . esc_attr($option_value) . "' " . selected($value, $option_value, false) . ">" . esc_html($option_label) . "</option>";
    }
    echo "</select>";
    echo "</div>";
  }

  private function render_repeater_field($field, $label, $sub_fields)
  {
    echo "<div class='wp-resume-builder-field wp-resume-builder-repeater' data-field='" . esc_attr($field) . "'>";
    echo "<label>" . esc_html($label) . "</label>";
    echo "<div class='wp-resume-builder-repeater-items'>";

    $items = $this->field_value($field);
    if (is_array($items)) {
      foreach (array_values($items) as $index => $item) {
        $this->render_repeater_item($field, $sub_fields, $index, $item);
      }
    }

    echo "</div>";
    echo "<button type='button' class='wp-resume-builder-add-item button'>Add Item</button>";
    echo "</div>";

    // Template for new items
    echo "<script type='text/template' id='tmpl-wp-resume-builder-" . esc_attr($field) . "-item'>";
    $this->render_repeater_item($field, $sub_fields, '{{data.index}}');
    echo "</script>";
  }

  private function render_repeater_item($field, $sub_fields, $index, $item = array())
  {
    echo "<div class='wp-resume-builder-repeater-item'>";
    foreach ($sub_fields as $sub_field => $sub_label) {
      $value = $item[$sub_field] ?? '';
      $id = "{$field}_{$index}_{$sub_field}";
      $name = $this->field_name($field) . "[$index][$sub_field]";
      echo "<div class='wp-resume-builder-sub-field'>";
      echo "<label for='" . esc_attr($id) . "'>" . esc_html($sub_label) . "</label>";
      if ($sub_field === 'description') {
        echo "<textarea id='" . esc_attr($id) . "' name='" . esc_attr($name) . "'>" . esc_textarea($value) . "</textarea>";
      } else {
        echo "<input type='text' id='" . esc_attr($id) . "' name='" . esc_attr($name) . "' value='" . esc_attr($value) . "' />";
      }
      echo "</div>";
    }
    echo "<button type='button' class='wp-resume-builder-remove-item button'>Remove</button>";
    echo "</div>";
  }

  public function page_init()
  {
    register_setting(
      'wp_resume_builder_option_group',
      self::OPTION_NAME,
      array('sanitize_callback' => array($this, 'sanitize'))
    );
    register_setting(
      'wp_resume_builder_option_group',
      'wp_resume_builder_keep_data',
      array(
        'type'              => 'string',
        'default'           => 'no',
        'sanitize_callback' => static fn( $value ) => 'yes' === $value ? 'yes' : 'no',
      )
    );
  }

  public function sanitize($input)
  {
    $sanitized_input = array();
    if (!is_array($input)) {
      return $sanitized_input;
    }

    foreach (self::TABS as $tab) {
      if (isset($input[$tab]) && is_array($input[$tab])) {
        $sanitized_input[$tab] = $this->sanitize_tab_data($input[$tab]);
      }
    }

    return $sanitized_input;
  }

  private function sanitize_tab_data($tab_data)
  {
    $sanitized_tab_data = array();

    foreach ($tab_data as $key => $value) {
      $key = sanitize_key($key);
      if (is_array($value)) {
        // Repeater entries: renumber so removed items leave no gaps.
        $entries = array();
        foreach ($value as $entry) {
          if (!is_array($entry)) {
            continue;
          }
          $clean = array();
          foreach ($entry as $sub_key => $sub_value) {
            $clean[sanitize_key($sub_key)] = $this->sanitize_value($sub_key, (string) $sub_value);
          }
          if (implode('', $clean) !== '') {
            $entries[] = $clean;
          }
        }
        $sanitized_tab_data[$key] = $entries;
      } else {
        $sanitized_tab_data[$key] = $this->sanitize_value($key, (string) $value);
      }
    }

    return $sanitized_tab_data;
  }

  private function sanitize_value($key, $value)
  {
    switch ($key) {
      case 'objective_text':
      case 'description':
        return wp_kses_post($value);
      case 'skills':
        return sanitize_textarea_field($value);
      case 'email':
        return sanitize_email($value);
      case 'website':
        return esc_url_raw($value);
      case 'primary_color':
      case 'secondary_color':
      case 'text_color':
      case 'background_color':
        return (string) sanitize_hex_color($value);
      case 'font_family':
        return isset(self::FONTS[$value]) ? $value : '';
      case 'disable_objective':
      case 'disable_experience':
      case 'disable_education':
      case 'disable_skills':
        return $value ? '1' : '';
      default:
        return sanitize_text_field($value);
    }
  }
}
