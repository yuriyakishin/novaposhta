define([
    'uiComponent',
    'Magento_Checkout/js/model/shipping-rates-validator',
    'Magento_Checkout/js/model/shipping-rates-validation-rules',
    'Yu_NovaPoshta/js/model/shipping-rates-validator',
    'Yu_NovaPoshta/js/model/shipping-rates-validation-rules'
], function (Component, defaultValidator, defaultRules, validator, rules) {
    'use strict';

    // the city field change asks for new rates
    defaultValidator.registerValidator('novaposhta', validator);
    defaultRules.registerRules('novaposhta', rules);

    return Component;
});
