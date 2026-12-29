<?php
/**
 * Business Hours Management
 *
 * Centralized configuration and reusable functions for resolving
 * weekly business hours with date-specific holiday overrides.
 *
 * The business hours schedule is resolved for the entire current
 * calendar week, starting on Monday and ending on Sunday.
 *
 * Supports:
 *
 * - Multiple locations.
 * - Grouped regular business hours.
 * - Date-specific holiday overrides.
 * - Holiday closures.
 * - Structured custom business hours.
 * - Custom business hours text.
 * - Dynamic holiday label placeholders.
 * - Automatic weekday grouping.
 * - Plugin-based template rendering.
 *
 * @package SSSLV
 */

/**
 * ============================================================================
 * BUSINESS HOURS MANAGEMENT — AVAILABLE FUNCTIONS & USAGE
 * ============================================================================
 *
 * All functions use the WordPress-configured timezone unless an
 * optional date override is provided.
 *
 * ----------------------------------------------------------------------------
 * 1. RENDER BUSINESS HOURS DIRECTLY
 * ----------------------------------------------------------------------------
 *
 *     ssslv_render_business_hours(77);
 *
 * ----------------------------------------------------------------------------
 * 2. RETRIEVE BUSINESS HOURS AS HTML
 * ----------------------------------------------------------------------------
 *
 *     $html = ssslv_get_business_hours_html(77);
 *
 * ----------------------------------------------------------------------------
 * 3. RETRIEVE BUSINESS HOURS AS AN ARRAY
 * ----------------------------------------------------------------------------
 *
 *     $hours = ssslv_get_business_hours(77);
 *
 * ----------------------------------------------------------------------------
 * 4. CHECK WHETHER THE CURRENT WEEK HAS A HOLIDAY
 * ----------------------------------------------------------------------------
 *
 *     if (ssslv_has_active_holiday(77)) {
 *         // Holiday-specific functionality.
 *     }
 *
 * ----------------------------------------------------------------------------
 * 5. RETRIEVE THE FIRST ACTIVE WEEKLY HOLIDAY
 * ----------------------------------------------------------------------------
 *
 *     $holiday = ssslv_get_active_holiday(77);
 *
 *     if ($holiday !== null) {
 *         echo esc_html($holiday['name']);
 *     }
 *
 * ----------------------------------------------------------------------------
 * 6. RETRIEVE ALL ACTIVE WEEKLY HOLIDAYS
 * ----------------------------------------------------------------------------
 *
 *     $holidays = ssslv_get_active_holidays(77);
 *
 * ----------------------------------------------------------------------------
 * 7. RETRIEVE COMPLETE TEMPLATE ARGUMENTS
 * ----------------------------------------------------------------------------
 *
 *     $args = ssslv_get_business_hours_template_args(77);
 *
 * ----------------------------------------------------------------------------
 * 8. RETRIEVE THE CURRENT WEEK DATE RANGE
 * ----------------------------------------------------------------------------
 *
 *     $week = ssslv_get_week_date_range();
 *
 * ----------------------------------------------------------------------------
 * 9. RETRIEVE THE SEVEN-DAY BUSINESS HOURS SCHEDULE
 * ----------------------------------------------------------------------------
 *
 *     $schedule = ssslv_get_weekly_business_hours(77);
 *
 * ----------------------------------------------------------------------------
 * 10. RETRIEVE THE COMPLETE RESOLVED WEEKLY DATA
 * ----------------------------------------------------------------------------
 *
 *     $resolved = ssslv_resolve_weekly_business_hours(77);
 *
 * ----------------------------------------------------------------------------
 * 11. SIMULATE A SPECIFIC DATE FOR TESTING
 * ----------------------------------------------------------------------------
 *
 *     // Previous week: regular business hours.
 *     ssslv_render_business_hours(77, '2026-12-27');
 *
 *     // Holiday week: Monday through Sunday.
 *     ssslv_render_business_hours(77, '2026-12-28');
 *     ssslv_render_business_hours(77, '2026-12-31');
 *     ssslv_render_business_hours(77, '2027-01-01');
 *     ssslv_render_business_hours(77, '2027-01-02');
 *     ssslv_render_business_hours(77, '2027-01-03');
 *
 *     // Following week: regular business hours.
 *     ssslv_render_business_hours(77, '2027-01-04');
 *
 * ----------------------------------------------------------------------------
 * 12. HOLIDAY CONFIGURATION — CLOSED
 * ----------------------------------------------------------------------------
 *
 *     '2027-01-01' => [
 *         'hours' => 'closed',
 *         'label' => '({name})',
 *     ],
 *
 * Output:
 *
 *     Closed (New Year's Holiday)
 *
 * ----------------------------------------------------------------------------
 * 13. HOLIDAY CONFIGURATION — CUSTOM TIME RANGE
 * ----------------------------------------------------------------------------
 *
 *     '2027-01-02' => [
 *         'hours' => [
 *             'from' => '9:00am',
 *             'to'   => '5:00pm',
 *         ],
 *         'label' => '({name})',
 *     ],
 *
 * Output:
 *
 *     9:00am - 5:00pm (New Year's Holiday)
 *
 * ----------------------------------------------------------------------------
 * 14. HOLIDAY CONFIGURATION — CUSTOM TEXT
 * ----------------------------------------------------------------------------
 *
 *     '2027-01-02' => [
 *         'hours' => 'By Appointment Only',
 *         'label' => '({name})',
 *     ],
 *
 * Output:
 *
 *     By Appointment Only (New Year's Holiday)
 *
 * ----------------------------------------------------------------------------
 * 15. HOLIDAY LABEL PLACEHOLDERS
 * ----------------------------------------------------------------------------
 *
 * Supported placeholders:
 *
 *     {name}  - Actual holiday name.
 *     {date}  - Configured holiday date (Y-m-d).
 *     {day}   - Full weekday name.
 *     {hours} - Formatted business hours.
 *
 * Examples:
 *
 *     'label' => '({name})'
 *     'label' => '({name} - Special Hours)'
 *     'label' => '({name} - {date})'
 *     'label' => '{hours} ({name})'
 *     'label' => ''
 *
 * When the label contains {hours}, the label becomes the complete
 * display value. Otherwise, it is appended to the formatted hours.
 *
 * When the label is omitted, the default is '({name})'.
 *
 * An empty label disables the additional holiday label.
 *
 * ----------------------------------------------------------------------------
 * IMPLEMENTATION NOTES
 * ----------------------------------------------------------------------------
 *
 * - Every calendar week starts on Monday and ends on Sunday.
 * - Holidays are evaluated against all seven dates in the current week.
 * - Holiday dates do not need to match the current date.
 * - Holiday overrides affect only their corresponding dates.
 * - Consecutive regular days with identical hours are grouped.
 * - Holiday dates are displayed individually.
 * - Multiple holidays within the same week are supported.
 * - The first valid configured override takes precedence for duplicate dates.
 * - Invalid holiday overrides are ignored.
 * - Regular business hours return automatically in the following week
 *   when no holiday overrides are configured for that week.
 * - Unknown locations return empty data or produce no rendered output.
 * - Templates are loaded from the plugin's php-templates/ directory.
 * - Full-page caches should expire at weekly schedule transitions.
 *
 * @package SSSLV
 * ============================================================================
 */

defined('ABSPATH') || exit;


/**
 * Get the business hours configuration.
 *
 * Loads the centralized configuration from the plugin's
 * configs/business-hours.php file.
 *
 * The configuration is cached within the current PHP request
 * to prevent unnecessary file loading.
 *
 * @return array
 */
function ssslv_get_business_hours_config(): array
{
    return ssslv_get_config('business-hours');
}


/**
 * Get the configuration for a specific location.
 *
 * @param int $location_id Location ID.
 * @return array
 */
function ssslv_get_location_hours_config(
    int $location_id
): array {
    $config = ssslv_get_business_hours_config();

    return $config[$location_id] ?? [];
}


/**
 * Get the supported weekday labels.
 *
 * Uses ISO-8601 weekday numbering:
 * Monday = 1 through Sunday = 7.
 *
 * @return array
 */
function ssslv_get_weekday_labels(): array
{
    return [
        1 => 'Mon',
        2 => 'Tues',
        3 => 'Wed',
        4 => 'Thurs',
        5 => 'Fri',
        6 => 'Sat',
        7 => 'Sun',
    ];
}


/**
 * Convert a weekday label into its ISO-8601 weekday number.
 *
 * Supports abbreviated and complete weekday names.
 *
 * @param string $day Weekday label.
 * @return int|null
 */
function ssslv_get_weekday_number(string $day): ?int
{
    static $weekdays = [
        'mon'       => 1,
        'monday'    => 1,

        'tue'       => 2,
        'tues'      => 2,
        'tuesday'   => 2,

        'wed'       => 3,
        'wednesday' => 3,

        'thu'       => 4,
        'thur'      => 4,
        'thurs'     => 4,
        'thursday'  => 4,

        'fri'       => 5,
        'friday'    => 5,

        'sat'       => 6,
        'saturday'  => 6,

        'sun'       => 7,
        'sunday'    => 7,
    ];

    return $weekdays[strtolower(trim($day))] ?? null;
}


/**
 * Get a date object using the WordPress-configured timezone.
 *
 * Optional date overrides must use the Y-m-d format.
 *
 * @param string|null $date Optional date override.
 * @return DateTimeImmutable
 *
 * @throws InvalidArgumentException When the date is invalid.
 */
function ssslv_get_business_hours_date(
    ?string $date = null
): DateTimeImmutable {
    $timezone = wp_timezone();

    if ($date === null) {
        return new DateTimeImmutable('today', $timezone);
    }

    $date_object = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date,
        $timezone
    );

    if (
        $date_object === false ||
        $date_object->format('Y-m-d') !== $date
    ) {
        throw new InvalidArgumentException(
            'Business hours date must use a valid Y-m-d format.'
        );
    }

    return $date_object;
}


/**
 * Get the Monday-to-Sunday date range for a given week.
 *
 * The week always starts on Monday, independently of
 * the WordPress start_of_week setting.
 *
 * @param string|null $date Optional date override.
 * @return array
 */
function ssslv_get_week_date_range(
    ?string $date = null
): array {
    $date_object = ssslv_get_business_hours_date($date);

    $weekday = (int) $date_object->format('N');

    $monday = $date_object->modify(
        '-' . ($weekday - 1) . ' days'
    );

    $sunday = $monday->modify('+6 days');

    $dates = [];

    for ($offset = 0; $offset < 7; $offset++) {
        $day = $monday->modify('+' . $offset . ' days');

        $dates[$offset + 1] = $day->format('Y-m-d');
    }

    return [
        'date'       => $date_object->format('Y-m-d'),
        'start_date' => $monday->format('Y-m-d'),
        'end_date'   => $sunday->format('Y-m-d'),
        'dates'      => $dates,
    ];
}


/**
 * Determine whether a date falls within an inclusive date range.
 *
 * All dates must use the Y-m-d format.
 *
 * @param string $date       Date to evaluate.
 * @param string $start_date Start date.
 * @param string $end_date   End date.
 * @return bool
 */
function ssslv_is_date_in_range(
    string $date,
    string $start_date,
    string $end_date
): bool {
    return $date >= $start_date && $date <= $end_date;
}


/**
 * Format a business hours value.
 *
 * Supported values:
 *
 * 1. Closure:
 *
 *     'closed'
 *
 * 2. Structured time range:
 *
 *     [
 *         'from' => '9:00am',
 *         'to'   => '5:00pm',
 *     ]
 *
 * 3. Custom text:
 *
 *     'By Appointment Only'
 *
 * Returns null when the supplied value is invalid.
 *
 * @param mixed $hours Business hours configuration.
 * @return string|null
 */
function ssslv_format_business_hours_value($hours): ?string
{
    /*
     * Handle string-based business hours.
     */
    if (is_string($hours)) {
        $hours = trim($hours);

        if ($hours === '') {
            return null;
        }

        if (strtolower($hours) === 'closed') {
            return 'Closed';
        }

        return $hours;
    }

    /*
     * Handle structured time ranges.
     */
    if (is_array($hours)) {
        $from = $hours['from'] ?? null;
        $to   = $hours['to'] ?? null;

        if (!is_string($from) || !is_string($to)) {
            return null;
        }

        $from = trim($from);
        $to   = trim($to);

        if ($from === '' || $to === '') {
            return null;
        }

        return $from . ' - ' . $to;
    }

    return null;
}


/**
 * Format a holiday label using dynamic placeholders.
 *
 * Supported placeholders:
 *
 *     {name}
 *     {date}
 *     {day}
 *     {hours}
 *
 * @param string $label        Label configuration.
 * @param string $holiday_name Holiday name.
 * @param string $date         Configured holiday date.
 * @param string $hours        Formatted business hours.
 * @return string
 */
function ssslv_format_holiday_label(
    string $label,
    string $holiday_name,
    string $date,
    string $hours
): string {
    $date_object = ssslv_get_business_hours_date($date);

    $placeholders = [
        '{name}'  => $holiday_name,
        '{date}'  => $date,
        '{day}'   => $date_object->format('l'),
        '{hours}' => $hours,
    ];

    return trim(
        strtr($label, $placeholders)
    );
}


/**
 * Normalize a holiday date configuration.
 *
 * Converts structured and legacy holiday configurations
 * into a consistent data structure.
 *
 * Structured configuration:
 *
 *     [
 *         'hours' => 'closed',
 *         'label' => '({name})',
 *     ]
 *
 * Legacy configuration:
 *
 *     "Closed (New Year's Holiday)"
 *
 * @param mixed  $config       Holiday date configuration.
 * @param string $holiday_name Holiday name.
 * @param string $date         Configured holiday date.
 * @return array|null
 */
function ssslv_normalize_holiday_date_config(
    $config,
    string $holiday_name,
    string $date
): ?array {
    /*
     * Backward compatibility for legacy string configurations.
     *
     * Legacy strings are treated as complete display values,
     * preventing duplicate holiday labels.
     */
    if (is_string($config)) {
        $hours = ssslv_format_business_hours_value($config);

        if ($hours === null) {
            return null;
        }

        return [
            'date'         => $date,
            'hours'        => $hours,
            'raw_hours'    => $config,
            'base_hours'   => $hours,
            'label'        => '',
            'holiday_name' => $holiday_name,
            'is_closed'    => preg_match(
                '/^closed\b/i',
                $hours
            ) === 1,
        ];
    }

    /*
     * Reject unsupported configuration types.
     */
    if (
        !is_array($config) ||
        !array_key_exists('hours', $config)
    ) {
        return null;
    }

    /*
     * Normalize the configured hours into a display string.
     */
    $raw_hours = $config['hours'];

    $base_hours = ssslv_format_business_hours_value(
        $raw_hours
    );

    if ($base_hours === null) {
        return null;
    }

    /*
     * Use the default holiday label when no label is supplied.
     *
     * An explicitly empty label disables the label.
     */
    $label_template = $config['label'] ?? '({name})';

    if (!is_string($label_template)) {
        return null;
    }

    /*
     * Replace the supported dynamic placeholders.
     */
    $formatted_label = ssslv_format_holiday_label(
        $label_template,
        $holiday_name,
        $date,
        $base_hours
    );

    /*
     * Generate the complete display value.
     *
     * When {hours} is present, the label controls
     * the complete display format.
     */
    if (strpos($label_template, '{hours}') !== false) {
        $display_hours = $formatted_label;
    } else {
        $display_hours = trim(
            $base_hours . ' ' . $formatted_label
        );
    }

    return [
        'date'           => $date,
        'hours'          => $display_hours,
        'raw_hours'      => $raw_hours,
        'base_hours'     => $base_hours,
        'label'          => $formatted_label,
        'label_template' => $label_template,
        'holiday_name'   => $holiday_name,
        'is_closed'      => strcasecmp(
            $base_hours,
            'Closed'
        ) === 0,
    ];
}


/**
 * Expand grouped regular business hours into individual weekdays.
 *
 * Example:
 *
 *     'Mon - Fri' => '8:00am - 5:00pm'
 *
 * Becomes:
 *
 *     1 => '8:00am - 5:00pm'
 *     2 => '8:00am - 5:00pm'
 *     3 => '8:00am - 5:00pm'
 *     4 => '8:00am - 5:00pm'
 *     5 => '8:00am - 5:00pm'
 *
 * Regular hours also support structured time ranges.
 *
 * @param array $regular_hours Regular hours configuration.
 * @return array
 */
function ssslv_expand_regular_business_hours(
    array $regular_hours
): array {
    $expanded = [];

    foreach ($regular_hours as $label => $hours) {
        $formatted_hours = ssslv_format_business_hours_value(
            $hours
        );

        if ($formatted_hours === null) {
            continue;
        }

        $parts = preg_split(
            '/\s*[-–—]\s*/u',
            trim((string) $label),
            2
        );

        if (empty($parts)) {
            continue;
        }

        $start_day = ssslv_get_weekday_number($parts[0]);

        $end_day = isset($parts[1])
            ? ssslv_get_weekday_number($parts[1])
            : $start_day;

        if (
            $start_day === null ||
            $end_day === null ||
            $start_day > $end_day
        ) {
            continue;
        }

        for ($day = $start_day; $day <= $end_day; $day++) {
            $expanded[$day] = $formatted_hours;
        }
    }

    ksort($expanded);

    return $expanded;
}


/**
 * Get all holidays with valid dates within a specified week.
 *
 * Holiday date configurations are normalized before being
 * returned, ensuring that invalid overrides are ignored.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return array
 */
function ssslv_get_active_holidays(
    int $location_id,
    ?string $date = null
): array {
    $config = ssslv_get_location_hours_config($location_id);

    if (empty($config['holidays'])) {
        return [];
    }

    $week = ssslv_get_week_date_range($date);

    $week_dates = array_fill_keys($week['dates'], true);

    $active_holidays = [];

    foreach ($config['holidays'] as $holiday) {
        $holiday_name = (string) ($holiday['name'] ?? '');

        $matching_dates = array_intersect_key(
            $holiday['dates'] ?? [],
            $week_dates
        );

        if (empty($matching_dates)) {
            continue;
        }

        $valid_dates = [];

        foreach ($matching_dates as $holiday_date => $date_config) {
            $normalized = ssslv_normalize_holiday_date_config(
                $date_config,
                $holiday_name,
                $holiday_date
            );

            if ($normalized === null) {
                continue;
            }

            $valid_dates[$holiday_date] = $normalized;
        }

        if (empty($valid_dates)) {
            continue;
        }

        ksort($valid_dates);

        $holiday['dates'] = $valid_dates;

        $active_holidays[] = $holiday;
    }

    return $active_holidays;
}


/**
 * Get the first active holiday within the specified week.
 *
 * Retained for compatibility with existing implementations.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return array|null
 */
function ssslv_get_active_holiday(
    int $location_id,
    ?string $date = null
): ?array {
    $holidays = ssslv_get_active_holidays(
        $location_id,
        $date
    );

    return $holidays[0] ?? null;
}


/**
 * Determine whether the specified week has an active holiday.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return bool
 */
function ssslv_has_active_holiday(
    int $location_id,
    ?string $date = null
): bool {
    return !empty(
        ssslv_get_active_holidays($location_id, $date)
    );
}


/**
 * Build a date-indexed collection of holiday overrides.
 *
 * The holiday date configurations have already been normalized
 * by ssslv_get_active_holidays().
 *
 * When multiple holidays override the same date, the first
 * valid configured holiday takes precedence.
 *
 * @param array $holidays Active weekly holidays.
 * @return array
 */
function ssslv_get_holiday_date_overrides(
    array $holidays
): array {
    $overrides = [];

    foreach ($holidays as $holiday) {
        foreach ($holiday['dates'] ?? [] as $date => $config) {
            if (array_key_exists($date, $overrides)) {
                continue;
            }

            $overrides[$date] = $config;
        }
    }

    ksort($overrides);

    return $overrides;
}


/**
 * Resolve the complete weekly business hours data.
 *
 * Resolution workflow:
 *
 * 1. Determine the Monday-to-Sunday calendar week.
 * 2. Expand grouped regular business hours.
 * 3. Retrieve and normalize active holiday overrides.
 * 4. Apply overrides to their corresponding calendar dates.
 * 5. Return the complete weekly schedule and holiday metadata.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return array
 */
function ssslv_resolve_weekly_business_hours(
    int $location_id,
    ?string $date = null
): array {
    $config = ssslv_get_location_hours_config($location_id);

    if (empty($config)) {
        return [];
    }

    $week = ssslv_get_week_date_range($date);

    $regular_hours = ssslv_expand_regular_business_hours(
        $config['regular'] ?? []
    );

    $holidays = ssslv_get_active_holidays(
        $location_id,
        $week['date']
    );

    $overrides = ssslv_get_holiday_date_overrides($holidays);

    $weekday_labels = ssslv_get_weekday_labels();

    $schedule = [];

    foreach ($week['dates'] as $weekday => $calendar_date) {
        $override = $overrides[$calendar_date] ?? null;

        $regular_value = $regular_hours[$weekday] ?? null;

        $hours = $override['hours'] ?? $regular_value;

        $base_hours = $override['base_hours'] ?? $regular_value;

        $schedule[$weekday] = [
            'weekday'       => $weekday,
            'day'           => $weekday_labels[$weekday],
            'date'          => $calendar_date,
            'regular_hours' => $regular_value,

            /*
             * Resolved business hours.
             */
            'hours'         => $hours,
            'base_hours'    => $base_hours,
            'raw_hours'     => $override['raw_hours']
                ?? $regular_value,

            /*
             * Holiday metadata.
             */
            'is_holiday'    => $override !== null,
            'holiday_name'  => $override['holiday_name'] ?? '',
            'holiday_label' => $override['label'] ?? '',
            'holiday'       => $override,

            /*
             * Business status.
             */
            'is_closed'     => $override['is_closed']
                ?? (
                    is_string($base_hours) &&
                    strcasecmp($base_hours, 'Closed') === 0
                ),
        ];
    }

    return [
        'location_id' => $location_id,
        'date'        => $week['date'],
        'week'        => $week,
        'schedule'    => $schedule,
        'holidays'    => $holidays,
        'overrides'   => $overrides,
        'is_holiday'  => !empty($overrides),
    ];
}


/**
 * Get the complete seven-day business hours schedule.
 *
 * Returns individual weekday records before grouping.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return array
 */
function ssslv_get_weekly_business_hours(
    int $location_id,
    ?string $date = null
): array {
    $resolved = ssslv_resolve_weekly_business_hours(
        $location_id,
        $date
    );

    return $resolved['schedule'] ?? [];
}


/**
 * Group consecutive regular weekdays with identical hours.
 *
 * Holiday dates remain individual entries, even when
 * consecutive holiday dates have identical business hours.
 *
 * @param array $schedule Resolved weekly business hours.
 * @return array
 */
function ssslv_group_weekly_business_hours(
    array $schedule
): array {
    if (empty($schedule)) {
        return [];
    }

    $groups = [];

    $weekday_labels = ssslv_get_weekday_labels();

    $current_group = null;

    foreach ($schedule as $entry) {
        $weekday = (int) $entry['weekday'];
        $hours   = $entry['hours'];

        /*
         * Missing business hours break consecutive grouping.
         */
        if ($hours === null) {
            if ($current_group !== null) {
                $groups[] = $current_group;
                $current_group = null;
            }

            continue;
        }

        /*
         * Holiday dates must remain individual entries.
         */
        if ($entry['is_holiday']) {
            if ($current_group !== null) {
                $groups[] = $current_group;
                $current_group = null;
            }

            $groups[] = [
                'start_day'  => $weekday,
                'end_day'    => $weekday,
                'hours'      => $hours,
                'is_holiday' => true,
            ];

            continue;
        }

        /*
         * Extend the current group when regular business
         * hours are identical and weekdays are consecutive.
         */
        if (
            $current_group !== null &&
            $current_group['hours'] === $hours &&
            $current_group['end_day'] + 1 === $weekday
        ) {
            $current_group['end_day'] = $weekday;

            continue;
        }

        /*
         * Store the previous group before creating a new one.
         */
        if ($current_group !== null) {
            $groups[] = $current_group;
        }

        $current_group = [
            'start_day'  => $weekday,
            'end_day'    => $weekday,
            'hours'      => $hours,
            'is_holiday' => false,
        ];
    }

    /*
     * Store the final group.
     */
    if ($current_group !== null) {
        $groups[] = $current_group;
    }

    /*
     * Convert the groups into the existing template format.
     */
    $hours = [];

    foreach ($groups as $group) {
        $start_label = $weekday_labels[$group['start_day']];
        $end_label   = $weekday_labels[$group['end_day']];

        $label = $group['start_day'] === $group['end_day']
            ? $start_label
            : $start_label . ' - ' . $end_label;

        $hours[$label] = $group['hours'];
    }

    return $hours;
}


/**
 * Get the active weekly business hours for a location.
 *
 * Returns automatically grouped business hours with
 * individual holiday date overrides.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return array
 */
function ssslv_get_business_hours(
    int $location_id,
    ?string $date = null
): array {
    $schedule = ssslv_get_weekly_business_hours(
        $location_id,
        $date
    );

    return ssslv_group_weekly_business_hours($schedule);
}


/**
 * Get the location detail URL.
 *
 * @param int $location_id Location ID.
 * @return string
 */
function ssslv_get_location_detail_url(
    int $location_id
): string {
    return add_query_arg(
        'location_id',
        $location_id,
        home_url('/locations/detail/')
    );
}


/**
 * Get the business hours template arguments.
 *
 * Resolves the weekly schedule once and prepares all
 * arguments required by the presentation layer.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return array
 */
function ssslv_get_business_hours_template_args(
    int $location_id,
    ?string $date = null
): array {
    $resolved = ssslv_resolve_weekly_business_hours(
        $location_id,
        $date
    );

    if (empty($resolved)) {
        return [];
    }

    $hours = ssslv_group_weekly_business_hours(
        $resolved['schedule']
    );

    if (empty($hours)) {
        return [];
    }

    $holidays = $resolved['holidays'];

    $holiday = $holidays[0] ?? null;

    $holiday_names = array_values(
        array_unique(
            array_filter(
                array_column(
                    $resolved['overrides'],
                    'holiday_name'
                )
            )
        )
    );

    return [
        /*
         * Existing template arguments.
         */
        'location_id'   => $location_id,
        'hours'         => $hours,
        'url'           => ssslv_get_location_detail_url(
            $location_id
        ),
        'date'          => $resolved['date'],
        'holiday'       => $holiday,
        'is_holiday'    => $resolved['is_holiday'],
        'holiday_name'  => implode(', ', $holiday_names),

        /*
         * Additional weekly schedule arguments.
         */
        'holidays'      => $holidays,
        'holiday_names' => $holiday_names,
        'week_start'    => $resolved['week']['start_date'],
        'week_end'      => $resolved['week']['end_date'],
        'week_dates'    => $resolved['week']['dates'],
        'schedule'      => $resolved['schedule'],
        'overrides'     => $resolved['overrides'],
    ];
}


/**
 * Render the business hours template.
 *
 * Loads the template from the plugin's php-templates
 * directory using the centralized plugin template loader.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return void
 */
function ssslv_render_business_hours(
    int $location_id,
    ?string $date = null
): void {
    $args = ssslv_get_business_hours_template_args(
        $location_id,
        $date
    );

    if (empty($args)) {
        return;
    }

    ssslv_get_template('business-hours', $args);
}


/**
 * Get the rendered business hours as an HTML string.
 *
 * Useful for shortcodes, Gutenberg dynamic blocks,
 * AJAX responses, and other custom integrations.
 *
 * @param int         $location_id Location ID.
 * @param string|null $date        Optional date override.
 * @return string
 */
function ssslv_get_business_hours_html(
    int $location_id,
    ?string $date = null
): string {
    $args = ssslv_get_business_hours_template_args(
        $location_id,
        $date
    );

    if (empty($args)) {
        return '';
    }

    return ssslv_get_template_html('business-hours', $args);
}