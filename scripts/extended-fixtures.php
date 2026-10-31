<?php
require dirname(__DIR__).'/tests/bootstrap.php';
if (DB_NAME!=='syzerma_test_legacy'){exit(1);}
$f=json_decode(file_get_contents(getenv('HOME').'/.cache/syzerma-order-return-tests/browser.json'),true);$rows=array();
$staff=get_user_by('login','second-browser-admin');if(!$staff){$id=wp_create_user('second-browser-admin',wp_generate_password(),'second-staff@example.test');$staff=get_user_by('id',$id);}$staff->set_role('shop_manager');
foreach(array('reject','manual','partial','no_refund','uncertain','race_submit','race_staff','race_refund') as $kind){
 $source=wc_get_order($f['order_id']);$o=wc_create_order(array('customer_id'=>$source->get_customer_id()));$o->set_billing_first_name('Alex');$o->set_billing_email('alex-browser@example.test');$o->set_status('completed');$o->set_payment_method('syzerma_test');
 foreach($source->get_items() as $original){$item=clone $original;$item->set_id(0);$item->set_order_id($o->get_id());$o->add_item($item);break;}$o->set_total(66);$o->save();$items=array_keys($o->get_items());
 $row=array('order_id'=>$o->get_id(),'customer_id'=>$o->get_customer_id(),'item_id'=>$items[0],'staff1'=>$f['browser-admin']['id'],'staff2'=>$staff->ID,'foreign'=>$f['other-browser']['id']);
 if($kind!=='race_submit'){
  wp_set_current_user($o->get_customer_id());$r=(new Syzerma\Returns\RequestService())->submit($o->get_customer_id(),array('order_id'=>$o->get_id(),'nonce'=>wp_create_nonce('syzerma_submit_'.$o->get_id()),'items'=>$items,'reason'=>'wrong-size','notes'=>'Extended browser journey'),array(),wp_generate_uuid4());
  if(is_wp_error($r)){throw new RuntimeException($r->get_error_message());}
  wp_set_current_user($row['staff1']);if(!in_array($kind,array('reject','race_staff'),true)){foreach(array('approved','received') as $target){$r=(new Syzerma\Returns\Workflow())->transition($r->getId(),$target,$row['staff1'],array(),$r->getVersion());if(is_wp_error($r)){throw new RuntimeException($r->get_error_message());}}}
  if($kind==='partial'){wc_create_refund(array('order_id'=>$o->get_id(),'amount'=>30,'refund_payment'=>false));}
  $row['return_id']=$r->getId();$row['version']=$r->getVersion();
 }
 $rows[$kind]=$row;
}
file_put_contents(getenv('HOME').'/.cache/syzerma-order-return-tests/extended.json',wp_json_encode($rows));echo 'Extended disposable journeys prepared.'.PHP_EOL;
