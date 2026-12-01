define([
    'uiComponent',
    'Magento_Checkout/js/model/payment/renderer-list'
], function (Component, rendererList) {
    'use strict';

    rendererList.push({
        type: 'novaposhta_cod',
        component: 'Yu_NovaPoshta/js/view/payment/method-renderer/novaposhta-cod'
    });

    return Component.extend({});
});
