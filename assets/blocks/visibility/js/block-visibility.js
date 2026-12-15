/**
 * Dealerlux Gutenberg Block Visibility
 *
 * Extends supported Gutenberg blocks with date-based
 * visibility scheduling controls.
 */
(function (wp) {

    'use strict';

    const { addFilter } = wp.hooks;
    const { createHigherOrderComponent } = wp.compose;
    const { createElement: el, Fragment } = wp.element;
    const { InspectorControls } = wp.blockEditor;

    const {
        PanelBody,
        TextControl,
        Button,
        Notice
    } = wp.components;

    const { __ } = wp.i18n;
    const { date } = wp.date;

    const TEXT_DOMAIN = 'dealerlux-utility';

    const SUPPORTED_BLOCKS = [
        'core/group'
    ];

    const ATTR_START_DATE = 'sssStartDate';
    const ATTR_END_DATE = 'sssEndDate';

    /**
     * Validate a date using YYYY-MM-DD format.
     *
     * @param {string} value
     * @returns {boolean}
     */
    function isValidDate(value) {

        if (
            typeof value !== 'string' ||
            !/^\d{4}-\d{2}-\d{2}$/.test(value) ||
            value.startsWith('0000-')
        ) {
            return false;
        }

        const parsed = new Date(value + 'T00:00:00Z');

        return (
            !Number.isNaN(parsed.getTime()) &&
            parsed.toISOString().slice(0, 10) === value
        );
    }

    /**
     * Determine the current visibility schedule status.
     *
     * @param {string} startDate
     * @param {string} endDate
     * @returns {Object}
     */
    function getScheduleStatus(startDate, endDate) {

        // Use the WordPress website timezone.
        const today = date('Y-m-d', new Date());

        if (startDate === '' && endDate === '') {
            return {
                status: 'info',
                label: __('Always visible', TEXT_DOMAIN)
            };
        }

        if (
            (startDate !== '' && !isValidDate(startDate)) ||
            (endDate !== '' && !isValidDate(endDate))
        ) {
            return {
                status: 'error',
                label: __('Invalid date format.', TEXT_DOMAIN)
            };
        }

        if (
            startDate &&
            endDate &&
            startDate > endDate
        ) {
            return {
                status: 'error',
                label: __(
                    'End Date must not precede Start Date.',
                    TEXT_DOMAIN
                )
            };
        }

        if (startDate && today < startDate) {
            return {
                status: 'warning',
                label: __(
                    'Scheduled — Not yet visible',
                    TEXT_DOMAIN
                )
            };
        }

        if (endDate && today > endDate) {
            return {
                status: 'warning',
                label: __(
                    'Expired — Not visible',
                    TEXT_DOMAIN
                )
            };
        }

        return {
            status: 'success',
            label: __(
                'Active — Within visibility schedule',
                TEXT_DOMAIN
            )
        };
    }

    /**
     * Visibility Schedule Inspector Controls.
     *
     * @param {Object} props
     * @returns {Object}
     */
    function VisibilityControls(props) {

        const {
            attributes,
            setAttributes
        } = props;

        const startDate =
            attributes[ATTR_START_DATE] ?? '';

        const endDate =
            attributes[ATTR_END_DATE] ?? '';

        const schedule = getScheduleStatus(
            startDate,
            endDate
        );

        return el(
            InspectorControls,
            null,

            el(
                PanelBody,
                {
                    title: __(
                        'Visibility Schedule',
                        TEXT_DOMAIN
                    ),
                    initialOpen: false
                },

                el(TextControl, {
                    label: __('Start Date', TEXT_DOMAIN),
                    type: 'date',
                    value: startDate,

                    help: __(
                        'Display this block beginning on the selected date. Leave empty for no start date restriction.',
                        TEXT_DOMAIN
                    ),

                    onChange: function (value) {

                        setAttributes({
                            [ATTR_START_DATE]: value
                        });
                    }
                }),

                el(TextControl, {
                    label: __('End Date', TEXT_DOMAIN),
                    type: 'date',
                    value: endDate,

                    help: __(
                        'Display this block through the end of the selected date. Leave empty for no expiration.',
                        TEXT_DOMAIN
                    ),

                    onChange: function (value) {

                        setAttributes({
                            [ATTR_END_DATE]: value
                        });
                    }
                }),

                el(
                    Notice,
                    {
                        status: schedule.status,
                        isDismissible: false
                    },
                    schedule.label
                ),

                el(
                    'p',
                    {
                        className: 'description'
                    },
                    __(
                        'Dates follow the website timezone. Scheduled and expired blocks remain editable in Gutenberg.',
                        TEXT_DOMAIN
                    )
                ),

                el(
                    Button,
                    {
                        variant: 'secondary',

                        disabled:
                            startDate === '' &&
                            endDate === '',

                        onClick: function () {

                            setAttributes({
                                [ATTR_START_DATE]: '',
                                [ATTR_END_DATE]: ''
                            });
                        }
                    },

                    __('Clear Schedule', TEXT_DOMAIN)
                )
            )
        );
    }

    /**
     * Extend supported Gutenberg block edit components.
     */
    const withVisibilityControls = createHigherOrderComponent(

        function (BlockEdit) {

            return function (props) {

                if (
                    !SUPPORTED_BLOCKS.includes(props.name)
                ) {
                    return el(BlockEdit, props);
                }

                return el(
                    Fragment,
                    null,

                    el(BlockEdit, props),

                    props.isSelected
                        ? el(VisibilityControls, props)
                        : null
                );
            };
        },

        'withVisibilityControls'
    );

    /**
     * Register the Gutenberg editor extension.
     */
    addFilter(
        'editor.BlockEdit',
        'dealerlux/block-visibility',
        withVisibilityControls
    );

})(window.wp);