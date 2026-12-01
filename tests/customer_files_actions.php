<?php
if (PHP_SAPI !== 'cli') { exit; }
define('BASEPATH', __DIR__);
function check($ok, $message) { if (!$ok) throw new RuntimeException($message); }
function _l($key) { return $key; }
function get_option($key) { return $GLOBALS['allowDelete']; }
function get_client_user_id() { return 150; }
function get_contact_user_id() { return 135; }
function is_client_logged_in() { return true; }
function site_url($path) { return 'https://portal.example/'.$path; }
function show_404() { throw new RuntimeException('denied'); }
function show_error($message, $code) { throw new RuntimeException((string)$code); }
function redirect($url) { throw new RuntimeException('redirect:'.$url); }
function set_alert($type, $message) { $GLOBALS['alerts'][]=[$type,$message]; }
class ClientsController { public $input, $output, $misc_model, $clients_model; }
require dirname(__DIR__).'/application/services/ValidatesContact.php';
require dirname(__DIR__).'/application/controllers/Clients.php';
function fixture($post=[], $method='post', $file=null) {
    $controller=(new ReflectionClass('Clients'))->newInstanceWithoutConstructor();
    $controller->input=new class($post,$method) {
        function __construct(public $data, public $verb) {}
        function post($key) { return $this->data[$key]??null; }
        function method() { return $this->verb; }
        function is_ajax_request() { return true; }
    };
    $controller->output=new class {
        public $status=200, $body;
        function set_status_header($status) { $this->status=$status; return $this; }
        function set_content_type($type) { check($type==='application/json','JSON response');return $this; }
        function set_output($body) { $this->body=json_decode($body,true); return $this; }
    };
    $controller->misc_model=new class($file) {
        public $writes=[];
        function __construct(public $file) {}
        function get_file($id) { return $this->file; }
        function add_attachment_to_database(...$args) { $this->writes[]=$args;return 352; }
    };
    $controller->clients_model=new class {
        public $deletes=[], $notices=[];
        function delete_attachment($id) { $this->deletes[]=$id;return true; }
        function send_notification_customer_profile_file_uploaded_to_responsible_staff(...$args) { $this->notices[]=$args; }
    };
    $GLOBALS['allowDelete']=1;
    return $controller;
}
$own=(object)['rel_type'=>'customer','rel_id'=>150,'contact_id'=>135,'external'=>'dropbox'];
$c=fixture([], 'post', $own);$c->remove_uploaded_file(351);
check($c->clients_model->deletes===[351], 'Owner can remove the selected portal link');
check($c->output->body['success']===true && $c->output->status===200,'Removal returns JSON without redirecting to login');
foreach ([['rel_type','task'],['rel_id',151],['contact_id',136]] as [$field,$value]) {
    $other=clone $own;$other->$field=$value;$c=fixture([], 'post', $other);
    try {$c->remove_uploaded_file(351);throw new RuntimeException('allowed');}catch(RuntimeException $e){check($e->getMessage()==='denied','Reject unrelated upload');}
    check($c->clients_model->deletes===[],'Unauthorized removal cannot delete');
}
$c=fixture([], 'get',$own);try{$c->remove_uploaded_file(351);}catch(RuntimeException $e){check($e->getMessage()==='405','GET cannot delete');}
check($c->clients_model->deletes===[],'GET left attachment intact');
$c=fixture([], 'post',$own);$GLOBALS['allowDelete']=0;try{$c->remove_uploaded_file(351);}catch(RuntimeException $e){check($e->getMessage()==='denied','Deletion setting enforced');}
check($c->clients_model->deletes===[],'Disabled removal cannot delete');
$payload=['external'=>'dropbox','files'=>[['name'=>'test.txt','link'=>'https://www.dropbox.com/s/test.txt','staffid'=>1,'contact_id'=>999]]];
$c=fixture($payload);$c->upload_files();
check($c->output->body['success']===true,'Cloud upload reports actual saved result');
check($c->misc_model->writes[0][0]===150 && $c->misc_model->writes[0][2][0]['contact_id']===135 && $c->misc_model->writes[0][2][0]['staffid']===0,'Upload uses session owner, ignoring supplied identity');
foreach ([null,[],[['name'=>'bad','link'=>'javascript:alert(1)']]] as $files) {
    $c=fixture(['external'=>'dropbox','files'=>$files]);$c->upload_files();
    check($c->output->status===422 && $c->misc_model->writes===[],'Malformed cloud selections cannot save');
}
echo "PASS customer upload JSON, identity, malformed payloads, owned removal, wrong customer/contact/type, GET and disabled deletion\n";
