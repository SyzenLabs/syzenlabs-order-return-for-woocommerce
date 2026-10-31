<?php
if ('zip' === getenv('SYZERMA_TEST_MODE')) { require getenv('HOME').'/.cache/syzerma-order-return-tests/config-zip.php'; add_filter('pre_wp_mail','__return_true'); } else { require dirname(__DIR__) . '/tests/bootstrap.php'; }
if (0 !== strpos(DB_NAME, 'syzerma_test_')) { exit(1); }
$credentials = array();
foreach (array('browser-admin' => 'administrator', 'alex-browser' => 'customer', 'other-browser' => 'customer') as $login => $role) {
 $user = get_user_by('login', $login); $password = wp_generate_password(30, false);
 if (!$user) { $id = wp_create_user($login, $password, $login.'@example.test'); $user = get_user_by('id', $id); } else { wp_set_password($password, $user->ID); }
 $user->set_role($role); $credentials[$login] = array('id'=>$user->ID, 'password'=>$password);
}
$order = wc_create_order(array('customer_id'=>$credentials['alex-browser']['id']));
$order->set_billing_first_name('Alex');$order->set_billing_last_name('Morgan');$order->set_billing_email('alex.morgan@example.com');
foreach (array(array('Relaxed Tailored Linen Shirt','LIN-BLU-M',2,60,6),array('Straight-Leg Selvedge Jeans','JEA-IND-32',1,70,7)) as $row) {
 $product = new WC_Product_Simple();$product->set_name($row[0]);$product->set_sku($row[1].'-'.$order->get_id());$product->set_regular_price($row[3]/$row[2]);$product->save();
 $item=new WC_Order_Item_Product();$item->set_product($product);$item->set_quantity($row[2]);$item->set_total($row[3]);$item->set_subtotal($row[3]);$item->set_taxes(array('total'=>array(1=>$row[4]),'subtotal'=>array(1=>$row[4])));$order->add_item($item);
}
$shipping=new WC_Order_Item_Shipping();$shipping->set_method_title('Standard shipping');$shipping->set_total(5);$order->add_item($shipping);
$order->set_status('completed');$order->set_date_created(time()-3*DAY_IN_SECONDS);$order->set_total(148);$order->save();
$credentials['order_id']=$order->get_id();$credentials['base']=home_url();
$file=getenv('HOME').'/.cache/syzerma-order-return-tests/'.('zip'===getenv('SYZERMA_TEST_MODE')?'browser-zip.json':'browser.json');
file_put_contents($file,wp_json_encode($credentials));chmod($file,0600);
update_option('permalink_structure','/%postname%/');(new Syzerma\Frontend\AccountEndpoint())->endpoint();flush_rewrite_rules(false);
(new Syzerma\Settings\Settings())->save(array('days'=>30,'basis'=>'created','address'=>"Acme Returns\n123 Market Street\nAustin, TX 78701\nUnited States",'instructions'=>'<p>Send the approved products to the return address. Include your return ID.</p>'));
$image=imagecreatetruecolor(120,80);imagepng($image,getenv('HOME').'/.cache/syzerma-order-return-tests/browser-photo.png');imagedestroy($image);
echo 'Browser fixture ready, isolated order '.$order->get_id().PHP_EOL;
