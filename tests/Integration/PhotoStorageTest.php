<?php
namespace Syzerma\Tests;
use Syzerma\Photos\PhotoStorage;
class PhotoStorageTest extends TestCase {
 private $files=array();
 protected function setUp():void {parent::setUp();delete_option('syzerma_settings');}
 protected function tearDown():void {foreach($this->files as $file){if(is_file($file)){unlink($file);}}parent::tearDown();}
 private function image($type='png',$width=2,$height=2):array {
  $path=tempnam(sys_get_temp_dir(),'syzerma-image-');$this->files[]=$path;$image=imagecreatetruecolor($width,$height);
  if($type==='jpg'){imagejpeg($image,$path);}elseif($type==='webp'){imagewebp($image,$path);}else{imagepng($image,$path);}imagedestroy($image);
  return array('name'=>'Evidence.'.$type,'tmp_name'=>$path,'error'=>UPLOAD_ERR_OK,'size'=>filesize($path),'type'=>'image/'.$type);
 }
 public function test_three_supported_images_are_private_and_owner_or_staff_only():void {
  $this->requireClass(PhotoStorage::class);$storage=new PhotoStorage();$r=$this->request();
  $staged=$storage->stage(array($this->image(),$this->image('jpg'),$this->image('webp')));
  $this->assertIsArray($staged);$this->assertCount(3,$staged);
  $ids=$storage->attach($r->getId(),$staged);$this->assertIsArray($ids);$this->assertCount(3,$ids);
  foreach($ids as $id){$this->assertIsArray($storage->describe($id,1));wp_set_current_user($r->getCustomerId());$photo=$storage->describe($id,$r->getCustomerId());$this->assertIsArray($photo);$this->assertStringNotContainsString(realpath(ABSPATH),$photo['path']);$this->assertStringNotContainsString('Evidence',$photo['path']);$this->assertInstanceOf(\WP_Error::class,$storage->describe($id,1));wp_set_current_user(0);$this->assertInstanceOf(\WP_Error::class,$storage->describe($id,0));wp_set_current_user(1);$storage->delete($id);}
 }
 public function test_invalid_count_content_sizes_dimensions_and_symlink_are_rejected():void {
  $this->requireClass(PhotoStorage::class);$s=new PhotoStorage();$file=$this->image();
  $this->assertInstanceOf(\WP_Error::class,$s->stage(array($file,$file,$file,$file)));
  foreach(array('<svg xmlns="http://www.w3.org/2000/svg"></svg>','<?php echo 1;','not an image') as $bytes){file_put_contents($file['tmp_name'],$bytes);$file['size']=strlen($bytes);$this->assertInstanceOf(\WP_Error::class,$s->stage(array($file)));}
  $file=$this->image();$file['size']=2097153;$this->assertInstanceOf(\WP_Error::class,$s->stage(array($file)));
  $file=$this->image('png',5001,4000);$this->assertInstanceOf(\WP_Error::class,$s->stage(array($file)));
  $file=$this->image();$link=$file['tmp_name'].'-link';symlink($file['tmp_name'],$link);$this->files[]=$link;$file['tmp_name']=$link;$this->assertInstanceOf(\WP_Error::class,$s->stage(array($file)));
 }
 public function test_unavailable_or_public_storage_never_falls_back_to_public_uploads():void {
  $this->requireClass(PhotoStorage::class);$s=new PhotoStorage(ABSPATH.'wp-content/uploads/public-evidence');
  $this->assertFalse($s->available());$this->assertInstanceOf(\WP_Error::class,$s->stage(array($this->image())));
  $this->assertSame(array(),$s->stage(array()));
 }
 public function test_an_existing_nonempty_unmarked_directory_is_never_adopted():void {
  $this->requireClass(PhotoStorage::class);$root=getenv('HOME').'/.cache/syzerma-order-return-tests/unowned-'.wp_generate_uuid4();mkdir($root,0700,true);file_put_contents($root.'/unrelated.txt','Preserve this file');
  try{$this->assertFalse((new PhotoStorage($root))->available());$this->assertFileExists($root.'/unrelated.txt');}finally{foreach(glob($root.'/*') as $file){if(is_file($file)){unlink($file);}}if(is_dir($root.'/staged')){rmdir($root.'/staged');}if(is_file($root.'/.syzerma-owner')){unlink($root.'/.syzerma-owner');}rmdir($root);}
 }

}
