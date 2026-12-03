<?php
// Render real customer navigation templates without sessions, a browser, or a database.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__);
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function _l($key) { return $GLOBALS['lang'][$key] ?? $key; }
function site_url($path = '') { return 'https://portal.example/crm/' . $path; }
function current_full_url() { return $GLOBALS['currentUrl']; }
function is_client_logged_in() { return $GLOBALS['loggedIn']; }
function is_language_disabled() { return $GLOBALS['languageDisabled']; }
function get_contact_language() { return 'english'; }
function can_loggged_in_user_manage_contacts() { return false; }
function can_logged_in_contact_update_credit_card() { return false; }
function is_gdpr() { return false; }
function get_dark_company_logo(...$args) { echo '<a class="navbar-brand" href="' . site_url() . '">Logo</a>'; }
function contact_profile_image_url(...$args) { return 'https://portal.example/avatar.png'; }
function hooks() { return new class { function do_action(...$args) {} }; }
function _attributes_to_string($attrs) {
    $out = ''; foreach ($attrs as $key => $value) $out .= ' ' . e($key) . '="' . e($value) . '"'; return $out;
}
function verify($condition, $message) { if (!$condition) throw new RuntimeException($message); }
function xpath($html) { $dom = new DOMDocument(); @$dom->loadHTML('<?xml encoding="UTF-8">' . $html); return new DOMXPath($dom); }
class NavigationFixture
{
    public $app;
    function __construct() { $this->app = new class { function get_available_languages() { return ['english', 'spanish']; } }; }
    function render($file, $menu) {
        $contact = (object) ['id' => 7, 'firstname' => 'Test', 'lastname' => 'Customer', 'is_primary' => 0];
        $total_undismissed_announcements = 0;
        ob_start(); include dirname(__DIR__) . '/' . $file; return ob_get_clean();
    }
}
$fixture = new NavigationFixture(); $loggedIn = true; $languageDisabled = false;
$menu = [];
foreach (['home' => 'clients', 'projects' => 'clients/projects', 'support' => 'clients/tickets', 'knowledge-base' => 'knowledge-base', 'module' => 'products/client'] as $id => $route) {
    $menu[$id] = ['href' => site_url($route), 'name' => ucfirst($id), 'href_attributes' => ['data-hook' => 'kept'], 'li_attributes' => ['data-menu-hook' => 'kept']];
}
$menu['external'] = ['href' => 'https://another.example/crm/clients/projects', 'name' => 'External'];
$templates = ['application/views/themes/smartchoice/template_parts/navigation.php', 'application/views/themes/perfex/template_parts/navigation.php'];
$cases = [
    ['clients/projects?status=2', 'projects'], ['clients/projects/2/?sort=name', 'projects'],
    ['clients/project/99?group=project_files', 'projects'], ['clients/ticket/12?reply=latest', 'support'],
    ['clients/open_ticket?project_id=99', 'support'], ['clients/tickets/4', 'support'],
    ['knowledge-base/article/example?q=search', 'knowledge-base'], ['products/client/category/3?search=test', 'module'],
    ['clients?from=login', 'home'], ['', 'home'], ['clients/projects-archive', null],
];
$checks = 0;
foreach (['english', 'spanish'] as $language) {
    $lang = []; require dirname(__DIR__) . '/application/language/' . $language . '/' . $language . '_lang.php';
    foreach (['sc_customer_toggle_navigation', 'sc_customer_account_menu'] as $key) verify(isset($lang[$key]), 'Missing ' . $language . ' translation: ' . $key);
    foreach ($templates as $template) {
        foreach ($cases as [$route, $expected]) {
            $currentUrl = site_url($route); $x = xpath($fixture->render($template, $menu));
            $active = $x->query('//li[contains(concat(" ",normalize-space(@class)," ")," active ")]/a[@data-hook="kept"]');
            verify($active->length === ($expected ? 1 : 0), "$template active count: $route");
            if ($expected) verify($active->item(0)->getAttribute('href') === $menu[$expected]['href'] && $active->item(0)->getAttribute('aria-current') === 'page', "$template active destination: $route");
            verify($x->query('//li[contains(@class,"customers-nav-item-external") and contains(concat(" ",normalize-space(@class)," ")," active ")]')->length === 0, 'External URL marked active');
            verify($x->query('//button[@data-target="#theme-navbar-collapse"]')->item(0)->getAttribute('aria-label') === _l('sc_customer_toggle_navigation'), 'Translated navigation name');
            verify($x->query('//a[contains(@class,"dropdown-toggle") and @data-toggle="dropdown"]')->item(0)->getAttribute('aria-label') === _l('sc_customer_account_menu'), 'Translated profile name');
            verify($x->query('//img[contains(@class,"client-profile-image-small") and @alt=""]')->length === 1, 'Decorative avatar must not replace accessible menu name');
            verify($x->query('//li[@data-menu-hook="kept"]')->length === 5, 'Module menu hooks retained');
            $checks++;
        }
        $languageDisabled = true; $x = xpath($fixture->render($template, $menu));
        verify($x->query('//a[contains(@href,"clients/change_language/")]')->length === 0, 'Language setting must still hide links');
        $languageDisabled = false;
        $loggedIn = false; $x = xpath($fixture->render($template, $menu));
        verify($x->query('//li[contains(@class,"customers-nav-item-profile")]')->length === 0, 'Profile must remain login guarded');
        $loggedIn = true;
    }
    $x = xpath($fixture->render($templates[1], $menu));
    foreach (['english', 'spanish'] as $choice) {
        $links = $x->query('//li[contains(@class,"customers-nav-item-profile")]/ul/li/a[@href="' . site_url('clients/change_language/' . $choice) . '"]');
        verify($links->length === 1 && $links->item(0)->getAttribute('tabindex') !== '-1', 'Perfex language must be a direct focusable account-menu action');
    }
}
foreach (['sc_customer_toggle_navigation', 'sc_customer_account_menu'] as $key) verify(isset($lang[$key]), 'Missing translation: ' . $key);
echo "PASS $checks customer navigation route/EN-ES cases; login/feature guards and direct Perfex language actions\n";
