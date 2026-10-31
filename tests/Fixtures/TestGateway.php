<?php
namespace Syzerma\Tests;
final class TestGateway extends \WC_Payment_Gateway {
 public $calls=array();public $outcome='success';
 public function __construct(){ $this->id='syzerma_test';$this->title='Isolated test gateway';$this->supports=array('products','refunds'); }
 public function process_refund($order_id,$amount=null,$reason=''){
  if(defined('SYZERMA_BROWSER_TESTS')){update_option('syzerma_test_gateway_calls',(int)get_option('syzerma_test_gateway_calls',0)+1);}
  $this->calls[]=array('order_id'=>$order_id,'amount'=>$amount,'reason'=>$reason);
  if($this->outcome==='timeout'){throw new \RuntimeException('Simulated timeout after possible gateway payment');}
  if($this->outcome==='failed'){return new \WP_Error('declined','Simulated gateway decline');}
  return true;
 }
}
