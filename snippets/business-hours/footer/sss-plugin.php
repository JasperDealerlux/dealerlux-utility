<?php
/**
 * DEV NOTES:
 * 
 * Add the following codes in the client sss plugin file to load the local variables plugin.
 */



/**
 * Define the main plugin file constant.
 */
define('SSSLV_PLUGIN_FILE', __FILE__);

/**
 * Define the plugin path constant.
 */
define('SSSLV_PLUGIN_PATH', plugin_dir_path(__FILE__));

/**
 * Define the plugin URL constant.
 */
define('SSSLV_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Define the plugin config path constant.
 */
define('SSSLV_CONFIG_PATH', SSSLV_PLUGIN_PATH . 'configs/');

/**
 * Define the plugin template path constant.
 */
define('SSSLV_TEMPLATE_PATH', SSSLV_PLUGIN_PATH . 'php-templates/');


/**
 * Plugin file loading configuration.
 */
$file_loader_config = [
	'includes' => [
		'path'  => 'includes/',
		'files' => [
			'config-loader.php',
			'template-loader.php',
			'business-hours.php',
		],
	]
];

/**
 * Load plugin files by group.
 */
if ( is_array( $file_loader_config ) && ! empty( $file_loader_config ) ) {
	foreach ( $file_loader_config as $group => $config ) {
	
		$directory = trailingslashit( SSSLV_PLUGIN_PATH )
			. trailingslashit( trim( $config['path'], '/' ) );
	
		foreach ( $config['files'] as $filename ) {
	
			$file = $directory . $filename;
	
			if ( ! is_readable( $file ) || ! is_file( $file ) ) {
				error_log( "[SSSLV] Unable to load {$group} file: {$file}" );
				continue;
			}
	
			require_once $file;
		}
	}
}