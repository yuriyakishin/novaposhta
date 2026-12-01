define([
    'jquery',
    'Magento_Ui/js/modal/confirm'
], function ($, confirm) {
    'use strict';

    return function (config, element) {
        $(element).on('click', function (event) {
            var form = $(element).closest('form');

            event.preventDefault();
            confirm({
                content: $(element).data('confirm'),
                actions: {
                    confirm: function () {
                        form.trigger('submit');
                    }
                }
            });
        });
    };
});
