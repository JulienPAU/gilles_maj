(function ($) {
  $(function () {
    if (!wp || !wp.data || !wp.data.select) {
      return;
    }

    /**
     * In Gutenberg saving happens using AJAX.
     * When changing templates we need to re-render the page to
     * show meta boxes. Here we detect save action to force reload the page after save.
     *
     */
    var coreEditor = wp.data.select('core/editor');
    var lastIsSaving;
    var reloadAfterSaving = false;

    wp.data.subscribe(function () {
      if (!coreEditor) {
        return;
      }
      var isSavingPost = coreEditor.isSavingPost();

      // Ignore autosave & preview
      var isAutosavingPost = coreEditor.isAutosavingPost();
      var isPreviewingPost = coreEditor.isPreviewingPost();
      if (isSavingPost && (isAutosavingPost || isPreviewingPost)) {
        return;
      }

      var isSavingChanged = isSavingPost !== lastIsSaving;

      if (isSavingChanged && isSavingPost) {
        var hasTemplateChanged =
          coreEditor.getEditedPostAttribute('template') !==
          coreEditor.getCurrentPostAttribute('template');

        reloadAfterSaving = hasTemplateChanged;
      }

      if (isSavingChanged && isSavingPost === false && reloadAfterSaving) {
        // Force reload to initialize template related MetaBoxes
        setTimeout(function () {
          window.location.reload();
        }, 100);
      }

      if (isSavingChanged) {
        lastIsSaving = isSavingPost;
      }
    });
  });
})(jQuery);
