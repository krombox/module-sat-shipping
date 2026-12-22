define([
    'ko',
    'Magento_Checkout/js/model/quote',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (ko, quote, satShipping) {
    'use strict';

    return function (BillingAddress) {
        return BillingAddress.extend({
            canUseShippingAddress: ko.computed(function () {
                return !satShipping.isSatCarrier()
                    && !quote.isVirtual()
                    && quote.shippingAddress()
                    && quote.shippingAddress().canUseForBilling();
            })
        });
    };
});
