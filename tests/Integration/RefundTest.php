<?php
namespace Syzerma\Tests;
use Syzerma\Refunds\RefundCalculator;
use Syzerma\Refunds\RefundService;
class RefundTest extends TestCase {
 protected function setUp():void{parent::setUp();delete_option('syzerma_settings');require_once dirname(__DIR__).'/Fixtures/TestGateway.php';}
 private function received($currency='USD'){
  $o=$this->order();$o->set_currency($currency);$o->set_payment_method('syzerma_test');$o->save();$r=$this->request($o);return (new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));
 }
 public function test_historical_partial_money_tax_and_currency_limits():void {
  $this->requireClass(RefundCalculator::class);$r=$this->received();$id=$r->getItems()[0]['order_item_id'];$c=new RefundCalculator();
  $q=$c->quote($r,array($id=>'30.00'));$this->assertNotInstanceOf(\WP_Error::class,$q);$this->assertSame('33.00',$q->getTotal());$this->assertSame('3.00',$q->getLines()[$id]['refund_tax'][1]);$this->assertSame(2.0,$q->getLines()[$id]['qty']);
  $p=wc_get_product($r->getItems()[0]['product_id']);$p->set_regular_price(900);$p->save();$p->delete(true);
  $this->assertSame('66.00',$c->quote($r,array())->getTotal());
  foreach(array('-1','61','0','not-money','1e2') as $amount){$this->assertInstanceOf(\WP_Error::class,$c->quote($r,array($id=>$amount)));}
  $j=$this->received('JPY');$jid=$j->getItems()[0]['order_item_id'];$this->assertSame('33',$c->quote($j,array($jid=>'30'))->getTotal());
  $k=$this->received('KWD');$kid=$k->getItems()[0]['order_item_id'];$this->assertSame('33.550',$c->quote($k,array($kid=>'30.500'))->getTotal());
 }
 public function test_native_manual_refund_requires_confirmation_and_replays_without_restocking_twice():void {
  $this->requireClass(RefundService::class);$r=$this->received();$g=new TestGateway();WC()->payment_gateways()->payment_gateways[$g->id]=$g;$q=(new RefundCalculator())->quote($r,array());$s=new RefundService();
  $this->assertInstanceOf(\WP_Error::class,$s->execute($r->getId(),$q,'manual',true,1,wp_generate_uuid4()));
  $key=wp_generate_uuid4();$q=$q->confirmManual();$result=$s->execute($r->getId(),$q,'manual',false,1,$key);$this->assertNotInstanceOf(\WP_Error::class,$result);
  $refund=wc_get_order($result->getRefundId());$this->assertInstanceOf(\WC_Order_Refund::class,$refund);$this->assertFalse($refund->get_refunded_payment());$this->assertSame('66.00',$refund->get_amount());$this->assertCount(0,$g->calls);
  $this->assertSame($result->getRefundId(),$s->execute($r->getId(),$q,'manual',false,1,$key)->getRefundId());
  $this->assertSame('refunded',(new \Syzerma\Storage\ReturnRepository())->find($r->getId())->getStatus());
 }
 public function test_gateway_refund_is_explicit_once_and_identity_precedes_first_save():void {
  $this->requireClass(RefundService::class);$r=$this->received();$g=new TestGateway();WC()->payment_gateways()->payment_gateways[$g->id]=$g;$q=(new RefundCalculator())->quote($r,array());$first=array();
  $watch=static function($obj)use(&$first,$r){if($obj instanceof \WC_Order_Refund && $obj->get_parent_id()===$r->getOrderId()&&!$obj->get_id()){$first[]=(int)$obj->get_meta('_syzerma_operation_id');}};
  add_action('woocommerce_before_order_refund_object_save',$watch,100);$key=wp_generate_uuid4();$s=new RefundService();$result=$s->execute($r->getId(),$q,'gateway',false,1,$key);remove_action('woocommerce_before_order_refund_object_save',$watch,100);
  $this->assertNotInstanceOf(\WP_Error::class,$result);$this->assertCount(1,$g->calls);$this->assertNotEmpty($first);$this->assertGreaterThan(0,$first[0]);
  $this->assertTrue(wc_get_order($result->getRefundId())->get_refunded_payment());$this->assertSame($r->getId(),(int)wc_get_order($result->getRefundId())->get_meta('_syzerma_return_id'));
  $s->execute($r->getId(),$q,'gateway',false,1,$key);$this->assertCount(1,$g->calls);
 }
 public function test_discounted_multi_rate_zero_rate_and_prior_amount_only_refunds():void {
  $this->requireClass(RefundCalculator::class);$o=$this->order();$items=$o->get_items();$item=reset($items);$item->set_subtotal('100');$item->set_total('40');$item->set_taxes(array('total'=>array(1=>'4',2=>'2',3=>'0'),'subtotal'=>array(1=>'10',2=>'5',3=>'0')));$item->save();$o->set_total('46');$o->set_prices_include_tax(true);$o->save();$r=$this->request(wc_get_order($o->get_id()));$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));
  $q=(new RefundCalculator())->quote($r,array($item->get_id()=>'20'));$this->assertSame('23.00',$q->getTotal());$this->assertSame(array(1=>'2.00',2=>'1.00',3=>'0.00'),$q->getLines()[$item->get_id()]['refund_tax']);
  wc_create_refund(array('order_id'=>$o->get_id(),'amount'=>'5','refund_payment'=>false));
  $this->assertInstanceOf(\WP_Error::class,(new RefundCalculator())->quote($r,array()));
  $this->assertSame('23.00',(new RefundCalculator())->quote($r,array($item->get_id()=>'20'))->getTotal());
 }
 public function test_explicit_restock_runs_once_and_deleted_refund_blocks_replay():void {
  $this->requireClass(RefundService::class);$r=$this->received();$item=wc_get_order($r->getOrderId())->get_item($r->getItems()[0]['order_item_id']);$p=$item->get_product();$p->set_manage_stock(true);$p->set_stock_quantity(8);$p->save();$item->update_meta_data('_reduced_stock',2);$item->save();
  $q=(new RefundCalculator())->quote($r,array())->confirmManual();$key=wp_generate_uuid4();$s=new RefundService();$result=$s->execute($r->getId(),$q,'manual',true,1,$key);$this->assertNotInstanceOf(\WP_Error::class,$result);$this->assertSame(10,wc_get_product($p->get_id())->get_stock_quantity());
  $s->execute($r->getId(),$q,'manual',true,1,$key);$this->assertSame(10,wc_get_product($p->get_id())->get_stock_quantity());
  wc_get_order($result->getRefundId())->delete(true);$this->assertInstanceOf(\WP_Error::class,$s->execute($r->getId(),$q,'manual',true,1,$key));$this->assertSame('uncertain',(new \Syzerma\Storage\OperationStore())->active($r->getOrderId())->getState());
 }
 public function test_unsupported_gateway_is_a_known_preflight_failure():void {
  $this->requireClass(RefundService::class);$r=$this->received();$g=new TestGateway();$g->supports=array('products');WC()->payment_gateways()->payment_gateways[$g->id]=$g;$q=(new RefundCalculator())->quote($r,array());
  $this->assertInstanceOf(\WP_Error::class,(new RefundService())->execute($r->getId(),$q,'gateway',false,1,wp_generate_uuid4()));$this->assertCount(0,$g->calls);$this->assertNull((new \Syzerma\Storage\OperationStore())->active($r->getOrderId()));
 }

}
