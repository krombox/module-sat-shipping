define([
    'mage/storage',
    'Magento_Checkout/js/model/url-builder',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (storage, urlBuilder, satShipping) {
    'use strict';

    var cache = {};

    if (satShipping.cityRef() && satShipping.branches().length) {
        cache[satShipping.cityRef()] = satShipping.branches();
    }

    /**
     * Load active branches for the selected city with in-memory caching.
     *
     * @param {Object} city
     */
    return function (city) {
        var cityRef = city && city.ref ? city.ref : '',
            serviceUrl;

        if (!cityRef || !city.has_branch) {
            satShipping.branches([]);
            return;
        }

        if (cache[cityRef]) {
            satShipping.branches(cache[cityRef]);
            return;
        }

        satShipping.branches([]);
        serviceUrl = urlBuilder.createUrl('/satshipping/cities/:cityRef/branches', {
            cityRef: cityRef
        });

        storage.get(serviceUrl).done(function (items) {
            var list = Array.isArray(items) ? items : [];

            cache[cityRef] = list;

            if (satShipping.cityRef() === cityRef) {
                satShipping.branches(list);
            }
        });
    };
});
