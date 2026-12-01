<?php
if (PHP_SAPI !== 'cli') { exit; }
function check($condition, $message) { if (!$condition) throw new RuntimeException($message); }
$root = dirname(__DIR__);
$controller = file_get_contents($root . '/modules/superman/controllers/Superman.php');
$dashboard = file_get_contents($root . '/modules/superman/views/dashboard.php');
$settings = file_get_contents($root . '/modules/superman/views/settings/index.php');
$model = file_get_contents($root . '/modules/superman/models/Superman_model.php');
check(substr_count($controller, "if (\$this->input->method(true) !== 'POST')") === 2, 'State-changing toggle and restore actions require POST');
check(strpos($dashboard, "form_open(admin_url('superman/toggle_mapping/") !== false, 'Mapping toggle renders a POST form');
check(strpos($dashboard, "form_open(admin_url('superman/restore_profile/") !== false, 'Dashboard restore renders a POST form');
check(strpos($settings, "form_open(admin_url('superman/restore_profile/") !== false, 'Settings restore renders a POST form');
check(strpos($dashboard, "href=\"<?php echo admin_url('superman/toggle_mapping/") === false, 'Mapping toggle is not a state-changing GET link');
check(strpos($settings, "href=\"<?php echo admin_url('superman/restore_profile/") === false, 'Profile restore is not a state-changing GET link');
foreach (['superman_sidebar_width','superman_topbar_height','superman_logo_max_height','superman_menu_font_size','superman_mobile_menu_font_size','superman_table_name_width','superman_table_email_width'] as $key) {
    check(strpos($model, "'$key' => [") !== false, "$key has bounded settings validation");
}
check(strpos($model, "preg_match('/^#[0-9a-fA-F]{6}$/") !== false, 'Color settings accept only six-digit hex colors');
check(strpos($model, "superman_client_login_button_size") !== false && strpos($model, "['small', 'medium', 'compact']") !== false, 'Login button size is allowlisted');
echo "PASS Superman state-changing controls use POST and settings are bounded for safe UI rendering\n";
