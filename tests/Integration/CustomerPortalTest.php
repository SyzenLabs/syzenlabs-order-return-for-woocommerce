<?php
namespace Syzerma\Tests;
use Syzerma\Returns\RequestService;
use Syzerma\Frontend\AccountEndpoint;
use Syzerma\Frontend\OrderAction;
class CustomerPortalTest extends TestCase {
 protected function setUp():void{parent::setUp();delete_option('syzerma_settings');}
 private function input(\WC_Order $order):array {
  return array('order_id'=>$order->get_id(),'items'=>array_keys($order->get_items()),'reason'=>'wrong-size','notes'=>'Please review','nonce'=>wp_create_nonce('syzerma_submit_'.$order->get_id()));
 }
 public function test_whole_line_submission_replays_and_does_not_duplicate_reservations():void {
  $this->requireClass(RequestService::class);$o=$this->order();wp_set_current_user($o->get_customer_id());$input=$this->input($o);$key=wp_generate_uuid4();$service=new RequestService();
  $r=$service->submit($o->get_customer_id(),$input,array(),$key);$this->assertNotInstanceOf(\WP_Error::class,$r);$this->assertSame('pending',$r->getStatus());$this->assertSame(2,(int)$r->getItems()[0]['quantity']);$this->assertSame('60.00000000',$r->getItems()[0]['quoted_total']);
  $again=$service->submit($o->get_customer_id(),$input,array(),$key);$this->assertSame($r->getId(),$again->getId());
  $this->assertInstanceOf(\WP_Error::class,$service->submit($o->get_customer_id(),$input,array(),wp_generate_uuid4()));
  $this->assertCount(1,(new \Syzerma\Storage\ReturnRepository())->events($r->getId()));
 }
 public function test_nonce_reason_notes_quantities_foreign_items_and_ownership_are_checked():void {
  $this->requireClass(RequestService::class);$o=$this->order();$other=$this->order();wp_set_current_user($o->get_customer_id());$service=new RequestService();$input=$this->input($o);
  foreach(array(array('nonce'=>''),array('reason'=>'retired'),array('notes'=>str_repeat('x',5001)),array('items'=>array()),array('items'=>array_keys($other->get_items())),array('quantities'=>array(1)),array('items'=>array('1 OR 1=1'))) as $change){$this->assertInstanceOf(\WP_Error::class,$service->submit($o->get_customer_id(),array_merge($input,$change),array(),wp_generate_uuid4()));}
  wp_set_current_user(1);$this->assertInstanceOf(\WP_Error::class,$service->submit($o->get_customer_id(),$input,array(),wp_generate_uuid4()));
  wp_set_current_user(0);$this->assertInstanceOf(\WP_Error::class,$service->submit(0,$input,array(),wp_generate_uuid4()));
 }
 public function test_owner_only_public_detail_and_order_action():void {
  $this->requireClass(AccountEndpoint::class);$o=$this->order();$r=$this->request($o);$w=new \Syzerma\Returns\Workflow();$w->note($r->getId(),1,'INTERNAL SECRET');
  wp_set_current_user($o->get_customer_id());$portal=new AccountEndpoint();$view=$portal->view($r->getId(),get_current_user_id());
  $this->assertIsArray($view);$this->assertSame('2',$view['items'][0]['quantity']);$this->assertStringNotContainsString('INTERNAL SECRET',wp_json_encode($view));$this->assertArrayNotHasKey('address',$view);
  wp_set_current_user(1);$this->assertInstanceOf(\WP_Error::class,$portal->view($r->getId(),1));
  $o=$this->order();wp_set_current_user($o->get_customer_id());$actions=(new OrderAction())->actions(array(),$o);$this->assertArrayHasKey('syzerma_return',$actions);
  $o->set_status('cancelled');$this->assertArrayNotHasKey('syzerma_return',(new OrderAction())->actions(array(),$o));
 }
 public function test_custom_endpoint_is_recognized_by_woocommerce_conditionals():void {
  global $wp;$saved=$wp->query_vars;$wp->query_vars['returns']='';
  try{$this->assertTrue(is_wc_endpoint_url('returns'));}finally{$wp->query_vars=$saved;}
 }

}
