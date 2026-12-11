<?php
namespace Syzerma\Tests;
use Syzerma\Settings\Settings;
class SettingsTest extends TestCase {
 public function test_window_validation_does_not_destroy_existing_settings():void {
  $this->requireClass(Settings::class);delete_option('syzerma_settings');$s=new Settings();
  $this->assertSame(30,$s->get()['days']);
  foreach(array(0,366,1.5,'abc','2.5',array()) as $days){$this->assertInstanceOf(\WP_Error::class,$s->save(array('days'=>$days)));}
  $this->assertSame(30,$s->get()['days']);
  $this->assertNotInstanceOf(\WP_Error::class,$s->save(array('days'=>15,'address'=>"<script>x</script>Merchant","instructions"=>'<p>Hello <strong>customer</strong><script>x</script></p>')));
  $this->assertSame(15,$s->get()['days']);$this->assertStringNotContainsString('<script>',$s->get()['instructions']);
  \Syzerma\Installer::upgrade();$this->assertSame(15,$s->get()['days']);
 }
 public function test_six_request_reasons_and_ordered_retirement():void {
  $this->requireClass(Settings::class);delete_option('syzerma_settings');$s=new Settings();
  $this->assertSame(array('Wrong size','Damaged/defective','Not as described','Changed my mind','Received wrong item','Other'),array_values($s->get()['reasons']));
  $this->assertInstanceOf(\WP_Error::class,$s->save(array('reasons'=>array())));
  $s->save(array('reasons'=>array('other'=>'Other','wrong-size'=>'Wrong size')));
  $this->assertSame(array('other','wrong-size'),array_keys($s->get()['reasons']));
 }
 public function test_settings_entry_escapes_merchant_data_and_uses_the_rest_nonce():void {
  $this->requireClass(\Syzerma\Admin\SettingsPage::class);
  update_option('syzerma_settings',array('address'=>'<img src=x onerror=alert(1)>'));
  require_once ABSPATH.'wp-admin/includes/template.php';
  ob_start();(new \Syzerma\Admin\SettingsPage())->render();$html=ob_get_clean();
  $this->assertStringNotContainsString('<img src=x', $html);
  if (\Syzerma\Admin\App::available()) {
   $this->assertStringContainsString('id="syzerma-admin"',$html);
   (new \Syzerma\Support\Assets())->admin('syzerma-settings');
   $bootstrap=wp_scripts()->get_data('syzerma-react-admin','data');
   $this->assertStringContainsString(wp_create_nonce('wp_rest'),$bootstrap);
   $this->assertStringNotContainsString('<img src=x',$bootstrap);
   $asset=require SYZERMA_DIR.'assets/build/admin.asset.php';
   $this->assertSame($asset['dependencies'],wp_scripts()->registered['syzerma-react-admin']->deps);
  } else {
   $this->assertStringContainsString('Returns workspace unavailable', $html);
   $this->assertStringNotContainsString('method="post"', $html);
  }
 }

}
