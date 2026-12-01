var config = {
    config: {
        mixins: {
            'Magento_Checkout/js/model/shipping-save-processor/payload-extender': {
                'Yu_NovaPoshta/js/model/shipping-save-processor/payload-extender-mixin': true
            },
            'Magento_Checkout/js/view/shipping': {
                'Yu_NovaPoshta/js/view/shipping-mixin': true
            },
            'Magento_Checkout/js/action/select-payment-method': {
                'Yu_NovaPoshta/js/action/select-payment-method-mixin': true
            }
        }
    }
};
