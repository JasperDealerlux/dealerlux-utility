<?php
/**
 * Business Hours Configuration
 *
 * Defines regular business hours and date-specific holiday
 * overrides for each configured location.
 *
 * @package SSSLV
 */

defined('ABSPATH') || exit;

return [
    77 => [
        'regular' => [
            'Mon - Fri' => '8:00am - 5:00pm',
            'Sat'       => '9:00am - 2:00pm',
            'Sun'       => 'Closed',
        ],

        'holidays' => [
            [
                'name'  => "New Year's Holiday",
                'dates' => [
                    '2027-01-01' => [
                        'hours' => 'closed',
                        'label' => '({name})',
                    ],

                    /*
                     * Example: Custom operating hours.
                     *
                     * '2027-01-01' => [
                     *     'hours' => [
                     *         'from' => '9:00am',
                     *         'to'   => '5:00pm',
                     *     ],
                     *     'label' => '({name})',
                     * ],
                     */

                    '2027-01-02' => [
                        'hours' => 'closed',
                        'label' => '({name})',
                    ],
                ],
            ],
        ],
    ],
];