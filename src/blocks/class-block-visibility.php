<?php
/**
 * Class Block_Visibility
 *
 * Extends native Gutenberg blocks with date-based visibility
 * scheduling and conditional server-side rendering.
 *
 * @package DealerluxUtils
 */

namespace DealerluxUtils\Blocks;

use DealerluxUtils\Traits\Singleton as Singleton_Trait;
use DealerluxUtils\Traits\Plugin_Assets as Plugin_Assets_Trait;

if ( ! defined( 'WPINC' ) ) {
	die;
}

/**
 * Gutenberg block visibility scheduling.
 */
final class Block_Visibility {

	/**
	 * Use shared Dealerlux Utility traits.
	 */
	use Singleton_Trait;
	use Plugin_Assets_Trait;

	/**
	 * Supported Gutenberg block types.
	 *
	 * @var array
	 */
	private const SUPPORTED_BLOCKS = array(
		'core/group',
        'core/cover',
        'core/columns',
        'core/image',
        'core/buttons',
        'spa-software-solutions/full-width',
	);

	/**
	 * Visibility schedule attribute names.
	 *
	 * @var string
	 */
	private const ATTR_START_DATE = 'sssStartDate';
	private const ATTR_END_DATE   = 'sssEndDate';

	/**
	 * Editor script configuration.
	 *
	 * @var string
	 */
	private const SCRIPT_HANDLE = 'dealerlux-block-visibility';

	private const SCRIPT_PATH =
		'assets/blocks/visibility/js/block-visibility.js';

	/**
	 * Whether the WordPress hooks have been registered.
	 *
	 * @var bool
	 */
	private $hooks_registered = false;

	/**
	 * Constructor.
	 */
	private function __construct() {}

	/**
	 * Determine whether this component should be registered.
	 *
	 * @return bool
	 */
	protected static function can_register() {
		return true;
	}

	/**
	 * Register WordPress hooks.
	 *
	 * @return void
	 */
	public function register_hooks() {

		if ( $this->hooks_registered ) {
			return;
		}

		$this->hooks_registered = true;

		add_filter(
			'register_block_type_args',
			array( $this, 'register_block_attributes' ),
			10,
			2
		);

		add_filter(
			'pre_render_block',
			array( $this, 'pre_render_block' ),
			100,
			2
		);

		add_action(
			'enqueue_block_editor_assets',
			array( $this, 'enqueue_editor_assets' )
		);
	}

	/**
	 * Determine whether a block type supports visibility scheduling.
	 *
	 * @param string $block_name Gutenberg block name.
	 * @return bool
	 */
	private function is_supported_block( $block_name ) {

		return in_array(
			$block_name,
			self::SUPPORTED_BLOCKS,
			true
		);
	}

	/**
	 * Register custom visibility scheduling attributes.
	 *
	 * Attributes are stored within Gutenberg block comments.
	 * No additional post metadata is required.
	 *
	 * @param array  $args       Block registration arguments.
	 * @param string $block_name Gutenberg block name.
	 * @return array
	 */
	public function register_block_attributes(
		array $args,
		string $block_name
	): array {

		if ( ! $this->is_supported_block( $block_name ) ) {
			return $args;
		}

		$args['attributes'][ self::ATTR_START_DATE ] = array(
			'type'    => 'string',
			'default' => '',
		);

		$args['attributes'][ self::ATTR_END_DATE ] = array(
			'type'    => 'string',
			'default' => '',
		);

		return $args;
	}

	/**
	 * Enqueue the Gutenberg editor extension.
	 *
	 * Assets are loaded exclusively within the block editor.
	 *
	 * @return void
	 */
	public function enqueue_editor_assets() {

		if ( ! $this->plugin_asset_exists( self::SCRIPT_PATH ) ) {
			return;
		}

		$asset_url = $this->get_asset_url(
			self::SCRIPT_PATH
		);

		if ( '' === $asset_url ) {
			return;
		}

		wp_enqueue_script(
			self::SCRIPT_HANDLE,
			$asset_url,
			array(
				'wp-block-editor',
				'wp-components',
				'wp-compose',
				'wp-element',
				'wp-hooks',
				'wp-i18n',
				'wp-date',
			),
			$this->get_asset_version(
				self::SCRIPT_PATH
			),
			true
		);
	}

	/**
	 * Prevent rendering of blocks outside their visibility schedule.
	 *
	 * Returning an empty string short-circuits the normal block
	 * rendering process, including rendering of nested blocks.
	 *
	 * @param string|null $pre_render Existing pre-rendered output.
	 * @param array       $block      Parsed Gutenberg block.
	 * @return string|null
	 */
	public function pre_render_block(
		$pre_render,
		array $block
	) {

		$block_name = $block['blockName'] ?? '';

		if ( ! $this->is_supported_block( $block_name ) ) {
			return $pre_render;
		}

		$attributes = $block['attrs'] ?? array();

		if ( ! is_array( $attributes ) ) {
			return '';
		}

		if ( ! $this->is_visible( $attributes ) ) {
			return '';
		}

		return $pre_render;
	}

	/**
	 * Determine whether a block is currently visible.
	 *
	 * Visibility rules:
	 *
	 * - No dates: Always visible.
	 * - Start date only: Visible from the start date onwards.
	 * - End date only: Visible through the end date.
	 * - Both dates: Visible within the inclusive date range.
	 * - Invalid dates: Hidden.
	 * - Invalid date range: Hidden.
	 *
	 * @param array       $attributes Block attributes.
	 * @param string|null $today      Optional date for testing.
	 * @return bool
	 */
	public function is_visible(
		array $attributes,
		?string $today = null
	): bool {

		$start_date = array_key_exists(
			self::ATTR_START_DATE,
			$attributes
		)
			? $attributes[ self::ATTR_START_DATE ]
			: '';

		$end_date = array_key_exists(
			self::ATTR_END_DATE,
			$attributes
		)
			? $attributes[ self::ATTR_END_DATE ]
			: '';

		/**
		 * Unscheduled blocks remain visible.
		 */
		if (
			'' === $start_date &&
			'' === $end_date
		) {
			return true;
		}

		/**
		 * Reject malformed start dates.
		 */
		if (
			'' !== $start_date &&
			! $this->is_valid_date( $start_date )
		) {
			return false;
		}

		/**
		 * Reject malformed end dates.
		 */
		if (
			'' !== $end_date &&
			! $this->is_valid_date( $end_date )
		) {
			return false;
		}

		/**
		 * Reject invalid date ranges.
		 */
		if (
			'' !== $start_date &&
			'' !== $end_date &&
			$start_date > $end_date
		) {
			return false;
		}

		/**
		 * Use the WordPress website timezone.
		 */
		$today = $today ?? current_datetime()->format( 'Y-m-d' );

		if ( ! $this->is_valid_date( $today ) ) {
			return false;
		}

		/**
		 * The visibility schedule has not started.
		 */
		if (
			'' !== $start_date &&
			$today < $start_date
		) {
			return false;
		}

		/**
		 * The visibility schedule has expired.
		 */
		if (
			'' !== $end_date &&
			$today > $end_date
		) {
			return false;
		}

		return true;
	}

	/**
	 * Validate a Gregorian calendar date.
	 *
	 * Expected format: YYYY-MM-DD.
	 *
	 * @param mixed $date Date value.
	 * @return bool
	 */
	private function is_valid_date( $date ): bool {

		if (
			! is_string( $date ) ||
			! preg_match(
				'/\A(\d{4})-(\d{2})-(\d{2})\z/',
				$date,
				$matches
			)
		) {
			return false;
		}

		return checkdate(
			(int) $matches[2],
			(int) $matches[3],
			(int) $matches[1]
		);
	}
}