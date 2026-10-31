<?php
namespace Syzerma\Tests;
use Syzerma\Privacy\Privacy;
class PrivacyLifecycleTest extends TestCase {
 private function evidence($r):int{$p=tempnam(sys_get_temp_dir(),'syzerma-privacy-');$image=imagecreatetruecolor(4,4);imagepng($image,$p);imagedestroy($image);$s=new \Syzerma\Photos\PhotoStorage();$staged=$s->stage(array(array('name'=>'evidence.png','tmp_name'=>$p,'error'=>0,'size'=>filesize($p))));unlink($p);return $s->attach($r->getId(),$staged)[0];}
 public function test_export_is_owner_scoped_and_erasure_protects_open_returns_and_wc_orders():void {
  $this->requireClass(Privacy::class);delete_option('syzerma_settings');$repo=new \Syzerma\Storage\ReturnRepository();$login='privacy-one-'.wp_generate_uuid4();$email=$login.'@example.test';$uid=wp_create_user($login,wp_generate_password(),$email);$own=$this->order();$own->set_customer_id($uid);$own->save();$open=$this->request($own);$closed=$this->request($own);$closed=$repo->update($closed,array('status'=>'completed','physical_resolution'=>'consumed'));$photo=$this->evidence($closed);(new \Syzerma\Returns\Workflow())->note($closed->getId(),1,'PRIVATE STAFF DATA');
  $other_order=$this->order();$other_order->set_customer_id(1);$other_order->save();$other=$this->request($other_order);$privacy=new Privacy();$export=$privacy->export($email,1);$json=wp_json_encode($export);$this->assertStringContainsString($closed->getDisplayId(),$json);$this->assertStringContainsString('alex.morgan@example.com',$json);$this->assertStringNotContainsString($other->getDisplayId(),$json);$this->assertStringNotContainsString('PRIVATE STAFF DATA',$json);$this->assertStringNotContainsString(SYZERMA_PRIVATE_UPLOAD_DIR,$json);
  $result=$privacy->erase($email,1);$this->assertTrue($result['items_removed']);$this->assertTrue($result['items_retained']);$this->assertSame('Customer note',$repo->find($open->getId())->get('notes'));$this->assertSame('',$repo->find($closed->getId())->get('notes'));$this->assertSame(0,$repo->find($closed->getId())->getCustomerId());$this->assertNotNull(wc_get_order($closed->getOrderId()));$this->assertFalse(get_metadata_by_mid('post',$photo));
 }
 public function test_terminal_retention_dry_run_then_cleanup_preserves_open_and_held_returns():void {
  $this->requireClass(Privacy::class);delete_option('syzerma_settings');$repo=new \Syzerma\Storage\ReturnRepository();$closed=$this->request();$closed=$repo->update($closed,array('status'=>'completed'));$photo=$this->evidence($closed);$open=$this->request();
  global $wpdb;$old=gmdate('Y-m-d H:i:s',time()-181*DAY_IN_SECONDS);$wpdb->update($wpdb->posts,array('post_modified_gmt'=>$old),array('ID'=>$closed->getId()));$data=get_post_meta($closed->getId(),'_syzerma_data',true);$data['updated_at']=time()-181*DAY_IN_SECONDS;$repo->saveData($closed->getId(),$data);clean_post_cache($closed->getId());
  $p=new Privacy();$dry=$p->cleanup(true);$this->assertContains($closed->getId(),$dry['eligible']);$this->assertSame('Customer note',$repo->find($closed->getId())->get('notes'));$p->cleanup(false);$this->assertSame('',$repo->find($closed->getId())->get('notes'));$this->assertSame('Customer note',$repo->find($open->getId())->get('notes'));$this->assertFalse(get_metadata_by_mid('post',$photo));
 }
 public function test_deactivation_and_default_uninstall_keep_data():void {
  $this->requireClass(Privacy::class);$r=$this->request();\Syzerma\Installer::deactivate();$this->assertNotNull((new \Syzerma\Storage\ReturnRepository())->find($r->getId()));
  $this->requireClass(\Syzerma\Privacy\Uninstaller::class);(new \Syzerma\Settings\Settings())->save(array('delete_data'=>false));\Syzerma\Privacy\Uninstaller::run();$this->assertNotNull((new \Syzerma\Storage\ReturnRepository())->find($r->getId()));
 }
 public function test_erasure_pagination_does_not_skip_rows_after_anonymizing_owners():void {
  $this->requireClass(Privacy::class);$login='privacy-'.wp_generate_uuid4();$email=$login.'@example.test';$uid=wp_create_user($login,wp_generate_password(),$email);$o=$this->order();$o->set_customer_id($uid);$o->save();$ids=array();$repo=new \Syzerma\Storage\ReturnRepository();
  for($i=0;$i<21;$i++){$r=$this->request($o);$repo->update($r,array('status'=>'completed'));$ids[]=$r->getId();}
  $p=new Privacy();$p->erase($email,1);$p->erase($email,2);foreach($ids as $id){$this->assertSame(0,$repo->find($id)->getCustomerId(),'Every page must be erased, including the row that moved after page one.');}
 }

 public function test_failed_file_deletion_is_reported_as_retained():void {
  $this->requireClass(Privacy::class);delete_option('syzerma_settings');$repo=new \Syzerma\Storage\ReturnRepository();$r=$this->request();$r=$repo->update($r,array('status'=>'completed'));$photo=$this->evidence($r);
  $prevent=static function(){return '';};add_filter('wp_delete_file',$prevent);
  try{$this->assertFalse((new Privacy())->anonymize($r->getId()));$this->assertNotFalse(get_metadata_by_mid('post',$photo));}finally{remove_filter('wp_delete_file',$prevent);(new \Syzerma\Photos\PhotoStorage())->delete($photo);}
 }

 public function test_cleanup_respects_the_order_mutex_used_by_financial_commands():void {
  $this->requireClass(Privacy::class);$repo=new \Syzerma\Storage\ReturnRepository();$r=$this->request();$r=$repo->update($r,array('status'=>'completed'));global $wpdb;$second=new \wpdb(DB_USER,DB_PASSWORD,DB_NAME,DB_HOST);$second->set_prefix($wpdb->prefix);$locks=new \Syzerma\Storage\OrderLock($second);$lock=$locks->acquire($r->getOrderId());
  try{$this->assertFalse((new Privacy())->anonymize($r->getId()));$this->assertSame('Customer note',$repo->find($r->getId())->get('notes'));}finally{$locks->release($lock);$second->close();}
 }

 public function test_retention_scrubs_notes_beyond_the_bounded_timeline_view():void {
  $this->requireClass(Privacy::class);$repo=new \Syzerma\Storage\ReturnRepository();$r=$this->request();$r=$repo->update($r,array('status'=>'completed'));
  for($i=0;$i<501;$i++){$repo->appendEvent(new \Syzerma\Domain\ReturnEvent(array('return_id'=>$r->getId(),'event_key'=>'privacy-many-'.$r->getId().'-'.$i,'type'=>'note','actor_type'=>'customer','actor_id'=>$r->getCustomerId(),'visibility'=>'internal','note'=>'PRIVATE HISTORY','payload'=>array('note'=>'PRIVATE PAYLOAD'))));}
  $this->assertTrue((new Privacy())->anonymize($r->getId()));global $wpdb;$this->assertSame(0,(int)$wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM {$wpdb->prefix}syzerma_log WHERE return_id=%d AND (note LIKE '%%PRIVATE%%' OR payload LIKE '%%PRIVATE%%')",$r->getId())));
 }

 public function test_opt_in_uninstall_deletes_only_plugin_owned_data_and_preserves_policy_and_wc_refunds():void {
  $this->requireClass(\Syzerma\Privacy\Uninstaller::class);$r=$this->request();$order=wc_get_order($r->getOrderId());$refund=wc_create_refund(array('order_id'=>$order->get_id(),'amount'=>1,'refund_payment'=>false));$policy=wp_insert_post(array('post_type'=>'page','post_status'=>'draft','post_title'=>'Merchant policy'));update_option('syzerma_policy_page_id',$policy);update_option('unrelated_syzerma_test_option','preserve');(new \Syzerma\Settings\Settings())->save(array('delete_data'=>true));
  try{\Syzerma\Privacy\Uninstaller::run();$this->assertNull((new \Syzerma\Storage\ReturnRepository())->find($r->getId()));$this->assertNotNull(wc_get_order($order->get_id()));$this->assertNotNull(wc_get_order($refund->get_id()));$this->assertNotNull(get_post($policy));$this->assertSame('preserve',get_option('unrelated_syzerma_test_option'));global $wpdb;$this->assertNull($wpdb->get_var($wpdb->prepare('SHOW TABLES LIKE %s',$wpdb->esc_like($wpdb->prefix.'syzerma_items'))));}finally{\Syzerma\Installer::upgrade();(new \Syzerma\Settings\Settings())->save(array('delete_data'=>false));}
 }

}
