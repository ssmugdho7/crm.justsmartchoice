<?php
declare(strict_types=1);
define('BASEPATH', __DIR__);
function _l($key) { return $key; }
function get_option($key) { return ''; }
class App_Controller {}
require __DIR__ . '/../modules/subcontractors/controllers/Subcontractor_portal.php';

function controllerFor(array $posted, $existing = null): Subcontractor_portal {
    $controller = (new ReflectionClass(Subcontractor_portal::class))->newInstanceWithoutConstructor();
    $controller->input = new class($posted) {
        private $data;
        public function __construct($data) { $this->data = $data; }
        public function get($key) { return 'es'; }
        public function post($key = null) { return $key === null ? $this->data : ($this->data[$key] ?? null); }
    };
    $controller->security = new class { public function get_csrf_token_name() { return 'csrf'; } };
    $controller->lang = (object) ['language' => []];
    $controller->load = new class { public $rendered; public function view($name, $data) { $this->rendered = [$name, $data]; } };
    $controller->smartsource_subcontractors_model = new class($existing) {
        private $existing;
        public function __construct($existing) { $this->existing = $existing; }
        public function find_existing_portal_subcontractor($data) { return $this->existing; }
    };
    return $controller;
}
$input = ['company' => 'Demo Co', 'contact_name' => 'Alex', 'email' => 'bad', 'phone' => '2025550101', 'portal_questions' => ['note' => 'retained'], 'csrf' => 'token'];
$controller = controllerFor($input);
$controller->register();
$rendered = $controller->load->rendered[1];
if (($rendered['submitted_data']['company'] ?? '') !== 'Demo Co' || ($rendered['submitted_data']['portal_questions']['note'] ?? '') !== 'retained' || empty($rendered['field_errors']['email'])) throw new RuntimeException('Validation error lost submitted fields');
$input['email'] = 'demo@example.test';
$_POST = $input;
$controller = controllerFor($input, (object) ['email' => 'demo@example.test', 'phone' => '2025550101']);
$controller->register();
$rendered = $controller->load->rendered[1];
if (($rendered['submitted_data']['portal_questions']['note'] ?? '') !== 'retained' || empty($rendered['field_errors']['email']) || empty($rendered['field_errors']['phone'])) throw new RuntimeException('Duplicate error lost submitted fields');
echo "PASS validation and duplicate errors retain submitted values\n";
