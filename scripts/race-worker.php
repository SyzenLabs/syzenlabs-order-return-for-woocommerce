<?php
require dirname(__DIR__).'/tests/bootstrap.php';
if(DB_NAME!=='syzerma_test_legacy'){exit(1);}
$rows=json_decode(file_get_contents(getenv('HOME').'/.cache/syzerma-order-return-tests/extended.json'),true);$kind=$argv[1];$row=$rows[$kind];$actor=(int)$argv[2];wp_set_current_user($actor);$until=(float)$argv[3];while(microtime(true)<$until){usleep(10000);}
if($kind==='race_submit'){$result=(new Syzerma\Returns\RequestService())->submit($actor,array('order_id'=>$row['order_id'],'nonce'=>wp_create_nonce('syzerma_submit_'.$row['order_id']),'items'=>array($row['item_id']),'reason'=>'wrong-size','notes'=>'Concurrent submission'),array(),$argv[4]);}
elseif($kind==='race_staff'){$result=(new Syzerma\Returns\Workflow())->transition($row['return_id'],$argv[4],$actor,array('reason'=>'Concurrent staff rejection'),$row['version']);}
else{$r=(new Syzerma\Storage\ReturnRepository())->find($row['return_id']);$q=(new Syzerma\Refunds\RefundCalculator())->quote($r,array());$result=is_wp_error($q)?$q:(new Syzerma\Refunds\RefundService())->execute($r->getId(),$q->confirmManual(),'manual',false,$actor,$argv[4]);}
echo wp_json_encode(is_wp_error($result)?array('error'=>$result->get_error_code()):array('success'=>true,'id'=>$result instanceof Syzerma\Domain\RefundResult?$result->getRefundId():$result->getId())).PHP_EOL;
