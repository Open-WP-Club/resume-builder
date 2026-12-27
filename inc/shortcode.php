<?php
if (!defined('ABSPATH')) {
  exit;
}

class WP_Resume_Builder_Shortcode
{
  private $options;

  public function init()
  {
    add_shortcode('wp_resume', array($this, 'render_resume'));
  }

  public function render_resume($atts)
  {
    $this->options = WP_Resume_Builder_Settings::get_options();

    ob_start();

    echo '<div class="wp-resume"' . $this->design_style() . '>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in design_style().

    $this->render_personal_info();

    if (empty($this->options['objective']['disable_objective'])) {
      $this->render_objective();
    }

    if (empty($this->options['experience']['disable_experience'])) {
      $this->render_experience();
    }

    if (empty($this->options['skills']['disable_skills'])) {
      $this->render_skills();
    }

    if (empty($this->options['education']['disable_education'])) {
      $this->render_education();
    }

    echo '</div>';

    return ob_get_clean();
  }

  /**
   * The Design tab settings as an inline style attribute, or an empty string.
   * The colours are exposed as CSS custom properties for headings, links and dates.
   */
  private function design_style()
  {
    $design = $this->options['design'] ?? array();
    $rules = array();
    $map = array(
      'primary_color' => '--wp-resume-primary',
      'secondary_color' => '--wp-resume-secondary',
      'text_color' => 'color',
      'background_color' => 'background-color',
    );
    foreach ($map as $field => $property) {
      $color = sanitize_hex_color($design[$field] ?? '');
      if ($color) {
        $rules[] = "$property: $color";
      }
    }
    if (!empty($design['background_color'])) {
      $rules[] = 'padding: 1.5em';
    }
    if (!empty($design['font_family']) && isset(WP_Resume_Builder_Settings::FONTS[$design['font_family']])) {
      $rules[] = 'font-family: ' . $design['font_family'];
    }
    return $rules ? ' style="' . esc_attr(implode('; ', $rules)) . '"' : '';
  }

  private function heading_style()
  {
    return empty($this->options['design']['primary_color']) ? '' : ' style="color: var(--wp-resume-primary)"';
  }

  private function accent_style()
  {
    return empty($this->options['design']['secondary_color']) ? '' : ' style="color: var(--wp-resume-secondary)"';
  }

  /**
   * A profile link from a username or a full URL.
   */
  private function profile_url($value, $base)
  {
    $value = trim($value);
    if (preg_match('#^https?://#i', $value)) {
      return $value;
    }
    return $base . rawurlencode(ltrim($value, '@'));
  }

  private function render_personal_info()
  {
    $personal = $this->options['personal'] ?? array();
    $accent = $this->accent_style();
    $links = array();
    if (!empty($personal['email'])) {
      $links['contact-info'][] = array('mailto:' . $personal['email'], 'Email', 'email');
    }
    if (!empty($personal['phone'])) {
      $links['contact-info'][] = array('tel:' . preg_replace('/[^0-9+]/', '', $personal['phone']), 'Phone', 'phone');
    }
    if (!empty($personal['website'])) {
      $links['contact-info'][] = array($personal['website'], 'Website', 'website');
    }
    if (!empty($personal['linkedin'])) {
      $links['social-links'][] = array($this->profile_url($personal['linkedin'], 'https://www.linkedin.com/in/'), 'LinkedIn', 'linkedin');
    }
    if (!empty($personal['twitter'])) {
      $links['social-links'][] = array($this->profile_url($personal['twitter'], 'https://x.com/'), 'Twitter', 'twitter');
    }
    if (!empty($personal['github'])) {
      $links['social-links'][] = array($this->profile_url($personal['github'], 'https://github.com/'), 'GitHub', 'github');
    }
?>
    <div class="personal-info">
      <h1<?php echo $this->heading_style(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>><?php echo esc_html($personal['name'] ?? ''); ?></h1>
      <p class="tagline"><?php echo esc_html($personal['tagline'] ?? ''); ?></p>
      <?php foreach (array('contact-info', 'social-links') as $group) : ?>
        <div class="<?php echo esc_attr($group); ?>">
          <?php foreach ($links[$group] ?? array() as $link) : ?>
            <a href="<?php echo esc_url($link[0], array('http', 'https', 'mailto', 'tel')); ?>" title="<?php echo esc_attr($link[1]); ?>" <?php echo $link[2] === 'email' || $link[2] === 'phone' ? '' : 'target="_blank" rel="noopener noreferrer"'; ?><?php echo $accent; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>>
              <?php echo $this->get_svg_icon($link[2]); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- bundled SVG file. ?>
              <span class="screen-reader-text"><?php echo esc_html($link[1]); ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php
  }

  private function render_objective()
  {
    $objective = $this->options['objective'] ?? array();
  ?>
    <div class="objective-section">
      <h2<?php echo $this->heading_style(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>><?php echo esc_html(($objective['objective_title'] ?? '') ?: 'Objective'); ?></h2>
      <?php echo wp_kses_post(wpautop($objective['objective_text'] ?? '')); ?>
    </div>
  <?php
  }

  private function render_entries($section, $title_key, $default_title, $entries_key, $heading)
  {
    $data = $this->options[$section] ?? array();
  ?>
    <div class="<?php echo esc_attr($section); ?>-section">
      <h2<?php echo $this->heading_style(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>><?php echo esc_html(($data[$title_key] ?? '') ?: $default_title); ?></h2>
      <?php
      if (isset($data[$entries_key]) && is_array($data[$entries_key])) {
        foreach ($data[$entries_key] as $entry) {
      ?>
          <div class="<?php echo esc_attr($section); ?>-entry">
            <h3><?php echo esc_html($heading($entry)); ?></h3>
            <?php if (!empty($entry['dates'])) : ?>
              <p class="dates"<?php echo $this->accent_style(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>><?php echo esc_html($entry['dates']); ?></p>
            <?php endif; ?>
            <?php echo wp_kses_post(wpautop($entry['description'] ?? '')); ?>
          </div>
      <?php
        }
      }
      ?>
    </div>
  <?php
  }

  private function render_experience()
  {
    $this->render_entries('experience', 'experience_title', 'Experience', 'experience_entries', function ($entry) {
      return implode(' at ', array_filter(array($entry['title'] ?? '', $entry['company'] ?? '')));
    });
  }

  private function render_skills()
  {
    $skills = $this->options['skills'] ?? array();
  ?>
    <div class="skills-section">
      <h2<?php echo $this->heading_style(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed markup. ?>><?php echo esc_html(($skills['skills_title'] ?? '') ?: 'Skills'); ?></h2>
      <ul>
        <?php
        $skills_list = array_filter(array_map('trim', preg_split('/\R/', $skills['skills'] ?? '')));
        foreach ($skills_list as $skill) {
          echo '<li>' . esc_html($skill) . '</li>';
        }
        ?>
      </ul>
    </div>
<?php
  }

  private function render_education()
  {
    $this->render_entries('education', 'education_title', 'Education', 'education_entries', function ($entry) {
      return implode(' - ', array_filter(array($entry['degree'] ?? '', $entry['school'] ?? '')));
    });
  }

  private function get_svg_icon($icon_name)
  {
    $icon_path = WP_RESUME_BUILDER_PLUGIN_DIR . 'assets/icons/' . basename($icon_name) . '.svg';
    if (file_exists($icon_path)) {
      return file_get_contents($icon_path); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- local file.
    }
    return '';
  }
}
