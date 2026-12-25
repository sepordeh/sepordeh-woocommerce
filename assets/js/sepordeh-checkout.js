(function (wc, wp) {
  'use strict';

  var createElement = wp.element.createElement;
  var decodeEntities = wp.htmlEntities.decodeEntities;
  var __ = wp.i18n.__;

  var settings = wc.wcSettings.getSetting('WC_SpDeh_data', {});

  var label =
    decodeEntities(settings.title || '') ||
    __('پرداخت آنلاین سپرده', 'sepordeh-woocommerce');

  var description =
    decodeEntities(settings.description || '') ||
    __('پرداخت امن به وسیله کلیه کارت های عضو شتاب از طریق درگاه سپرده', 'sepordeh-woocommerce');

  var Label = function () {
    return createElement(
      'span',
      { style: { display: 'inline-flex', alignItems: 'center', gap: '10px' } },
      // وقتی لوگو مخفی است، آدرس آن خالی است و تصویری ساخته نمی‌شود
      settings.icon
        ? createElement('img', {
            src: settings.icon,
            alt: '',
            style: { maxHeight: '30px', width: 'auto' }
          })
        : null,
      label
    );
  };

  var Content = function () {
    return createElement('div', null, description);
  };

  wc.wcBlocksRegistry.registerPaymentMethod({
    name: 'WC_SpDeh',
    label: createElement(Label),
    content: createElement(Content),
    edit: createElement(Content),
    canMakePayment: function () {
      return true;
    },
    ariaLabel: label,
    supports: {
      features: settings.supports || ['products']
    }
  });
})(window.wc, window.wp);