/**
 * Stops "Next" until the Nova Poshta point or courier address is filled in.
 */
define([
    'Yu_NovaPoshta/js/model/delivery'
], function (delivery) {
    'use strict';

    return function (Shipping) {
        return Shipping.extend({
            /**
             * @return {Boolean}
             */
            validateShippingInformation: function () {
                var message = delivery.validationMessage();

                if (message) {
                    this.errorValidationMessage(message);

                    return false;
                }

                return this._super();
            }
        });
    };
});
