import { __ } from '@wordpress/i18n';
import '../scss/index.scss';

(function ($) {
    'use strict';

    /**
     * Show an error in the form. Uses the message sent by the server if there is
     * one, a generic one otherwise (e.g. no connection or an expired session).
     */
    function showError($form, response) {
        const message = response && typeof response.data === 'string' ? response.data : apdData.error;
        $form.find('.apd-error').text(message);
    }

    $(function () {
        // Check the plugins on WordPress.org in the background and show the new statuses.
        // If the check fails, the saved ones stay.
        if (window.apdStatus && apdStatus.refresh) {
            $.post(apdData.ajaxurl, { action: 'apd_refresh_status', nonce: apdStatus.nonce }, function (response) {
                if (!response || !response.success) {
                    return;
                }
                $('.apd-status').each(function () {
                    const plugin = $(this).attr('data-apd-plugin');
                    if (Object.prototype.hasOwnProperty.call(response.data.plugins, plugin)) {
                        // The server sends escaped HTML.
                        $(this).html(response.data.plugins[plugin]);
                    }
                });
            });
        }

        // Dashboard → Updates: show the note and the warning below each plugin.
        // The table has no hook, but each checkbox holds the plugin file.
        if (window.apdUpdates && apdUpdates.plugins) {
            $('#update-plugins-table input[name="checked[]"]').each(function () {
                const plugin = $(this).val();
                if (!Object.prototype.hasOwnProperty.call(apdUpdates.plugins, plugin)) {
                    return;
                }
                const data = apdUpdates.plugins[plugin];
                const $info = $('<div class="apd-update-info"></div>');
                if (data.status) {
                    // The server sends escaped HTML.
                    $info.append($('<div class="apd-status"></div>').html(data.status));
                }
                if (data.note) {
                    $('<div class="apd-update-note"></div>')
                        .append($('<strong></strong>').text(apdUpdates.noteLabel + ' '))
                        .append($('<span class="apd-description"></span>').text(data.note))
                        .append(' ')
                        .append($('<a></a>').attr('href', apdUpdates.editUrl).text(apdUpdates.editLabel))
                        .appendTo($info);
                }
                $(this).closest('tr').find('td.plugin-title').append($info);
            });
        }

        $('.apd-link').each(function () {
            if ($(this).closest('.column-description').find('.apd-description').text().length > 0) {
                $(this).closest('.column-description').find('.apd-link.edit').show();
                $(this).closest('.column-description').find('.apd-delete-button').show();
            } else {
                $(this).closest('.column-description').find('.apd-link.add').show();
                $(this).closest('.column-description').find('.apd-delete-button').hide();
            }
        });

        $('.apd-link').on('click', function () {
            $(this).closest('.column-description').find('.apd-form').toggleClass('hidden');

            if ($(this).closest('.column-description').find('.apd-textarea').text().length > 0) {
                $(this).closest('.column-description').find('.apd-delete-button').show();
            }
        });

        $(".apd-button").on("click", function () {
            const $form = $(this).closest('.apd-form');
            const description = $form.find('.apd-textarea');
            $form.find('.apd-error').text('');
            $.ajax({
                url: apdData.ajaxurl,
                type: "POST",
                data: {
                    action: "apd_save_note",
                    nonce: apdData.nonce,
                    plugin: $(this).data("apd-plugin"),
                    description: description.val(),
                },
                success: function (response) {
                    if (!response.success) {
                        showError($form, response);
                        return;
                    }
                    $('.apd-button[data-apd-plugin="' + response.data.plugin + '"]').closest('.apd-form').addClass('hidden');
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-description').text(response.data.description).show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-delete-button').show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.edit').show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.add').hide();
                },
                error: function (jqXHR) {
                    showError($form, jqXHR.responseJSON);
                },
            });
        });

        $(".apd-cancel-button").on("click", function () {
            const $form = $(this).closest('.apd-form');
            // Discard unsaved changes and bring back the saved note.
            $form.find('.apd-textarea').val($form.closest('.column-description').find('.apd-description').text());
            $form.find('.apd-error').text('');
            $form.addClass('hidden');
        });

        $(".apd-delete-button").on("click", function () {
            const $form = $(this).closest('.apd-form');
            $form.find('.apd-error').text('');
            $.ajax({
                url: apdData.ajaxurl,
                type: "POST",
                data: {
                    action: "apd_delete_note",
                    nonce: apdData.nonce,
                    plugin: $(this).data("apd-plugin"),
                },
                success: function (response) {
                    if (!response.success) {
                        showError($form, response);
                        return;
                    }
                    $('.apd-button[data-apd-plugin="' + response.data.plugin + '"]').closest('.apd-form').addClass('hidden');
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-description').text('').hide();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-delete-button').hide();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-textarea').val('').text('');
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.add').show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.edit').hide();
                },
                error: function (jqXHR) {
                    showError($form, jqXHR.responseJSON);
                },
            });
        });
    });

})(jQuery);
