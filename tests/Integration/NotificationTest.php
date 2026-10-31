<?php
namespace Syzerma\Tests;
use Syzerma\Notifications\Notifications;
use Syzerma\Notifications\ReturnEmail;
use Syzerma\Domain\ReturnEvent;
class NotificationTest extends TestCase {
 private $mail=array();private $capture;
 protected function setUp():void{parent::setUp();foreach(array('merchant_new','submitted','approved','rejected','received','refunded','completed') as $type){delete_option('woocommerce_syzerma_'.$type.'_settings');}$this->capture=function($pre,$atts){$this->mail[]=$atts;return true;};add_filter('pre_wp_mail',$this->capture,PHP_INT_MAX,2);}
 protected function tearDown():void{remove_filter('pre_wp_mail',$this->capture,PHP_INT_MAX);parent::tearDown();}
 public function test_submitted_sends_two_messages_once_and_excludes_private_content():void {
  $this->requireClass(Notifications::class);$r=$this->request();(new \Syzerma\Returns\Workflow())->note($r->getId(),1,'INTERNAL SECRET');$row=(new \Syzerma\Storage\ReturnRepository())->events($r->getId(),true)[0];$event=new ReturnEvent($row);$n=new Notifications();$n->dispatch($event);$n->dispatch($event);
  $this->assertCount(2,$this->mail);$all=wp_json_encode($this->mail);$this->assertStringContainsString($r->getDisplayId(),$all);$this->assertStringNotContainsString('INTERNAL SECRET',$all);$this->assertStringNotContainsString('syzerma_photo',$all);
  $types=array_filter(WC()->mailer()->get_emails(),static function($e){return strpos($e->id,'syzerma_')===0;});$this->assertCount(7,$types);
 }
 public function test_all_customer_status_messages_html_plain_and_resolution_variants():void {
  $this->requireClass(ReturnEmail::class);$r=$this->request();$repo=new \Syzerma\Storage\ReturnRepository();$repo->update($r,array('address'=>'Acme Returns','instructions'=>'<p>Approved instructions</p>','rejection_reason'=>'Public rejection','resolution'=>'No-refund resolution','refund_mode'=>'manual'));
  $n=new Notifications();$data=$n->publicData($r->getId());
  foreach(array('submitted','approved','rejected','received','refunded','completed') as $type){$email=$n->email($type);$this->assertInstanceOf(\WC_Email::class,$email);$email->prepare($data);$html=$email->get_content_html();$plain=$email->get_content_plain();$this->assertStringContainsString($r->getDisplayId(),$html);$this->assertStringContainsString($r->getDisplayId(),$plain);$this->assertStringNotContainsString('<p>',$plain);}
  $email=$n->email('approved');$email->prepare($data);$this->assertStringContainsString('Acme Returns',$email->get_content_plain());$email=$n->email('rejected');$email->prepare($data);$this->assertStringContainsString('Public rejection',$email->get_content_plain());
  $email=$n->email('completed');$email->prepare($data);$this->assertStringContainsString('No-refund resolution',$email->get_content_plain());
 }
 public function test_disabled_and_failed_delivery_are_persisted_without_rolling_back_return():void {
  $this->requireClass(Notifications::class);$r=$this->request();update_option('woocommerce_syzerma_submitted_settings',array('enabled'=>'no'));$row=(new \Syzerma\Storage\ReturnRepository())->events($r->getId(),true)[0];$n=new Notifications();$n->dispatch(new ReturnEvent($row));$this->assertCount(1,$this->mail);$deliveries=$n->deliveries($r->getId());$this->assertStringContainsString('disabled',wp_json_encode($deliveries));
  $r2=$this->request();update_option('woocommerce_syzerma_submitted_settings',array('enabled'=>'yes'));remove_filter('pre_wp_mail',$this->capture,PHP_INT_MAX);$fail=static function(){return false;};add_filter('pre_wp_mail',$fail,PHP_INT_MAX);$row=(new \Syzerma\Storage\ReturnRepository())->events($r2->getId(),true)[0];$n->dispatch(new ReturnEvent($row));remove_filter('pre_wp_mail',$fail,PHP_INT_MAX);$this->assertStringContainsString('failed',wp_json_encode($n->deliveries($r2->getId())));$this->assertSame('pending',(new \Syzerma\Storage\ReturnRepository())->find($r2->getId())->getStatus());
 }
 public function test_settings_bound_copy_and_allowlist_placeholders():void {
  $this->requireClass(ReturnEmail::class);$email=(new Notifications())->email('submitted');$this->assertStringNotContainsString('<script>',$email->validate_body_field('body','<p>Hello {return_id}</p><script>x</script>'));
  $this->expectException(\Exception::class);$email->validate_body_field('body','{internal_notes}');
 }
 public function test_a_concurrent_winner_of_the_delivery_claim_is_not_sent_twice():void {
  $this->requireClass(Notifications::class);$r=$this->request();$row=(new \Syzerma\Storage\ReturnRepository())->events($r->getId(),true)[0];$injected=false;
  $filter=static function($sql)use(&$injected,$r,$row){
   if(!$injected && strpos($sql,"syzerma_operations WHERE active_order_key='".$r->getOrderId()."'")!==false){$injected=true;(new \Syzerma\Storage\OperationStore())->begin($r->getOrderId(),'notify-'.$row['id'].'-merchant_new','notification',array('event_id'=>(int)$row['id'],'email_type'=>'merchant_new'));}
   return $sql;
  };
  add_filter('query',$filter);try{(new Notifications())->dispatch(new ReturnEvent($row));}finally{remove_filter('query',$filter);}
  $this->assertTrue($injected);$this->assertCount(1,$this->mail,'Only customer acknowledgement may send; another worker already owns the merchant delivery claim.');
 }

 public function test_configured_recipient_subject_heading_body_and_financial_variants():void {
  $this->requireClass(Notifications::class);$r=$this->request();update_option('woocommerce_syzerma_merchant_new_settings',array('enabled'=>'yes','recipient'=>'returns@example.test','subject'=>'New {return_id}','heading'=>'Review {order_number}','body'=>'Hello {customer_name}, {status}.','email_type'=>'plain'));
  $n=new Notifications();$row=(new \Syzerma\Storage\ReturnRepository())->events($r->getId(),true)[0];$n->dispatch(new ReturnEvent($row));$this->assertSame('returns@example.test',$this->mail[0]['to']);$this->assertSame('New '.$r->getDisplayId(),$this->mail[0]['subject']);$this->assertStringContainsString('Hello Alex Morgan, Pending.',$this->mail[0]['message']);$this->assertStringContainsString('Review '.wc_get_order($r->getOrderId())->get_order_number(),$this->mail[0]['message']);
  $data=$n->publicData($r->getId());$data['refund_id']=77;$data['refund_amount']='$33.00';$data['refund_mode']='manual';$email=$n->email('refunded');$email->prepare($data);$this->assertStringContainsString('outside the gateway',$email->get_content_plain());$data['refund_mode']='gateway';$email->prepare($data);$this->assertStringContainsString('gateway refund was confirmed',$email->get_content_plain());$email=$n->email('completed');$email->prepare($data);$this->assertStringContainsString('previously recorded refund is preserved',$email->get_content_plain());
 }

}
