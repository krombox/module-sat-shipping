define([
    'Krombox_SatShipping/js/model/sat-shipping',
    'Krombox_SatShipping/js/action/load-branches'
], function (satShipping, loadBranches) {
    'use strict';

    /**
     * Ensure selected city exists in satShipping.cities() so the select can display it.
     *
     * @param {Object} item
     */
    function ensureCityInOptions(item) {
        var current = satShipping.cities();

        if (!current.some(function (city) {
            return city.ref === item.ref;
        })) {
            satShipping.cities([item].concat(current));
        }
    }

    /**
     * Reset branch/door selections — a city change invalidates them
     */
    function resetDependents() {
        satShipping.branchRef('');
        satShipping.doorAddress('');
    }

    return {
        /**
         * Apply a city selection to the shared model.
         *
         * @param {Object} item {ref, description, region, has_branch, has_door_delivery}
         */
        select: function (item) {
            if (!item || !item.ref) {
                return;
            }

            ensureCityInOptions(item);
            satShipping.cityRef(item.ref);

            resetDependents();
            loadBranches(item);
        },

        /**
         * Clear the selected city and all dependent selections
         */
        clear: function () {
            if (!satShipping.cityRef() && !satShipping.branchRef() && !satShipping.doorAddress()) {
                return;
            }

            satShipping.cityRef('');
            satShipping.branches([]);

            resetDependents();
            satShipping.saveSelection();
        }
    };
});
