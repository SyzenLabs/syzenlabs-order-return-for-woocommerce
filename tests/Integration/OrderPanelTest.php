<?php
namespace Syzerma\Tests;

class OrderPanelTest extends TestCase {
 private function renderOrder(\WC_Order $order): string {
  ob_start();
  (new \Syzerma\Admin\OrderPanel())->render($order);
  return ob_get_clean();
 }
 public function test_delivery_input_is_hidden_when_the_policy_does_not_use_it(): void {
  (new \Syzerma\Settings\Settings())->save(array('basis'=>'created'));
  $order=$this->order();
  $html=$this->renderOrder($order);
  $this->assertStringNotContainsString('id="syzerma-delivered"',$html);
  $this->assertStringContainsString('View order returns',$html);
 }
 public function test_delivery_policy_and_existing_dates_keep_the_input_available(): void {
  $settings=new \Syzerma\Settings\Settings();$settings->save(array('basis'=>'delivered'));
  $order=$this->order();
  $this->assertStringContainsString('id="syzerma-delivered"',$this->renderOrder($order));
  $stamp=time()-3600;$order->update_meta_data('_syzerma_delivered_at',$stamp);$order->save();
  $settings->save(array('basis'=>'created'));
  $html=$this->renderOrder($order);
  $this->assertStringContainsString('id="syzerma-delivered"',$html);
  $this->assertStringContainsString(esc_attr(wp_date('Y-m-d\TH:i',$stamp)),$html);
  $this->assertSame($stamp,(int)wc_get_order($order->get_id())->get_meta('_syzerma_delivered_at'));
 }
}
