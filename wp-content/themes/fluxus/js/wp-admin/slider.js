(function ($, window) {
  $(function () {
    var $savePosition = $('.js-save-content-box-position');

    if ($savePosition.length) {
      var $box = $('.content-box'),
          $parent = $box.parent();

      $box.addClass('content-box--admin');

      var getPosition = function() {
        var position = $box.position(),
            top = position.top,
            width = $box.outerWidth(),
            height = $box.outerHeight(),
            bottom = $parent.height() - (top + height),
            left = position.left,
            right = $parent.width() - (left + width);

        return {
          top: top,
          bottom: bottom,
          left: left,
          right: right,
          width: width,
          height: height
        };
      };

      var generateAttributes = function() {
        var position = getPosition(),
            attrs = {},
            units = '%',
            horizontal = 'left',
            vertical = 'top',
            format = function(value, decimal, unit) {
              decimal = decimal || 2;
              decimal = Math.pow(10, decimal);
              return (Math.round(value * decimal * 100 + Number.EPSILON) / 100) + unit;
            };

        // If auto anchor then calculate anchor depending on distance
        // from each corner.
        if ($box.attr('data-auto-anchor')) {
          horizontal = position.left <= position.right ? 'left' : 'right',
          vertical   = position.top <= position.bottom ? 'top' : 'bottom';
        } else {
          horizontal = $box.attr('data-anchor').indexOf('left') > 0 ? 'left' : 'right',
          vertical   = $box.attr('data-anchor').indexOf('top') > 0 ? 'top' : 'bottom';
        }

        if (units === '%') {
          position[horizontal] = format(position[horizontal] / $parent.width(), 2, units);
          position[vertical]   = format(position[vertical] / $parent.height(), 2, units);
        }

        if (units === 'px') {
          position[horizontal] = format(position[horizontal], 0, units);
          position[vertical] = format(position[vertical], 0, units);
        }

        attrs.autoAnchor = $box.attr('data-auto-anchor');
        attrs.anchor = horizontal + '-' + vertical;
        attrs.width = position.width;
        attrs.height = position.height;
        attrs[horizontal] = position[horizontal];
        attrs[vertical] = position[vertical];

        // Since width has changed, trigger out of bounds script.
        // This will re-check content box out of bounds status.
        PreventOutOfBounds.listen();

        return attrs;
      };

      if ($box.data('position') != 'custom') {
        // Force custom position.
        $box.attr('data-position', 'custom')
          .css({
            left: $parent.width() / 2 - $box.width() / 2,
            top: $parent.height() / 2 - $box.height() / 2,
          });
      }

      $box
        .draggable({
          containment: $parent,
          scroll: false,
          drag: generateAttributes
        })
        .resizable({
          handles: 'se'
        })
        .append('<div class="anchor" data-anchor="left-top"></div>')
        .append('<div class="anchor" data-anchor="left-bottom"></div>')
        .append('<div class="anchor" data-anchor="right-top"></div>')
        .append('<div class="anchor" data-anchor="right-bottom"></div>');

      var svg = '<?xml version="1.0" encoding="UTF-8"?><svg width="30px" height="30px" version="1.1" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg"><path fill="#000000" d="m22.281 33.297l-16 16-0.6875 0.71875 16.688 16.688 1.4375-1.4062-14.281-14.281h81.125l-14.281 14.281 1.4375 1.4062 16.688-16.688-0.6875-0.71875-16-16-1.4375 1.4062 14.281 14.312h-81.125l14.281-14.312zm-13.281 16.156v1.125l-0.5625-0.5625zm82 0l0.5625 0.5625-0.5625 0.5625z"/></svg>'
      $box.find('.ui-resizable-handle').append(svg);

      $savePosition.click(function () {
        var data = generateAttributes();
        data.id = $savePosition.data('slide-id');

        try {
          window.opener.postMessage({ action: 'updateSlide', data: data }, '*');
        } catch (e) {
          alert('Unable te save position data. Please make sure to keep parent window open before saving.');
        } finally {
          window.close();
        }
      });
    }
  });
})(jQuery, window);
