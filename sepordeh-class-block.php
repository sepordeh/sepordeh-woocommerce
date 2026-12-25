<?php

if (!defined('ABSPATH'))
  exit;

use Automattic\WooCommerce\Blocks\Payments\Integrations\AbstractPaymentMethodType;

final class Sepordeh_Gateway_Blocks extends AbstractPaymentMethodType
{
  protected $name = 'WC_SpDeh';

  public function initialize()
  {
    $this->settings = get_option('woocommerce_WC_SpDeh_settings', array());
  }

  /** همان نمونه‌ای از درگاه که ووکامرس ساخته است (بدون ثبت دوباره هوک‌ها) */
  private function get_gateway()
  {
    $gateways = WC()->payment_gateways->payment_gateways();

    return isset($gateways[$this->name]) ? $gateways[$this->name] : null;
  }

  public function is_active()
  {
    $gateway = $this->get_gateway();

    return $gateway && $gateway->is_available();
  }

  public function get_payment_method_script_handles()
  {
    $handle = 'sepordeh-gateway-blocks-integration';

    wp_register_script(
      $handle,
      plugin_dir_url(__FILE__) . 'assets/js/sepordeh-checkout.js',
      array('wc-blocks-registry', 'wc-settings', 'wp-element', 'wp-html-entities', 'wp-i18n'),
      '2.1.0',
      true
    );
    wp_set_script_translations($handle, 'sepordeh-woocommerce');

    return array($handle);
  }

  public function get_payment_method_data()
  {
    $gateway = $this->get_gateway();

    if (!$gateway)
      return array();

    return array(
      'title'       => $gateway->title,
      'description' => $gateway->description,
      'icon'        => esc_url_raw($gateway->get_logo_url()),
      'supports'    => array_values($gateway->supports),
    );
  }
}