define([
    'underscore',
    'mage/storage',
    'mage/translate',
    'Magento_Checkout/js/model/quote',
    'Magento_Checkout/js/model/url-builder',
    'Magento_Ui/js/form/element/ui-select',
    'Krombox_SatShipping/js/model/sat-shipping',
    'Krombox_SatShipping/js/action/load-city'
], function (
    _,
    storage,
    $t,
    quote,
    urlBuilder,
    UiSelect,
    satShipping,
    loadCity
) {
    'use strict';

    return UiSelect.extend({
        defaults: {
            template: 'ui/form/field',
            elementTmpl: 'ui/grid/filters/elements/ui-select',
            customScope: 'satShipping',
            additionalClasses: 'satshipping-city',
            multiple: false,
            disableLabel: true,
            filterOptions: true,
            searchOptions: true,
            showFilteredQuantity: false,
            showPath: false,
            openLevelsAction: false,
            showOpenLevelsActionIcon: false,
            filterRateLimit: 300,
            filterRateLimitMethod: 'notifyWhenChangesStop',
            pageLimit: 50,
            filterPlaceholder: $t('Search city...'),
            emptyOptionsHtml: '<li>' + _.escape($t('No cities found')) + '</li>',
            selectedPlaceholders: {
                defaultPlaceholder: $t('Select a city'),
                lotPlaceholders: $t('Selected')
            }
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();

            this.searchItems = [];
            this.searchSeq = 0;
            this.isUpdatingOptions = false;

            if (satShipping.cities().length) {
                this.applyCityOptions(satShipping.cities());

                if (satShipping.cityRef()) {
                    this.value(satShipping.cityRef());
                }
            } else {
                storage.get(urlBuilder.createUrl('/satshipping/cities', {})).done(function (items) {
                    satShipping.cities(Array.isArray(items) ? items : []);
                });
            }

            this.subscriptions = [
                satShipping.cities.subscribe(function (items) {
                    if (!(this.filterInputValue() || '').trim()) {
                        this.applyCityOptions(items);
                    }

                    if (satShipping.cityRef() && !_.isString(this.value())) {
                        this.value(satShipping.cityRef());
                    }
                }, this),
                satShipping.cityRef.subscribe(function (cityRef) {
                    var current = _.isString(this.value()) ? this.value() : '',
                        next = cityRef || '';

                    if (current !== next) {
                        this.value(next);
                    }
                }, this),
                quote.shippingMethod.subscribe(function () {
                    if (satShipping.isSatCarrier()) {
                        this.applyCityOptions(
                            (this.filterInputValue() || '').trim() ? this.searchItems : satShipping.cities()
                        );
                    }
                }, this)
            ];

            return this;
        },

        /**
         * @inheritdoc
         */
        destroy: function () {
            _.each(this.subscriptions, function (subscription) {
                subscription.dispose();
            });

            return this._super();
        },

        /**
         * @inheritdoc
         */
        onUpdate: function (value) {
            var cityRef = _.isString(value) ? value : '',
                city;

            this._super(value);

            if (this.isUpdatingOptions || satShipping.cityRef() === cityRef) {
                return;
            }

            city = this.findCity(cityRef);

            if (cityRef && city) {
                loadCity.select(city);
                satShipping.saveSelection();
            } else if (!cityRef) {
                loadCity.clear();
            }
        },

        /**
         * @inheritdoc
         */
        getSelected: function () {
            var cityRef = this.value(),
                city = _.isString(cityRef) ? this.findCity(cityRef) : null;

            return city ? [this.formatCityOption(city)] : [];
        },

        /**
         * Remote city search by query string.
         *
         * @param {String} searchKey
         */
        loadOptions: function (searchKey) {
            var query = (searchKey || '').trim(),
                seq,
                url;

            if (!query) {
                this.searchItems = [];
                this.applyCityOptions(satShipping.cities());
                this.loading(false);

                return;
            }

            seq = ++this.searchSeq;
            this.loading(true);
            url = urlBuilder.createUrl('/satshipping/cities', {})
                + '?query=' + encodeURIComponent(query)
                + '&limit=' + encodeURIComponent(this.pageLimit);

            storage.get(url).done(function (items) {
                if (seq !== this.searchSeq) {
                    return;
                }

                this.searchItems = Array.isArray(items) ? items : [];
                this.applyCityOptions(this.searchItems);
            }.bind(this)).fail(function () {
                if (seq === this.searchSeq) {
                    this.searchItems = [];
                    this.applyCityOptions([]);
                }
            }.bind(this)).always(function () {
                if (seq === this.searchSeq) {
                    this.loading(false);
                }
            }.bind(this));
        },

        /**
         * Disable infinite scroll pagination (backend search is limit-based).
         */
        onScrollDown: function () {
        },

        /**
         * @param {Array} items
         */
        applyCityOptions: function (items) {
            this.isUpdatingOptions = true;
            try {
                this.options(_.map(items || [], this.formatCityOption, this));
            } finally {
                this.isUpdatingOptions = false;
            }
        },

        /**
         * @param {String} cityRef
         * @return {Object|null}
         */
        findCity: function (cityRef) {
            if (!cityRef) {
                return null;
            }

            return _.find(satShipping.cities(), function (item) {
                return item.ref === cityRef;
            }) || _.find(this.searchItems || [], function (item) {
                return item.ref === cityRef;
            }) || null;
        },

        /**
         * @inheritdoc
         */
        isLabelDecoration: function (data) {
            return this._super(data) || !!(data && data.disabled);
        },

        /**
         * @inheritdoc
         */
        toggleOptionSelected: function (data) {
            if (data && data.disabled) {
                return this;
            }

            return this._super(data);
        },

        /**
         * @param {Object} city
         * @return {Boolean}
         */
        isCitySupported: function (city) {
            if (satShipping.isDoorMethod()) {
                return !!city.has_door_delivery;
            }

            if (satShipping.isBranchMethod()) {
                return !!city.has_branch;
            }

            return true;
        },

        /**
         * @param {Object} city
         * @return {String}
         */
        getUnavailableHint: function (city) {
            if (satShipping.isDoorMethod() && city.has_branch) {
                return ' (' + $t('branch only') + ')';
            }

            if (satShipping.isBranchMethod() && city.has_door_delivery) {
                return ' (' + $t('door only') + ')';
            }

            return ' (' + $t('unavailable') + ')';
        },

        /**
         * @param {Object} city
         * @return {Object}
         */
        formatCityOption: function (city) {
            var label = city.description + (city.region ? ', ' + city.region : ''),
                disabled = !this.isCitySupported(city);

            if (disabled) {
                label += this.getUnavailableHint(city);
            }

            return {
                label: label,
                value: city.ref,
                disabled: disabled
            };
        }
    });
});
