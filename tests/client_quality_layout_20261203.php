<?php
// CLI-only synthetic customer views: no application bootstrap, session or database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__);
define('SCAF_MODULE_NAME', 'sc_admin_fixes');
$root = dirname(__DIR__);
$theme = $argv[2] ?? 'smartchoice';
$scenario = $argv[3] ?? 'full';
$locale = $argv[4] ?? 'english';
$fixed = ($argv[5] ?? 'fixed') !== 'baseline';
$loggedIn = true;
$lang = [];
require "$root/application/language/" . ($locale === 'spanish' ? 'spanish/spanish' : 'english/english') . '_lang.php';
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function _l($key) { return $GLOBALS['lang'][$key] ?? $key; }
function is_client_logged_in() { return $GLOBALS['loggedIn']; }
function active_clients_theme() { return $GLOBALS['theme']; }
function module_dir_url($module, $file) { return '/modules/' . $module . '/' . $file; }
function hooks() { static $hooks; return $hooks ??= new class {
    public $actions = [];
    function add_action($hook, $fn, $priority = 10) { $this->actions[$hook][] = $fn; }
    function add_filter($hook, $fn, $priority = 10) {}
    function do_action($hook, ...$args) { foreach ($this->actions[$hook] ?? [] as $fn) $fn(...$args); }
}; }
function site_url($path = '') { return '/'. $path; }
function current_full_url() { return '/clients/projects'; }
function _attributes_to_string($attributes) { return ''; }
function get_dark_company_logo($url, $class) { echo '<a class="' . e($class) . '" href="/clients"><span>Smart Choice</span></a>'; }
function contact_profile_image_url($id = null) { return 'data:image/svg+xml,%3Csvg xmlns="http://www.w3.org/2000/svg" width="34" height="34"/%3E'; }
function has_contact_permission($permission) { return true; }
function is_primary_contact() { return true; }
function can_loggged_in_user_manage_contacts() { return true; }
function is_gdpr() { return false; }
function is_language_disabled() { return true; }
function can_logged_in_contact_update_credit_card() { return false; }
function get_option($key) { return $key === 'companyname' ? 'Smart Choice' : '0'; }
function get_custom_fields($type, $where = []) { return $type === 'proposal' ? [['id' => 1, 'name' => 'Reference / Referencia']] : []; }
function get_custom_field_value($id, $field, $type) { return e(str_repeat('LONGREFERENCE', 14)); }
function get_contact_full_name($id) { return 'Customer ' . $id; }
function _d($date) { return $date; }
function format_proposal_number($id) { return 'PRO-000' . $id; }
function app_format_money($amount, $currency) { return '$' . number_format($amount, 2); }
function get_base_currency() { return 'USD'; }
function get_currency($id) { return 'USD'; }
function format_proposal_status($status) { return '<span class="label label-success">' . e(_l('proposal_status_open')) . '</span>'; }
require "$root/modules/sc_admin_fixes/includes/common.php";
require "$root/modules/sc_admin_fixes/includes/client_quality.php";

if (($argv[1] ?? '') !== '--render') {
    function check($ok, $message) { if (!$ok) throw new RuntimeException($message); }
    foreach (['smartchoice', 'perfex', 'other'] as $theme) {
        foreach ([true, false] as $loggedIn) {
            ob_start(); scaf_client_quality_head(); scaf_client_quality_body(); scaf_client_quality_footer(); $html = ob_get_clean();
            $expected = $loggedIn && $theme !== 'other';
            check(($html !== '') === $expected, 'Assets restricted to supported authenticated customers');
            if ($expected) {
                foreach (['css', 'js'] as $ext) {
                    $stamp = filemtime("$root/modules/sc_admin_fixes/assets/$ext/client_quality.$ext");
                    check(str_contains($html, "client_quality.$ext?v=$stamp"), 'Real scaf_asset filemtime cache-buster');
                }
                check(str_contains($html, 'scaf-client-theme-' . $theme), 'Theme-specific body scope');
            }
        }
    }
    foreach (['app_customers_head', 'customers_after_body_start', 'app_customers_footer'] as $hook) check(isset(hooks()->actions[$hook]), 'Customer hook registered');
    check(!isset(hooks()->actions['app_admin_footer']), 'No admin footer hook');
    echo "PASS customer hook gating, both themes, guest exclusion and CSS/JS filemtime URLs\n";
    exit;
}
if (!in_array($theme, ['smartchoice', 'perfex'], true)) throw new RuntimeException('Unknown theme');
$menu = [];
foreach (['projects', 'invoices', 'contracts', 'proposals', 'estimates', 'tickets'] as $slug) $menu[$slug] = ['name' => _l($slug), 'href' => '/clients/' . $slug];
$total_undismissed_announcements = 0;
$contact = (object) ['id' => 1, 'firstname' => 'Synthetic', 'lastname' => 'Customer', 'is_primary' => 1];
$project = (object) ['id' => 42, 'settings' => (object) ['view_tasks' => 1, 'view_timesheets' => 1, 'view_milestones' => 1, 'view_gantt' => 1, 'view_activity_log' => 1, 'available_features' => array_fill_keys(['project_tasks', 'project_timesheets', 'project_milestones', 'project_files', 'project_discussions', 'project_gantt', 'project_tickets', 'project_contracts', 'project_proposals', 'project_estimates', 'project_invoices', 'project_activity'], 1)]];
$proposals = [];
if ($scenario !== 'empty') foreach ([1, 2, 3] as $id) $proposals[] = ['id' => $id, 'hash' => 'synthetic', 'subject' => 'Roof / Tejado ' . str_repeat('CustomerReference', 10), 'invoice_id' => null, 'estimate_id' => null, 'total' => 1200, 'currency' => 0, 'date' => '2026-12-03', 'open_till' => '2026-12-31', 'status' => 1];
$contacts = [['id' => 1, 'userid' => 42, 'is_primary' => 0, 'email' => str_repeat('contact', 12) . '@example.test', 'title' => str_repeat('Coordinator', 10), 'phonenumber' => '15555550123', 'last_login' => null]];
?><!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Customer layout fixture</title>
<link rel="stylesheet" href="/assets/plugins/bootstrap/css/bootstrap.min.css">
<link rel="stylesheet" href="/assets/plugins/datatables/datatables.min.css">
<link rel="stylesheet" href="/assets/builds/tailwind.css">
<link rel="stylesheet" href="/assets/themes/<?= e($theme); ?>/css/style.css">
<link rel="stylesheet" href="/assets/css/custom.css">
<?php if ($theme === 'smartchoice') { ?><link rel="stylesheet" href="/assets/themes/smartchoice/css/customer-portal.css"><?php } ?>
<?php if ($fixed) scaf_client_quality_head(); ?>
</head><body class="customers">
<?php if ($fixed) scaf_client_quality_body(); ?>
<?php include "$root/application/views/themes/$theme/template_parts/navigation.php"; ?>
<div id="wrapper"<?= $theme === 'smartchoice' ? ' class="sc-portal-layout"' : ''; ?>>
<?php if ($theme === 'smartchoice') { ?><button type="button" class="sc-portal-backdrop" hidden></button><button type="button" class="sc-portal-menu-button" aria-expanded="false"></button><?php } ?>
<?php if ($theme === 'smartchoice') include "$root/application/views/themes/smartchoice/template_parts/customer_sidebar.php"; ?>
<div id="content"><div class="container"><h1><?= e(_l('projects')); ?></h1>
<div class="panel_s"><div class="panel-body">
<?php include "$root/application/views/themes/$theme/template_parts/projects/project_tabs.php"; ?>
<?php include "$root/application/views/themes/$theme/template_parts/proposals_table.php"; ?>
</div></div>
<?php include "$root/application/views/themes/$theme/views/contacts.php"; ?>
<div class="panel_s" id="dropdown-panel"><div class="panel-body"><div class="dropdown"><button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown"><?= e(_l('options')); ?></button><ul class="dropdown-menu"><li><a href="#preview">Preview / Vista previa</a></li><li><a href="#details">Details / Detalles</a></li><li><a href="#download">Download / Descargar</a></li></ul></div></div></div>
<p id="variants"><a href="#primary" class="btn btn-primary"><?= e(_l('save')); ?></a> <a href="#info" class="btn btn-info"><?= e(_l('view')); ?></a> <button class="btn btn-danger _delete" type="button"><?= e(_l('delete')); ?></button></p>
<form id="sentinel" method="post" action="/never-submit"><input type="hidden" name="csrf_token" value="synthetic-token"><input name="unchanged" value="Keep me"></form>
</div></div></div>
<script src="/assets/plugins/jquery/jquery.min.js"></script>
<script src="/assets/plugins/bootstrap/js/bootstrap.min.js"></script>
<script src="/assets/plugins/datatables/datatables.min.js"></script>
<script>
// Match appDataTableInline's table-only wrapper and controls, with no application/session.
$(function () { $('.dt-table').each(function () { $(this).DataTable({pageLength: 2, autoWidth: false, dom: "<'row'<'col-md-6'l><'col-md-6'f>>t<'row'<'col-md-4'i><'col-md-8'p>>", initComplete: function () { this.wrap('<div class="table-responsive"></div>'); }}); }); });
</script>
<?php if ($theme === 'smartchoice') { ?><script src="/assets/themes/smartchoice/js/customer-portal.js"></script><?php } ?>
<?php if ($fixed) scaf_client_quality_footer(); ?>
</body></html>
