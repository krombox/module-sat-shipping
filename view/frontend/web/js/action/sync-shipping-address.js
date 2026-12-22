define([
    'mage/storage',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/url-builder',
    'Krombox_SatShipping/js/model/sat-shipping',
    'Krombox_SatShipping/js/action/load-city'
], function (storage, quote, urlBuilder, satShipping, loadCity) {
    'use strict';

    var initialized = false,
        lastAddressKey = '',
        resolveSeq = 0;

    /**
     * Join non-empty street lines from a checkout address.
     *
     * @param {Object|null} address
     * @return {String}
     */
    function extractStreet(address) {
        var street = address && address.street,
            lines = [];

        if (Array.isArray(street)) {
            lines = street;
        } else if (street && typeof street === 'object') {
            lines = Object.keys(street).sort().map(function (key) {
                return street[key];
            });
        } else if (typeof street === 'string') {
            lines = [street];
        }

        return lines.map(function (line) {
            return (line || '').trim();
        }).filter(Boolean).join(', ');
    }

    /**
     * Build a stable key for the shipping address identity.
     *
     * @param {Object|null} address
     * @param {String} street
     * @return {String}
     */
    function buildAddressKey(address, street) {
        if (!address) {
            return '';
        }

        return [
            address.customerAddressId ? String(address.customerAddressId) : '',
            (address.city || '').trim().toLowerCase(),
            (address.region || '').trim().toLowerCase(),
            street.toLowerCase()
        ].join('|');
    }

    /**
     * Seed doorAddress from the checkout street when a city is selected and doorAddress is empty.
     *
     * @param {String} street
     */
    function seedDoorAddress(street) {
        if (satShipping.cityRef() && !satShipping.doorAddress() && street) {
            satShipping.doorAddress(street);
        }
    }

    /**
     * Apply a resolved SAT city and checkout street to the shared model.
     *
     * @param {Object} matched
     * @param {String} street
     */
    function applyMatchedCity(matched, street) {
        var cityChanged = satShipping.cityRef() !== matched.ref;

        if (cityChanged) {
            loadCity.select(matched);
        }

        if (street) {
            satShipping.doorAddress(street);
        }

        if (cityChanged) {
            satShipping.saveSelection();
        }
    }

    /**
     * Resolve a SAT city by name/region and apply it to the shared model.
     *
     * @param {String} city
     * @param {String} region
     * @param {String} street
     */
    function resolveCity(city, region, street) {
        var seq = ++resolveSeq,
            url = urlBuilder.createUrl('/satshipping/cities/resolve', {})
                + '?cityName=' + encodeURIComponent(city)
                + '&region=' + encodeURIComponent(region);

        storage.get(url).done(function (item) {
            var matched = item && item.ref ? item : null;

            if (seq !== resolveSeq) {
                return;
            }

            if (matched) {
                applyMatchedCity(matched, street);
            } else {
                loadCity.clear();
            }
        }).fail(function () {
            if (seq === resolveSeq) {
                loadCity.clear();
            }
        });
    }

    /**
     * Re-sync SAT city and door address when shippingAddress changes ("Ship Here" / "+New Address").
     *
     * @param {Object|null} address
     */
    function handleShippingAddressChange(address) {
        var street = extractStreet(address),
            nextKey = buildAddressKey(address, street),
            city = (address && address.city || '').trim(),
            region = (address && address.region || '').trim();

        if (!address || nextKey === lastAddressKey) {
            return;
        }

        if (lastAddressKey === '' && satShipping.cityRef()) {
            lastAddressKey = nextKey;
            seedDoorAddress(street);

            return;
        }

        lastAddressKey = nextKey;

        if (!city) {
            loadCity.clear();

            return;
        }

        resolveCity(city, region, street);
    }

    /**
     * Start listening to checkout shipping address changes (idempotent).
     */
    return function () {
        var initialAddress,
            street;

        if (initialized) {
            return;
        }

        initialized = true;
        initialAddress = quote.shippingAddress();
        street = extractStreet(initialAddress);
        lastAddressKey = buildAddressKey(initialAddress, street);
        seedDoorAddress(street);

        quote.shippingAddress.subscribe(handleShippingAddressChange);
    };
});
