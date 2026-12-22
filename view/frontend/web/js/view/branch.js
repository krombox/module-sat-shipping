define([
    'ko',
    'underscore',
    'mage/translate',
    'Magento_Ui/js/form/element/ui-select',
    'Krombox_SatShipping/js/model/sat-shipping'
], function (ko, _, $t, UiSelect, satShipping) {
    'use strict';

    var UNAVAILABLE_MESSAGE = $t('Branch pickup is not available in the selected city. Please choose another city or the Door Delivery method.');

    return UiSelect.extend({
        defaults: {
            template: 'ui/form/field',
            elementTmpl: 'ui/grid/filters/elements/ui-select',
            customScope: 'satShipping',
            additionalClasses: 'satshipping-branch',
            multiple: false,
            disableLabel: true,
            filterOptions: true,
            searchOptions: false,
            showFilteredQuantity: false,
            showPath: false,
            openLevelsAction: false,
            showOpenLevelsActionIcon: false,
            filterPlaceholder: $t('Search branch...'),
            emptyOptionsHtml: '<li>' + _.escape($t('No branches found')) + '</li>',
            selectedPlaceholders: {
                defaultPlaceholder: $t('Select a branch'),
                lotPlaceholders: $t('Selected')
            }
        },

        /**
         * @inheritdoc
         */
        initialize: function () {
            this._super();

            this.updateOptions();
            if (satShipping.branchRef()) {
                this.value(satShipping.branchRef());
            }

            this.subscriptions = [
                satShipping.branches.subscribe(this.updateOptions, this),
                satShipping.branchRef.subscribe(function (branchRef) {
                    var current = _.isString(this.value()) ? this.value() : '',
                        next = branchRef || '';

                    if (current !== next) {
                        this.value(next);
                    }
                }, this)
            ];

            return this;
        },

        /**
         * @inheritdoc
         */
        initObservable: function () {
            this._super();

            this.visibilityComputed = ko.computed(function () {
                var isVisible = satShipping.isBranchMethod() && !!satShipping.cityRef(),
                    isUnavailable = isVisible && !satShipping.hasBranchService();

                this.visible(isVisible);
                this.disabled(isUnavailable);
                this.notice(isUnavailable ? UNAVAILABLE_MESSAGE : '');

                if (!isVisible || isUnavailable) {
                    this.error(false);
                    this.listVisible(false);
                }
            }, this);

            return this;
        },

        /**
         * @inheritdoc
         */
        destroy: function () {
            if (this.visibilityComputed) {
                this.visibilityComputed.dispose();
            }

            _.each(this.subscriptions, function (subscription) {
                subscription.dispose();
            });

            return this._super();
        },

        /**
         * @inheritdoc
         */
        onUpdate: function (value) {
            var branchRef = _.isString(value) ? value : '';

            this._super(value);

            if (satShipping.branchRef() === branchRef) {
                return;
            }

            satShipping.branchRef(branchRef);
        },

        /**
         * @inheritdoc
         */
        getSelected: function () {
            var branchRef = this.value(),
                branch = _.isString(branchRef) ? this.findBranch(branchRef) : null;

            return branch ? [this.formatBranchOption(branch)] : [];
        },

        /**
         * Filter branches locally by search input
         */
        filterOptionsList: function () {
            var query = (this.filterInputValue() || '').trim().toLowerCase(),
                mapped = _.map(satShipping.branches(), this.formatBranchOption, this);

            this.cleanHoveredElement();
            this.options(query
                ? _.filter(mapped, function (option) {
                    return option.label.toLowerCase().indexOf(query) !== -1;
                })
                : mapped
            );
        },

        /**
         * Rebuild options and prune a stale selection
         */
        updateOptions: function () {
            var current = _.isString(this.value()) ? this.value() : '';

            this.filterInputValue('');
            this.filterOptionsList();

            if (current && !this.findBranch(current)) {
                this.value('');
            }
        },

        /**
         * @param {String} branchRef
         * @return {Object|null}
         */
        findBranch: function (branchRef) {
            if (!branchRef) {
                return null;
            }

            return _.find(satShipping.branches(), function (item) {
                return item.ref === branchRef;
            }) || null;
        },

        /**
         * @param {Object} branch
         * @return {Object}
         */
        formatBranchOption: function (branch) {
            return {
                label: branch.description + (branch.address ? ' — ' + branch.address : ''),
                value: branch.ref
            };
        }
    });
});
