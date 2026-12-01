/**
 * The customer's Nova Poshta choice, shared by the city field, the delivery block and the save payload.
 */
define([
    'ko',
    'mage/translate',
    'Magento_Checkout/js/model/quote'
], function (ko, $t, quote) {
    'use strict';

    var config = window.checkoutConfig.novaPoshta || {},
        delivery = {
            cityName: ko.observable(''),
            // Ref picked from the city suggestions and the name it was picked for
            cityRef: ko.observable(null),
            cityRefName: null,
            // Ref found by the typed or saved city name
            resolvedCityRef: ko.observable(null),
            warehouse: ko.observable(null),
            street: ko.observable(null),
            house: ko.observable(''),
            flat: ko.observable('')
        };

    /**
     * @return {String|null} ServiceType of the selected Nova Poshta method
     */
    delivery.serviceType = ko.pureComputed(function () {
        var method = quote.shippingMethod();

        if (!config.serviceTypes || !method || method['carrier_code'] !== config.carrierCode) {
            return null;
        }

        return config.serviceTypes[method['method_code']] || null;
    });

    delivery.isDoor = ko.pureComputed(function () {
        var serviceType = delivery.serviceType();

        return !!serviceType && serviceType.slice(-5) === 'Doors';
    });

    /**
     * @return {String|null} what is missing, or null when the choice can be sent
     */
    delivery.validationMessage = function () {
        if (!delivery.serviceType()) {
            return null;
        }
        if (delivery.isDoor()) {
            return delivery.street() && String(delivery.house()).trim() ?
                null :
                $t('Enter the street and house number for courier delivery.');
        }

        return delivery.warehouse() ? null : $t('Choose a Nova Poshta point from the list.');
    };

    /**
     * @return {Object} novaposhta_delivery extension attribute
     */
    delivery.toPayload = function () {
        var door = delivery.isDoor(),
            street = delivery.street(),
            warehouse = delivery.warehouse();

        return {
            'city_ref': delivery.cityRef() || delivery.resolvedCityRef(),
            'warehouse_ref': !door && warehouse ? warehouse.ref : null,
            'street_ref': door && street ? street.ref : null,
            'street_name': door && street ? street.name : null,
            'house': door ? String(delivery.house()).trim() : null,
            'flat': door ? String(delivery.flat()).trim() : null
        };
    };

    /**
     * @param {String|null} ref
     * @param {String|null} name
     */
    delivery.chooseCity = function (ref, name) {
        delivery.cityRefName = name;
        delivery.cityRef(ref);
    };

    /**
     * A new city name (typed, restored or from a saved address) drops everything chosen for the old one.
     *
     * @param {String} name
     */
    delivery.setCityName = function (name) {
        name = String(name || '').trim();
        if (name === delivery.cityName()) {
            return;
        }
        delivery.cityName(name);
        delivery.resolvedCityRef(null);
        if (name !== delivery.cityRefName) {
            delivery.chooseCity(null, null);
        }
    };

    delivery.cityRef.subscribe(function () {
        delivery.warehouse(null);
        delivery.street(null);
    });

    // saved addresses never pass the city field
    quote.shippingAddress.subscribe(function (address) {
        if (address && address.city) {
            delivery.setCityName(address.city);
        }
    });

    return delivery;
});
