/**
 * The address city field with Nova Poshta suggestions and quick-pick buttons when the country is Ukraine.
 */
define([
    'Magento_Ui/js/form/element/abstract',
    'Yu_NovaPoshta/js/model/api',
    'Yu_NovaPoshta/js/model/delivery',
    'Yu_NovaPoshta/js/model/suggest'
], function (Abstract, api, delivery, suggest) {
    'use strict';

    var config = window.checkoutConfig.novaPoshta || {};

    return Abstract.extend({
        defaults: {
            elementTmpl: 'Yu_NovaPoshta/form/element/city',
            countryId: '',
            imports: {
                countryId: '${ $.parentName }.country_id:value'
            }
        },

        /**
         * @return {Object}
         */
        initialize: function () {
            this._super();
            this.chosenName = null;
            this.fastCities = config.fastCities || [];
            this.suggest = suggest(api.cities, this.chooseCity.bind(this));
            this.value.subscribe(this.onValueChange, this);
            delivery.setCityName(this.value() || '');

            return this;
        },

        /**
         * @return {Object}
         */
        initObservable: function () {
            this._super().observe(['countryId']);

            return this;
        },

        /**
         * @return {Boolean}
         */
        isNovaPoshtaCountry: function () {
            return !!config.countryId && this.countryId() === config.countryId;
        },

        /**
         * @param {String} value
         */
        onValueChange: function (value) {
            var query = String(value || '').trim();

            delivery.setCityName(query);
            if (value === this.chosenName) {
                return;
            }
            // typed by hand: the server finds the city by name
            this.chosenName = null;
            // a value restored from saved data must not open the list
            if (this.focused() && this.isNovaPoshtaCountry() && query.length >= config.minQueryLength) {
                this.suggest.search(query);
            } else {
                this.suggest.close();
            }
        },

        /**
         * @param {Object} city {ref, name}
         */
        chooseCity: function (city) {
            this.chosenName = city.name;
            delivery.chooseCity(city.ref, city.name);
            this.value(city.name);
        }
    });
});
