define([
    'ko',
    'mage/translate',
    'Magento_Ui/js/form/element/abstract',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (ko, $t, Abstract, satShipping) {
    'use strict';

    var UNAVAILABLE_MESSAGE = $t('Door delivery is not available in the selected city. Please choose another city or the Branch delivery method.');

    return Abstract.extend({
        defaults: {
            template: 'ui/form/field',
            customScope: 'satShipping',
            additionalClasses: 'satshipping-door',
            valueUpdate: 'afterkeydown'
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();

            this.value(satShipping.doorAddress());

            this.doorAddressSubscription = satShipping.doorAddress.subscribe(function (doorAddress) {
                if ((this.value() || '') !== (doorAddress || '')) {
                    this.value(doorAddress || '');
                }
            }, this);

            return this;
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super();

            this.visibilityComputed = ko.computed(function () {
                var isVisible = satShipping.isDoorMethod() && !!satShipping.cityRef(),
                    isUnavailable = isVisible && !satShipping.hasDoorService();

                this.visible(isVisible);
                this.disabled(isUnavailable);
                this.notice(isUnavailable ? UNAVAILABLE_MESSAGE : '');

                if (!isVisible || isUnavailable) {
                    this.error(false);
                }
            }, this);

            return this;
        },

        /**
         * @inheritdoc
         */
        destroy: function () {
            if (this.visibilityComputed) {
                this.visibilityComputed.dispose();
            }

            if (this.doorAddressSubscription) {
                this.doorAddressSubscription.dispose();
            }

            return this._super();
        },

        /**
         * @inheritdoc
         */
        onUpdate: function (value) {
            var doorAddress = value || '';

            this._super(value);

            if (satShipping.doorAddress() !== doorAddress) {
                satShipping.doorAddress(doorAddress);
            }
        }
    });
});
