<?php
/**
 * New Year's Holiday Business Hours
 *
 * Week starts on Monday and ends on Sunday.
 * Uses PHP's default timezone.
 */

$today = new DateTimeImmutable('today');

// Determine the current week's start and end dates.
$week_start = $today->modify('monday this week');
$week_end   = $week_start->modify('+6 days');

// Define holiday dates.
$holiday_start = new DateTimeImmutable('2027-01-01');
$holiday_end   = new DateTimeImmutable('2027-01-02');

// Check if both holiday dates are included in the current week.
$is_holiday_week = (
    $holiday_start >= $week_start &&
    $holiday_end <= $week_end
);
?>

<?php if ($is_holiday_week) : ?>

    <a class="sss-quick-info" href="/locations/detail/?location_id=77">
        <i class="fa-solid fa-clock"></i>

        <div class="hours-set">
            <span class="key" style="margin-left:10px;">Mon - Thurs:</span>
            <span class="value">8:00am - 5:00pm</span>
        </div>

        <div class="hours-set">
            <span class="key">Fri:</span>
            <span class="value">Closed (New Year's Holiday)</span>
        </div>

        <div class="hours-set">
            <span class="key">Sat:</span>
            <span class="value">Closed (New Year's Holiday)</span>
        </div>

        <div class="hours-set">
            <span class="key">Sun:</span>
            <span class="value">Closed</span>
        </div>
    </a>

<?php else : ?>

    <a class="sss-quick-info" href="/locations/detail/?location_id=77">
        <i class="fa-solid fa-clock"></i>

        <div class="hours-set">
            <span class="key" style="margin-left:10px;">Mon - Fri:</span>
            <span class="value">8:00am - 5:00pm</span>
        </div>

        <div class="hours-set">
            <span class="key">Sat:</span>
            <span class="value">9:00am - 2:00pm</span>
        </div>

        <div class="hours-set">
            <span class="key">Sun:</span>
            <span class="value">Closed</span>
        </div>
    </a>

<?php endif; ?>