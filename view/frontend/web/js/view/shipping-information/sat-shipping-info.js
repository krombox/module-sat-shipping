define([
    'uiComponent',
    'mage/translate',
    'Magento_Checkout/js/model/quote',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (Component, $t, quote, satShipping) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Krombox_SatShipping/shipping-information/sat-shipping-info'
        },

        /**
         * @return {Boolean}
         */
        isVisible: function () {
            return Boolean(this.getInfoValue());
        },

        /**
         * @return {String}
         */
        getInfoLabel: function () {
            return satShipping.isBranchMethod() ? $t('SAT - Branch') : $t('SAT - Door Address');
        },

        /**
         * @return {String}
         */
        getInfoValue: function () {
            var value = satShipping.isBranchMethod()
                ? satShipping.branchName()
                : (satShipping.isDoorMethod() ? satShipping.doorAddress() : '');

            return (value || '').trim();
        },

        /**
         * @return {String}
         */
        getCityName: function () {
            return (satShipping.cityName() || '').trim();
        },

        /**
         * @return {String}
         */
        getRecipientName: function () {
            var address = quote.shippingAddress();

            return address
                ? [address.prefix, address.firstname, address.middlename, address.lastname, address.suffix]
                    .filter(Boolean)
                    .join(' ')
                : '';
        },

        /**
         * @return {String}
         */
        getTelephone: function () {
            var address = quote.shippingAddress();

            return (address && address.telephone) || '';
        }
    });
});
