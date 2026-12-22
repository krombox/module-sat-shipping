define([
    'Krombox_SatShipping/js/model/sat-shipping',
    'mage/translate'
], function (satShipping, $t) {
    'use strict';

    return function (target) {
        return target.extend({
            /**
             * @inheritdoc
             */
            validateShippingInformation: function () {
                var isValid = this._super();

                if (!isValid) {
                    return isValid;
                }

                return this.validateSatShipping();
            },

            /**
             * Validate SAT Shipping UI form fields and city service availability
             *
             * @return {Boolean}
             */
            validateSatShipping: function () {
                if (!satShipping.isSatCarrier()) {
                    return true;
                }

                if (satShipping.isBranchMethod() && satShipping.cityRef() && !satShipping.hasBranchService()) {
                    this.errorValidationMessage(
                        $t('SAT Shipping branch pickup is not available for the selected city.')
                    );

                    return false;
                }

                if (satShipping.isDoorMethod() && satShipping.cityRef() && !satShipping.hasDoorService()) {
                    this.errorValidationMessage(
                        $t('SAT Shipping to door is not available for the selected city.')
                    );

                    return false;
                }

                this.source.set('params.invalid', false);
                this.source.trigger('satShipping.data.validate');

                if (this.source.get('params.invalid')) {
                    this.focusInvalid();

                    return false;
                }

                return true;
            }
        });
    };
});
