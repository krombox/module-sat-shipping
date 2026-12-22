define([
    'ko',
    'uiComponent',
    'Krombox_SatShipping/js/model/sat-shipping',
    'Krombox_SatShipping/js/action/sync-shipping-address'
], function (ko, Component, satShipping, syncShippingAddress) {
    'use strict';

    return Component.extend({
        defaults: {
            template: 'Krombox_SatShipping/sat-shipping'
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();
            syncShippingAddress();

            return this;
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super();

            this.isVisible = ko.pureComputed(function () {
                return satShipping.isSatCarrier();
            });

            return this;
        }
    });
});
