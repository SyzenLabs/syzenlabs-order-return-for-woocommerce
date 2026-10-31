<?php
namespace Syzerma\Tests;
use Syzerma\Plugin;
use Syzerma\Installer;

class BootstrapTest extends TestCase {
 public function test_dependency_guard_rejects_missing_old_and_invalid_versions(): void {
  $this->requireClass(Plugin::class);
  foreach (array('', '7.9.9', 'broken') as $wc) { $this->assertFalse(Plugin::compatible($wc, '6.5', '7.4.33')); }
  $this->assertFalse(Plugin::compatible('8.0', '6.4', '7.4.33'));
  $this->assertFalse(Plugin::compatible('8.0', '6.5', '7.3.33'));
  $this->assertTrue(Plugin::compatible('8.0', '6.5', '7.4.33'));
 }
 public function test_boot_is_idempotent_and_does_not_touch_orders(): void {
  $this->requireClass(Plugin::class);
  $order = $this->order(); $before = wp_json_encode(wc_get_order($order->get_id())->get_data());
  $plugin = Plugin::instance(); $plugin->boot(); $plugin->boot();
  $this->assertSame(10, has_action('init', array($plugin, 'init')));
  Installer::activate(); Installer::deactivate();
  $this->assertSame($before, wp_json_encode(wc_get_order($order->get_id())->get_data()));
 }
 public function test_disposable_guard_rejects_live_database(): void {
  $this->requireClass(Installer::class);
  $this->assertSame('syzerma_test_' . (getenv('SYZERMA_TEST_MODE') ?: 'legacy'), DB_NAME);
  $this->assertNotSame('/home/sam/Local Sites/mywp/app/public', rtrim(ABSPATH, '/'));
 }
}
