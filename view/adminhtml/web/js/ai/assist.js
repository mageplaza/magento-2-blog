/**
 * Mageplaza
 *
 * NOTICE OF LICENSE
 *
 * This source file is subject to the Mageplaza.com license that is
 * available through the world-wide-web at this URL:
 * https://www.mageplaza.com/LICENSE.txt
 *
 * DISCLAIMER
 *
 * Do not edit or add to this file if you wish to upgrade this extension to newer
 * version in the future.
 *
 * @category    Mageplaza
 * @package     Mageplaza_Blog
 * @copyright   Copyright (c) Mageplaza (https://www.mageplaza.com/)
 * @license     https://www.mageplaza.com/LICENSE.txt
 */


define([
    'jquery',
    'underscore',
    'uiRegistry',
    'mage/translate',
    'Mageplaza_Blog/js/ai/client'
], function ($, _, registry, $t, client) {
    'use strict';

    var EDITOR_ID = 'post_post_content';

    /**
     * @returns {String}
     */
    function getContent() {
        var editor = window.tinyMCE && window.tinyMCE.get(EDITOR_ID);

        return editor ? editor.getContent() : $('#' + EDITOR_ID).val() || '';
    }

    /**
     * @returns {String}
     */
    function getStoreIds() {
        var value = $('#post_store_ids').val();

        return _.isArray(value) ? value.join(',') : value || '';
    }

    /**
     * @param {String} selector
     * @param {String} value
     * @param {Object} ask
     * @param {Function} done
     */
    function setField(selector, value, ask, done) {
        var $field = $(selector),
            apply = function () {
                $field.val(value).trigger('change');
                done();
            };

        if (!$field.val()) {
            apply();

            return;
        }
        client.ask(ask.title, ask.text, $t('Replace'), apply);
    }

    /**
     * @param {String} scope
     * @param {Number} id
     * @returns {Boolean}
     */
    function isSelected(scope, id) {
        var component = registry.get(scope);

        return !!component && _.contains(_.map(component.value(), String), String(id));
    }

    /**
     * @param {String} scope
     * @param {Number} id
     * @returns {Boolean}
     */
    function selectTerm(scope, id) {
        var component = registry.get(scope);

        if (!component || isSelected(scope, id)) {
            return false;
        }
        component.value(_.map(component.value(), String).concat(String(id)));

        return true;
    }

    function keyClick(event) {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            $(this).trigger('click');
        }
    }

    function addOption(scope, term) {
        var component = registry.get(scope);

        if (component && !_.some(component.options(), function (o) {
            return String(o.value) === String(term.id);
        })) {
            component.setOption({value: String(term.id), label: term.name, is_active: 1, parent: 0});
        }
    }

    return function (config, element) {
        var $root = $(element),
            $buttons = $root.find('[data-ai-type]'),
            $message = $root.find('.mpblog-ai-message'),
            $result = $root.find('.mpblog-ai-result'),
            $panel = $root.closest('.mpblog-ai-assist');

        function toggle() {
            $panel.toggleClass('_on', !!($('#post_name').val() || getContent()));
        }

        $(document).on('input change keyup', '#post_name, #' + EDITOR_ID, toggle);
        // ponytail: poll for TinyMCE edits instead of wiring editor events, ceiling 500ms latency
        setInterval(toggle, 500);
        toggle();

        if (!config.url) {
            return;
        }

        /**
         * @param {String} title
         * @returns {jQuery}
         */
        function section(title) {
            var $section = $('<div class="mpblog-ai-section"/>');

            if (title) {
                $('<h4/>').text(title).appendTo($section);
            }

            return $section.appendTo($result);
        }

        /**
         * @param {String} text
         * @returns {jQuery}
         */
        function note(text) {
            return $('<p class="mpblog-ai-note"/>').text(text);
        }

        /**
         * @param {String} shortDescription
         */
        function renderShort(shortDescription) {
            var $section = section($t('Short description'));

            $('<div class="mpblog-ai-short"/>').text(shortDescription).appendTo($section);
            $('<button type="button" class="action-default"/>').append($('<span/>').text($t('Use this description')))
                .on('click', function () {
                    setField('#post_short_description', shortDescription, {
                        title: $t('Replace short description'),
                        text: $t('Replace the current Short Description with the AI suggestion?')
                    }, function () {
                        client.message($message, 'success', $t('Short description filled in.'));
                    });
                }).appendTo($section);
        }

        /**
         * @param {Array} titles
         */
        function renderTitles(titles) {
            var $section = section($t('Title suggestions (click to set as Name)')),
                $list = $('<ul class="mpblog-ai-list"/>').appendTo($section);

            _.each(titles, function (title) {
                $('<li/>').append($('<span/>').text(title))
                    .append($('<small/>').text($t('%1 chars').replace('%1', title.length)))
                    .on('click', function () {
                        setField('#post_name', title, {
                            title: $t('Replace post name'),
                            text: $t('Replace the current Name with "%1"? The URL key stays unchanged.')
                                .replace('%1', title)
                        }, function () {
                            client.message($message, 'success', $t('Name updated.'));
                        });
                    }).appendTo($list).attr({role: 'button', tabindex: 0}).on('keydown', keyClick);
            });
            note($t('The URL Key is not changed.')).appendTo($section);
        }

        /**
         * @param {Object} response
         */
        function renderTaxonomy(response) {
            var $section = section(''),
                groups = {
                    tags: {scope: 'blogTag.blog_select_tag', title: $t('Tags'), type: 'tag'},
                    topics: {scope: 'blogTopic.blog_select_topic', title: $t('Topics'), type: 'topic'}
                },
                found = false;

            _.each(groups, function (info, key) {
                var group = response[key] || {},
                    $chips;

                if (_.isEmpty(group.existing) && _.isEmpty(group['new'])) {
                    return;
                }
                found = true;
                $('<h4/>').text(info.title).appendTo($section);
                $chips = $('<div class="mpblog-ai-chips"/>').appendTo($section);
                _.each(group.existing || [], function (item) {
                    var $chip = $('<span class="mpblog-ai-chip" role="button" tabindex="0"/>').on('keydown', keyClick).text(item.name)
                        .attr('title', $t('Existing, click to add')).appendTo($chips);

                    if (isSelected(info.scope, item.id)) {
                        $chip.addClass('_on');

                        return;
                    }
                    $chip.on('click', function () {
                        if (selectTerm(info.scope, item.id)) {
                            $chip.addClass('_on').off('click');
                        }
                    });
                });
                _.each(group['new'] || [], function (name) {
                    var $chip = $('<span class="mpblog-ai-chip _new" role="button" tabindex="0"/>').on('keydown', keyClick)
                        .text($t('+ %1 (new)').replace('%1', name))
                        .appendTo($chips);

                    if (!(config.canCreate || {})[key]) {
                        $chip.addClass('_static');

                        return;
                    }
                    $chip.attr('title', $t('New, click to create and add')).on('click', function () {
                        if ($chip.hasClass('_busy')) {
                            return;
                        }
                        $chip.addClass('_busy');
                        client.post(config.createUrl, {type: info.type, name: name}, $chip)
                            .done(function (response) {
                                addOption(info.scope, response);
                                selectTerm(info.scope, response.id);
                                $chip.removeClass('_new').addClass('_on').off('click')
                                    .text(response.name).attr('title', $t('Created and added'));
                            }).fail(function (text) {
                                client.message($message, 'error', text);
                            }).always(function () {
                                $chip.removeClass('_busy');
                            });
                    });
                });
            });
            if (!found) {
                $section.remove();

                return;
            }
            note($t('Blue chips are existing. Dashed chips are new and are created when clicked.')).appendTo($section);
        }

        /**
         * @param {Object} response
         */
        function render(response) {
            $result.empty();
            if (response.short_description) {
                renderShort(response.short_description);
            }
            if (!_.isEmpty(response.titles)) {
                renderTitles(response.titles);
            }
            if (response.tags || response.topics) {
                renderTaxonomy(response);
            }
            if (!$result.children().length) {
                $('<div/>').text($t('No suggestions found.')).appendTo($result);
            }
        }

        $buttons.on('click', function () {
            $result.empty();
            $message.empty().append($('<span class="mpblog-ai-loading"/>').text($t('Generating...')));
            client.post(config.url, {
                type: $(this).data('ai-type'),
                name: $('#post_name').val(),
                content: getContent(),
                'store_ids': getStoreIds()
            }, $buttons).done(function (response) {
                $message.empty();
                render(response);
            }).fail(function (text) {
                client.message($message, 'error', text);
            });
        });
    };
});
