<?php
namespace Syzerma\Tests;
class PerformanceTest extends TestCase {
 public function test_queue_select_queries_do_not_grow_per_return_row():void {
  $order=$this->order();for($i=0;$i<25;$i++){$this->request($order);}
  $repo=new \Syzerma\Storage\ReturnRepository();$counts=array();
  foreach(array(5,20) as $size){wp_cache_flush();$sql=array();$capture=static function($query)use(&$sql){if(stripos(ltrim($query),'SELECT')===0){$sql[]=$query;}return $query;};add_filter('query',$capture);try{$page=$repo->query(new \Syzerma\Domain\ReturnQuery(array('order_id'=>$order->get_id(),'per_page'=>$size)));}finally{remove_filter('query',$capture);}$this->assertCount($size,$page->getItems());$counts[$size]=count($sql);}
  $this->assertLessThanOrEqual($counts[5]+3,$counts[20],'Queue queries must be batched instead of one post/meta/item read per row. Actual: '.wp_json_encode($counts));
 }
}
