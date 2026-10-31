<?php
namespace Syzerma\Tests;
use Syzerma\Settings\Settings;
use Syzerma\Returns\Eligibility;
class EligibilityTest extends TestCase {
 protected function setUp():void {parent::setUp();delete_option('syzerma_settings');}
 public function test_inclusive_window_and_missing_delivery_basis():void {
  $this->requireClass(Eligibility::class);$order=$this->order();$order->set_date_created(1700000000);$order->save();
  $s=new Settings();$repo=new \Syzerma\Storage\ReturnRepository();
  $a=new Eligibility($s,$repo,static function(){return 1702592000;});$b=new Eligibility($s,$repo,static function(){return 1702592001;});
  $this->assertTrue($a->evaluate($order,$order->get_customer_id())->isEligible());
  $this->assertFalse($b->evaluate($order,$order->get_customer_id())->isEligible());
  $s->save(array('basis'=>'delivered'));$this->assertFalse($a->evaluate($order,$order->get_customer_id())->isEligible());
  $order->update_meta_data('_syzerma_delivered_at',1700000000);$order->save();$this->assertTrue($a->evaluate($order,$order->get_customer_id())->isEligible());
 }
 public function test_ownership_status_deleted_products_and_parent_exclusion():void {
  $this->requireClass(Eligibility::class);$e=new Eligibility();$order=$this->order();$owner=$order->get_customer_id();
  $this->assertFalse($e->evaluate($order,0)->isEligible());$this->assertFalse($e->evaluate($order,$owner+10)->isEligible());
  foreach(array('pending','cancelled','failed','on-hold') as $status){$order->set_status($status);$this->assertFalse($e->evaluate($order,$owner)->isEligible());}
  $order->set_status('completed');$items=$order->get_items();$item=reset($items);$p=$item->get_product();$p->update_meta_data('_syzerma_not_returnable','yes');$p->save();
  $this->assertFalse($e->evaluate($order,$owner)->isEligible());$p->delete(true);$this->assertFalse($e->evaluate($order,$owner)->isEligible());
 }
 public function test_reservations_and_linked_refunds_are_not_subtracted_twice():void {
  $this->requireClass(Eligibility::class);$order=$this->order();$items=$order->get_items();$item=reset($items);$id=$item->get_id();
  $repo=new \Syzerma\Storage\ReturnRepository();$return=$repo->create(new \Syzerma\Domain\CreateReturn(array('order_id'=>$order->get_id(),'customer_id'=>$order->get_customer_id(),'items'=>array(array('order_item_id'=>$id,'quantity'=>2,'name'=>'shirt','quoted_total'=>60,'taxes'=>array(1=>6))))));
  $this->assertFalse((new Eligibility())->evaluate($order,$order->get_customer_id())->isEligible());
  $repo->update($return,array('status'=>'rejected','physical_resolution'=>'released'));
  $this->assertSame(2,(int)(new Eligibility())->evaluate($order,$order->get_customer_id())->getItems()[$id]['remaining']);
  $refund=wc_create_refund(array('order_id'=>$order->get_id(),'amount'=>33,'refund_payment'=>false,'line_items'=>array($id=>array('qty'=>1,'refund_total'=>30,'refund_tax'=>array(1=>3)))));
  $this->assertNotInstanceOf(\WP_Error::class,$refund);
  $this->assertSame(1,(int)(new Eligibility())->evaluate(wc_get_order($order->get_id()),$order->get_customer_id())->getItems()[$id]['remaining']);
 }
}
