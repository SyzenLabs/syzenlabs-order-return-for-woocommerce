<?php
namespace Syzerma\Tests;
use Syzerma\Admin\Actions;
use Syzerma\Admin\Detail;
class AdminQueueTest extends TestCase {
 public function test_staff_detail_preserves_private_notes_and_refuses_customers():void {
  $this->requireClass(Detail::class);$r=$this->request();(new \Syzerma\Returns\Workflow())->note($r->getId(),1,'STAFF ONLY');
  $view=(new Detail())->view($r->getId(),1);$this->assertIsArray($view);$this->assertStringContainsString('STAFF ONLY',wp_json_encode($view['events']));
  $this->assertSame(wc_get_order($r->getOrderId())->get_edit_order_url(),$view['order_url']);
  wp_set_current_user($r->getCustomerId());$this->assertInstanceOf(\WP_Error::class,(new Detail())->view($r->getId(),get_current_user_id()));
  wp_set_current_user(0);$this->assertInstanceOf(\WP_Error::class,(new Detail())->view($r->getId(),0));
 }
 public function test_bulk_allowlist_shared_reason_mixed_results_and_stale_actions():void {
  $this->requireClass(Actions::class);$a=$this->request();$b=$this->request();$repo=new \Syzerma\Storage\ReturnRepository();$b=$repo->update($b,array('status'=>'received'));
  $input=array('nonce'=>wp_create_nonce('syzerma_bulk'),'confirmed'=>'1','bulk_action'=>'approved','returns'=>array($a->getId(),$b->getId()),'versions'=>array($a->getId()=>1,$b->getId()=>$b->getVersion()),'reason'=>'');
  $actions=new Actions();$unconfirmed=$input;unset($unconfirmed['confirmed']);$this->assertInstanceOf(\WP_Error::class,$actions->bulk($unconfirmed,1));$result=$actions->bulk($input,1);$this->assertTrue($result[$a->getId()]['success']);$this->assertFalse($result[$b->getId()]['success']);
  $input['bulk_action']='rejected';$this->assertInstanceOf(\WP_Error::class,$actions->bulk($input,1));
  $input['bulk_action']='refunded';$this->assertInstanceOf(\WP_Error::class,$actions->bulk($input,1));
  $this->assertInstanceOf(\WP_Error::class,$actions->command(array('return_id'=>$a->getId(),'target'=>'received','version'=>1,'nonce'=>wp_create_nonce('syzerma_action_'.$a->getId().'_received')),1));
 }
 public function test_staff_queue_is_bounded_filtered_sorted_and_search_is_literal():void {
  do_action('rest_api_init');
  $get=static function(array $filters) { $request=new \WP_REST_Request('GET','/syzerma/v1/admin/returns'); $request->set_query_params($filters); return rest_get_server()->dispatch($request); };
  $order=$this->order();$a=$this->request($order);$b=$this->request($order);$c=$this->request($order);$repo=new \Syzerma\Storage\ReturnRepository();$repo->update($b,array('status'=>'approved'));
  $response=$get(array('order_id'=>$order->get_id(),'per_page'=>2,'orderby'=>'ID','order'=>'ASC'));
  $this->assertSame(200,$response->get_status());$page=$response->get_data();
  $this->assertCount(2,$page['items']);$this->assertSame(3,$page['total']);$this->assertSame($a->getId(),$page['items'][0]['id']);
  $this->assertSame(1,$get(array('order_id'=>$order->get_id(),'status'=>'approved'))->get_data()['total']);
  $this->assertSame(0,$get(array('search'=>"%' OR 1=1 --"))->get_data()['total']);
  wp_set_current_user($order->get_customer_id());$this->assertContains($get(array())->get_status(),array(401,403));
 }
}
