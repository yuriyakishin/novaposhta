/**
 * Point search, or street, house and flat for the courier, under the selected Nova Poshta method.
 */
define([
    'jquery',
    'ko',
    'underscore',
    'uiComponent',
    'mage/translate',
    'Magento_Checkout/js/model/quote',
    'Yu_NovaPoshta/js/model/api',
    'Yu_NovaPoshta/js/model/delivery',
    'Yu_NovaPoshta/js/model/suggest'
], function ($, ko, _, Component, $t, quote, api, delivery, suggest) {
    'use strict';

    var config = window.checkoutConfig.novaPoshta || {};

    return Component.extend({
        defaults: {
            template: 'Yu_NovaPoshta/delivery'
        },

        /**
         * @return {Object}
         */
        initialize: function () {
            var self = this;

            this._super();
            this.delivery = delivery;
            this.pointInputId = _.uniqueId('yu-np-point-');
            this.streetInputId = _.uniqueId('yu-np-street-');
            this.houseInputId = _.uniqueId('yu-np-house-');
            this.flatInputId = _.uniqueId('yu-np-flat-');
            this.pointQuery = ko.observable('');
            this.streetQuery = ko.observable('');
            this.chosenPoint = null;

            this.isVisible = ko.pureComputed(function () {
                return delivery.serviceType() !== null;
            });
            this.isDoor = delivery.isDoor;
            this.deliveryDate = ko.pureComputed(function () {
                var method = quote.shippingMethod(),
                    extension = method && method['extension_attributes'],
                    date = extension ? extension['novaposhta_delivery_date'] : null;

                return date ? $t('Expected delivery: %1').replace('%1', self.formatDate(date)) : '';
            });

            this.pointSuggest = suggest(function (query) {
                return self.withCity(function (cityRef) {
                    return api.warehouses(cityRef, delivery.serviceType(), query);
                });
            }, this.choosePoint.bind(this));
            this.streetSuggest = suggest(function (query) {
                return self.withCity(function (cityRef) {
                    return api.streets(cityRef, query);
                });
            }, this.chooseStreet.bind(this));

            var prevServiceType = delivery.serviceType();
            delivery.serviceType.subscribe(function (newST) {
                var oldCat = self.pointCategory(prevServiceType),
                    newCat = self.pointCategory(newST);

                if (oldCat !== null && newCat !== null && oldCat !== newCat) {
                    self.resetPoint();
                }
                prevServiceType = newST;
            });

            this.pointQuery.subscribe(function (value) {
                if (value !== self.chosenPoint) {
                    self.chosenPoint = null;
                    delivery.warehouse(null);
                    self.pointSuggest.search(value);
                }
            });
            this.streetQuery.subscribe(function (value) {
                var name = String(value || '').trim(),
                    street = delivery.street();

                if (street && street.name === name) {
                    return;
                }
                // a typed street without a Ref is accepted as is
                delivery.street(name ? {ref: null, name: name} : null);
                if (name.length >= config.minQueryLength) {
                    self.streetSuggest.search(name);
                } else {
                    self.streetSuggest.close();
                }
            });
            delivery.cityRef.subscribe(this.reset, this);
            delivery.cityName.subscribe(this.reset, this);

            return this;
        },

        /**
         * @param {String|null} serviceType
         * @return {String|null} 'branch', 'postomat', or null for door/non-NP
         */
        pointCategory: function (serviceType) {
            if (!serviceType || serviceType.slice(-5) === 'Doors') {
                return null;
            }

            return serviceType.slice(-8) === 'Postomat' ? 'postomat' : 'branch';
        },

        resetPoint: function () {
            this.chosenPoint = '';
            delivery.warehouse(null);
            this.pointQuery('');
            this.pointSuggest.clear();
        },

        reset: function () {
            // equal to the emptied query, so the point subscription does not start a search
            this.chosenPoint = '';
            delivery.warehouse(null);
            delivery.street(null);
            this.pointQuery('');
            this.streetQuery('');
            this.pointSuggest.clear();
            this.streetSuggest.clear();
        },

        /**
         * Focus or click: a click on an input that already has focus fires no focus event.
         *
         * @return {Boolean}
         */
        onPointFocus: function () {
            if (!delivery.warehouse() && !this.pointSuggest.hasItems()) {
                this.pointSuggest.search(this.pointQuery());
            }

            return true;
        },

        /**
         * @param {Object} point
         */
        choosePoint: function (point) {
            this.chosenPoint = point.name;
            delivery.warehouse({ref: point.ref, name: point.name});
            this.pointQuery(point.name);
        },

        /**
         * @param {Object} street
         */
        chooseStreet: function (street) {
            delivery.street({ref: street.ref, name: street.name});
            this.streetQuery(street.name);
        },

        /**
         * Runs a lookup with the city Ref; a city typed by hand is resolved by name first.
         *
         * @param {Function} lookup cityRef => jQuery.Deferred
         * @return {jQuery.Deferred}
         */
        withCity: function (lookup) {
            var cityRef = delivery.cityRef() || delivery.resolvedCityRef(),
                address = quote.shippingAddress(),
                cityName = delivery.cityName() || (address ? String(address.city || '').trim() : '');

            if (cityRef) {
                return lookup(cityRef);
            }
            if (!cityName) {
                return $.Deferred().resolve([]).promise();
            }

            return api.cities(cityName).then(function (cities) {
                // the same rule as the server: the exact name, or "Name (Region)"; the biggest city first
                var city = _.find(cities, function (item) {
                    return _.some([item.name, item['name_ua'], item['name_ru']], function (name) {
                        return name === cityName || (!!name && name.indexOf(cityName + ' (') === 0);
                    });
                });

                // the customer changed the city while this answer was on its way
                if (!city || (delivery.cityName() || cityName) !== cityName) {
                    return [];
                }
                delivery.resolvedCityRef(city.ref);

                return lookup(city.ref);
            });
        },

        /**
         * @param {String} date Y-m-d
         * @return {String}
         */
        formatDate: function (date) {
            var parsed = new Date(date + 'T00:00:00');

            return isNaN(parsed.getTime()) ? date : parsed.toLocaleDateString(
                document.documentElement.lang || undefined,
                {weekday: 'long', day: 'numeric', month: 'long'}
            );
        }
    });
});
