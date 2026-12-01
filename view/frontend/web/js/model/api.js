/**
 * REST calls of the Nova Poshta checkout.
 */
define([
    'jquery',
    'mage/storage',
    'Magento_Checkout/js/model/url-builder',
    'Magento_Checkout/js/model/quote',
    'Magento_Customer/js/model/customer'
], function ($, storage, urlBuilder, quote, customer) {
    'use strict';

    /**
     * @param {String} path
     * @param {Object} params
     * @param {Object} query
     * @return {jQuery.Deferred}
     */
    function get(path, params, query) {
        return storage.get(urlBuilder.createUrl(path, params) + '?' + $.param(query), false);
    }

    /**
     * @param {String} guestPath
     * @param {String} customerPath
     * @return {String}
     */
    function cartUrl(guestPath, customerPath) {
        return customer.isLoggedIn() ?
            urlBuilder.createUrl(customerPath, {}) :
            urlBuilder.createUrl(guestPath, {cartId: quote.getQuoteId()});
    }

    return {
        /**
         * @param {String} query
         * @return {jQuery.Deferred}
         */
        cities: function (query) {
            return get('/novaposhta/cities', {}, {query: query, limit: 10});
        },

        /**
         * @param {String} cityRef
         * @param {String} query
         * @return {jQuery.Deferred}
         */
        streets: function (cityRef, query) {
            return get('/novaposhta/streets', {}, {cityRef: cityRef, query: query, limit: 10});
        },

        /**
         * @param {String} cityRef
         * @param {String} serviceType
         * @param {String} query
         * @return {jQuery.Deferred}
         */
        warehouses: function (cityRef, serviceType, query) {
            return storage.get(
                cartUrl('/guest-carts/:cartId/novaposhta/warehouses', '/carts/mine/novaposhta/warehouses') + '?' +
                $.param({cityRef: cityRef, serviceType: serviceType, query: query, limit: 20}),
                false
            );
        },

        /**
         * @param {String} code
         * @return {jQuery.Deferred}
         */
        savePaymentMethod: function (code) {
            return storage.put(
                cartUrl('/guest-carts/:cartId/novaposhta/payment-method', '/carts/mine/novaposhta/payment-method'),
                JSON.stringify({method: code}),
                false
            );
        }
    };
});
