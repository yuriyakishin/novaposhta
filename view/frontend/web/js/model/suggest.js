/**
 * Suggestion list for a text input: debounced requests, only the latest answer shown, keyboard navigation.
 */
define([
    'ko',
    'underscore'
], function (ko, _) {
    'use strict';

    /**
     * @param {Function} fetch query => jQuery.Deferred with a list of items
     * @param {Function} onChoose item => void
     * @return {Object}
     */
    return function (fetch, onChoose) {
        var self = {
                id: _.uniqueId('yu-np-suggest-'),
                items: ko.observableArray([]),
                activeIndex: ko.observable(-1),
                isOpen: ko.observable(false)
            },
            lastRequest = 0,
            load = _.debounce(function (query) {
                var request = ++lastRequest;

                fetch(query).done(function (items) {
                    if (request === lastRequest) {
                        self.items(items || []);
                        self.activeIndex(-1);
                        self.isOpen(true);
                    }
                }).fail(function () {
                    if (request === lastRequest) {
                        self.items([]);
                    }
                });
            }, 300);

        self.hasItems = ko.pureComputed(function () {
            return self.isOpen() && self.items().length > 0;
        });

        self.activeId = ko.pureComputed(function () {
            return self.activeIndex() >= 0 ? self.optionId(self.activeIndex()) : null;
        });

        /**
         * @param {String} query
         */
        self.search = function (query) {
            load(query);
        };

        self.close = function () {
            lastRequest++;
            self.isOpen(false);
            self.activeIndex(-1);

            return true;
        };

        /**
         * Forgets the items too: they belong to a city or method that is no longer chosen.
         */
        self.clear = function () {
            self.close();
            self.items([]);
        };

        /**
         * @param {Object} item
         * @return {Boolean} false keeps the focus in the input
         */
        self.choose = function (item) {
            self.close();
            onChoose(item);

            return false;
        };

        /**
         * @param {Number} index
         * @return {String}
         */
        self.optionId = function (index) {
            return self.id + '-' + index;
        };

        /**
         * @param {*} data
         * @param {KeyboardEvent} event
         * @return {Boolean} true lets the key do its usual job
         */
        self.onKeyDown = function (data, event) {
            var count = self.items().length,
                index = self.activeIndex();

            switch (event.key) {
                case 'ArrowDown':
                    if (count) {
                        self.isOpen(true);
                        self.activeIndex((index + 1) % count);
                    }

                    return false;
                case 'ArrowUp':
                    if (count) {
                        self.activeIndex(index <= 0 ? count - 1 : index - 1);
                    }

                    return false;
                case 'Enter':
                    if (self.hasItems() && index >= 0) {
                        return self.choose(self.items()[index]);
                    }

                    return true;
                case 'Escape':
                    self.close();

                    return false;
                default:
                    return true;
            }
        };

        return self;
    };
});
