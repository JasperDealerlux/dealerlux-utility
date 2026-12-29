<?php
/**
 * Plugin Template Loader
 *
 * Centralized functions for locating, validating,
 * loading, and rendering plugin PHP templates.
 *
 * @package SSSLV
 */

defined('ABSPATH') || exit;


/**
 * Get the absolute path of a plugin template.
 *
 * @param string $template Template filename or relative path.
 * @return string
 */
function ssslv_get_template_path(string $template): string
{
    $template = ltrim($template, '/');

    if (empty($template) || validate_file($template) !== 0) {
        return '';
    }

    if (substr($template, -4) !== '.php') {
        $template .= '.php';
    }

    $base_path     = realpath(SSSLV_TEMPLATE_PATH);
    $template_path = realpath(SSSLV_TEMPLATE_PATH . $template);

    if (
        $base_path === false ||
        $template_path === false ||
        strpos(
            $template_path,
            $base_path . DIRECTORY_SEPARATOR
        ) !== 0 ||
        !is_file($template_path) ||
        !is_readable($template_path)
    ) {
        return '';
    }

    return $template_path;
}


/**
 * Load and render a plugin PHP template.
 *
 * The $args variable is directly available
 * within the included template file.
 *
 * @param string $template Template filename or relative path.
 * @param array  $args     Template arguments.
 * @return void
 */
function ssslv_get_template(
    string $template,
    array $args = []
): void {
    $template_path = ssslv_get_template_path($template);

    if ($template_path === '') {
        return;
    }

    include $template_path;
}


/**
 * Get a rendered plugin template as an HTML string.
 *
 * @param string $template Template filename or relative path.
 * @param array  $args     Template arguments.
 * @return string
 */
function ssslv_get_template_html(
    string $template,
    array $args = []
): string {
    ob_start();

    try {
        ssslv_get_template($template, $args);

        return (string) ob_get_contents();
    } finally {
        ob_end_clean();
    }
}