define([
    'ko',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (ko, satShipping) {
    'use strict';

    return function (AddressRenderer) {
        return AddressRenderer.extend({
            /**
             * @inheritdoc
             */
            initObservable: function () {
                var baseVisible;

                this._super();
                baseVisible = this.visible;

                if (ko.isObservable(baseVisible)) {
                    this.visible = ko.computed({
                        read: function () {
                            return baseVisible() && !satShipping.isSatCarrier();
                        },
                        write: function (value) {
                            baseVisible(value);
                        }
                    });
                }

                return this;
            }
        });
    };
});
