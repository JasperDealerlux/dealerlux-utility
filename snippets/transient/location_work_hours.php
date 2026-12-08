<?php
/**
 * This code snippets are not working at the moment because I cannot yet find the source where the incrementer value came from.
 * In the example below the incrementer id is "sss_8d980091913fdb19125a9a4b649a15ec".
 * 
 * transcient ID : `sss_locations`
 * transcient ID : `sss_8d980091913fdb19125a9a4b649a15ec?locations-1795554263`
 */

/**
 * Returns date overrides grouped by location ID.
 *
 * @return array<string, array<string, array<string, mixed>>>
 */
function dealerlux_get_location_hours_overrides()
{
    return [
        '271' => [
            '2026-11-25' => [
                'name'  => 'Jasper`s Day',
                'label' => 'Closed',
                'open'  => null,
                'close' => null,
            ],
            '2026-12-25' => [
                'name'  => 'Christmas Day',
                'label' => 'Closed',
                'open'  => null,
                'close' => null,
            ],
            '2026-12-31' => [
                'name'  => 'New Year’s Eve',
                'label' => 'Closing at 3 PM',
                'open'  => '09:00',
                'close' => '15:00',
            ],
        ],
    ];
}

/**
 * Applies configured overrides to matching location API data.
 */
function dealerlux_override_location_hours_response($response, $args, $url)
{
    if (is_wp_error($response)) {
        return $response;
    }

    if (!is_string($url) || false === strpos($url, '/locations/dealers/')) {
        return $response;
    }

    $locations = json_decode(wp_remote_retrieve_body($response), true);

    if (!is_array($locations)) {
        return $response;
    }

    $locationOverrides = dealerlux_get_location_hours_overrides();
    $weekdayPrefixes = [
        1 => 'mon',
        2 => 'tue',
        3 => 'wed',
        4 => 'thu',
        5 => 'fri',
        6 => 'sat',
        7 => 'sun',
    ];

    foreach ($locations as &$location) {
        $locationId = (string) ($location['id'] ?? '');

        if (
            '' === $locationId
            || !isset($locationOverrides[$locationId])
            || empty($location['main_hours_group'])
            || !is_array($location['main_hours_group'])
        ) {
            continue;
        }

        foreach ($location['main_hours_group'] as &$hoursGroup) {
            if (!isset($hoursGroup['vacations']) || !is_array($hoursGroup['vacations'])) {
                $hoursGroup['vacations'] = [];
            }

            foreach ($locationOverrides[$locationId] as $date => $override) {
                $timestamp = strtotime($date);

                if (false === $timestamp) {
                    continue;
                }

                $vacationExists = false;

                foreach ($hoursGroup['vacations'] as $vacation) {
                    if (($vacation['date'] ?? null) === $date) {
                        $vacationExists = true;
                        break;
                    }
                }

                if (!$vacationExists) {
                    $hoursGroup['vacations'][] = [
                        'date' => $date,
                        'name' => $override['name'],
                    ];
                }

                $weekday = (int) date('N', $timestamp);
                $prefix = $weekdayPrefixes[$weekday];

                $hoursGroup[$prefix . '_open']  = $override['open'];
                $hoursGroup[$prefix . '_close'] = $override['close'];
                $hoursGroup[$prefix . '_label'] = $override['label'];
            }
        }

        unset($hoursGroup);
    }

    unset($location);

    $response['body'] = wp_json_encode($locations);

	

	add_action( 'wp_footer', function() use ( $response ) {

		echo '<script>';
		echo 'console.log( ' . wp_json_encode( $response ?? null, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT ) . ');';
		echo 'console.log("API Response Body:", ' . wp_json_encode(
			json_decode( $response['body'] ?? 'null' ),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
		) . ');';
		echo '</script>';
	});
    return $response;
}

add_filter(
    'http_response',
    'dealerlux_override_location_hours_response',
    10,
    3
);


function get_location_hours_v1() {
	$route = '/locations/dealers/' . SSS_API_DEALER_ID . '/simple';
	$url = SSS_API_ROOT_URL . $route;
	$key = 'sss_' . md5( $url );

	$key= 'sss_8d980091913fdb19125a9a4b649a15ec?locations-1795554263';
	$locations = get_transient( $key );

    $data = [
        'key'    => $key,
        'url'    => $url,
        'cached' => $locations,
    ];

    echo '<script>';
    echo 'console.log("Locations Cache:", ' . wp_json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) . ');';
    echo '</script>';

}


function get_location_hours_v2() {
	$dealer_id	= defined('SSS_API_DEALER_ID') ? SSS_API_DEALER_ID : 0;
	$api_root	= defined('SSS_API_ROOT_URL') ? SSS_API_ROOT_URL : 'https://api.dealerlux.com';
	$route		= '/locations/dealers/' . $dealer_id . '/simple';
	$url		= $api_root . $route;
	$baseKey	= 'sss_' . md5($url);

	$incrementorKey = 'sss_locations';
	$incrementor	= get_transient($incrementorKey);
	$baseKey		= 'sss_8d980091913fdb19125a9a4b649a15ec';
	$key			= $incrementor
					? $baseKey . '?locations-' . $incrementor
					: $baseKey;

	$cachedLocations = get_transient($key);

    $data = [
		'url'				=> $url,
		'base_key'			=> $baseKey,
		'incrementor_key'	=> $incrementorKey,
		'incrementor'		=> $incrementor,
		'actual_key'		=> $key,
		'cached_locations'	=> $cachedLocations,
    ];

    echo '<script>';
    echo 'console.log("Locations Cache:", ' . wp_json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) . ');';
    echo '</script>';

}

add_action( 'wp_footer', 'get_location_hours_v2');



add_action('wp_footer', function () {
    // Restrict debugging to administrators.
    if (!current_user_can('manage_options')) {
        return;
    }

    global $wpdb;

    $prefix = 'sss_';

    // Retrieve all matching transient keys.
    $transients = $wpdb->get_col(
        $wpdb->prepare(
            "SELECT option_name
             FROM {$wpdb->options}
             WHERE option_name LIKE %s
             ORDER BY option_name ASC",
            $wpdb->esc_like('_transient_' . $prefix) . '%'
        )
    );

    $data = [];

    foreach ($transients as $option_name) {
        $key = substr($option_name, strlen('_transient_'));

        $expiration = (int) get_option(
            '_transient_timeout_' . $key,
            0
        );

        $data[$key] = [
            'key'          => $key,
            'option_name'  => $option_name,
            'value'        => get_transient($key),
            'expiration'   => $expiration
                ? wp_date('Y-m-d H:i:s', $expiration)
                : 'No expiration',
            'expires_in'   => $expiration
                ? human_time_diff(time(), $expiration)
                : 'Never',
            'is_expired'   => $expiration > 0 && $expiration <= time(),
        ];
    }

    echo '<script>';
    echo 'console.groupCollapsed("SSS Transients (' . count($data) . ')");';
    echo 'console.log("Transient Data:", ' . wp_json_encode(
        $data,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) . ');';
    echo 'console.groupEnd();';
    echo '</script>';
});