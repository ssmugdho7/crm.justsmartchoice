<?php defined('BASEPATH') or exit('No direct script access allowed'); ?>
<?php init_head(); ?>
<?php
$CI = &get_instance();
if (!isset($settings) || !is_array($settings)) {
    $CI->load->model('superman/superman_model');
    $settings = $CI->superman_model->get_settings_payload();
}
if (!isset($profiles) || !is_array($profiles)) {
    $profiles = [];
}
// [setting key, default, min, max] — mirrors the bounds enforced in Superman_model::save_settings().
$smDimensions = [
    ['superman_sidebar_width', '260', 180, 420],
    ['superman_topbar_height', '64', 48, 96],
    ['superman_logo_max_height', '54', 24, 120],
    ['superman_menu_font_size', '14', 11, 22],
    ['superman_mobile_menu_font_size', '16', 12, 26],
    ['superman_table_name_width', '180', 120, 420],
    ['superman_table_email_width', '160', 120, 360],
];
$smColors = [
    ['superman_primary_color', '#169179'],
    ['superman_secondary_color', '#0057b8'],
    ['superman_accent_color', '#f47c20'],
    ['superman_dark_color', '#263238'],
    ['superman_surface_color', '#f5f7f8'],
];
$smChecked = function ($key) use ($settings) {
    return isset($settings[$key]) && $settings[$key] == '1' ? 'checked' : '';
};
?>
<div id="wrapper">
  <div class="content superman-wrap superman-settings-page sm-ui">
    <header class="sm-page-head">
      <div class="sm-page-title">
        <span class="sm-page-icon" aria-hidden="true"><i class="fa fa-sliders"></i></span>
        <div>
          <p class="sm-eyebrow"><a href="<?php echo admin_url('superman'); ?>"><?php echo _l('superman_menu_name'); ?></a></p>
          <h1><?php echo _l('superman_settings_title'); ?></h1>
          <p><?php echo _l('superman_settings_help'); ?></p>
        </div>
      </div>
      <div class="sm-page-actions">
        <button type="submit" form="superman-settings-form" class="btn btn-primary"><i class="fa fa-save" aria-hidden="true"></i> <?php echo _l('save'); ?></button>
      </div>
    </header>

    <?php $CI->load->view('superman/partials/nav'); ?>

    <div class="sm-layout">
      <div class="sm-layout-main">
        <?php echo form_open(admin_url('superman/settings_save'), ['id' => 'superman-settings-form']); ?>
        <div class="panel_s superman-panel sm-card">
          <div class="sm-card-head">
            <div>
              <h2><?php echo _l('superman_automation_controls'); ?></h2>
              <p><?php echo _l('superman_ui_automation_controls_help'); ?></p>
            </div>
          </div>
          <div class="sm-card-body sm-toggle-grid">
            <?php foreach(['superman_enable_automation'=>'superman_enable_automation','superman_enable_form_autofill'=>'superman_enable_form_autofill','superman_enable_visual_builder'=>'superman_enable_visual_builder','superman_enable_merge_search'=>'superman_enable_merge_search','superman_enable_rollback_profiles'=>'superman_enable_rollback_profiles','superman_overwrite_existing'=>'superman_overwrite_existing'] as $key=>$label){ ?>
            <div class="checkbox checkbox-primary sm-toggle"><input type="checkbox" name="<?php echo $key; ?>" id="<?php echo $key; ?>" <?php echo $smChecked($key); ?>><label for="<?php echo $key; ?>"><?php echo _l($label); ?></label></div>
            <?php } ?>
          </div>
        </div>

        <div class="panel_s superman-panel sm-card">
          <div class="sm-card-head">
            <div>
              <h2><?php echo _l('superman_sleek_design_controls'); ?></h2>
              <p><?php echo _l('superman_ui_design_controls_help'); ?></p>
            </div>
          </div>
          <div class="sm-card-body">
            <h3 class="sm-subhead"><?php echo _l('superman_ui_colors'); ?></h3>
            <div class="sm-form-grid sm-form-grid-5">
              <?php foreach ($smColors as $smColor) { [$smKey, $smDefault] = $smColor; ?>
                <div><?php echo render_input($smKey, $smKey, ($settings[$smKey] ?? '') !== '' ? $settings[$smKey] : $smDefault, 'color', ['aria-describedby' => $smKey . '_help']); ?><p class="sm-help sm-help-tight" id="<?php echo $smKey; ?>_help"><?php echo _l('superman_ui_default'); ?>: <code><?php echo $smDefault; ?></code></p></div>
              <?php } ?>
            </div>

            <h3 class="sm-subhead"><?php echo _l('superman_ui_sizes'); ?></h3>
            <div class="sm-form-grid">
              <?php foreach ($smDimensions as $smDim) { [$smKey, $smDefault, $smMin, $smMax] = $smDim; ?>
                <div><?php echo render_input($smKey, $smKey, $settings[$smKey] ?? $smDefault, 'number', ['min' => $smMin, 'max' => $smMax, 'step' => 1, 'placeholder' => $smDefault, 'aria-describedby' => $smKey . '_help']); ?><p class="sm-help sm-help-tight" id="<?php echo $smKey; ?>_help"><?php echo _l('superman_ui_default'); ?> <?php echo $smDefault; ?> px · <?php echo $smMin; ?>–<?php echo $smMax; ?> px</p></div>
              <?php } ?>
              <div class="form-group"><label for="superman_client_login_button_size"><?php echo _l('superman_client_login_button_size'); ?></label><select name="superman_client_login_button_size" id="superman_client_login_button_size" class="selectpicker" data-width="100%"><option value="small" <?php echo (($settings['superman_client_login_button_size'] ?? '')=='small')?'selected':''; ?>><?php echo _l('superman_small'); ?></option><option value="medium" <?php echo (($settings['superman_client_login_button_size'] ?? '')=='medium')?'selected':''; ?>><?php echo _l('superman_medium'); ?></option><option value="compact" <?php echo (($settings['superman_client_login_button_size'] ?? '')=='compact')?'selected':''; ?>><?php echo _l('superman_compact'); ?></option></select></div>
            </div>

            <h3 class="sm-subhead"><?php echo _l('superman_ui_display_options'); ?></h3>
            <div class="sm-toggle-grid">
              <div class="checkbox checkbox-primary sm-toggle"><input type="checkbox" name="superman_dropdown_single_scrollbar" id="superman_dropdown_single_scrollbar" <?php echo $smChecked('superman_dropdown_single_scrollbar'); ?>><label for="superman_dropdown_single_scrollbar"><?php echo _l('superman_dropdown_single_scrollbar'); ?></label></div>
              <div class="checkbox checkbox-primary sm-toggle"><input type="checkbox" name="superman_gradient_white_text" id="superman_gradient_white_text" <?php echo $smChecked('superman_gradient_white_text'); ?>><label for="superman_gradient_white_text"><?php echo _l('superman_gradient_white_text'); ?></label></div>
              <div class="checkbox checkbox-primary sm-toggle"><input type="checkbox" name="superman_sleek_mode" id="superman_sleek_mode" <?php echo $smChecked('superman_sleek_mode'); ?>><label for="superman_sleek_mode"><?php echo _l('superman_sleek_mode'); ?></label></div>
            </div>

            <h3 class="sm-subhead"><?php echo _l('superman_ui_live_preview'); ?></h3>
            <div class="superman-preview-card" id="superman-live-preview" aria-hidden="true">
              <div class="superman-preview-top"><span class="superman-preview-logo">Smart Choice</span><span class="superman-preview-menu">Dashboard · Leads · Estimates</span><button type="button" tabindex="-1">Login</button></div>
              <div class="superman-preview-body"><div></div><div></div><div></div></div>
            </div>
          </div>
          <div class="sm-card-foot sm-save-bar">
            <span class="sm-help"><i class="fa fa-shield" aria-hidden="true"></i> <?php echo _l('superman_rule_four'); ?></span>
            <button type="submit" class="btn btn-primary"><i class="fa fa-save" aria-hidden="true"></i> <?php echo _l('save'); ?></button>
          </div>
        </div>
        <?php echo form_close(); ?>
      </div>

      <aside class="sm-layout-side">
        <div class="panel_s superman-panel sm-card">
          <div class="sm-card-head">
            <div>
              <h2><?php echo _l('superman_backup_restore'); ?></h2>
              <p><?php echo _l('superman_ui_backup_help'); ?></p>
            </div>
          </div>
          <div class="sm-card-body">
            <?php echo form_open(admin_url('superman/save_profile')); ?>
            <?php echo render_input('profile_name', 'superman_profile_name', _l('superman_safe_design_backup') . ' ' . date('Y-m-d H:i')); ?>
            <button type="submit" class="btn btn-default btn-block"><i class="fa fa-shield" aria-hidden="true"></i> <?php echo _l('superman_save_current_profile'); ?></button>
            <?php echo form_close(); ?>
          </div>
          <div class="sm-card-body sm-card-body-divided">
            <h3 class="sm-subhead sm-subhead-first"><?php echo _l('superman_saved_profiles'); ?> <span class="sm-tab-count"><?php echo count($profiles); ?></span></h3>
            <?php if(empty($profiles)){ ?>
              <div class="sm-empty sm-empty-compact"><i class="fa fa-history" aria-hidden="true"></i><strong><?php echo _l('superman_no_profiles'); ?></strong></div>
            <?php } else { ?>
            <ul class="sm-list">
            <?php foreach($profiles as $profile){ ?>
              <li class="superman-profile-row"><span><?php echo html_escape(ucwords(str_replace(['_', '-'], ' ', (string) $profile['profile_name']))); ?></span><?php echo form_open(admin_url('superman/restore_profile/'.$profile['id']), ['class' => 'superman-inline-form', 'data-sm-confirm' => html_escape(_l('superman_ui_restore_confirm'))]); ?><button type="submit" class="btn btn-default btn-xs"><i class="fa fa-undo" aria-hidden="true"></i> <?php echo _l('superman_restore'); ?></button><?php echo form_close(); ?></li>
            <?php } ?>
            </ul>
            <?php } ?>
          </div>
        </div>
      </aside>
    </div>
  </div>
</div>
<?php init_tail(); ?>
