(function (window, $) {
  'use strict';

  $(function () {
    var $selection = $('#sc-external-selection');
    if (!$selection.length) return;
    var pending = null;
    var busy = false;
    var $feedback = $('#sc-files-feedback');
    var $add = $('#sc-add-selected-file');
    var addLabel = $add.text();

    function feedback(message, failed, login) {
      $feedback.removeClass('hide alert-success alert-danger')
        .addClass(failed ? 'alert-danger' : 'alert-success').text(message);
      if (login) {
        $feedback.append(' ').append($('<a>', {
          href: $selection.attr('data-login-url'), target: '_blank', rel: 'noopener noreferrer',
          text: $selection.attr('data-login-label')
        }));
      }
    }

    function failure(request, status) {
      // An expired login can redirect AJAX to an HTML login page (HTTP 200).
      // Requiring JSON prevents that page from being mistaken for a saved file.
      var expired = request.status === 401 || status === 'parsererror';
      feedback(expired ? $selection.attr('data-session') : $selection.attr('data-failed'), true, expired);
    }

    // The Dropbox and Drive callbacks resolve this function when a file is picked.
    // Keep the selection local until the customer explicitly adds it to the portal.
    window.customerExternalFileUpload = function (files, provider) {
      if (busy || !files || !files.length) return;
      pending = {files: files, external: provider};
      $selection.find('.sc-selected-file-name').text(files[0].name);
      $selection.removeClass('hide');
      $feedback.addClass('hide');
      $add.trigger('focus');
    };

    $('#sc-cancel-selected-file').on('click', function () {
      if (busy) return;
      pending = null;
      $selection.addClass('hide');
    });

    $add.on('click', function () {
      if (!pending || busy) return;
      busy = true;
      $selection.find('button').prop('disabled', true);
      $add.text($selection.attr('data-saving'));
      $.ajax({url: window.site_url + 'clients/upload_files', type: 'POST', dataType: 'json', data: pending})
        .done(function (response) {
          if (response.success === true) {
            // The server sets a success notice so it remains visible after reload.
            window.location.reload();
          } else {
            feedback(response.message || $selection.attr('data-failed'), true);
          }
        }).fail(failure).always(function () {
          busy = false;
          $selection.find('button').prop('disabled', false);
          $add.text(addLabel);
        });
    });

    $('.sc-files-page').on('submit', '.sc-file-remove-form', function (event) {
      event.preventDefault();
      var $form = $(this);
      if ($form.data('removing')) return;
      // The shared DELETE confirmation runs in capture phase before this handler.
      // Keep its approval and CSRF fields in the serialized POST.
      $form.data('removing', true).find('button').prop('disabled', true);
      $.ajax({url: this.action, type: 'POST', dataType: 'json', data: $form.serialize()})
        .done(function (response) {
          if (response.success !== true) {
            feedback(response.message || $selection.attr('data-failed'), true);
            return;
          }
          var $table = $form.closest('table');
          var $row = $form.closest('tr');
          if ($.fn.dataTable && $.fn.dataTable.isDataTable($table[0])) {
            $table.DataTable().row($row).remove().draw(false);
          } else {
            $row.remove();
          }
          feedback(response.message, false);
        }).fail(failure).always(function () {
          $form.data('removing', false).find('button').prop('disabled', false);
        });
    });
  });
})(window, window.jQuery);
