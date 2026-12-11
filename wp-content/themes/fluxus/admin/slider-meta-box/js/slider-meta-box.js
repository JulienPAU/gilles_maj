;(function($, window) {

  var SliderBoxItem = MediaBoxItem.extend({
    defaults: _.extend(MediaBoxItem.prototype.defaults, {
      title: '',
      subtitle: '',
      buttonLabel: '',
      buttonProjectId: '',
      buttonCustomUrl: '',
      textColor: 'dark',
      contentStyle: '',
      contentPosition: 'center',
      left: '30%',
      right: '30%',
      top: '30%',
      bottom: '30%',
      anchor: 'left-top',
      autoAnchor: '1',
      width: '',
      height: '',
      cropping: 'center center',
      overlay: 'dark',
      backgroundVideo: true,
      posterAttachmentId: '',
      padding_color: '',
    })
  });

  var SliderBoxItemView = MediaBoxItemView.extend({
    className: 'intheme-media-box-item intheme-slider-box-item',
    events: _.extend(MediaBoxItemView.prototype.events, {
      'click .js-set-content-position': 'setContentPosition',
      'click .js-select-poster': 'selectPosterAttachment',
      'click .js-remove-poster': 'removePosterAttachment',
    }),

    initialize: function(options) {
      MediaBoxItemView.prototype.initialize.apply(this, arguments);

      var id = this.model.get('id');
      window.addEventListener('message', _.bind(function(event) {
        var payload = event.data;
        var isUpdateSlideMessage = typeof(payload) === 'object' && payload.action == 'updateSlide';
        if (!isUpdateSlideMessage || payload.data.id !== this.model.get('id')) {
          return false;
        }

        this.model.set({
          contentPosition: 'custom',
          left:             payload.data.left || null,
          right:            payload.data.right || null,
          top:              payload.data.top || null,
          bottom:           payload.data.bottom || null,
          anchor:           payload.data.anchor,
          autoAnchor:       payload.data.autoAnchor,
          width:            payload.data.width,
          height:           payload.data.height,
        });
        this.render();
      }, this));
    },

    selectPosterAttachment: function() {
      var that = this,
          options = {
            title: 'Select poster image',
            button: {
              text: 'Select Image'
            },
            multiple: false,
          };

      new MediaBoxAttachmentSelector(function(attachments) {
        var attachment = attachments[0];
        that.model.set({
          posterAttachmentId: attachment.attachmentId,
          thumbnailUrl: attachment.thumbnailUrl,
        });
        that.render();
      }, options).open();
    },

    removePosterAttachment: function(e) {
      e && e.preventDefault();
      this.model.set({
        posterAttachmentId: null,
        thumbnailUrl: null,
      });
      this.render();
    },

    render: function(options) {
      var that = this;

      // wpColorPicker needs to unbind before re-rendering.
      this.$el.find('.js-color-picker').each(function() {
        $(this).wpColorPicker('instance').close();
      });

      MediaBoxItemView.prototype.render.call(this, { projects: fluxusPortfolioProjects });

      this.$el.find('.js-color-picker').each(function() {
        var $picker = $(this);
        $picker.wpColorPicker({
          change: function(event, ui) {
            // wpColorPicker won't trigger DOM change event. Some other issues:
            //  - it won't work with change event because it will re-render and close popup.
            //  - event is triggered before value is updated, thus we need
            //    to grap value using ui.color.toString().
            $picker.val(ui.color.toString()).trigger('silent-change');
          }
        });
      });

      return this;
    },

    setContentPosition: function(e) {
      e && e.preventDefault();
      var url = $(e.currentTarget).attr('href') + '&slide=' + this.model.get('id');
      window.open(url, 'positionWindow');
    }
  });

  var SliderBoxItemList = MediaBoxItemList.extend({
    model: SliderBoxItem
  });

  new MediaBoxApp({
    el: $('#slider-media-meta-box'),
    CollectionClass: SliderBoxItemList,
    ItemViewClass: SliderBoxItemView
  });

})(jQuery, window);
