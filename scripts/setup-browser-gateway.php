<?php
require dirname(__DIR__) . '/tests/bootstrap.php';
if (0 !== strpos(DB_NAME,'syzerma_test_')) {exit(1);}
$directory=ABSPATH.'wp-content/mu-plugins';wp_mkdir_p($directory);
$fixture=dirname(__DIR__).'/tests/Fixtures/TestGateway.php';
$code='<?php' . "\n" . 'if (0 !== strpos(DB_NAME, "syzerma_test_")) { return; }' . "\n";
$code.='define("SYZERMA_BROWSER_TESTS", true); add_filter("pre_wp_mail", "__return_true"); add_filter("action_scheduler_allow_async_request_runner", "__return_false");' . "\n";
$code.='add_filter("woocommerce_payment_gateways", static function($gateways) { require_once ' . var_export($fixture,true) . '; $g=new \\Syzerma\\Tests\\TestGateway(); $g->outcome=get_option("syzerma_test_gateway_outcome","success"); $gateways[]=$g; return $gateways; });';
file_put_contents($directory.'/syzerma-isolated-gateway.php',$code);
$fixture_data=json_decode(file_get_contents(getenv('HOME').'/.cache/syzerma-order-return-tests/browser.json'),true);
$order=wc_get_order((new Syzerma\Storage\ReturnRepository())->find((int)$fixture_data['return_id'])->getOrderId());$order->set_payment_method('syzerma_test');$order->save();
update_option('syzerma_test_gateway_calls',0);update_option('syzerma_test_gateway_outcome','success');
echo 'Isolated browser gateway ready.'.PHP_EOL;
