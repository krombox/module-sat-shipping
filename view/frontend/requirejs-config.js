var config = {
    config: {
        mixins: {
            'Magento_Checkout/js/view/shipping': {
                'Krombox_SatShipping/js/view/shipping-mixin': true
            },
            'Magento_Checkout/js/model/shipping-save-processor/payload-extender': {
                'Krombox_SatShipping/js/model/shipping-save-processor/payload-extender-mixin': true
            },
            'Magento_Checkout/js/view/shipping-information/address-renderer/default': {
                'Krombox_SatShipping/js/view/shipping-information/address-renderer/default-mixin': true
            },
            'Magento_Checkout/js/view/billing-address': {
                'Krombox_SatShipping/js/view/billing-address-mixin': true
            }
        }
    }
};
