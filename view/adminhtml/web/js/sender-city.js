define([
    'jquery',
    'underscore',
    'mage/translate',
    'Magento_Ui/js/form/element/ui-select'
], function ($, _, $t, UiSelect) {
    'use strict';

    return UiSelect.extend({
        defaults: {
            template: 'ui/grid/filters/elements/ui-select',
            value: '',
            multiple: false,
            filterOptions: true,
            searchOptions: true,
            showFilteredQuantity: false,
            filterRateLimit: 300,
            filterRateLimitMethod: 'notifyWhenChangesStop',
            filterPlaceholder: $t('Search city...'),
            emptyOptionsHtml: '<li>' + _.escape($t('No cities found')) + '</li>',
            selectedPlaceholders: {
                defaultPlaceholder: $t('Select a city')
            }
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();
            this.defaultOptions = this.cacheOptions.plain.slice();
            this.searchSeq = 0;

            return this;
        },

        /**
         * @inheritdoc
         */
        onUpdate: function (value) {
            var cityRef = _.isString(value) ? value : '',
                $input = $('#' + this.inputId);

            this._super(value);

            if (String($input.val() || '') !== cityRef) {
                $input.val(cityRef);

                if ($input.length) {
                    $input[0].dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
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
                this.options(this.defaultOptions.slice());
                this.loading(false);

                return;
            }

            seq = ++this.searchSeq;
            this.loading(true);
            url = this.citiesUrl
                + '?query=' + encodeURIComponent(query)
                + '&limit=' + encodeURIComponent(this.pageLimit);

            $.getJSON(url).done(function (items) {
                var mapped;

                if (seq !== this.searchSeq) {
                    return;
                }

                mapped = _.map(Array.isArray(items) ? items : [], function (city) {
                    var region = (city.region || '').trim();

                    return {
                        value: String(city.ref || ''),
                        label: String(city.description || '') + (region ? ', ' + region : '')
                    };
                });

                this.mergeIntoCache(mapped);
                this.options(mapped);
            }.bind(this)).fail(function () {
                if (seq === this.searchSeq) {
                    this.options([]);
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
         * Keep newly searched options in cacheOptions.plain so getSelected()/setCaption() always resolve them.
         *
         * @param {Array} items
         */
        mergeIntoCache: function (items) {
            var existing = _.indexBy(this.cacheOptions.plain, 'value');

            _.each(items, function (item) {
                if (!existing[item.value]) {
                    this.cacheOptions.plain.push(item);
                    existing[item.value] = item;
                }
            }, this);
        }
    });
});
