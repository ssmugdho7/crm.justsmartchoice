<?php
declare(strict_types=1);

define('BASEPATH', __DIR__);
function _l($key) { return $key; }
function slug_it($text) { return $text; }
function is_client_logged_in() { return false; }
function e($value) { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function db_prefix() { return 'tbl'; }
function get_custom_fields($type) { return []; }
function hooks() { return new class { public function apply_filters($name, $fields, $context) { return $fields; } }; }
class App_merge_fields { public $ci; public function __construct($ci) { $this->ci = $ci; } }
class App_mail_template {
    public $fields = [];
    public $recipient;
    public function __construct() {}
    public function add_attachment($attachment) { return $this; }
    public function to($recipient) { $this->recipient = $recipient; return $this; }
    public function set_rel_id($id) { return $this; }
    public function set_merge_fields($feature, ...$args) {
        if ($feature === 'staff_merge_fields') {
            $db = new class {
                private $staffId;
                public function where($key, $value) { $this->staffId = $value; }
                public function get($table) { return $this; }
                public function row() {
                    $names = [11 => 'Alex', 12 => 'Morgan'];
                    return (object) ['firstname' => $names[$this->staffId], 'lastname' => 'Example', 'email' => 'demo@example.test', 'datecreated' => '2026-01-01', 'two_factor_auth_code' => null];
                }
            };
            $this->fields = array_merge($this->fields, (new Staff_merge_fields((object) ['db' => $db]))->format($args[0]));
        }
        return $this;
    }
}
require __DIR__ . '/../application/libraries/merge_fields/Staff_merge_fields.php';
require __DIR__ . '/../application/libraries/mails/Invoice_payment_recorded_to_staff.php';

foreach ([11 => 'Alex', 12 => 'Morgan'] as $id => $name) {
    $mail = new Invoice_payment_recorded_to_staff('demo@example.test', $id, (object) ['id' => 5, 'clientid' => 8], 'pdf', 3);
    $mail->build();
    $message = strtr('Dear {staff_firstname} {staff_lastname},', $mail->fields);
    if ($message !== "Dear $name Example,") throw new RuntimeException('Incorrect staff greeting: ' . $message);
}
echo "PASS payment notification renders the assigned recipient's name\n";
