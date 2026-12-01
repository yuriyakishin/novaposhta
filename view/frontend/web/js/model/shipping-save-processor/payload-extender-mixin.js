/**
 * Sends the Nova Poshta choice with the shipping address.
 */
define([
    'jquery',
    'mage/utils/wrapper',
    'Yu_NovaPoshta/js/model/delivery'
], function ($, wrapper, delivery) {
    'use strict';

    return function (payloadExtender) {
        return wrapper.wrap(payloadExtender, function (originalAction, payload) {
            var information,
                address;

            payload = originalAction(payload) || payload;
            information = payload.addressInformation;
            if (!delivery.serviceType() || !information || !information['shipping_address']) {
                return payload;
            }
            // a copy: the quote address object must not keep the extension attribute
            address = $.extend({}, information['shipping_address']);
            address['extension_attributes'] = $.extend(
                {},
                address.extensionAttributes || {},
                address['extension_attributes'] || {},
                {'novaposhta_delivery': delivery.toPayload()}
            );
            delete address.extensionAttributes;
            information['shipping_address'] = address;

            return payload;
        });
    };
});
