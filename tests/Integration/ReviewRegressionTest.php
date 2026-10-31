<?php
namespace Syzerma\Tests;
class ReviewRegressionTest extends TestCase {
 public function test_ordinary_editor_cannot_read_modify_or_delete_returns_through_xmlrpc():void {
  foreach(array('editor','customer') as $role){
  wp_set_current_user(1);$r=$this->request();$password=wp_generate_password();$login='return-core-'.wp_generate_password(8,false);$id=wp_create_user($login,$password,$login.'@example.test');$user=get_user_by('id',$id);$user->set_role($role);
  require_once ABSPATH.'wp-admin/includes/post.php';require_once ABSPATH.WPINC.'/class-IXR.php';require_once ABSPATH.WPINC.'/class-wp-xmlrpc-server.php';$server=new \wp_xmlrpc_server();
  $results=array($server->wp_getPost(array(1,$login,$password,$r->getId())),$server->wp_getPosts(array(1,$login,$password,array('post_type'=>'syzerma_return'))),$server->wp_editPost(array(1,$login,$password,$r->getId(),array('post_title'=>'Unauthorized generic edit'))),$server->wp_deletePost(array(1,$login,$password,$r->getId())));
  foreach($results as $result){$this->assertInstanceOf(\IXR_Error::class,$result);$this->assertContains($result->code,array(401,403));}
  wp_set_current_user(1);$this->assertFalse(current_user_can('edit_post',$r->getId()));$this->assertNotInstanceOf(\WP_Error::class,(new \Syzerma\Admin\Detail())->view($r->getId(),1));
  }
 }
 public function test_staff_transition_reloads_state_committed_between_initial_read_and_mutex():void {
  global $wpdb;$r=$this->request();$repo=new \Syzerma\Storage\ReturnRepository();$repo->find($r->getId());$changed=false;
  $interleave=static function($sql)use(&$changed,$r,$wpdb){if(!$changed && strpos($sql,'SELECT GET_LOCK(')!==false){$changed=true;$other=new \wpdb(DB_USER,DB_PASSWORD,DB_NAME,DB_HOST);$meta=maybe_unserialize($other->get_var($other->prepare("SELECT meta_value FROM {$wpdb->postmeta} WHERE post_id=%d AND meta_key='_syzerma_data'",$r->getId())));$meta['status']='approved';$meta['version']=2;$meta['instructions']='Approved by the first worker';$other->update($wpdb->postmeta,array('meta_value'=>maybe_serialize($meta)),array('post_id'=>$r->getId(),'meta_key'=>'_syzerma_data'));$other->update($wpdb->posts,array('post_status'=>'syzerma_approved'),array('ID'=>$r->getId()));$other->close();}return $sql;};
  add_filter('query',$interleave);try{$result=(new \Syzerma\Returns\Workflow())->transition($r->getId(),'rejected',1,array('reason'=>'Delayed second decision'),1);}finally{remove_filter('query',$interleave);}
  $this->assertTrue($changed);$this->assertInstanceOf(\WP_Error::class,$result);$this->assertSame('stale',$result->get_error_code());clean_post_cache($r->getId());$this->assertSame('approved',$repo->find($r->getId())->getStatus());
 }
 public function test_amount_entry_remains_available_when_maximum_quote_exceeds_order_balance():void {
  $r=$this->request();$repo=new \Syzerma\Storage\ReturnRepository();$r=$repo->update($r,array('status'=>'received'));wc_create_refund(array('order_id'=>$r->getOrderId(),'amount'=>30,'refund_payment'=>false));$this->assertInstanceOf(\WP_Error::class,(new \Syzerma\Refunds\RefundCalculator())->quote($r,array()));
  $view=(new \Syzerma\Admin\Detail())->view($r->getId(),1);ob_start();(new \Syzerma\Admin\RefundPanel())->render($view);$html=ob_get_clean();$this->assertStringContainsString('name="amounts[',$html);$this->assertStringContainsString('Preview refund',$html);$id=$r->getItems()[0]['order_item_id'];$this->assertNotInstanceOf(\WP_Error::class,(new \Syzerma\Refunds\RefundCalculator())->quote($r,array($id=>'20')));
 }
 public function test_native_manual_error_after_stock_mutation_keeps_a_reconciliation_hold():void {
  $r=$this->request();$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$item=wc_get_order($r->getOrderId())->get_item($r->getItems()[0]['order_item_id']);$product=$item->get_product();$product->set_manage_stock(true);$product->set_stock_quantity(8);$product->save();$item->update_meta_data('_reduced_stock',2);$item->save();
  $q=(new \Syzerma\Refunds\RefundCalculator())->quote($r,array())->confirmManual();$fail=static function(){throw new \RuntimeException('Injected failure after native stock increase');};add_filter('woocommerce_refund_restock_note',$fail);
  try{$result=(new \Syzerma\Refunds\RefundService())->execute($r->getId(),$q,'manual',true,1,wp_generate_uuid4());}finally{remove_filter('woocommerce_refund_restock_note',$fail);}
  $this->assertInstanceOf(\WP_Error::class,$result);$this->assertSame(10,wc_get_product($product->get_id())->get_stock_quantity());$op=(new \Syzerma\Storage\OperationStore())->active($r->getOrderId());$this->assertNotNull($op);$this->assertSame('uncertain',$op->getState());
  $this->assertInstanceOf(\WP_Error::class,(new \Syzerma\Refunds\RefundService())->execute($r->getId(),$q,'manual',true,1,wp_generate_uuid4()));$this->assertSame(10,wc_get_product($product->get_id())->get_stock_quantity());$this->assertInstanceOf(\WP_Error::class,(new \Syzerma\Refunds\Reconciler())->releaseNoPayment($op->getId(),1,true));
 }
 public function test_new_notes_on_anonymized_terminal_returns_are_requeued_and_repeated_erasure_is_safe():void {
  $r=$this->request();$repo=new \Syzerma\Storage\ReturnRepository();$r=$repo->update($r,array('status'=>'completed'));$p=new \Syzerma\Privacy\Privacy();$this->assertTrue($p->anonymize($r->getId()));$this->assertTrue($p->anonymize($r->getId()));
  $this->assertTrue((new \Syzerma\Returns\Workflow())->note($r->getId(),1,'New private personal information'));$this->assertFalse((bool)get_post_meta($r->getId(),'_syzerma_anonymized',true));$this->age($r->getId());delete_option('syzerma_retention_cursor');$p->cleanup();$this->assertStringNotContainsString('New private personal information',wp_json_encode($repo->events($r->getId())));
 }
 private function age(int $id):void {global $wpdb;$old=time()-181*DAY_IN_SECONDS;$wpdb->update($wpdb->posts,array('post_modified_gmt'=>gmdate('Y-m-d H:i:s',$old)),array('ID'=>$id));$data=get_post_meta($id,'_syzerma_data',true);$data['updated_at']=$old;(new \Syzerma\Storage\ReturnRepository())->saveData($id,$data);clean_post_cache($id);}
 public function test_zero_decimal_zero_tax_native_refund_finalizes_and_matches():void {
  require_once dirname(__DIR__).'/Fixtures/TestGateway.php';$o=$this->order();$o->set_currency('JPY');$o->set_payment_method('syzerma_test');foreach($o->get_items() as $item){$item->set_taxes(array('total'=>array(7=>'0'),'subtotal'=>array(7=>'0')));$item->save();}$o->set_total(60);$o->save();$r=$this->request(wc_get_order($o->get_id()));$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$gateway=new TestGateway();WC()->payment_gateways()->payment_gateways[$gateway->id]=$gateway;
  $q=(new \Syzerma\Refunds\RefundCalculator())->quote($r,array());$result=(new \Syzerma\Refunds\RefundService())->execute($r->getId(),$q,'gateway',false,1,wp_generate_uuid4());$this->assertNotInstanceOf(\WP_Error::class,$result,is_wp_error($result)?$result->get_error_message():'');$refund=wc_get_order($result->getRefundId());$items=$refund->get_items();$this->assertArrayHasKey(7,reset($items)->get_taxes()['total']);$this->assertSame('refunded',(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getStatus());$this->assertCount(1,$gateway->calls);
 }
 public function test_crash_after_claim_insert_has_complete_identity_and_recoverable_payload():void {
  global $wpdb;$r=$this->request();$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$q=(new \Syzerma\Refunds\RefundCalculator())->quote($r,array())->confirmManual();$fired=false;
  $crash=static function($sql)use(&$fired,$wpdb){if(!$fired && strpos($sql,'SELECT * FROM '.$wpdb->prefix.'syzerma_operations WHERE id=')!==false){$fired=true;throw new \RuntimeException('Worker interrupted immediately after durable insert');}return $sql;};add_filter('query',$crash);try{$result=(new \Syzerma\Refunds\RefundService())->execute($r->getId(),$q,'manual',false,1,wp_generate_uuid4());}finally{remove_filter('query',$crash);}
  $this->assertTrue($fired);$this->assertInstanceOf(\WP_Error::class,$result);$store=new \Syzerma\Storage\OperationStore();$op=$store->active($r->getOrderId());$this->assertSame($r->getId(),$op->getResult()['return_id']??0);$this->assertSame($r->getId(),(int)$op->get('return_id'));$this->assertNotEmpty($op->getResult()['lines']);$this->assertTrue((new \Syzerma\Refunds\Reconciler())->releaseNoPayment($op->getId(),1,true));$this->assertNull($store->active($r->getOrderId()));
 }
 public function test_retention_cursor_passes_a_full_protected_batch():void {
  delete_option('syzerma_settings');delete_option('syzerma_retention_cursor');$repo=new \Syzerma\Storage\ReturnRepository();$held=$this->order();
  $created=array();for($i=0;$i<100;$i++){$r=$this->request($held);$r=$repo->update($r,array('status'=>'completed'));$this->age($r->getId());$created[]=$r->getId();}$hold=(new \Syzerma\Storage\OperationStore())->begin($held->get_id(),wp_generate_uuid4(),'refund',array());
  $target=$this->request();$target=$repo->update($target,array('status'=>'completed'));$this->age($target->getId());$p=new \Syzerma\Privacy\Privacy();try{$p->cleanup();$p->cleanup();$this->assertSame('',$repo->find($target->getId())->get('notes'));}finally{(new \Syzerma\Storage\OperationStore())->finish($hold->getId(),'failed',array());foreach($created as $id){$p->anonymize($id);}$p->anonymize($target->getId());delete_option('syzerma_retention_cursor');}
 }

 public function test_financial_quote_ignores_native_order_state_cached_before_another_worker_commit():void {
  $r=$this->request();$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$c=new \Syzerma\Refunds\RefundCalculator();$this->assertNotInstanceOf(\WP_Error::class,$c->quote($r,array()));
  $mode=getenv('SYZERMA_TEST_MODE') ?: 'legacy';$config=getenv('HOME').'/.cache/syzerma-order-return-tests/config-'.$mode.'.php';$code='require '.var_export($config,true).'; $o=wc_get_order('.$r->getOrderId().');$o->set_currency("JPY");$o->save();';$output=array();exec(escapeshellarg(PHP_BINARY).' -r '.escapeshellarg($code).' 2>&1',$output,$exit);$this->assertSame(0,$exit,implode("\n",$output));$this->assertInstanceOf(\WP_Error::class,$c->quote($r,array()));
 }

}
