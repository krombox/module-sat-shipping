define([
    'ko',
    'mage/storage',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/shipping-rate-registry',
    'Magento_Checkout/js/model/url-builder',
    'Magento_Customer/js/model/customer'
], function (ko, storage, quote, rateRegistry, urlBuilder, customer) {
    'use strict';

    var satConfig = (window.checkoutConfig && window.checkoutConfig.satShipping) || {},
        CARRIER_CODE = satConfig.carrierCode || 'satshipping',
        METHOD_BRANCH = satConfig.methodBranch || 'branch',
        METHOD_DOORS = satConfig.methodDoors || 'doors';

    var initialCities = Array.isArray(satConfig.cities) ? satConfig.cities : [],
        initialBranches = Array.isArray(satConfig.branches) ? satConfig.branches : [],
        cities = ko.observableArray(initialCities),
        branches = ko.observableArray(initialBranches),
        cityRef = ko.observable(''),
        branchRef = ko.observable(''),
        doorAddress = ko.observable(''),
        selectedCity = ko.pureComputed(function () {
            return findByRef(cities(), cityRef());
        }),
        selectedBranch = ko.pureComputed(function () {
            return findByRef(branches(), branchRef());
        }),
        cityName = ko.pureComputed(function () {
            var city = selectedCity();

            return city ? joinParts(city.description || city.text, city.region) : '';
        }),
        hasBranchService = ko.pureComputed(function () {
            return !!(selectedCity() && selectedCity().has_branch);
        }),
        hasDoorService = ko.pureComputed(function () {
            return !!(selectedCity() && selectedCity().has_door_delivery);
        }),
        branchName = ko.pureComputed(function () {
            var branch = selectedBranch();

            return branch ? joinParts(branch.description, branch.address) : '';
        }),
        streetAddress = ko.pureComputed(getStreetAddress);

    /**
     * @param {Array} items
     * @param {String} ref
     * @return {Object|null}
     */
    function findByRef(items, ref) {
        if (!ref) {
            return null;
        }

        return items.find(function (item) {
            return item.ref === ref;
        }) || null;
    }

    /**
     * @param {String} primary
     * @param {String} [secondary]
     * @return {String}
     */
    function joinParts(primary, secondary) {
        return [primary, secondary].filter(Boolean).join(', ');
    }

    /**
     * Hydrate initial city/branch/door state from checkoutConfig.
     */
    function initFromConfig() {
        if (!findByRef(initialCities, satConfig.cityRef)) {
            return;
        }

        cityRef(satConfig.cityRef);

        if (findByRef(initialBranches, satConfig.branchRef)) {
            branchRef(satConfig.branchRef);
        }

        doorAddress(satConfig.doorAddress || '');
    }

    initFromConfig();

    /**
     * Value exported to the shipping address street line 0:
     * door address for door delivery, branch name for branch pickup.
     *
     * @return {String}
     */
    function getStreetAddress() {
        if (isCarrierMethod(METHOD_DOORS)) {
            return doorAddress();
        }

        if (isCarrierMethod(METHOD_BRANCH)) {
            return branchName();
        }

        return branchName() || doorAddress();
    }

    /**
     * Force shipping rates re-estimation
     */
    function refreshRates() {
        var address = quote.shippingAddress();

        if (!address || typeof address.getCacheKey !== 'function') {
            return;
        }

        rateRegistry.set(address.getCacheKey(), false);
        quote.shippingAddress.notifySubscribers(address);
    }

    /**
     * @return {Boolean}
     */
    function isSatCarrier() {
        var method = quote.shippingMethod();

        return !!method && method.carrier_code === CARRIER_CODE;
    }

    /**
     * @param {String} methodName
     * @return {Boolean}
     */
    function isCarrierMethod(methodName) {
        return isSatCarrier() && quote.shippingMethod().method_code === methodName;
    }

    /**
     * @return {Boolean}
     */
    function isBranchMethod() {
        return isCarrierMethod(METHOD_BRANCH);
    }

    /**
     * @return {Boolean}
     */
    function isDoorMethod() {
        return isCarrierMethod(METHOD_DOORS);
    }

    /**
     * Persist the full SAT selection on quote_address, then re-estimate rates.
     * Callers send the complete state — dependents are reset by the caller
     * before invoking this, so stale refs cannot survive.
     */
    function saveSelection() {
        var serviceUrl = customer.isLoggedIn()
            ? urlBuilder.createUrl('/carts/mine/satshipping/details', {})
            : urlBuilder.createUrl('/guest-carts/:cartId/satshipping/details', {
                cartId: quote.getQuoteId()
            });

        storage.post(
            serviceUrl,
            JSON.stringify({
                details: {
                    city_ref: cityRef(),
                    branch_ref: branchRef(),
                    door_address: doorAddress()
                }
            })
        ).always(refreshRates);
    }

    return {
        cities: cities,
        cityRef: cityRef,
        cityName: cityName,
        branches: branches,
        hasBranchService: hasBranchService,
        hasDoorService: hasDoorService,
        branchRef: branchRef,
        branchName: branchName,
        doorAddress: doorAddress,
        streetAddress: streetAddress,
        saveSelection: saveSelection,
        refreshRates: refreshRates,
        isSatCarrier: isSatCarrier,
        isBranchMethod: isBranchMethod,
        isDoorMethod: isDoorMethod
    };
});
