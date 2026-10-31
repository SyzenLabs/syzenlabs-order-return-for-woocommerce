<?php
// Disposable fixture only. Seeds plugin-owned snapshots; never writes native order tables.
require dirname(__DIR__) . '/tests/bootstrap.php';
if (DB_NAME !== 'syzerma_test_legacy') { throw new RuntimeException('Performance fixture is confined to the legacy disposable DB'); }
wp_set_current_user(1);global $wpdb;
$marker = 'syzerma_performance_fixture';
$existing=(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type='syzerma_return' AND post_excerpt=%s",$marker));
$order_ids=wc_get_orders(array('limit'=>1000,'return'=>'ids','orderby'=>'ID','order'=>'DESC'));
if(!$order_ids){throw new RuntimeException('Create isolated order fixtures first');}
for($n=$existing;$n<10000;$n++){
 $order_id=$order_ids[$n%count($order_ids)];$status=$n<9000?'rejected':'pending';$date=gmdate('Y-m-d H:i:s',time()-($n%365)*DAY_IN_SECONDS);
 $wpdb->insert($wpdb->posts,array('post_type'=>'syzerma_return','post_status'=>'syzerma_'.$status,'post_author'=>1,'post_title'=>'Return '.$order_id.' Customer '.($n%100),'post_content'=>'Performance customer note','post_excerpt'=>$marker,'post_date'=>$date,'post_date_gmt'=>$date,'post_modified'=>$date,'post_modified_gmt'=>$date,'comment_status'=>'closed','ping_status'=>'closed','post_content_filtered'=>''));$id=(int)$wpdb->insert_id;
 $data=array('id'=>$id,'order_id'=>$order_id,'customer_id'=>1,'currency'=>'USD','reason_id'=>'wrong-size','reason_label'=>'Wrong size','customer_name'=>'Fixture customer '.($n%100),'customer_email'=>'fixture-'.($n%100).'@example.test','status'=>$status,'version'=>1,'created_at'=>strtotime($date.' UTC'),'updated_at'=>strtotime($date.' UTC'),'physical_resolution'=>$status==='rejected'?'released':'reserved','refund_id'=>0,'resolution'=>'');
 $wpdb->insert($wpdb->postmeta,array('post_id'=>$id,'meta_key'=>'_syzerma_data','meta_value'=>maybe_serialize($data)));$wpdb->insert($wpdb->postmeta,array('post_id'=>$id,'meta_key'=>'_syzerma_order_id','meta_value'=>$order_id));
 $wpdb->insert($wpdb->prefix.'syzerma_items',array('return_id'=>$id,'order_id'=>$order_id,'order_item_id'=>100000+$n,'product_id'=>0,'variation_id'=>0,'quantity'=>2,'name'=>'Relaxed Tailored Linen Shirt — long fixture product name','sku'=>'LIN-BLU-M','quoted_total'=>'60','refunded_total'=>'0','tax_map'=>'{"1":"6"}'));
}
$results=array('fixture_returns'=>10000,'storage'=>'legacy','order_read_method'=>'SQL classified by native order-table or shop_order reference','samples'=>array());
foreach(array(5,20,100) as $size){for($sample=0;$sample<3;$sample++){
 wp_cache_flush();$queries=array();$capture=static function($sql)use(&$queries){$queries[]=$sql;return $sql;};add_filter('query',$capture);$start=microtime(true);$page=(new Syzerma\Storage\ReturnRepository())->query(new Syzerma\Domain\ReturnQuery(array('per_page'=>$size)));$elapsed=microtime(true)-$start;remove_filter('query',$capture);
 $results['samples'][]=array('page_size'=>$size,'returned'=>count($page->getItems()),'total'=>$page->getTotal(),'queries'=>count($queries),'native_order_queries'=>count(array_filter($queries,static function($sql){return (bool)preg_match('/shop_order|wc_orders|woocommerce_order_items/i',$sql);})),'ms'=>round($elapsed*1000,2));
}}
$results['item_index_plan']=$wpdb->get_results('EXPLAIN SELECT * FROM '.$wpdb->prefix.'syzerma_items WHERE return_id IN ('.implode(',',array_map(static function($r){return $r->getId();},$page->getItems())).')',ARRAY_A);
echo wp_json_encode($results,JSON_PRETTY_PRINT).PHP_EOL;
