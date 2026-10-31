<?php
namespace Syzerma\Tests;
class CompatibilityTest extends TestCase {
 public function test_direct_runtime_php_requests_exit_without_bootstrapping_wordpress():void {
  foreach(array('src/Admin/Queue.php','src/Notifications/ReturnEmail.php','src/Domain/CreateReturn.php') as $file){$output=array();exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__,2).'/'.$file).' 2>&1',$output,$code);$this->assertSame(0,$code,$file.': '.implode("\n",$output));$this->assertSame(array(),$output);}
 }
 public function test_real_variation_and_parent_exclusions_and_historical_deleted_product_refund_quote():void {
  delete_option('syzerma_settings');$existing=$this->order();$parent=new \WC_Product_Variable();$parent->set_name('Variable linen shirt');$parent->save();$variation=new \WC_Product_Variation();$variation->set_parent_id($parent->get_id());$variation->set_regular_price(30);$variation->set_attributes(array('size'=>'M'));$variation->save();
  $order=wc_create_order(array('customer_id'=>$existing->get_customer_id()));$order->add_product($variation,2);$order->set_status('completed');$order->set_total(60);$order->save();$e=new \Syzerma\Returns\Eligibility();$this->assertTrue($e->evaluate($order,$order->get_customer_id())->isEligible());
  $parent->update_meta_data('_syzerma_not_returnable','yes');$parent->save();$this->assertFalse($e->evaluate($order,$order->get_customer_id())->isEligible());$parent->update_meta_data('_syzerma_not_returnable','no');$parent->save();$variation->update_meta_data('_syzerma_not_returnable','yes');$variation->save();$this->assertFalse($e->evaluate($order,$order->get_customer_id())->isEligible());
  $variation->update_meta_data('_syzerma_not_returnable','no');$variation->save();$r=$this->request($order);$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$variation->delete(true);$this->assertFalse($e->evaluate($order,$order->get_customer_id())->isEligible());$this->assertSame('60.00',(new \Syzerma\Refunds\RefundCalculator())->quote($r,array())->getTotal());
 }
 public function test_refund_calculator_rejects_malformed_line_keys():void {
  $r=$this->request();$r=(new \Syzerma\Storage\ReturnRepository())->update($r,array('status'=>'received'));$id=$r->getItems()[0]['order_item_id'];$this->assertInstanceOf(\WP_Error::class,(new \Syzerma\Refunds\RefundCalculator())->quote($r,array($id.'junk'=>'1')));
 }
 public function test_matrix_uses_the_requested_order_storage_without_sync():void {
  $mode=getenv('SYZERMA_TEST_MODE') ?: 'legacy';
  $this->assertSame($mode==='hpos',\Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled());
  $this->assertSame('no',get_option('woocommerce_custom_orders_table_data_sync_enabled','no'));
 }

 public function test_schema_failure_is_visible_to_staff_and_upgrade_recovers():void {
  global $wpdb;$table=$wpdb->prefix.'syzerma_items';$backup=$table.'_upgrade_probe';
  $wpdb->query("RENAME TABLE `$table` TO `$backup`");update_option('syzerma_schema_version','1');
  $block=static function($sql)use($table){return stripos($sql,'CREATE TABLE '.$table)!==false?'INVALID SCHEMA PROBE':$sql;};
  $old=$wpdb->suppress_errors(true);add_filter('query',$block);
  try{\Syzerma\Installer::upgrade();$this->assertSame('1',get_option('syzerma_schema_version'));$this->assertFalse(\Syzerma\Installer::ready());wp_set_current_user(1);ob_start();\Syzerma\Plugin::instance()->storageNotice();$html=ob_get_clean();$this->assertStringContainsString('storage setup failed',$html);}
  finally{remove_filter('query',$block);$wpdb->suppress_errors($old);$wpdb->query("RENAME TABLE `$backup` TO `$table`");\Syzerma\Installer::upgrade();}
  $this->assertTrue(\Syzerma\Installer::ready());$this->assertSame('2',get_option('syzerma_schema_version'));
 }
 public function test_hpos_support_is_declared_after_matrix_verification():void {
  $file=file_get_contents(SYZERMA_FILE);$this->assertStringContainsString("declare_compatibility( 'custom_order_tables', __FILE__, true )",$file);
 }

}
