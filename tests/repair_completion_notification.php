<?php
define('BASEPATH',true);
class App_Model {public $db;}
require __DIR__.'/../modules/development/models/Development_model.php';
class RepairTestResult {
 public $data;
 function __construct($data){$this->data=$data;}
 function row_array(){return $this->data;}
 function result_array(){return $this->data;}
}
class RepairTestDb {
 public $item=['id'=>37,'title'=>'Repair title','status'=>'open','created_by'=>9];
 public $assignments=[['assigned_by'=>2],['assigned_by'=>2]];
 public $before;
 function trans_begin(){$this->before=[$this->item,$GLOBALS['notifications']];}
 function trans_commit(){}
 function trans_rollback(){[$this->item,$GLOBALS['notifications']]=$this->before;}
 function trans_status(){return true;}
 function query($sql,$args){if(strpos($sql,'FOR UPDATE')===false)throw new Exception('Missing lock');return new RepairTestResult($this->item);}
 function select($v){return $this;}
 function where($k,$v){return $this;}
 function get($t){return new RepairTestResult($this->assignments);}
 function update($t,$data){$this->item=array_merge($this->item,$data);return true;}
}
function db_prefix(){return 'tbl';}
function get_staff_user_id(){return 3;}
function get_staff_full_name($id){return 'Clicker '.$id;}
function log_message($level,$text){}
function add_notification($data){if(!empty($GLOBALS['fail']))return false;$GLOBALS['notifications'][]=$data;return true;}
function pusher_trigger_notification($ids){$GLOBALS['push'][]=$ids;}
function check($v,$label){if(!$v)throw new Exception($label);}
$GLOBALS['notifications']=[];
$model=new Development_model;$model->db=new RepairTestDb;
check($model->complete(37,true,4),'Complete');
check(count($GLOBALS['notifications'])===1,'Deduplicate assigner');
$n=$GLOBALS['notifications'][0];
check($n['touserid']===2&&$n['fromuserid']===3,'Assigner receives actor notification');
check(unserialize($n['additional_data'])===['Repair title','Clicker 3'],'Actual clicker, separate from selected employee');
check($n['link']==='development/view/37','Issue link');
check($model->db->item['completed_by']===4,'Selected completion attribution preserved');
check($model->complete(37,true,4)&&count($GLOBALS['notifications'])===1,'Repeated completion has no duplicate');
check($model->complete(37,false)&&count($GLOBALS['notifications'])===1,'Reopen has no completion notification');
check($model->complete(37,true,4)&&count($GLOBALS['notifications'])===2,'New completion after reopening');
$model->complete(37,false);
$GLOBALS['fail']=true;
check(!$model->complete(37,true,4)&&$model->db->item['status']==='open','Failure rolls back status');
$GLOBALS['fail']=false;$model->db->assignments=[];
check($model->complete(37,true,4),'Creator fallback');
check(end($GLOBALS['notifications'])['touserid']===9,'Creator receives fallback');
echo "PASS: assigner recipient, clicker attribution, selected employee, issue link, deduplication, reopen and rollback\n";
