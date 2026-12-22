define([
    'mage/utils/wrapper',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (wrapper, satShipping) {
    'use strict';

    return function (payloadExtender) {
        return wrapper.wrap(payloadExtender, function (originalAction, payload) {
            var address;

            payload = originalAction(payload);

            if (!satShipping.isSatCarrier() || !payload.addressInformation || !payload.addressInformation.shipping_address) {
                return payload;
            }

            address = Object.assign({}, payload.addressInformation.shipping_address);
            address.extension_attributes = Object.assign(
                {},
                address.extensionAttributes || {},
                address.extension_attributes || {},
                {
                    satshipping_city_ref: satShipping.cityRef(),
                    satshipping_branch_ref: satShipping.branchRef(),
                    satshipping_door_address: satShipping.doorAddress()
                }
            );
            delete address.extensionAttributes;
            payload.addressInformation.shipping_address = address;

            return payload;
        });
    };
});
