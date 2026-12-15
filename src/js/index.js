import { __ } from '@wordpress/i18n';
import '../scss/index.scss';

(function ($) {
    'use strict';

    /**
     * All of the code for your admin-facing JavaScript source
     * should reside in this file.
     *
     * Note: It has been assumed you will write jQuery code here, so the
     * $ function reference has been prepared for usage within the scope
     * of this function.
     *
     * This enables you to define handlers, for when the DOM is ready:
     *
     * $(function() {
     *
     * });
     *
     * When the window is loaded:
     *
     * $( window ).load(function() {
     *
     * });
     *
     * ...and/or other possibilities.
     *
     * Ideally, it is not considered best practise to attach more than a
     * single DOM-ready or window-load handler for a particular page.
     * Although scripts in the WordPress core, Plugins and Themes may be
     * practising this, we should strive to set a better example in our own work.
     */

    $(window).load(function () {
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
            const description = $(this).closest('.apd-form').find('.apd-textarea');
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
                    $('.apd-button[data-apd-plugin="' + response.data.plugin + '"]').closest('.apd-form').addClass('hidden');
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-description').text(response.data.description).show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-delete-button').show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.edit').show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.add').hide();
                },
                error: function (response) {
                    console.log("AJAX Error: " + response.data);
                },
            });
        });

        $(".apd-delete-button").on("click", function () {

            $.ajax({
                url: apdData.ajaxurl,
                type: "POST",
                data: {
                    action: "apd_delete_note",
                    nonce: apdData.nonce,
                    plugin: $(this).data("apd-plugin"),
                },
                success: function (response) {
                    $('.apd-button[data-apd-plugin="' + response.data.plugin + '"]').closest('.apd-form').addClass('hidden');
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-description').hide();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-delete-button').hide();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-textarea').val('').text('');
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.add').show();
                    $('.apd-link[data-apd-plugin="' + response.data.plugin + '"]').closest('.column-description').find('.apd-link.edit').hide();
                },
                error: function (response) {
                    console.log("AJAX Error: " + response.data);
                },
            });
        });
    });

})(jQuery);
