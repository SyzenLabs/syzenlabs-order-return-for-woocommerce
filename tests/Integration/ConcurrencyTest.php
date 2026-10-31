<?php
namespace Syzerma\Tests;
use Syzerma\Storage\OrderLock;
class ConcurrencyTest extends TestCase {
 public function test_two_database_connections_cannot_both_hold_an_order_lock():void {
  $this->requireClass(OrderLock::class);global $wpdb;
  $second=new \wpdb(DB_USER,DB_PASSWORD,DB_NAME,DB_HOST);$second->set_prefix($wpdb->prefix);
  $one=new OrderLock($wpdb);$two=new OrderLock($second);$order=$this->order();
  $lock=$one->acquire($order->get_id());$this->assertNotInstanceOf(\WP_Error::class,$lock);
  try {$this->assertInstanceOf(\WP_Error::class,$two->acquire($order->get_id()));}finally{$one->release($lock);}
  $lock=$two->acquire($order->get_id());$this->assertNotInstanceOf(\WP_Error::class,$lock);$two->release($lock);$second->close();
 }
}
