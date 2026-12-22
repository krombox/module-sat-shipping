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
            showFilteredQuantity: false,
            filterPlaceholder: $t('Search branch...'),
            emptyOptionsHtml: '<li>' + _.escape($t('No branches found')) + '</li>',
            selectedPlaceholders: {
                defaultPlaceholder: $t('Select a branch')
            }
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();
            this.loadSeq = 0;

            $('#' + this.cityInputId).on('change', this.onCityChange.bind(this));

            return this;
        },

        /**
         * @inheritdoc
         */
        onUpdate: function (value) {
            var branchRef = _.isString(value) ? value : '',
                $input = $('#' + this.inputId);

            this._super(value);

            if (String($input.val() || '') !== branchRef) {
                $input.val(branchRef);
            }
        },

        /**
         * Reload branches when the sender city hidden input changes.
         */
        onCityChange: function () {
            var cityRef = String($('#' + this.cityInputId).val() || '').trim(),
                seq = ++this.loadSeq,
                url;

            this.filterInputValue('');
            this.value('');
            $('#' + this.inputId).val('');

            if (!cityRef) {
                this.setBranchOptions([]);
                this.loading(false);

                return;
            }

            this.loading(true);
            url = this.branchesUrl.replace(':cityRef', encodeURIComponent(cityRef));

            $.getJSON(url).done(function (items) {
                var mapped;

                if (seq !== this.loadSeq) {
                    return;
                }

                mapped = _.map(Array.isArray(items) ? items : [], function (branch) {
                    var address = (branch.address || '').trim();

                    return {
                        value: String(branch.ref || ''),
                        label: String(branch.description || '') + (address ? ' — ' + address : '')
                    };
                });

                this.setBranchOptions(mapped);
            }.bind(this)).fail(function () {
                if (seq === this.loadSeq) {
                    this.setBranchOptions([]);
                }
            }.bind(this)).always(function () {
                if (seq === this.loadSeq) {
                    this.loading(false);
                }
            }.bind(this));
        },

        /**
         * Replace ui-select options and its internal cache together.
         *
         * @param {Array} items
         */
        setBranchOptions: function (items) {
            this.cacheOptions.plain = items.slice();
            this.cacheOptions.tree = items.slice();
            this.options(items.slice());
        }
    });
});
