import { __ } from '@wordpress/i18n';
import '../scss/index.scss';

(function ($) {
    'use strict';

    /**
     * Show an error below the note. Uses the message sent by the server if there is
     * one, a generic one otherwise (e.g. no connection or an expired session).
     */
    function showError($cell, response) {
        const message = response && typeof response.data === 'string' ? response.data : apdData.error;
        $cell.find('.apd-error').text(message);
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
                    // Same look as on the plugins page, with a link to edit it there.
                    $('<div class="apd-note"></div>')
                        .append($('<span class="screen-reader-text"></span>').text(apdUpdates.noteLabel + ' '))
                        .append($('<div class="apd-description"></div>').text(data.note))
                        .append($('<a class="apd-note-edit"></a>').attr('href', apdUpdates.editUrl).text(apdUpdates.editLabel))
                        .appendTo($info);
                }
                $(this).closest('tr').find('td.plugin-title').append($info);
            });
        }

        // Notes on the plugins page. Each description cell holds one note, its
        // actions and its form, so everything is looked up within the cell.
        const cell = function (element) {
            return $(element).closest('.column-description');
        };

        function savedNote($cell) {
            return $cell.find('.apd-description').text();
        }

        function isOpen($cell) {
            const $form = $cell.find('.apd-form');
            return $form.length > 0 && !$form.hasClass('hidden');
        }

        function isDirty($cell) {
            return isOpen($cell) && $cell.find('.apd-textarea').val() !== savedNote($cell);
        }

        // Without a note, "Add note" is the last of the plugin meta links. With a
        // note, its actions are in the note and the meta link is removed.
        function showAddButton($cell, show) {
            const $button = $cell.find('.apd-link.add');
            if (show && !$button.length) {
                $cell.find('.plugin-version-author-uri').append(' | ', $($cell.find('.apd-add-template').html()));
            } else if (!show && $button.length) {
                const previous = $button[0].previousSibling;
                if (previous && previous.nodeType === Node.TEXT_NODE) {
                    previous.nodeValue = previous.nodeValue.replace(/\s*\|\s*$/, '');
                }
                $button.remove();
            }
        }

        function setNote($cell, note) {
            $cell.find('.apd-description').text(note);
            $cell.find('.apd-textarea').val(note);
            showAddButton($cell, note === '');
        }

        // The form takes the place of the note while it is edited.
        function openForm($cell) {
            $cell.find('.apd-error').text('');
            $cell.find('.apd-note').addClass('hidden');
            $cell.find('.apd-form').removeClass('hidden');
            $cell.find('.apd-link').attr('aria-expanded', 'true');
            // Continue writing at the end of the note.
            const textarea = $cell.find('.apd-textarea').trigger('focus')[0];
            textarea.setSelectionRange(textarea.value.length, textarea.value.length);
        }

        function closeForm($cell) {
            const note = savedNote($cell);
            $cell.find('.apd-textarea').val(note);
            $cell.find('.apd-error').text('');
            $cell.find('.apd-form').addClass('hidden');
            $cell.find('.apd-note').toggleClass('hidden', note === '');
            $cell.find('.apd-link').attr('aria-expanded', 'false');
            $cell.find(note === '' ? '.apd-link.add' : '.apd-link.edit').trigger('focus');
        }

        function pluginName($cell) {
            return $cell.closest('tr').find('.plugin-title strong').first().text();
        }

        /**
         * Ask in a modal dialog. Resolves true when the action is confirmed.
         * The native <dialog> keeps the focus inside, closes on Esc and gives the
         * focus back to the button that opened it.
         */
        let $dialog = null;
        function ask(texts, $cell, preview) {
            if (!$dialog) {
                $dialog = $(
                    '<dialog class="apd-dialog" aria-labelledby="apd-dialog-title" aria-describedby="apd-dialog-text">' +
                        '<h2 class="apd-dialog-title" id="apd-dialog-title"></h2>' +
                        '<p class="apd-dialog-text" id="apd-dialog-text"></p>' +
                        '<div class="apd-dialog-preview"></div>' +
                        '<div class="apd-dialog-buttons">' +
                            '<button type="button" class="button apd-dialog-cancel"></button>' +
                            '<button type="button" class="button button-primary apd-dialog-confirm"></button>' +
                        '</div>' +
                    '</dialog>'
                ).appendTo('body');
            }
            const dialog = $dialog[0];

            // Everything as text: the plugin name and the note come from the page.
            $dialog.find('.apd-dialog-title').text(texts.title);
            $dialog.find('.apd-dialog-text').text(texts.text.replace('%s', pluginName($cell)));
            $dialog.find('.apd-dialog-preview').text(preview).toggle(preview !== '');
            $dialog.find('.apd-dialog-cancel').text(texts.cancel);
            $dialog.find('.apd-dialog-confirm').text(texts.confirm);

            return new Promise(function (resolve) {
                function finish(result) {
                    $dialog.off('.apd');
                    if (dialog.open) {
                        dialog.close();
                    }
                    resolve(result);
                }
                $dialog.on('click.apd', '.apd-dialog-confirm', function () { finish(true); });
                $dialog.on('click.apd', '.apd-dialog-cancel', function () { finish(false); });
                // Esc.
                $dialog.on('cancel.apd', function (event) { event.preventDefault(); finish(false); });
                // A click on the backdrop, outside the box.
                $dialog.on('click.apd', function (event) {
                    if (event.target === dialog) {
                        finish(false);
                    }
                });
                dialog.showModal();
                // The safe choice has the focus, so Enter does not delete by accident.
                $dialog.find('.apd-dialog-cancel').trigger('focus');
            });
        }

        // Ask before throwing away what was typed.
        function cancel($cell) {
            if (!isDirty($cell)) {
                closeForm($cell);
                return;
            }
            ask(apdData.dialog.discard, $cell, '').then(function (discard) {
                if (discard) {
                    closeForm($cell);
                } else {
                    $cell.find('.apd-textarea').trigger('focus');
                }
            });
        }

        function setBusy($cell, busy) {
            $cell.find('.apd-form button, .apd-note-actions button').prop('disabled', busy);
            $cell.find('.apd-form .spinner').toggleClass('is-active', busy);
        }

        function speak(message) {
            if (window.wp && wp.a11y && wp.a11y.speak) {
                wp.a11y.speak(message);
            }
        }

        function send($cell, data, done) {
            $cell.find('.apd-error').text('');
            setBusy($cell, true);
            $.ajax({
                url: apdData.ajaxurl,
                type: 'POST',
                data: $.extend({ nonce: apdData.nonce, plugin: $cell.find('.apd-button').attr('data-apd-plugin') }, data),
                success: function (response) {
                    // Enable the buttons first, so the focus can move to them.
                    setBusy($cell, false);
                    if (!response || !response.success) {
                        showError($cell, response);
                        return;
                    }
                    done(response.data);
                },
                error: function (jqXHR) {
                    setBusy($cell, false);
                    showError($cell, jqXHR.responseJSON);
                },
            });
        }

        function saveNote($cell) {
            const note = $cell.find('.apd-textarea').val();
            if (note.trim() === '') {
                // Saving an empty note of a plugin that has one means deleting it.
                if (savedNote($cell) !== '') {
                    deleteNote($cell);
                } else {
                    $cell.find('.apd-error').text(apdData.empty);
                }
                return;
            }
            send($cell, { action: 'apd_save_note', description: note }, function (data) {
                setNote($cell, data.description);
                closeForm($cell);
                speak(apdData.saved);
            });
        }

        function deleteNote($cell) {
            ask(apdData.dialog.delete, $cell, savedNote($cell)).then(function (confirmed) {
                if (!confirmed) {
                    return;
                }
                send($cell, { action: 'apd_delete_note' }, function () {
                    setNote($cell, '');
                    closeForm($cell);
                    speak(apdData.deleted);
                });
            });
        }

        // "Add note" is also added by the script, so the clicks are delegated.
        $(document).on('click', '.apd-link', function () {
            const $cell = cell(this);
            if (isOpen($cell)) {
                cancel($cell);
            } else {
                openForm($cell);
            }
        });

        $('.apd-button').on('click', function () {
            saveNote(cell(this));
        });

        $('.apd-cancel-button').on('click', function () {
            cancel(cell(this));
        });

        $('.apd-delete-button').on('click', function () {
            deleteNote(cell(this));
        });

        // Esc cancels, Ctrl+Enter (Cmd+Enter on a Mac) saves.
        $('.apd-textarea').on('keydown', function (event) {
            if (event.key === 'Escape') {
                event.preventDefault();
                cancel(cell(this));
            } else if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
                event.preventDefault();
                saveNote(cell(this));
            }
        });

        // The browser warns before leaving the page with unsaved notes.
        $(window).on('beforeunload', function (event) {
            // Only the rows: the table header and footer have the class too.
            const dirty = $('td.column-description').filter(function () {
                return isDirty($(this));
            }).length > 0;
            if (dirty) {
                event.preventDefault();
                // Older browsers need a return value; the text is not shown.
                event.originalEvent.returnValue = '';
                return '';
            }
        });
    });

})(jQuery);
