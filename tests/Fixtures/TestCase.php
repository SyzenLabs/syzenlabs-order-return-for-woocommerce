<?php
namespace Syzerma\Tests;

abstract class TestCase extends \PHPUnit\Framework\TestCase {
 protected function setUp(): void {
  parent::setUp();
  if (0 !== strpos(DB_NAME, 'syzerma_test_')) { throw new \RuntimeException('Refusing fixture writes'); }
  wp_set_current_user(1);
 }
 protected function requireClass($name): void {
  $this->assertTrue(class_exists($name), 'Required implementation is not present: ' . $name);
 }
 protected function order($quantity = 2, $total = '60.00'): \WC_Order {
  $this->assertTrue(class_exists('WC_Order'), 'WooCommerce fixture must load');
  $customer = get_user_by('login', 'alex-fixture');
  if (!$customer) { $id = wp_create_user('alex-fixture', wp_generate_password(), 'alex.morgan@example.com'); $customer = get_user_by('id', $id); }
  $product = new \WC_Product_Simple();
  $product->set_name('Relaxed Tailored Linen Shirt'); $product->set_regular_price('30'); $product->save();
  $order = wc_create_order(array('customer_id' => $customer->ID));
  $order->set_billing_first_name('Alex'); $order->set_billing_last_name('Morgan'); $order->set_billing_email('alex.morgan@example.com');
  $item = new \WC_Order_Item_Product(); $item->set_product($product); $item->set_quantity($quantity);
  $item->set_subtotal($total); $item->set_total($total); $item->set_taxes(array('total' => array(1 => '6.00'), 'subtotal' => array(1 => '6.00')));
  $order->add_item($item); $order->set_status('completed'); $order->set_date_created(time()); $order->set_total((float) $total + 6); $order->save();
  return $order;
 }
 protected function request(?\WC_Order $order=null) {
  $order=$order ?: $this->order();$rows=array();
  foreach($order->get_items() as $item){$rows[]=array('order_item_id'=>$item->get_id(),'product_id'=>$item->get_product_id(),'variation_id'=>$item->get_variation_id(),'quantity'=>$item->get_quantity(),'name'=>$item->get_name(),'sku'=>'','quoted_total'=>$item->get_total(),'taxes'=>$item->get_taxes()['total']);}
  return (new \Syzerma\Storage\ReturnRepository())->create(new \Syzerma\Domain\CreateReturn(array('order_id'=>$order->get_id(),'customer_id'=>$order->get_customer_id(),'customer_name'=>'Alex Morgan','customer_email'=>'alex.morgan@example.com','currency'=>$order->get_currency(),'reason_id'=>'wrong-size','reason_label'=>'Wrong size','notes'=>'Customer note','items'=>$rows)));
 }

}
