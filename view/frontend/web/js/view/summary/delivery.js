/**
 * Nova Poshta delivery point shown in the Order Summary sidebar.
 */
define([
    'ko',
    'uiComponent',
    'mage/translate',
    'Yu_NovaPoshta/js/model/delivery'
], function (ko, Component, $t, delivery) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Yu_NovaPoshta/summary/delivery'
        },

        initialize: function () {
            this._super();
            this.isVisible = ko.pureComputed(function () {
                return delivery.serviceType() !== null;
            });
            this.address = ko.pureComputed(function () {
                var city = delivery.cityName(),
                    warehouse = delivery.warehouse(),
                    street = delivery.street(),
                    house = String(delivery.house() || '').trim(),
                    flat = String(delivery.flat() || '').trim(),
                    parts = [];

                if (city) {
                    parts.push(city);
                }
                if (delivery.isDoor()) {
                    if (street) {
                        parts.push(house ? street.name + ' ' + house : street.name);
                    }
                    if (flat) {
                        parts.push($t('apt. %1').replace('%1', flat));
                    }
                } else if (warehouse) {
                    parts.push(warehouse.name);
                }

                return parts.join(', ');
            });

            return this;
        }
    });
});
