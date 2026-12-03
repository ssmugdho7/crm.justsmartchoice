<?php
// Execute real customer controller methods with isolated fixtures; no application/DB bootstrap.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
define('BASEPATH', __DIR__);
require dirname(__DIR__) . '/application/services/ValidatesContact.php';
class RouteStop extends RuntimeException {}
class ClientsController
{
    public $input, $announcements_model, $clients_model, $proposals_model, $projects_model, $tasks_model;
    public $rendered = [], $viewName;
    function __construct() {}
    function data($data) { $this->rendered = $data; }
    function view($name) { $this->viewName = $name; }
    function layout() {}
}
function hooks() { return new class {
    function do_action(...$args) {}
    function apply_filters($name, $value, ...$args) { return $value; }
}; }
function has_contact_permission($permission) { return $GLOBALS['allowed']; }
function get_client_user_id() { return 42; }
function get_contact_user_id() { return 7; }
function db_prefix() { return 'tbl'; }
function get_option($key) { return $GLOBALS['excludeDrafts']; }
function _l($key, ...$args) { return $key; }
function _d($date) { return $date; }
function site_url($path = '') { return 'https://portal.example/crm/' . $path; }
function redirect($url) { throw new RouteStop($url); }
function show_404() { throw new RouteStop('404'); }
function set_alert(...$args) {}
function to_sql_date($value) {
    if (!is_string($value)) throw new RuntimeException('Non-string reached date converter');
    return $value;
}
function get_company_name($id) { return 'Fixture company'; }
function slug_it($value) { return 'statement'; }
function statement_pdf($statement) { return new class {
    function Output($name, $type) { $GLOBALS['pdfOutput'] = [$name, $type]; }
}; }
function get_project_status_by_id($id) { return ['id' => $id, 'name' => 'Active']; }
function total_rows($table, $where) { return $GLOBALS['hiddenMilestone'] ? 1 : 0; }
require dirname(__DIR__) . '/application/controllers/Clients.php';

$failures = [];
function check_case($name, $run) {
    global $failures;
    try { $run(); echo "PASS $name\n"; }
    catch (Throwable $e) { $failures[] = $name; echo "FAIL $name: {$e->getMessage()}\n"; }
}
function verify($condition, $message) { if (!$condition) throw new RuntimeException($message); }
function stopped($run, $expected) {
    try { $run(); } catch (RouteStop $e) { verify($e->getMessage() === $expected, 'Unexpected route: ' . $e->getMessage()); return; }
    throw new RuntimeException('Expected controlled response: ' . $expected);
}
set_error_handler(function ($severity, $message, $file, $line) {
    if (error_reporting() & $severity) throw new ErrorException($message, 0, $severity, $file, $line);
});
$allowed = true; $excludeDrafts = 1; $hiddenMilestone = false;
$controller = new Clients();
$controller->input = new class {
    public $query = [];
    function get($key) { return $this->query[$key] ?? null; }
    function post($key = null) { return null; }
};
$controller->clients_model = new class {
    public $leadid = null, $statementCalls = [];
    function get($id) { verify($id === 42, 'Customer ownership'); return (object) ['leadid' => $this->leadid]; }
    function get_statement(...$args) { $this->statementCalls[] = $args; return ['currency' => 'USD']; }
};
$controller->announcements_model = new class {
    function get($id, $where = []) {
        if (!is_numeric($id)) return [];
        $row = $id == 9 ? (object) ['name' => 'Customer news', 'showtousers' => 1] :
            ($id == 10 ? (object) ['name' => 'Internal news', 'showtousers' => 0] : null);
        return $row && (!isset($where['showtousers']) || $row->showtousers == $where['showtousers']) ? $row : null;
    }
};
foreach ([999, 'not-an-id', 10] as $id) check_case('announcement rejects missing/invalid/internal ' . $id, function () use ($controller, $id) {
    stopped(fn() => $controller->announcement($id), '404');
});
check_case('customer announcement still renders', function () use ($controller) {
    $controller->announcement(9); verify($controller->rendered['title'] === 'Customer news', 'Lost announcement');
});

// Evaluate the actual controller's SQL predicate against an in-memory fixture table.
$db = new PDO('sqlite::memory:');
$db->exec('CREATE TABLE proposals (id INTEGER, rel_id INTEGER, rel_type TEXT, status INTEGER)');
$db->exec("INSERT INTO proposals VALUES (1,42,'customer',1),(2,42,'customer',6),(3,91,'lead',1),(4,91,'lead',6),(5,43,'customer',1),(6,92,'lead',1)");
$controller->proposals_model = new class($db) {
    function __construct(private PDO $db) {}
    function get($id, $where) { return $this->db->query('SELECT id FROM proposals WHERE ' . $where . ' ORDER BY id')->fetchAll(PDO::FETCH_ASSOC); }
};
foreach ([null, 91] as $leadid) foreach ([0, 1] as $exclude) check_case('proposal visibility lead=' . ($leadid ?? 'none') . ' exclude=' . $exclude, function () use ($controller, $leadid, $exclude) {
    $controller->clients_model->leadid = $leadid; $GLOBALS['excludeDrafts'] = $exclude;
    $controller->proposals();
    $expected = $leadid ? ($exclude ? [1,3] : [1,2,3,4]) : ($exclude ? [1] : [1,2]);
    verify(array_column($controller->rendered['proposals'], 'id') === $expected, 'Wrong visible proposals');
});

foreach (['statement', 'statement_pdf'] as $method) {
    foreach ([['from' => '2026-12-01', 'to' => ['2026-12-31']], ['from' => ['2026-12-01'], 'to' => '2026-12-31']] as $query) {
        check_case($method . ' rejects array date ' . (is_array($query['from']) ? 'from' : 'to'), function () use ($controller, $method, $query) {
            $controller->input->query = $query; $controller->clients_model->statementCalls = [];
            stopped(fn() => $controller->$method(), $method === 'statement' ? site_url('clients/statement') : '404');
            verify(!$controller->clients_model->statementCalls, 'Invalid range reached model');
        });
    }
    check_case($method . ' preserves valid custom range', function () use ($controller, $method) {
        $controller->input->query = ['from' => '2026-11-01', 'to' => '2026-11-30', 'custom_period' => '1'];
        $controller->clients_model->statementCalls = [];
        $controller->$method();
        verify($controller->clients_model->statementCalls === [[42, '2026-11-01', '2026-11-30']], 'Lost customer/date scope');
        if ($method === 'statement') verify($controller->rendered['custom_period'] === true, 'Custom period lost');
        else verify($GLOBALS['pdfOutput'][1] === 'D', 'Download disposition changed');
    });
}
foreach (['from', 'to'] as $missing) check_case('PDF rejects missing ' . $missing, function () use ($controller, $missing) {
    $controller->input->query = ['from' => '2026-12-01', 'to' => '2026-12-31']; unset($controller->input->query[$missing]);
    stopped(fn() => $controller->statement_pdf(), '404');
});

$controller->projects_model = new class {
    function get($id, $where) {
        verify($where === ['clientid' => 42], 'Project customer scope changed');
        return (object) ['id' => $id, 'name' => 'Customer project', 'status' => 2,
            'settings' => (object) ['available_features' => serialize([])]];
    }
    function get_tasks(...$args) { return []; }
    function get_milestones(...$args) { return []; }
    function get_currency($id) { return 'USD'; }
    function get_project_members($id) { return []; }
};
$controller->tasks_model = new class {
    public $found = false;
    function get_statuses() { return []; }
    function get($id, $where) {
        verify($where['rel_id'] === 99 && $where['rel_type'] === 'project', 'Task project scope changed');
        if ($GLOBALS['taskGroup'] === 'edit_task') verify($where['addedfrom'] === 7 && $where['is_added_from_contact'] === 1, 'Task edit ownership changed');
        return $this->found ? (object) ['id' => $id, 'name' => 'Customer task', 'milestone' => 5] : null;
    }
};
foreach (['project_tasks', 'edit_task'] as $group) foreach ([false, true] as $found) check_case('task ' . $group . ' found=' . (int) $found, function () use ($controller, $group, $found) {
    $GLOBALS['taskGroup'] = $group; $controller->tasks_model->found = $found;
    $controller->input->query = ['group' => $group, 'taskid' => 12];
    if (!$found) stopped(fn() => $controller->project(99), '404');
    else { $controller->project(99); verify($controller->viewName === 'project', 'Valid task stopped rendering'); }
});
check_case('hidden milestone task remains inaccessible', function () use ($controller) {
    $GLOBALS['hiddenMilestone'] = true; $GLOBALS['taskGroup'] = 'project_tasks'; $controller->tasks_model->found = true;
    $controller->input->query = ['group' => 'project_tasks', 'taskid' => 12];
    stopped(fn() => $controller->project(99), '404');
});
foreach (['proposals', 'statement', 'statement_pdf', 'project'] as $method) check_case($method . ' retains permission denial', function () use ($controller, $method) {
    $GLOBALS['allowed'] = false;
    stopped(fn() => $method === 'project' ? $controller->project(99) : $controller->$method(), site_url());
    $GLOBALS['allowed'] = true;
});
restore_error_handler();
if ($failures) { fwrite(STDERR, count($failures) . " controller route checks failed\n"); exit(1); }
echo "PASS customer controller routes (isolated fixtures only)\n";
