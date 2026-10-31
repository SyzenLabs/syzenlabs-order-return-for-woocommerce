<?php
namespace Syzerma\Tests;
use Syzerma\Refunds\RefundCalculator;
use Syzerma\Refunds\RefundService;
use Syzerma\Refunds\Reconciler;
class RefundRecoveryTest extends TestCase {
 protected function setUp():void{parent::setUp();require_once dirname(__DIR__).'/Fixtures/TestGateway.php';}
 private function fixture(){ $o=$this->order();$o->set_payment_method('syzerma_test');$o->save();$r=$this->request($o);$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$g=new TestGateway();WC()->payment_gateways()->payment_gateways[$g->id]=$g;return array($r,$g); }
 public function test_stale_preview_after_an_unrelated_wc_refund_never_calls_gateway():void {
  $this->requireClass(RefundService::class);list($r,$g)=$this->fixture();$q=(new RefundCalculator())->quote($r,array());
  wc_create_refund(array('order_id'=>$r->getOrderId(),'amount'=>1,'refund_payment'=>false));
  $result=(new RefundService())->execute($r->getId(),$q,'gateway',false,1,wp_generate_uuid4());$this->assertInstanceOf(\WP_Error::class,$result);$this->assertCount(0,$g->calls);$this->assertSame('received',(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getStatus());
 }
 public function test_unknown_gateway_result_holds_order_and_blocks_all_retries():void {
  $this->requireClass(RefundService::class);list($r,$g)=$this->fixture();$g->outcome='timeout';$q=(new RefundCalculator())->quote($r,array());$s=new RefundService();
  $this->assertInstanceOf(\WP_Error::class,$s->execute($r->getId(),$q,'gateway',false,1,wp_generate_uuid4()));
  $op=(new \Syzerma\Storage\OperationStore())->active($r->getOrderId());$this->assertSame('uncertain',$op->getState());
  $this->assertSame('received',(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getStatus());
  $this->assertInstanceOf(\WP_Error::class,$s->execute($r->getId(),$q->confirmManual(),'manual',false,1,wp_generate_uuid4()));$this->assertCount(1,$g->calls);
  $this->assertInstanceOf(\WP_Error::class,(new Reconciler())->link($op->getId(),999999,1,'gateway-confirmed'));
 }
 public function test_confirmed_payment_with_local_finalization_failure_is_linked_without_new_payment():void {
  $this->requireClass(RefundService::class);list($r,$g)=$this->fixture();$q=(new RefundCalculator())->quote($r,array());global $wpdb;
  $filter=static function($sql)use($wpdb){return strpos($sql,'INSERT INTO `'.$wpdb->prefix.'syzerma_log`')!==false?'INSERT INTO syzerma_missing_table VALUES(1)':$sql;};
  add_filter('query',$filter);$old=$wpdb->suppress_errors(true);$result=(new RefundService())->execute($r->getId(),$q,'gateway',false,1,wp_generate_uuid4());remove_filter('query',$filter);$wpdb->suppress_errors($old);
  $this->assertInstanceOf(\WP_Error::class,$result);$op=(new \Syzerma\Storage\OperationStore())->active($r->getOrderId());$this->assertSame('uncertain',$op->getState());$this->assertSame('received',(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getStatus());
  $refunds=wc_get_order($r->getOrderId())->get_refunds();$this->assertCount(1,$refunds);$linked=(new Reconciler())->link($op->getId(),$refunds[0]->get_id(),1,'gateway-confirmed');$this->assertNotInstanceOf(\WP_Error::class,$linked);$this->assertCount(1,$g->calls);$this->assertSame('refunded',(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getStatus());
 }
 public function test_stale_financial_claim_becomes_uncertain_and_nonfinancial_claim_can_recover():void {
  $this->requireClass(RefundService::class);global $wpdb;$store=new \Syzerma\Storage\OperationStore();$o=$this->order();$op=$store->begin($o->get_id(),wp_generate_uuid4(),'refund',array());
  $wpdb->update($wpdb->prefix.'syzerma_operations',array('updated_at'=>gmdate('Y-m-d H:i:s',time()-3600)),array('id'=>$op->getId()));
  $this->assertSame('uncertain',$store->active($o->get_id())->getState());
  $other=$this->order();$submission=$store->begin($other->get_id(),wp_generate_uuid4(),'submit',array());$wpdb->update($wpdb->prefix.'syzerma_operations',array('updated_at'=>gmdate('Y-m-d H:i:s',time()-3600)),array('id'=>$submission->getId()));
  $this->assertNull($store->active($other->get_id()));$this->assertSame('failed',$store->find($submission->getId())->getState());
 }

 public function test_deleted_confirmed_refund_requires_verified_record_repair():void {
  $this->requireClass(RefundService::class);list($r,$g)=$this->fixture();$q=(new RefundCalculator())->quote($r,array());$result=(new RefundService())->execute($r->getId(),$q,'gateway',false,1,wp_generate_uuid4());$this->assertNotInstanceOf(\WP_Error::class,$result);wc_get_order($result->getRefundId())->delete(true);
  $op=(new \Syzerma\Storage\OperationStore())->active($r->getOrderId());$this->assertInstanceOf(\WP_Error::class,(new Reconciler())->releaseNoPayment($op->getId(),1,true));
  $replacement=wc_create_refund(array('order_id'=>$r->getOrderId(),'amount'=>$q->getTotal(),'line_items'=>$q->getLines(),'refund_payment'=>false,'restock_items'=>false));
  $linked=(new Reconciler())->link($op->getId(),$replacement->get_id(),1,'manual-confirmed');$this->assertNotInstanceOf(\WP_Error::class,$linked);$this->assertSame($replacement->get_id(),(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getRefundId());$this->assertCount(1,$g->calls);
 }

}
