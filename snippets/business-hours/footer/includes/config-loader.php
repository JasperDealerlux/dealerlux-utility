<?php
/**
 * Plugin Configuration Loader
 *
 * Provides centralized and reusable functions for loading
 * PHP-based configuration files.
 *
 * @package SSSLV
 */

defined('ABSPATH') || exit;


/**
 * Retrieve a plugin configuration array.
 *
 * Configuration files must return an array.
 * Successfully loaded configurations are cached
 * for the duration of the current PHP request.
 *
 * @param string $name Configuration filename without extension.
 * @return array
 */
function ssslv_get_config(string $name): array
{
    static $cache = [];

    $name = trim($name);

    /*
     * Validate configuration names.
     *
     * Only letters, numbers, underscores, and hyphens
     * are permitted.
     */
    if (!preg_match('/^[a-zA-Z0-9_-]+$/D', $name)) {
        return [];
    }

    /*
     * Return the previously loaded configuration.
     */
    if (array_key_exists($name, $cache)) {
        return $cache[$name];
    }

    /*
     * Resolve the configuration file path.
     */
    $config_file = SSSLV_CONFIG_PATH . $name . '.php';

    /*
     * Validate the configuration file.
     */
    if (!is_file($config_file) || !is_readable($config_file)) {
        return $cache[$name] = [];
    }

    /*
     * Load the configuration.
     */
    $config = require $config_file;

    /*
     * Validate and cache the returned configuration.
     */
    return $cache[$name] = is_array($config)
        ? $config
        : [];
}