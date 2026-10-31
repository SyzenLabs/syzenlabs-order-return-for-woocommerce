<?php
namespace Syzerma\Tests;
class PhotoCleanupReviewTest extends TestCase {
 public function test_orphan_cleanup_eventually_moves_past_one_thousand_live_files():void {
  $root=getenv('HOME').'/.cache/syzerma-order-return-tests/orphan-cursor-'.wp_generate_uuid4();$s=new \Syzerma\Photos\PhotoStorage($root);$this->assertTrue($s->available());$posts=array();$tokens=array();
  try{
   for($i=0;$i<1010;$i++){$token=bin2hex(random_bytes(24)).'.png';file_put_contents($root.'/'.$token,'Synthetic private test bytes');touch($root.'/'.$token,time()-2*DAY_IN_SECONDS);$tokens[]=$token;}
   $ordered=array();foreach(new \DirectoryIterator($root) as $entry){if(in_array($entry->getFilename(),$tokens,true)){$ordered[]=$entry->getFilename();}}$orphan=end($ordered);$post=0;$n=0;
   foreach($tokens as $token){if($token===$orphan){continue;}if($n++%3===0){$post=wp_insert_post(array('post_type'=>'syzerma_return','post_status'=>'syzerma_completed'));$posts[]=$post;}add_post_meta($post,'_syzerma_photo',array('token'=>$token));}
   $s->cleanupOrphans();$s->cleanupOrphans();$this->assertFileDoesNotExist($root.'/'.$orphan);$this->assertFileExists($root.'/'.$ordered[0]);
  }finally{foreach($posts as $id){wp_delete_post($id,true);}foreach($tokens as $token){if(is_file($root.'/'.$token)){unlink($root.'/'.$token);}}rmdir($root.'/staged');unlink($root.'/.syzerma-owner');rmdir($root);}
 }
 public function test_opt_in_uninstall_removes_generated_staged_and_orphan_files_only():void {
  $s=new \Syzerma\Photos\PhotoStorage();$this->assertTrue($s->available());$root=SYZERMA_PRIVATE_UPLOAD_DIR;$a=bin2hex(random_bytes(24)).'.png';$b=bin2hex(random_bytes(24)).'.jpg';file_put_contents($root.'/staged/'.$a,'Synthetic staged bytes');file_put_contents($root.'/'.$b,'Synthetic orphan bytes');$keep=$root.'/review-keep.txt';file_put_contents($keep,'Unrelated file');
  (new \Syzerma\Settings\Settings())->save(array('delete_data'=>true));
  try{\Syzerma\Privacy\Uninstaller::run();$this->assertFileDoesNotExist($root.'/staged/'.$a);$this->assertFileDoesNotExist($root.'/'.$b);$this->assertFileExists($keep);}finally{foreach(array($root.'/staged/'.$a,$root.'/'.$b,$keep) as $p){if(is_file($p)){unlink($p);}}\Syzerma\Installer::upgrade();(new \Syzerma\Settings\Settings())->save(array('delete_data'=>false));}
 }
}
