<?php
namespace Syzerma\Tests;

class AdminRestTest extends TestCase {
 private function dispatch($method, $path, $params = array()) {
  $request = new \WP_REST_Request($method, '/syzerma/v1/admin/' . $path);
  if ('GET' === $method) { $request->set_query_params($params); } else { $request->set_body_params($params); }
  return rest_get_server()->dispatch($request);
 }
 protected function setUp(): void {
  parent::setUp();
  do_action('rest_api_init');
 }
 public function test_staff_routes_deny_customers_and_anonymous_users(): void {
  $return = $this->request();
  foreach (array(0, $return->getCustomerId()) as $actor) {
   wp_set_current_user($actor);
   foreach (array(array('GET','bootstrap'),array('GET','returns'),array('GET','returns/'.$return->getId()),array('POST','returns/'.$return->getId().'/actions'),array('POST','bulk'),array('POST','settings')) as $route) {
    $this->assertContains($this->dispatch($route[0],$route[1])->get_status(),array(401,403));
   }
  }
 }
 public function test_queue_is_bounded_and_search_is_literal(): void {
  $r=$this->request();
  $response=$this->dispatch('GET','returns',array('order_id'=>$r->getOrderId(),'per_page'=>1));
  $this->assertSame(200,$response->get_status());
  $this->assertCount(1,$response->get_data()['items']);
  $this->assertSame($r->getId(),$response->get_data()['items'][0]['id']);
  $this->assertSame(0,$this->dispatch('GET','returns',array('search'=>"%' OR 1=1 --"))->get_data()['total']);
  $this->assertSame(400,$this->dispatch('GET','returns',array('search'=>array('bad')))->get_status());
  $this->assertSame(400,$this->dispatch('GET','returns',array('per_page'=>500))->get_status());
  $this->assertSame(404,$this->dispatch('GET','returns/999999999')->get_status());
 }
 public function test_actions_keep_versions_and_private_notes(): void {
  $r=$this->request();$path='returns/'.$r->getId().'/actions';
  $this->assertSame(200,$this->dispatch('POST',$path,array('target'=>'approved','version'=>1))->get_status());
  $this->assertSame(409,$this->dispatch('POST',$path,array('target'=>'received','version'=>1))->get_status());
  $this->assertSame(400,$this->dispatch('POST',$path,array('target'=>'refunded','version'=>2))->get_status());
  $this->assertSame(200,$this->dispatch('POST',$path,array('target'=>'note','note'=>'REST PRIVATE NOTE'))->get_status());
  $detail=$this->dispatch('GET','returns/'.$r->getId())->get_data();
  $this->assertStringContainsString('REST PRIVATE NOTE',wp_json_encode($detail['events']));
  $this->assertSame(400,$this->dispatch('POST',$path,array('target'=>'note','note'=>array('bad')))->get_status());
 }
 public function test_settings_validate_and_bulk_requires_confirmation(): void {
  $before=(new \Syzerma\Settings\Settings())->get();
  $this->assertSame(400,$this->dispatch('POST','settings',array('days'=>0))->get_status());
  $this->assertSame($before,(new \Syzerma\Settings\Settings())->get());
  $this->assertSame(400,$this->dispatch('POST','settings',array('address'=>array('bad')))->get_status());
  $this->assertSame(400,$this->dispatch('POST','settings',array('statuses'=>array()))->get_status());
  $r=$this->request();
  $input=array('bulk_action'=>'approved','returns'=>array($r->getId()),'versions'=>array($r->getId()=>1));
  $this->assertSame(400,$this->dispatch('POST','bulk',$input)->get_status());
  $input['confirmed']='1';
  $this->assertTrue($this->dispatch('POST','bulk',$input)->get_data()[$r->getId()]['success']);
 }
}
