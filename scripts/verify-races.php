<?php
require dirname(__DIR__).'/tests/bootstrap.php';
if(DB_NAME!=='syzerma_test_legacy'){exit(1);}
$rows=json_decode(file_get_contents(getenv('HOME').'/.cache/syzerma-order-return-tests/extended.json'),true);$result=array();
foreach(array('race_submit','race_staff','race_refund') as $kind){$row=$rows[$kind];$returns=(new Syzerma\Storage\ReturnRepository())->forOrder($row['order_id']);if(count($returns)!==1){throw new RuntimeException('Duplicate reservation');}$r=$returns[0];$refunds=wc_get_order($row['order_id'])->get_refunds();if($kind==='race_refund' && (count($refunds)!==1 || $r->getRefundId()!==$refunds[0]->get_id())){throw new RuntimeException('Duplicate or unlinked refund');}$result[$kind]=array('returns'=>count($returns),'status'=>$r->getStatus(),'wc_refunds'=>count($refunds));}echo wp_json_encode($result,JSON_PRETTY_PRINT).PHP_EOL;
