<?php
namespace Syzerma\Tests;
use Syzerma\Settings\PolicyGenerator;
class PolicyTest extends TestCase {
 public function test_policy_is_settings_derived_draft_and_reuses_edited_published_page():void {
  $this->requireClass(PolicyGenerator::class);delete_option('syzerma_policy_page_id');(new \Syzerma\Settings\Settings())->save(array('days'=>17,'address'=>'Acme Returns Address','instructions'=>'<p>Contact our shop first.</p>'));
  $generator=new PolicyGenerator();$id=$generator->generate(1);$this->assertIsInt($id);$this->assertSame('draft',get_post_status($id));$this->assertStringContainsString('17',get_post($id)->post_content);$this->assertStringContainsString('Acme Returns Address',get_post($id)->post_content);
  wp_update_post(array('ID'=>$id,'post_content'=>'Merchant edited policy','post_status'=>'publish'));$this->assertSame($id,$generator->generate(1));$this->assertSame('Merchant edited policy',get_post($id)->post_content);$this->assertSame('publish',get_post_status($id));
 }
 public function test_customer_cannot_generate_or_publish_a_policy():void {
  $this->requireClass(PolicyGenerator::class);$o=$this->order();wp_set_current_user($o->get_customer_id());$this->assertInstanceOf(\WP_Error::class,(new PolicyGenerator())->generate(get_current_user_id()));
 }
}
