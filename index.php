<?php
/*
Plugin Name: Sepordeh Payment Gateway for WooCommerce
Plugin URI: https://wordpress.org/plugins/sepordeh-woocommerce
Description: This plugin adds the Sepordeh payment method to WooCommerce.
Version: 2.1.0
Author: Sepordeh.com
Author URI: https://sepordeh.com/
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html
Text Domain: sepordeh-woocommerce
Domain Path: /languages
Requires at least: 4.5
Requires Plugins: woocommerce
*/

if (!defined('ABSPATH'))
  exit;

function init_woocommerce_sepordeh_gateway()
{
  if (!class_exists('WC_Payment_Gateway'))
    return;

  require_once plugin_dir_path(__FILE__) . 'class-woocommerce-gateway-sepordeh.php';
  add_filter('woocommerce_payment_gateways', 'Woocommerce_Add_sepordeh_Gateway');
}
add_action('plugins_loaded', 'init_woocommerce_sepordeh_gateway', 0);

function Woocommerce_Add_sepordeh_Gateway($methods)
{
  $methods[] = 'WC_SpDeh';
  return $methods;
}

function sepordeh_gateway_declare_compatibility()
{
  if (class_exists('\Automattic\WooCommerce\Utilities\FeaturesUtil')) {
    \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('cart_checkout_blocks', __FILE__, true);
    \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility('custom_order_tables', __FILE__, true);
  }
}
add_action('before_woocommerce_init', 'sepordeh_gateway_declare_compatibility');

function sepordeh_register_payment_gateway()
{
  if (!class_exists('Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType'))
    return;

  require_once plugin_dir_path(__FILE__) . 'sepordeh-class-block.php';
  add_action('woocommerce_blocks_payment_method_type_registration', 'sepordeh_add_block_payment_method');
}
add_action('woocommerce_blocks_loaded', 'sepordeh_register_payment_gateway');

function sepordeh_add_block_payment_method($registry)
{
  $registry->register(new Sepordeh_Gateway_Blocks());
}