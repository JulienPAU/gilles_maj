(function($, window) {
  var WPEditor = wp.oldEditor || wp.editor;

  // When updating model schema also update item_defaults() PHP method.
  var MediaBoxItem = Backbone.Model.extend({
    defaults: {
      thumbnailUrl: '',
      description: '',
      embed: '',
      embedId: '',
      embedType: '',
      type: '',
      published: '',
      filename: '',
      featured: '',
      order: 1
    },

    initialize: function(props) {
      if (!props.id) {
        this.set('id', uuid.v4());
      }
      this.on('change:embed', this._onChangeEmbed);
      this._onChangeEmbed();
    },

    _onChangeEmbed: function() {
      var $iframe = $(this.get('embed')).filter('iframe:first');
      var $video = $(this.get('embed')).filter('video:first');
      var embedId = '';
      var embedType = '';
      var thumbnailUrl = '';

      if (!$iframe.length && !$video.length) {
        return;
      }

      var src = $iframe.length ? $iframe.attr('src') : $video.attr('src');
      var parsedUrl = this._parseEmbedUrl(src);
      if (parsedUrl) {
        embedId = parsedUrl.id;
        embedType = parsedUrl.type;
      }

      if (embedType == 'youtube') {
        thumbnailUrl = 'https://img.youtube.com/vi/' + embedId + '/0.jpg';
      }

      if (embedType == 'vimeo') {
        $.get(
          'http://vimeo.com/api/v2/video/' + embedId + '.json',
          function(data) {
            this.set({ thumbnailUrl: data[0].thumbnail_large });
          }.bind(this)
        );
      }

      this.set({
        embedId: embedId,
        embedType: embedType,
        thumbnailUrl: thumbnailUrl
      });
    },

    _parseEmbedUrl: function(url) {
      var id = this._parseYouTubeId(url);
      if (id) {
        return { id: id, type: 'youtube' };
      }
      id = this._parseVimeoId(url);
      if (id) {
        return { id: id, type: 'vimeo' };
      }
    },

    _parseYouTubeId: function(url) {
      var regex = /^.*(youtu.be\/|v\/|u\/\w\/|embed\/|watch\?v=|\&v=)([^#\&\?]*).*/;
      return url.match(regex) ? RegExp.$2 : false;
    },

    _parseVimeoId: function(url) {
      var regex = /^.*(vimeo.com\/|video\/)(\d+).*/;
      return url.match(regex) ? RegExp.$2 : false;
    }
  });

  var MediaBoxItemList = Backbone.Collection.extend({
    model: MediaBoxItem,

    initialize: function() {
      this.on('add', this.setOrder);
      this.comparator = 'order';
    },

    setOrder: function(model) {
      var orders = this.map(function(model) {
        return model.get('order') || 1;
      });
      model.set('order', _.max(orders) + 1);
    }
  });

  var MediaBoxItemView = Backbone.View.extend({
    className: 'intheme-media-box-item',
    events: {
      'click .btn-toggle-details': 'toggleExpand',
      'click .js-collapse': 'collapse',
      'click .js-remove': 'remove',
      'click .js-change-media': 'changeMedia',
      'change input, textarea, select': 'handleInputChange',
      'silent-change input, textarea, select': 'handleSilentInputChange'
    },

    initialize: function(options) {
      this._editors = [];
      this.template = _.template(options.template);
      this.$el.attr('data-media-item-id', this.model.cid);
      this.$el.data('view', this);
      this.model.on('change', _.bind(this.render, this));
    },

    render: function(data) {
      var $el = this.$el,
        isRerender = !$el.is(':empty');

      data = _.extend(this.model.toJSON(), { t: this.t }, data);

      if (isRerender) {
        this._editors.forEach(WPEditor.remove);
      }

      $el.html(this.template(data));
      this.initializeEditors();

      if (data.type === 'embed') {
        $el.addClass('embed-type-' + (data.embedType || 'unknown'));
      } else if (data.type === 'video') {
        $el.addClass('embed-type-unknown');
      } else {
        $el.removeClass(
          'embed-type-youtube embed-type-vimeo embed-type-unknown'
        );
      }

      return this;
    },

    initializeEditors: function() {
      if (!this.$el.is('.expanded')) {
        return; // WP Editor can only be initialized when visible.
      }

      var that = this;
      this.$el.find('.js-intheme-editor-container').each(function() {
        var $textarea = $(this).find('textarea'),
          editorName = $textarea.attr('name'),
          editorId = 'editor-' + editorName + '-' + that.model.cid;

        $textarea.attr('id', editorId);
        that._editors.push(editorId);

        WPEditor.initialize(editorId, {
          teeny: true,
          wpautop: true,
          quicktags: true,
          tinymce: {
            setup: function(editor) {
              editor.on('change', function() {
                editor.save();
                $textarea.trigger('silent-change');
              });
            }
          }
        });
      });
    },

    toggleExpand: function(e) {
      e && e.preventDefault();
      if (this.$el.is('.expanded')) {
        this.collapse();
      } else {
        this.expand();
      }
    },

    expand: function(e) {
      this.$el.addClass('expanded');
      this.initializeEditors();
    },

    collapse: function() {
      this.$el.removeClass('expanded');
      this.render();
    },

    remove: function(e) {
      e && e.preventDefault();
      this.model.collection.remove(this.model);
    },

    t: function(key) {
      return window.mediaMetaBoxTranslations[key];
    },

    // Saves model and re-renders.
    handleInputChange: function(event, options) {
      var attrs = this._getInputAttrs($(event.currentTarget));
      this.model.set(attrs, options);
    },

    // Saves model without re-rendering.
    handleSilentInputChange: function(event) {
      var attrs = this._getInputAttrs($(event.currentTarget));
      this.model.set(attrs, { silent: true }); // Avoids re-render
      this.model.trigger('silent-change'); // Saves data.
    },

    changeMedia: function(event) {
      var that = this;
      event && event.preventDefault();

      new MediaBoxAttachmentSelector(
        function(attachments) {
          var attachment = attachments[0];
          that.model.set({
            attachmentId: attachment.attachmentId,
            thumbnailUrl: attachment.thumbnailUrl,
            name: attachment.name,
            filename: attachment.filename,
            type: attachment.type
          });
          that.render();
        },
        {
          title: 'Select image or video',
          button: {
            text: 'Save'
          },
          multiple: false
        }
      ).open();
    },

    _getInputAttrs: function($el) {
      if ($el.attr('name') === void 0) {
        return;
      }
      var value,
        attrs = {};

      if ($el.attr('type') === 'checkbox') {
        value = $el.prop('checked');
      } else {
        value = $el.val();
      }

      attrs[$el.attr('name')] = value;
      return attrs;
    }
  });

  //
  // Main App
  //
  var MediaBoxApp = Backbone.View.extend({
    events: {
      'click .js-button-add-item': 'addItem'
    },

    initialize: function(options) {
      this.itemTemplate = this.$el.find('.item-template').html();
      this.CollectionClass = options.CollectionClass || MediaBoxItemList;
      this.ItemViewClass = options.ItemViewClass || MediaBoxItemView;
      this.$data = this.$el.find('.js-data-input');
      this.$itemsContainer = this.$el.find(
        '.intheme-media-meta-box-items-container'
      );
      this.items = new this.CollectionClass();
      this.items.on('add remove reset', _.bind(this.render, this));
      this.items.on(
        'add remove reset change silent-change',
        _.bind(this.save, this)
      );
      this.items.reset(this.data().items);
      this.initializeSortable();
    },

    addItem: function(event) {
      var type = $(event.currentTarget).data('type'),
        method = 'addItem' + type.charAt(0).toUpperCase() + type.slice(1);

      if (this[method]) {
        return this[method].call(this);
      }

      var that = this;
      new MediaBoxAttachmentSelector(function(attachments) {
        _.each(attachments, function(attachment) {
          that.items.add(attachment);
        });
      }).open();
    },

    addItemEmbed: function() {
      var newModel = this.items.add({ type: 'embed' }),
        view = this.getViewForModel(newModel);
      view && view.expand();
    },

    initializeSortable: function() {
      var that = this;

      this.$itemsContainer.sortable({
        handle: '.drag-icon',
        items: '.intheme-media-box-item',
        axis: 'y',
        update: function() {
          var maxOrder = that.items.length;

          that.$el.find('.intheme-media-box-item').each(function() {
            var $el = $(this);
            $el.data('view').model.set('order', maxOrder);
            maxOrder--;
          });
        }
      });
    },

    data: function() {
      var result = {};
      try {
        result = JSON.parse(this.$data.val());
      } catch (e) {}
      if (!result.items) {
        result.items = [];
      }
      return result;
    },

    getViewForModel: function(model) {
      var $view = this.$el.find('[data-media-item-id=' + model.cid + ']');
      if ($view.length > 0) {
        return $view.data('view');
      }
    },

    render: function() {
      var that = this;
      this.$itemsContainer.css('min-height', 'auto');
      this.items.each(function(item) {
        var view = that.getViewForModel(item);
        if (view) {
          view.render();
        } else {
          view = new that.ItemViewClass({
            model: item,
            template: that.itemTemplate
          });
          that.$itemsContainer.prepend(view.render().el);
        }
      });

      var $items = this.$el.find('.intheme-media-box-item');
      if (that.items.length !== $items.length) {
        $items.each(function() {
          var $item = $(this);
          if (!that.items.get($item.data('media-item-id'))) {
            $item.remove();
          }
        });
      }

      // We need to fix container height to avoid sortable jumping issue
      // when user tries to drag an element.
      this.$itemsContainer.css('min-height', this.$itemsContainer.height());
      return this;
    },

    save: function() {
      var data = JSON.stringify({ items: this.items.toJSON() });
      this.$data.val(data);
    }
  });

  var MediaBoxAttachmentSelector = function(callback, options) {
    var defaults = {
      title:
        'Add image or video. Select multiple by holding control or command key.',
      button: {
        text: 'Add Media'
      },
      multiple: true
    };
    options = _.extend(defaults, options);

    this.attachmentSelector = wp.media(options);
    this.attachmentSelector.on(
      'select',
      _.bind(function() {
        var attachments = this.state()
            .get('selection')
            .toJSON(),
          result = [],
          thumbnailUrl;

        result = _.map(attachments, function(attachment) {
          if (attachment.sizes && attachment.sizes.thumbnail) {
            thumbnailUrl = attachment.sizes.thumbnail.url;
          } else if (attachment.sizes && attachment.sizes.full) {
            thumbnailUrl = attachment.sizes.full.url;
          } else {
            thumbnailUrl = attachment.url;
          }

          var isVideoWithFeaturedImage =
            attachment.type === 'video' &&
            attachment.thumb &&
            attachment.thumb.src &&
            attachment.thumb.src !== attachment.icon;

          if (isVideoWithFeaturedImage) {
            thumbnailUrl = attachment.thumb.src; // Video attachments can have featured images.
          }

          if (attachment.type !== 'image' && attachment.type !== 'video') {
            return null;
          }

          return {
            attachmentId: attachment.id, // Can't be id, because Backbone will prevent having duplicates.
            name: attachment.name,
            filename: attachment.filename,
            thumbnailUrl: thumbnailUrl,
            type: attachment.type,
            published: '1'
          };
        });

        callback(_.compact(result));
      }, this.attachmentSelector)
    );

    this.open = function() {
      this.attachmentSelector.open();
    };
  };

  var exports = {
    MediaBoxApp: MediaBoxApp,
    MediaBoxItem: MediaBoxItem,
    MediaBoxItemList: MediaBoxItemList,
    MediaBoxItemView: MediaBoxItemView,
    MediaBoxAttachmentSelector: MediaBoxAttachmentSelector
  };
  _.extend(window, exports);
})(jQuery, window);
