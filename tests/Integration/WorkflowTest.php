<?php
namespace Syzerma\Tests;
use Syzerma\Returns\Workflow;
use Syzerma\Storage\ReturnRepository;
use Syzerma\Settings\Settings;
class WorkflowTest extends TestCase {
 protected function setUp():void {parent::setUp();delete_option('syzerma_settings');}
 public function test_transition_matrix_requires_resolutions_and_never_generic_refunds():void {
  $this->requireClass(Workflow::class);$repo=new ReturnRepository();$workflow=new Workflow();
  $allowed=array('pending'=>array('approved','rejected'),'approved'=>array('received'),'received'=>array('completed'),'refunded'=>array('completed'),'rejected'=>array(),'completed'=>array());
  foreach($allowed as $from=>$targets){foreach(ReturnRepository::statuses() as $to){
   $r=$this->request();$r=$repo->update($r,array('status'=>$from,'refund_id'=>0));
   $result=$workflow->transition($r->getId(),$to,1,array('reason'=>'Not eligible','resolution'=>'Resolved without payment'),$r->getVersion());
   if(in_array($to,$targets,true)){$this->assertNotInstanceOf(\WP_Error::class,$result,"$from to $to");$this->assertSame($to,$result->getStatus());}
   else{$this->assertInstanceOf(\WP_Error::class,$result,"$from to $to");}
  }}
  $r=$this->request();$this->assertInstanceOf(\WP_Error::class,$workflow->transition($r->getId(),'rejected',1,array(),1));
  $r=$repo->update($r,array('status'=>'received'));$this->assertInstanceOf(\WP_Error::class,$workflow->transition($r->getId(),'completed',1,array(),$r->getVersion()));
 }
 public function test_replay_stale_versions_snapshot_and_private_notes():void {
  $this->requireClass(Workflow::class);$repo=new ReturnRepository();$w=new Workflow();$r=$this->request();
  (new Settings())->save(array('address'=>'Merchant Address','instructions'=>'<p>Send to our store.</p>'));
  $context=array('key'=>wp_generate_uuid4());$approved=$w->transition($r->getId(),'approved',1,$context,1);
  $this->assertSame('Merchant Address',$approved->get('address'));
  $this->assertSame($approved->getVersion(),$w->transition($r->getId(),'approved',1,$context,1)->getVersion());
  $this->assertCount(2,$repo->events($r->getId()));
  $this->assertInstanceOf(\WP_Error::class,$w->transition($r->getId(),'received',1,array(),1));
  $this->assertNotInstanceOf(\WP_Error::class,$w->note($r->getId(),1,'Staff secret'));
  $this->assertStringNotContainsString('Staff secret',wp_json_encode($repo->events($r->getId(),true)));
  $received=$w->transition($r->getId(),'received',1,array(),$approved->getVersion());
  $closed=$w->transition($r->getId(),'completed',1,array('resolution'=>'Replacement handled by support.'),$received->getVersion());
  $this->assertSame('consumed',$closed->get('physical_resolution'));
  $this->assertSame(0,$closed->getRefundId());
  $this->assertSame('Replacement handled by support.',$closed->getResolution());
 }
 public function test_subscriber_cannot_transition_or_add_notes():void {
  $this->requireClass(Workflow::class);$r=$this->request();wp_set_current_user($r->getCustomerId());
  $this->assertInstanceOf(\WP_Error::class,(new Workflow())->transition($r->getId(),'approved',$r->getCustomerId(),array(),1));
  $this->assertInstanceOf(\WP_Error::class,(new Workflow())->note($r->getId(),$r->getCustomerId(),'secret'));
 }
}
