define([
    'Magento_Checkout/js/view/payment/default',
    'Magento_Checkout/js/model/quote',
    'Magento_Catalog/js/price-utils',
    'mage/translate'
], function (Component, quote, priceUtils, $t) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Yu_NovaPoshta/payment/novaposhta-cod'
        },

        /**
         * @return {String}
         */
        getHint: function () {
            var method = quote.shippingMethod(),
                extension = method && method['extension_attributes'],
                cost = extension ? extension['novaposhta_carrier_cost'] : null;

            if (cost === null || cost === undefined) {
                return $t('Nova Poshta will charge the delivery and the money transfer fee on pickup.');
            }

            return $t('Nova Poshta will charge the delivery (about %1) and the money transfer fee on pickup.')
                .replace('%1', priceUtils.formatPrice(cost, quote.getPriceFormat()));
        }
    });
});
