<?php
/**
 * Business Hours Template
 *
 * Displays the resolved Monday-to-Sunday business hours
 * with formatted date-specific holiday overrides and
 * business status icons.
 *
 * @package SSSLV
 *
 * @var array $args Template arguments.
 */

defined('ABSPATH') || exit;

$location_id        = $args['location_id'] ?? 0;
$hours              = $args['hours'] ?? [];
$url                = $args['url'] ?? '';
$is_holiday         = $args['is_holiday'] ?? false;
$holiday_name       = $args['holiday_name'] ?? '';
$week_start         = $args['week_start'] ?? '';
$week_end           = $args['week_end'] ?? '';
$schedule           = $args['schedule'] ?? [];

if (empty($hours)) {
    return;
}

/**
 * Prepare container classes.
 */
$classes = ['sss-quick-info', 'business-hours'];

if ($is_holiday) {
    $classes[] = 'has-holiday-hours';
}

/**
 * Index individual holiday schedules by weekday label.
 */
$holiday_days = [];

foreach ($schedule as $entry) {
    if (!empty($entry['is_holiday'])) {
        $holiday_days[$entry['day']] = $entry;
    }
}
?>

<a
    class="<?php echo esc_attr(implode(' ', $classes)); ?>"
    href="<?php echo esc_url($url); ?>"
    data-location-id="<?php echo esc_attr($location_id); ?>"
    data-week-start="<?php echo esc_attr($week_start); ?>"
    data-week-end="<?php echo esc_attr($week_end); ?>"
    <?php if ($is_holiday) : ?>
        data-holiday="<?php echo esc_attr($holiday_name); ?>"
    <?php endif; ?>
>
    <!-- <i class="fa-solid fa-clock" aria-hidden="true"></i> -->

    <?php foreach ($hours as $day => $value) : ?>

        <?php
        $holiday = $holiday_days[$day] ?? null;

        $is_holiday_day = $holiday !== null;

        $is_closed = $is_holiday_day
            ? !empty($holiday['is_closed'])
            : strcasecmp(trim($value), 'Closed') === 0;

        $row_classes = ['hours-set'];
        $status_icon = '';
        $show_date_icon = $args['show_date_icon'] ?? false;

        if ($is_holiday_day) {
            $row_classes[] = 'is-holiday';
        }

        if ($is_closed) {
            $row_classes[] = 'is-closed';
        }

        if ($is_holiday_day && $is_closed || $is_closed ) {
            $row_classes[] = 'is-holiday-closed';
            $status_icon = 'fa-calendar-xmark';

        } elseif ($is_holiday_day) {
            $row_classes[] = 'is-modified-hours';
            $status_icon = 'fa-clock';
        } else {
            $show_date_icon = true;
            $row_classes[]  = 'workday-hours';
            $status_icon    = 'fa-clock';
        }

        if ( ! $show_date_icon ) {
            $row_classes[]  = 'hide-status-icon';
        }
        ?>

        <div
            class="<?php echo esc_attr(implode(' ', $row_classes)); ?>"
            <?php if ($is_holiday_day) : ?>
                data-date="<?php echo esc_attr($holiday['date']); ?>"
                data-holiday-name="<?php echo esc_attr($holiday['holiday_name']); ?>"
            <?php endif; ?>
        >
            <?php if ($status_icon !== '') : ?>
                <i
                    class="fa-solid <?php echo esc_attr($status_icon); ?> business-hours-status-icon"
                    aria-hidden="true"
                ></i>
            <?php endif; ?>
            
            <span class="range">
                <span class="key">
                    <?php echo esc_html($day); ?>:
                </span>

                <span class="value"><?php echo esc_html($value); ?></span>
            </span>
            
        </div>

    <?php endforeach; ?>

</a>