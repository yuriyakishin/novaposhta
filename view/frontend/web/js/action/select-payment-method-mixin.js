/**
 * With Nova Poshta the delivery amount depends on the payment method: save it and reload the totals.
 */
define([
    'mage/utils/wrapper',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/action/get-totals',
    'Yu_NovaPoshta/js/model/api',
    'Yu_NovaPoshta/js/model/delivery'
], function (wrapper, quote, getTotals, api, delivery) {
    'use strict';

    var CODE = 'novaposhta_cod';

    return function (selectPaymentMethod) {
        return wrapper.wrap(selectPaymentMethod, function (originalAction, paymentMethod) {
            var previous = quote.paymentMethod() ? quote.paymentMethod().method : null,
                next = paymentMethod ? paymentMethod.method : null,
                result = originalAction(paymentMethod);

            // also when the cart was saved with cash on delivery earlier (previous is then null)
            if (next && delivery.serviceType() && previous !== next && (previous === CODE || next === CODE || !previous)) {
                api.savePaymentMethod(next).always(function () {
                    getTotals([]);
                });
            }

            return result;
        });
    };
});
