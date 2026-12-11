<?php
/** Disposable fixtures for source and extracted-package browser checks. */
require __DIR__.'/browser-runtime.php';
wp_set_current_user(1);
$repo=new Syzerma\Storage\ReturnRepository();
$fixtures=array();
$customer=get_user_by('login','alex-browser');
if (!$customer) { throw new RuntimeException('Run scripts/browser-fixtures.php first for this disposable site'); }
(new Syzerma\Settings\Settings())->save(array('days'=>30,'basis'=>'created','statuses'=>array('completed'),'uploads'=>true,'address'=>"Acme Returns\n123 Market Street\nAustin, TX 78701",'instructions'=>'<p>Please send the approved products to our return address and include your return ID.</p>'));
$gateway_fixture=dirname(__DIR__).'/tests/Fixtures/TestGateway.php';
$mu=ABSPATH.'wp-content/mu-plugins';wp_mkdir_p($mu);
$gateway_code='<?php' . "\n" . 'if (0 !== strpos(DB_NAME, "syzerma_test_")) { return; }' . "\n";
$gateway_code.='if (!defined("SYZERMA_BROWSER_TESTS")) { define("SYZERMA_BROWSER_TESTS",true); } add_filter("pre_wp_mail","__return_true"); add_filter("action_scheduler_allow_async_request_runner","__return_false");' . "\n";
$gateway_code.='add_filter("woocommerce_payment_gateways",static function($gateways){ require_once '.var_export($gateway_fixture,true).'; $gateway=new \\Syzerma\\Tests\\TestGateway(); $gateway->outcome=get_option("syzerma_test_gateway_outcome","success"); $gateways[]=$gateway; return $gateways; });';
file_put_contents($mu.'/syzerma-isolated-gateway.php',$gateway_code);
$names=array('Alex Morgan','Sarah Jenkins','Marcus Vance','Chloe Bennett','David Wu','Olivia James','Taylor Reed','Jordan Lee');
$products=array('Relaxed Tailored Linen Shirt','Linen Summer Dress','Wool Trench Coat','Knit Cardigan','Slim Oxford Shirt','Cotton Poplin Blouse','Cotton T-Shirt','Merino Wool Sweater');
$cases=array('pending','approved','received','refunded','completed','rejected','bulk','reject','no_refund','manual','partial','uncertain','notification','sample_1','sample_2','sample_3','sample_4','sample_5','sample_6','sample_7');
foreach ($cases as $index=>$key) {
 $person=$index%count($names);$order=wc_create_order(array('customer_id'=>$customer->ID));
 $parts=explode(' ',$names[$person]);
 $order->set_billing_first_name($parts[0]);$order->set_billing_last_name($parts[1]);$order->set_billing_email(strtolower($parts[0]).'@example.test');
 $product=new WC_Product_Simple();$product->set_name($products[$person]);$product->set_regular_price(60);$product->save();
 $item=new WC_Order_Item_Product();$item->set_product($product);$item->set_quantity(1);$item->set_subtotal(60);$item->set_total(60);$item->set_taxes(array('total'=>array(1=>6),'subtotal'=>array(1=>6)));$order->add_item($item);
 $order->set_payment_method('syzerma_test');$order->set_status('completed');$order->set_total(66);$order->save();
 $return=$repo->create(new Syzerma\Domain\CreateReturn(array('order_id'=>$order->get_id(),'customer_id'=>$customer->ID,'customer_name'=>$names[$person],'customer_email'=>$order->get_billing_email(),'currency'=>$order->get_currency(),'reason_id'=>'wrong-size','reason_label'=>'Wrong size','notes'=>'The fit was a little larger than expected. The item is unworn and in its original packaging.','items'=>array(array('order_item_id'=>$item->get_id(),'product_id'=>$product->get_id(),'variation_id'=>0,'quantity'=>1,'name'=>$product->get_name(),'sku'=>'LIN-BLU-M','quoted_total'=>60,'taxes'=>array(1=>6))))));
 if(is_wp_error($return)){throw new RuntimeException($return->get_error_message());}
 $status=in_array($key,array('approved','received','refunded','completed','rejected'),true)?$key:(in_array($key,array('no_refund','manual','partial','uncertain'),true)?'received':'pending');
 if ('pending'!==$status) { $return=$repo->update($return,array('status'=>$status)); }
 if ('partial'===$key) { $refund=wc_create_refund(array('order_id'=>$order->get_id(),'amount'=>30,'refund_payment'=>false));if(is_wp_error($refund)){throw new RuntimeException($refund->get_error_message());} }
 $fixtures[$key]=array('id'=>$return->getId(),'display_id'=>$return->getDisplayId(),'order_id'=>$order->get_id(),'item_id'=>$item->get_id());
}
$storage=new Syzerma\Photos\PhotoStorage();
$image=$browser_cache.'/browser-photo.png';
if (is_file($image)) {
 $staged=$storage->stage(array(array('tmp_name'=>$image,'name'=>'evidence.png','size'=>filesize($image),'error'=>UPLOAD_ERR_OK)));
 if (is_wp_error($staged)) { throw new RuntimeException($staged->get_error_message()); }
 $result=$storage->attach($fixtures['pending']['id'],$staged);
 if (is_wp_error($result)) { throw new RuntimeException($result->get_error_message()); }
}
update_option('syzerma_test_gateway_calls',0);update_option('syzerma_test_gateway_outcome','success');
$destination=$browser_cache.('zip'===$browser_mode?'/admin-browser-zip.json':'/admin-browser.json');
file_put_contents($destination,wp_json_encode($fixtures));chmod($destination,0600);
echo 'React admin fixtures ready in the disposable '.$browser_mode.' database.'.PHP_EOL;
