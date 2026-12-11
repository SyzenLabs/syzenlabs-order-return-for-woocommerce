<?php
/** Read payment evidence or select a deterministic test-gateway outcome. */
require __DIR__.'/browser-runtime.php';
$outcome=$argv[2] ?? '';
if (''!==$outcome) {
 if (!in_array($outcome,array('success','timeout','failed'),true)) { throw new RuntimeException('Unknown test gateway outcome'); }
 update_option('syzerma_test_gateway_outcome',$outcome);
}
$id=isset($argv[1]) && ctype_digit($argv[1]) ? (int)$argv[1] : 0;
$request=$id ? (new Syzerma\Storage\ReturnRepository())->find($id) : null;
$order=$request ? wc_get_order($request->getOrderId()) : false;
echo wp_json_encode(array(
 'gateway_calls'=>(int)get_option('syzerma_test_gateway_calls',0),
 'status'=>$request ? $request->getStatus() : '',
 'refunded_total'=>$order ? (float)$order->get_total_refunded() : 0,
 'refunds'=>$order ? count($order->get_refunds()) : 0,
 'active_operation'=>$order ? (bool)(new Syzerma\Storage\OperationStore())->active($order->get_id()) : false,
)),PHP_EOL;
