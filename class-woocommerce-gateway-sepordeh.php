<?php

if (!defined('ABSPATH'))
  exit;

if (class_exists('WC_Payment_Gateway') && !class_exists('WC_SpDeh')) {

  class WC_SpDeh extends WC_Payment_Gateway
  {
    const LIVE_URL         = 'https://api.sepordeh.com';
    const SANDBOX_URL      = 'https://sandbox.sepordeh.com';
    const SANDBOX_MERCHANT = 'XXXXXXXXXXXXXXXXXXXXX:XXXXXXXXXXXXXXXX';
    const INVOICES_META    = '_sepordeh_invoices';

    private $merchantcode;
    private $automaticGateway;
    private $sandbox;
    private $success_massage;
    private $failed_massage;
    private $logo_url;

    public function __construct()
    {
      $this->id = 'WC_SpDeh';
      $this->method_title = __('پرداخت آنلاین سپرده', 'sepordeh-woocommerce');
      $this->method_description = __('تنظیمات درگاه پرداخت سپرده برای افزونه فروشگاه ساز ووکامرس', 'sepordeh-woocommerce');
      $this->logo_url = plugin_dir_url(__FILE__) . 'assets/images/logo.png';
      $this->has_fields = false;

      $this->init_form_fields();
      $this->init_settings();

      $this->title = $this->get_option('title');
      $this->description = $this->get_option('description');
      $this->merchantcode = trim($this->get_option('merchantcode'), " \n\r\t\v\x00");
      $this->automaticGateway = 'yes' === $this->get_option('automaticGateway');
      $this->sandbox = 'yes' === $this->get_option('sandbox');
      $this->success_massage = $this->get_option('success_massage');
      $this->failed_massage = $this->get_option('failed_massage');
      // ووکامرس در فهرست «پرداخت‌ها» همین ویژگی را می‌خواند؛ لوگوی تسویه‌حساب جداست
      $this->icon = plugin_dir_url(__FILE__) . 'assets/images/squareLogo.png';

      if ($this->sandbox) {
        $this->description .= ' ' . __('(حالت آزمایشی: پرداخت واقعی انجام نمی‌شود)', 'sepordeh-woocommerce');
      }

      add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
      add_action('woocommerce_api_' . strtolower(get_class($this)), array($this, 'Return_from_sepordeh_Gateway'));
      add_action('admin_notices', array($this, 'admin_notices_sepordeh'));
    }

    public function init_form_fields()
    {
      $this->form_fields = apply_filters('WC_SpDeh_Config', array(
        'merchantcode' => array(
          'title' => __('مرچنت کد', 'sepordeh-woocommerce'),
          'type' => 'text',
          'css' => 'direction:ltr; min-width:400px;',
          'description' => __('مرچنت کد درگاه پرداخت سپرده را از بخش کسب‌وکارها در پنل کاربری سایت <a href="https://sepordeh.com" target="_blank">sepordeh.com</a> دریافت نمایید.', 'sepordeh-woocommerce'),
          'default' => '',
          'desc_tip' => false,
        ),
        'enabled' => array(
          'title' => __('فعالسازی/غیرفعالسازی', 'sepordeh-woocommerce'),
          'type' => 'checkbox',
          'label' => __('فعالسازی درگاه سپرده', 'sepordeh-woocommerce'),
          'default' => 'yes',
        ),
        'automaticGateway' => array(
          'title' => __('فعالسازی درگاه مستقیم', 'sepordeh-woocommerce'),
          'type' => 'checkbox',
          'label' => __('در این حالت مستقیما به درگاه پرداخت منتقل خواهید شد', 'sepordeh-woocommerce'),
          'default' => 'yes',
        ),
        'sandbox' => array(
          'title' => __('حالت آزمایشی (Sandbox)', 'sepordeh-woocommerce'),
          'type' => 'checkbox',
          'label' => __('فعالسازی حالت آزمایشی', 'sepordeh-woocommerce'),
          'description' => __('این گزینه فقط برای تست پرداخت در حالت Sandbox است. اگر وب‌سایت شما فعال و در حال دریافت پرداخت واقعی است، این گزینه را فعال نکنید.', 'sepordeh-woocommerce'),
          'default' => 'no',
        ),
        'appearance_section' => array(
          'title' => __('نمایش در تسویه‌حساب', 'sepordeh-woocommerce'),
          'type' => 'title',
        ),
        'title' => array(
          'title' => __('عنوان درگاه', 'sepordeh-woocommerce'),
          'type' => 'text',
          'description' => __('عنوان درگاه که در طی خرید به مشتری نمایش داده میشود', 'sepordeh-woocommerce'),
          'default' => __('پرداخت آنلاین سپرده', 'sepordeh-woocommerce'),
          'desc_tip' => true,
        ),
        'description' => array(
          'title' => __('توضیحات درگاه', 'sepordeh-woocommerce'),
          'type' => 'text',
          'description' => __('توضیحاتی که در طی عملیات پرداخت برای درگاه نمایش داده خواهد شد', 'sepordeh-woocommerce'),
          'default' => __('پرداخت امن به وسیله کلیه کارت های عضو شتاب از طریق درگاه سپرده', 'sepordeh-woocommerce'),
          'desc_tip' => true,
        ),
        'show_logo' => array(
          'title' => __('نمایش لوگو', 'sepordeh-woocommerce'),
          'type' => 'checkbox',
          'label' => __('نمایش لوگو در صفحه تسویه‌حساب', 'sepordeh-woocommerce'),
          'default' => 'yes',
        ),
        'logo_id' => array(
          'title' => __('لوگوی دلخواه', 'sepordeh-woocommerce'),
          'type' => 'sepordeh_logo',
          'description' => __('اگر تصویری انتخاب نشود، لوگوی پیش‌فرض سپرده نمایش داده می‌شود.', 'sepordeh-woocommerce'),
          'default' => 0,
        ),
        'payment_confing' => array(
          'title' => __('پیام‌های پرداخت', 'sepordeh-woocommerce'),
          'type' => 'title',
        ),
        'success_massage' => array(
          'title' => __('پیام پرداخت موفق', 'sepordeh-woocommerce'),
          'type' => 'textarea',
          'description' => __('شورت کد {transaction_id} کد تراکنش سپرده را نمایش می‌دهد.', 'sepordeh-woocommerce'),
          'default' => __('با تشکر از شما . سفارش شما با موفقیت پرداخت شد .', 'sepordeh-woocommerce'),
        ),
        'failed_massage' => array(
          'title' => __('پیام پرداخت ناموفق', 'sepordeh-woocommerce'),
          'type' => 'textarea',
          'description' => __('شورت کد {fault} دلیل خطا را نمایش می‌دهد.', 'sepordeh-woocommerce'),
          'default' => __('پرداخت شما ناموفق بوده است . لطفا مجددا تلاش نمایید یا در صورت بروز اشکال با مدیر سایت تماس بگیرید .', 'sepordeh-woocommerce'),
        ),
      ));
    }

    /** آدرس لوگو؛ رشته خالی یعنی لوگو مخفی است */
    public function get_logo_url()
    {
      if ('yes' !== $this->get_option('show_logo', 'yes'))
        return '';

      $custom = wp_get_attachment_image_url(absint($this->get_option('logo_id')), 'medium');

      return apply_filters('woo_sepordeh_logo', $custom ? $custom : $this->logo_url);
    }

    public function get_icon()
    {
      $icon = '';
      $logo = $this->get_logo_url();
      if ($logo) {
        $icon = sprintf(
          '<img src="%s" alt="%s" style="max-height:32px; width:auto;" />',
          esc_url($logo),
          esc_attr($this->get_title())
        );
      }

      return apply_filters('woocommerce_gateway_icon', $icon, $this->id);
    }

    /** فیلد انتخاب تصویر از کتابخانه رسانه */
    public function generate_sepordeh_logo_html($key, $data)
    {
      wp_enqueue_media();
      wp_enqueue_script(
        'sepordeh-admin-logo',
        plugin_dir_url(__FILE__) . 'assets/js/admin-logo.js',
        array('jquery'),
        '2.1.0',
        true
      );

      $field_key = $this->get_field_key($key);
      $logo_id = absint($this->get_option($key));
      $custom = $logo_id ? wp_get_attachment_image_url($logo_id, 'medium') : false;

      ob_start();
      ?>
      <tr valign="top">
        <th scope="row" class="titledesc">
          <label for="<?php echo esc_attr($field_key); ?>"><?php echo esc_html($data['title']); ?></label>
        </th>
        <td class="forminp sepordeh-logo-field"
          data-title="<?php esc_attr_e('انتخاب لوگو', 'sepordeh-woocommerce'); ?>"
          data-button="<?php esc_attr_e('استفاده از این تصویر', 'sepordeh-woocommerce'); ?>"
          data-default="<?php echo esc_url($this->logo_url); ?>">
          <p>
            <img class="sepordeh-logo-preview" src="<?php echo esc_url($custom ? $custom : $this->logo_url); ?>"
              alt="<?php esc_attr_e('پیش‌نمایش لوگو', 'sepordeh-woocommerce'); ?>" style="max-width:180px; max-height:80px;" />
          </p>
          <input type="hidden" class="sepordeh-logo-id" id="<?php echo esc_attr($field_key); ?>"
            name="<?php echo esc_attr($field_key); ?>" value="<?php echo esc_attr($logo_id); ?>" />
          <button type="button" class="button sepordeh-logo-select"><?php esc_html_e('انتخاب تصویر', 'sepordeh-woocommerce'); ?></button>
          <button type="button" class="button sepordeh-logo-remove"><?php esc_html_e('بازگشت به لوگوی پیش‌فرض', 'sepordeh-woocommerce'); ?></button>
          <p class="description"><?php echo esc_html($data['description']); ?></p>
          <div class="notice notice-warning inline sepordeh-logo-save-notice" style="display:none;" role="alert">
            <p><strong><?php esc_html_e('برای اعمال تغییر لوگو، حتما دکمه «ذخیره تغییرات» را بزنید.', 'sepordeh-woocommerce'); ?></strong></p>
          </div>
        </td>
      </tr>
      <?php
      return ob_get_clean();
    }

    public function validate_logo_id_field($key, $value)
    {
      $id = absint($value);

      return ($id && wp_attachment_is_image($id)) ? $id : 0;
    }

    public function admin_options()
    {
      wp_enqueue_style('sepordeh-admin', plugin_dir_url(__FILE__) . 'assets/css/admin.css', array(), '2.1.0');

      if ($this->sandbox) {
        $state = 'test';
        $label = __('حالت آزمایشی', 'sepordeh-woocommerce');
      } elseif (empty($this->merchantcode)) {
        $state = 'missing';
        $label = __('مرچنت کد وارد نشده', 'sepordeh-woocommerce');
      } else {
        $state = 'live';
        $label = __('مرچنت کد ثبت شده', 'sepordeh-woocommerce');
      }
      ?>
      <div class="sepordeh-header">
        <img src="<?php echo esc_url($this->icon); ?>" alt="" />
        <div>
          <h2><?php echo esc_html($this->get_method_title()); ?> <span class="sepordeh-badge is-<?php echo esc_attr($state); ?>"><?php echo esc_html($label); ?></span></h2>
          <p><?php echo esc_html($this->get_method_description()); ?></p>
          <a href="<?php echo esc_url('https://sepordeh.com'); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('ورود به سایت سپرده', 'sepordeh-woocommerce'); ?></a>
        </div>
      </div>
      <table class="form-table sepordeh-settings">
        <?php $this->generate_settings_html(); ?>
      </table>
      <?php
    }

    private function base_url()
    {
      return $this->sandbox ? self::SANDBOX_URL : self::LIVE_URL;
    }

    private function merchant()
    {
      return $this->sandbox ? self::SANDBOX_MERCHANT : $this->merchantcode;
    }

    /** ارسال درخواست به سپرده. خروجی: آبجکت پاسخ یا WP_Error */
    private function api_request($path, $body)
    {
      $response = wp_safe_remote_post($this->base_url() . $path, array(
        'timeout' => 20,
        'body' => $body,
        'httpversion' => '1.1',
        'user-agent' => 'Official Sepordeh Woocommerce Plugin',
      ));

      if (is_wp_error($response))
        return $response;

      $result = json_decode(wp_remote_retrieve_body($response));
      if (!is_object($result) || !isset($result->status))
        return new WP_Error('sepordeh_bad_response', __('پاسخ نامعتبر از سرور سپرده', 'sepordeh-woocommerce'));

      return $result;
    }

    /** مبلغ سفارش به تومان */
    private function get_amount($order)
    {
      $currency = apply_filters('WC_SpDeh_Currency', $order->get_currency(), $order->get_id());
      $amount = apply_filters('woocommerce_order_amount_total_IRANIAN_gateways_before_check_currency', (float) $order->get_total(), $currency);

      $factors = array('irht' => 1000, 'irhr' => 100, 'irr' => 0.1);
      $code = strtolower($currency);
      if (isset($factors[$code]))
        $amount = $amount * $factors[$code];
      $amount = (int) round($amount);

      $amount = apply_filters('woocommerce_order_amount_total_IRANIAN_gateways_after_check_currency', $amount, $currency);
      $amount = apply_filters('woocommerce_order_amount_total_IRANIAN_gateways_irt', $amount, $currency);
      return (int) apply_filters('woocommerce_order_amount_total_Sepordeh_gateway', $amount, $currency);
    }

    public function process_payment($order_id)
    {
      $order = wc_get_order($order_id);
      $amount = $this->get_amount($order);

      $products = array();
      foreach ($order->get_items() as $item) {
        $products[] = $item->get_name() . ' (' . $item->get_quantity() . ')';
      }
      $description = __('خریدار :', 'sepordeh-woocommerce') . ' ' . $order->get_formatted_billing_full_name() . ' | ' . __('محصولات :', 'sepordeh-woocommerce') . ' ' . implode(' - ', $products);
      $description = apply_filters('WC_SpDeh_Description', $description, $order_id);
      do_action('WC_SpDeh_Gateway_Payment', $order_id, $description);

      $callback = add_query_arg(
        array('wc_order' => $order->get_id(), 'sp_key' => $order->get_order_key()),
        WC()->api_request_url(strtolower(get_class($this)))
      );

      $result = $this->api_request('/merchant/invoices/add', array(
        'merchant' => $this->merchant(),
        'amount' => $amount,
        'callback' => $callback,
        'orderId' => $order->get_id(),
        'phone' => preg_replace('/\D/', '', $this->to_english_digits($order->get_billing_phone())),
        'email' => $order->get_billing_email(),
        'description' => $description,
      ));

      if (is_wp_error($result) || 200 !== (int) $result->status || empty($result->information->invoice_id)) {
        if (is_wp_error($result))
          $message = $result->get_error_message();
        else
          $message = isset($result->message) ? $result->message : __('خطای نامشخص', 'sepordeh-woocommerce');

        $order->add_order_note(esc_html(__('خطا در هنگام ارسال به بانک :', 'sepordeh-woocommerce') . ' ' . $message));
        wc_add_notice(esc_html(__('در هنگام اتصال به بانک خطای زیر رخ داده است :', 'sepordeh-woocommerce') . ' ' . $message), 'error');
        do_action('WC_SpDeh_Send_to_Gateway_Failed', $order_id, '');
        return array('result' => 'failure');
      }

      $invoice_id = sanitize_text_field($result->information->invoice_id);

      // هر فاکتور به سفارش، مبلغ و حالت (تست/اصلی) خودش گره می‌خورد
      $invoices = (array) $order->get_meta(self::INVOICES_META);
      $invoices[$invoice_id] = array('amount' => $amount, 'sandbox' => $this->sandbox);
      $order->update_meta_data(self::INVOICES_META, array_filter($invoices));
      $order->save();

      $pay_path = $this->automaticGateway ? '/merchant/invoices/pay/automatic:true/id:' : '/merchant/invoices/pay/id:';

      return array(
        'result' => 'success',
        'redirect' => $this->base_url() . $pay_path . rawurlencode($invoice_id),
      );
    }

    private function to_english_digits($text)
    {
      $persian = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
      $arabic = array('٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩');
      $english = range(0, 9);
      return str_replace($arabic, $english, str_replace($persian, $english, $text));
    }

    public function Return_from_sepordeh_Gateway()
    {
      // phpcs:disable WordPress.Security.NonceVerification.Recommended -- بازگشت از درگاه؛ اعتبارسنجی با کلید سفارش انجام می‌شود.
      $order_id = isset($_GET['wc_order']) ? absint($_GET['wc_order']) : 0;
      $key = isset($_GET['sp_key']) ? sanitize_text_field(wp_unslash($_GET['sp_key'])) : '';
      $authority = isset($_GET['authority']) ? sanitize_text_field(wp_unslash($_GET['authority'])) : '';
      // phpcs:enable WordPress.Security.NonceVerification.Recommended
      $order = $order_id ? wc_get_order($order_id) : false;

      // بدون کلید معتبر هیچ اطلاعاتی از سفارش داده نمی‌شود
      if (!$order || !hash_equals($order->get_order_key(), $key) || $order->get_payment_method() !== $this->id) {
        $this->fail(null, __('سفارش معتبر نیست .', 'sepordeh-woocommerce'));
      }

      if ($order->is_paid()) {
        $this->succeed($order, $order->get_transaction_id());
      }

      if (!$authority) {
        $this->fail($order, __('تراکنش انجام نشد .', 'sepordeh-woocommerce'));
      }

      $result = $this->api_request('/merchant/invoices/verify', array(
        'merchant' => $this->merchant(),
        'authority' => $authority,
      ));

      if (is_wp_error($result)) {
        $this->fail($order, $result->get_error_message());
      }

      if (101 === (int) $result->status) {
        $this->fail($order, __('این تراکنش قبلا تایید شده اما سفارش پرداخت‌شده ثبت نشده است. لطفا با پشتیبانی تماس بگیرید.', 'sepordeh-woocommerce'));
      }

      if (200 !== (int) $result->status || empty($result->information->invoice_id)) {
        $this->fail($order, isset($result->message) ? $result->message : __('تایید پرداخت ناموفق بود', 'sepordeh-woocommerce'), $result->status);
      }

      $invoice_id = sanitize_text_field($result->information->invoice_id);
      $invoices = (array) $order->get_meta(self::INVOICES_META);

      if (
        !isset($invoices[$invoice_id])
        || $invoices[$invoice_id]['sandbox'] !== $this->sandbox
        || $invoices[$invoice_id]['amount'] !== $this->get_amount($order)
      ) {
        $this->fail($order, __('اطلاعات تراکنش با سفارش مطابقت ندارد. شناسه فاکتور:', 'sepordeh-woocommerce') . ' ' . $invoice_id);
      }

      $card = isset($result->information->card) ? sanitize_text_field($result->information->card) : '';

      $order->update_meta_data('_card_number', $card);
      $order->update_meta_data('_tracking_number', $authority);
      $order->payment_complete($invoice_id);

      $note = sprintf(
        /* translators: 1: invoice ID, 2: card number, 3: authority code */
        __('پرداخت موفقیت آمیز بود .<br/> کد رهگیری : %1$s<br/> شماره کارت : %2$s<br/> شماره تراکنش : %3$s', 'sepordeh-woocommerce'),
        esc_html($invoice_id),
        esc_html($card),
        esc_html($authority)
      );
      if ($this->sandbox)
        $note = __('⚠️ پرداخت آزمایشی (Sandbox)', 'sepordeh-woocommerce') . '<br/>' . $note;
      $note = apply_filters('WC_SpDeh_Return_from_Gateway_Success_Note', $note, $order_id, $invoice_id, $card, $authority);
      if ($note)
        $order->add_order_note($note);

      if (WC()->cart)
        WC()->cart->empty_cart();

      do_action('WC_SpDeh_Return_from_Gateway_Success', $order_id, $invoice_id);
      $this->succeed($order, $invoice_id);
    }

    private function succeed($order, $transaction_id)
    {
      $notice = str_replace('{transaction_id}', esc_html($transaction_id), wpautop(wptexturize($this->success_massage)));
      $notice = apply_filters('WC_SpDeh_Return_from_Gateway_Success_Notice', $notice, $order->get_id(), $transaction_id);
      if ($notice)
        wc_add_notice($notice, 'success');

      wp_safe_redirect(add_query_arg('wc_status', 'success', $this->get_return_url($order)));
      exit;
    }

    private function fail($order, $message, $fault = '')
    {
      $order_id = $order ? $order->get_id() : 0;

      if ($order && !$order->is_paid())
        $order->add_order_note(esc_html(__('خطا در هنگام بازگشت از بانک :', 'sepordeh-woocommerce') . ' ' . $message));

      $notice = str_replace(
        array('{fault}', '{transaction_id}'),
        array(esc_html($message), ''),
        wpautop(wptexturize($this->failed_massage))
      );
      $notice = apply_filters('WC_SpDeh_Return_from_Gateway_Failed_Notice', $notice, $order_id, '', $fault);
      if ($notice)
        wc_add_notice($notice, 'error');

      do_action('WC_SpDeh_Return_from_Gateway_Failed', $order_id, '', $fault);

      wp_safe_redirect(wc_get_checkout_url());
      exit;
    }

    public function admin_notices_sepordeh()
    {
      // حتی اگر درگاه چند بار ساخته شود، اعلان فقط یک بار چاپ می‌شود
      static $printed = false;

      if ($printed || !current_user_can('manage_woocommerce') || 'yes' !== $this->get_option('enabled'))
        return;

      $message = '';
      if ($this->sandbox) {
        $message = __('درگاه سپرده در حالت آزمایشی است و پول واقعی دریافت نمی‌شود.', 'sepordeh-woocommerce');
      } elseif (empty($this->merchantcode)) {
        $message = __('مرچنت کد درگاه سپرده خالی است.', 'sepordeh-woocommerce');
      }

      if ($message) {
        $printed = true;
        echo '<div class="notice notice-warning is-dismissible" style="display:flex; align-items:center; gap:10px; padding:10px;">';
        printf(
          '<img src="%s" alt="%s" style="max-width:120px;" />',
          esc_url($this->logo_url),
          esc_attr__('لوگوی سپرده', 'sepordeh-woocommerce')
        );
        printf(
          '<p style="margin:0;">%s <a href="%s">%s</a></p>',
          esc_html($message),
          esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=WC_SpDeh')),
          esc_html__('تنظیمات درگاه', 'sepordeh-woocommerce')
        );
        echo '</div>';
      }
    }
  }
}