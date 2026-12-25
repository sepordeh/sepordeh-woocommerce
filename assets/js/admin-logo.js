jQuery(function ($) {
  'use strict';

  $('.sepordeh-logo-field').each(function () {
    var $field = $(this);
    var $input = $field.find('.sepordeh-logo-id');
    var $preview = $field.find('.sepordeh-logo-preview');
    var $notice = $field.find('.sepordeh-logo-save-notice');
    var frame;

    $field.on('click', '.sepordeh-logo-select', function (event) {
      event.preventDefault();

      if (!frame) {
        frame = wp.media({
          title: $field.data('title'),
          button: { text: $field.data('button') },
          library: { type: 'image' },
          multiple: false
        });

        frame.on('select', function () {
          var image = frame.state().get('selection').first().toJSON();
          var url = image.sizes && image.sizes.medium ? image.sizes.medium.url : image.url;

          $input.val(image.id).trigger('change');
          $preview.attr('src', url);
          $notice.show();
        });
      }

      frame.open();
    });

    $field.on('click', '.sepordeh-logo-remove', function (event) {
      event.preventDefault();
      $input.val(0).trigger('change');
      $preview.attr('src', $field.data('default'));
      $notice.show();
    });
  });
});