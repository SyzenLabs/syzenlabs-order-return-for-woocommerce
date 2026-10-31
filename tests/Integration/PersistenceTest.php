<?php
namespace Syzerma\Tests;
use Syzerma\Installer;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Storage\OperationStore;
use Syzerma\Domain\CreateReturn;

class PersistenceTest extends TestCase {
 public function test_schema_is_idempotent_private_transactional_and_uses_site_prefix(): void {
  $this->requireClass(ReturnRepository::class); Installer::activate(); Installer::activate();
  global $wpdb;
  $this->assertSame('syrt_', $wpdb->prefix);
  foreach (array('items','log','operations') as $table) {
   $row=$wpdb->get_row($wpdb->prepare('SHOW TABLE STATUS WHERE Name=%s', $wpdb->prefix.'syzerma_'.$table));
   $this->assertSame('InnoDB', $row->Engine);
  }
  $cpt=get_post_type_object('syzerma_return'); $this->assertFalse($cpt->public); $this->assertFalse($cpt->show_in_rest);
 }
 public function test_request_items_and_event_persist_together_and_find_is_private(): void {
  $this->requireClass(ReturnRepository::class); $order=$this->order(); $items=$order->get_items(); $item=reset($items);
  $repo=new ReturnRepository();
  $return=$repo->create(new CreateReturn(array('order_id'=>$order->get_id(),'customer_id'=>$order->get_customer_id(),'currency'=>'USD','reason_id'=>'wrong-size','reason_label'=>'Wrong size','notes'=>'Please review','items'=>array(array('order_item_id'=>$item->get_id(),'product_id'=>$item->get_product_id(),'variation_id'=>0,'quantity'=>2,'name'=>$item->get_name(),'sku'=>'','quoted_total'=>'60','taxes'=>array(1=>'6'))))));
  $this->assertNotWPError($return); $found=$repo->find($return->getId());
  $this->assertSame('pending',$found->getStatus()); $this->assertSame(2,(int)$found->getItems()[0]['quantity']);
  $this->assertCount(1,$repo->events($return->getId(),true));
  $this->assertNull($repo->find($order->get_id()));
 }
 public function test_failed_item_write_leaves_no_request_or_event(): void {
  $this->requireClass(ReturnRepository::class); global $wpdb;
  $before=(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='syzerma_return'");
  $filter=static function($sql) use($wpdb){return strpos($sql,'INSERT INTO `'.$wpdb->prefix.'syzerma_items`')!==false ? 'INSERT INTO syzerma_missing_table VALUES (1)' : $sql;};
  add_filter('query',$filter);$old=$wpdb->suppress_errors(true);
  $result=(new ReturnRepository())->create(new CreateReturn(array('order_id'=>999,'customer_id'=>1,'items'=>array(array('order_item_id'=>99,'quantity'=>1,'name'=>'shirt','quoted_total'=>5,'taxes'=>array())))));
  remove_filter('query',$filter);$wpdb->suppress_errors($old);
  $this->assertInstanceOf(\WP_Error::class,$result);
  $this->assertSame($before,(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='syzerma_return'"));
 }
 public function test_operation_replay_and_active_order_claim(): void {
  $this->requireClass(OperationStore::class);
  $store=new OperationStore();$key=wp_generate_uuid4();$order=$this->order();
  $a=$store->begin($order->get_id(),$key,'submit',array('owner'=>1));$this->assertNotWPError($a);
  $b=$store->begin($order->get_id(),$key,'submit',array('owner'=>1));$this->assertSame($a->getId(),$b->getId());
  $this->assertInstanceOf(\WP_Error::class,$store->begin($order->get_id(),wp_generate_uuid4(),'refund',array()));
  $store->finish($a->getId(),'succeeded',array('return_id'=>123));
  $this->assertSame('succeeded',$store->begin($order->get_id(),$key,'submit',array('owner'=>1))->getState());
  $this->assertInstanceOf(\WP_Error::class,$store->begin($order->get_id(),$key,'submit',array('owner'=>2)));
 }
 private function assertNotWPError($value):void { $this->assertNotInstanceOf(\WP_Error::class,$value,is_wp_error($value)?$value->get_error_message():''); }
}
