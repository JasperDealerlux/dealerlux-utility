<?php
/**
 * Navigation Menu Duplicator.
 *
 * Provides an administrative interface for duplicating WordPress
 * navigation menus, including menu items, hierarchy, and metadata.
 *
 * @package DealerluxUtils
 */

namespace DealerluxUtils\Modules\Nav_Menu_Duplicator;

use DealerluxUtils\Traits\Singleton as Singleton_Trait;
use WP_Error;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Nav_Menu_Duplicator {

	use Singleton_Trait;

	/**
	 * Parent admin menu slug.
	 */
	private const PARENT_SLUG = 'dealerlux-utility';

	/**
	 * Module admin page slug.
	 */
	private const PAGE_SLUG = 'dealerlux-duplicate-nav-menu';

	/**
	 * Required user capability.
	 */
	private const CAPABILITY = 'edit_theme_options';

	/**
	 * Form submission action.
	 */
	private const ACTION = 'dealerlux_duplicate_nav_menu';

	/**
	 * Nonce field name.
	 */
	private const NONCE = '_dealerlux_nav_menu_nonce';

	/**
	 * WordPress-managed metadata excluded from manual duplication.
	 */
	private const CORE_META_KEYS = [
		'_menu_item_type',
		'_menu_item_menu_item_parent',
		'_menu_item_object_id',
		'_menu_item_object',
		'_menu_item_target',
		'_menu_item_classes',
		'_menu_item_xfn',
		'_menu_item_url',
		'_edit_lock',
		'_edit_last',
		'_wp_old_slug',
	];

	/**
	 * Constructor.
	 */
	private function __construct() {}

	/**
	 * Determine whether the module can be registered.
	 *
	 * @return bool
	 */
	protected static function can_register(): bool {

		return is_admin();
	}

	/**
	 * Register module hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {

		add_action(
			'admin_menu',
			[ $this, 'register_admin_page' ],
			99
		);

		add_action(
			'admin_post_' . self::ACTION,
			[ $this, 'handle_request' ]
		);
	}

	/**
	 * Register the top-level admin menu and module submenu.
	 *
	 * @return void
	 */
	public function register_admin_page(): void {

		global $menu;

		$parent_exists = false;

		/*
		 * Check whether another DealerLux Utility module
		 * has already registered the parent menu.
		 */
		foreach ( (array) $menu as $menu_item ) {

			if ( self::PARENT_SLUG === ( $menu_item[2] ?? '' ) ) {

				$parent_exists = true;

				break;
			}
		}

		/*
		 * Register the dedicated top-level menu only
		 * when it does not already exist.
		 */
		if ( ! $parent_exists ) {

			add_menu_page(
				'DealerLux Utility',
				'DealerLux Utility',
				self::CAPABILITY,
				self::PARENT_SLUG,
				[ $this, 'render_admin_page' ],
				'dashicons-admin-tools',
				80
			);
		}

		/*
		 * Register the navigation menu duplicator submenu.
		 */
		add_submenu_page(
			self::PARENT_SLUG,
			'Duplicate Navigation Menu',
			'Duplicate Nav Menu',
			self::CAPABILITY,
			self::PAGE_SLUG,
			[ $this, 'render_admin_page' ]
		);

		/*
		 * Remove the automatically generated parent submenu
		 * only when this module registered the parent menu.
		 */
		if ( ! $parent_exists ) {

			remove_submenu_page(
				self::PARENT_SLUG,
				self::PARENT_SLUG
			);
		}
	}

	/**
	 * Retrieve the module admin URL.
	 *
	 * @param array $args Additional query arguments.
	 *
	 * @return string
	 */
	private function get_admin_url( array $args = [] ): string {

		return add_query_arg(
			array_merge(
				[ 'page' => self::PAGE_SLUG ],
				$args
			),
			admin_url( 'admin.php' )
		);
	}

	/**
	 * Render the navigation menu duplicator admin page.
	 *
	 * @return void
	 */
	public function render_admin_page(): void {

		if ( ! current_user_can( self::CAPABILITY ) ) {

			wp_die(
				'You do not have permission to access this page.'
			);
		}

		$menus = wp_get_nav_menus(
			[
				'orderby' => 'name',
				'order'   => 'ASC',
			]
		);

		?>

		<div class="wrap">

			<h1>
				Duplicate Navigation Menu
			</h1>

			<p>
				Duplicate an existing WordPress navigation menu
				while preserving its menu items, hierarchy,
				and settings.
			</p>

			<?php $this->render_notice(); ?>

			<?php if ( empty( $menus ) || is_wp_error( $menus ) ) : ?>

				<div class="notice notice-warning inline">

					<p>
						No navigation menus are available.

						<a href="<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>">
							Create a navigation menu.
						</a>
					</p>

				</div>

			<?php else : ?>

				<form
					method="post"
					action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>"
				>

					<input
						type="hidden"
						name="action"
						value="<?php echo esc_attr( self::ACTION ); ?>"
					>

					<?php wp_nonce_field( self::ACTION, self::NONCE ); ?>

					<table class="form-table" role="presentation">

						<!-- Source Navigation Menu -->

						<tr>

							<th scope="row">

								<label for="source_menu_id">
									Source Navigation Menu
								</label>

							</th>

							<td>

								<select
									name="source_menu_id"
									id="source_menu_id"
									required
								>

									<option value="">
										&mdash; Select Navigation Menu &mdash;
									</option>

									<?php foreach ( $menus as $menu ) : ?>

										<option
											value="<?php echo esc_attr( $menu->term_id ); ?>"
											data-menu-name="<?php echo esc_attr( $menu->name ); ?>"
										>

											<?php
											echo esc_html(
												sprintf(
													'%s (%d items)',
													$menu->name,
													$menu->count
												)
											);
											?>

										</option>

									<?php endforeach; ?>

								</select>

								<p class="description">
									Select the existing navigation menu
									you want to duplicate.
								</p>

							</td>

						</tr>

						<!-- New Menu Name -->

						<tr>

							<th scope="row">

								<label for="new_menu_name">
									New Menu Name
								</label>

							</th>

							<td>

								<input
									type="text"
									name="new_menu_name"
									id="new_menu_name"
									class="regular-text"
									placeholder="Enter new menu name"
									maxlength="200"
									required
								>

								<p class="description">
									Enter a unique name for the
									duplicated navigation menu.
								</p>

							</td>

						</tr>

						<!-- Duplication Options -->

						<tr>

							<th scope="row">
								Duplication Options
							</th>

							<td>

								<label for="include_metadata">

									<input
										type="checkbox"
										name="include_metadata"
										id="include_metadata"
										value="1"
										checked
									>

									Include custom menu item metadata

								</label>

								<p class="description">
									Preserve additional menu item settings
									from third-party plugins.
								</p>

							</td>

						</tr>

					</table>

					<?php submit_button( 'Duplicate Menu' ); ?>

				</form>

				<?php $this->render_script(); ?>

			<?php endif; ?>

		</div>

		<?php
	}

	/**
	 * Render the admin page JavaScript.
	 *
	 * Automatically suggests a new menu name without
	 * overwriting a manually entered name.
	 *
	 * @return void
	 */
	private function render_script(): void {

		?>

		<script>

			(function () {

				'use strict';

				const source = document.getElementById(
					'source_menu_id'
				);

				const target = document.getElementById(
					'new_menu_name'
				);

				if (!source || !target) {
					return;
				}

				let previousSuggestion = '';

				source.addEventListener('change', function () {

					const selected = source.options[source.selectedIndex];

					const menuName = selected.dataset.menuName || '';

					const suggestion = menuName
						? `${menuName} - Copy`
						: '';

					if (
						!target.value.trim() ||
						target.value === previousSuggestion
					) {

						target.value = suggestion;

					}

					previousSuggestion = suggestion;

				});

			})();

		</script>

		<?php
	}

	/**
	 * Handle the menu duplication request.
	 *
	 * @return void
	 */
	public function handle_request(): void {

		if ( ! current_user_can( self::CAPABILITY ) ) {

			wp_die(
				'You do not have permission to duplicate menus.'
			);
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {

			wp_die( 'Invalid request method.' );
		}

		check_admin_referer(
			self::ACTION,
			self::NONCE
		);

		$source_menu_id = isset( $_POST['source_menu_id'] )
			&& is_string( $_POST['source_menu_id'] )
			? absint( $_POST['source_menu_id'] )
			: 0;

		$new_menu_name = isset( $_POST['new_menu_name'] )
			&& is_string( $_POST['new_menu_name'] )
			? sanitize_text_field(
				wp_unslash( $_POST['new_menu_name'] )
			)
			: '';

		$include_metadata = isset( $_POST['include_metadata'] )
			&& '1' === $_POST['include_metadata'];

		$result = $this->duplicate_menu(
			$source_menu_id,
			$new_menu_name,
			$include_metadata
		);

		if ( is_wp_error( $result ) ) {

			$this->set_notice(
				'error',
				$result->get_error_message()
			);

		} else {

			$this->set_notice(
				'success',
				sprintf(
					'Navigation menu "%s" has been successfully duplicated.',
					$new_menu_name
				),
				$result
			);
		}

		wp_safe_redirect(
			$this->get_admin_url()
		);

		exit;
	}

	/**
	 * Duplicate an existing WordPress navigation menu.
	 *
	 * @param int    $source_menu_id   Source menu ID.
	 * @param string $new_menu_name    Destination menu name.
	 * @param bool   $include_metadata Whether to duplicate custom metadata.
	 *
	 * @return int|WP_Error
	 */
	public function duplicate_menu(
		int $source_menu_id,
		string $new_menu_name,
		bool $include_metadata = true
	) {

		/*
		 * Validate user capability.
		 */
		if ( ! current_user_can( self::CAPABILITY ) ) {

			return new WP_Error(
				'permission_denied',
				'You do not have permission to duplicate menus.'
			);
		}

		/*
		 * Validate the source navigation menu.
		 */
		if ( $source_menu_id <= 0 ) {

			return new WP_Error(
				'invalid_source_menu',
				'Please select a navigation menu.'
			);
		}

		$source_menu = wp_get_nav_menu_object(
			$source_menu_id
		);

		if ( ! $source_menu || is_wp_error( $source_menu ) ) {

			return new WP_Error(
				'invalid_source_menu',
				'Please select a valid navigation menu.'
			);
		}

		/*
		 * Validate the destination menu name.
		 */
		$new_menu_name = trim(
			sanitize_text_field( $new_menu_name )
		);

		if ( '' === $new_menu_name ) {

			return new WP_Error(
				'invalid_menu_name',
				'Please enter a new navigation menu name.'
			);
		}

		if ( wp_get_nav_menu_object( $new_menu_name ) ) {

			return new WP_Error(
				'menu_already_exists',
				'A navigation menu with this name already exists.'
			);
		}

		/*
		 * Retrieve the source menu items.
		 */
		$source_items = wp_get_nav_menu_items(
			$source_menu_id,
			[
				'post_status' => 'any',
				'orderby'     => 'menu_order',
				'order'       => 'ASC',
				'output'      => OBJECT,
			]
		);

		if (
			false === $source_items ||
			is_wp_error( $source_items )
		) {

			return new WP_Error(
				'menu_items_unavailable',
				'Unable to retrieve the source menu items.'
			);
		}

		/*
		 * Create the destination navigation menu.
		 */
		$new_menu_id = wp_create_nav_menu(
			$new_menu_name
		);

		if ( is_wp_error( $new_menu_id ) ) {

			return $new_menu_id;
		}

		$new_menu_id = (int) $new_menu_id;

		/*
		 * Store the original and duplicated menu item IDs.
		 */
		$item_map = [];

		/*
		 * PASS 1:
		 *
		 * Duplicate all menu items without assigning their
		 * parent relationships.
		 */
		foreach ( $source_items as $item ) {

			$new_item_id = $this->duplicate_menu_item(
				$new_menu_id,
				$item
			);

			if ( is_wp_error( $new_item_id ) ) {

				wp_delete_nav_menu( $new_menu_id );

				return $new_item_id;
			}

			$item_map[ (int) $item->ID ] = $new_item_id;
		}

		/*
		 * PASS 2:
		 *
		 * Restore parent-child relationships using the
		 * newly generated menu item IDs.
		 */
		foreach ( $source_items as $item ) {

			$source_item_id = (int) $item->ID;

			$new_item_id = $item_map[ $source_item_id ];

			$old_parent_id = (int) $item->menu_item_parent;

			$new_parent_id = $item_map[ $old_parent_id ] ?? 0;

			update_post_meta(
				$new_item_id,
				'_menu_item_menu_item_parent',
				$new_parent_id
			);

			/*
			 * Verify that the parent relationship was saved.
			 */
			$saved_parent_id = (int) get_post_meta(
				$new_item_id,
				'_menu_item_menu_item_parent',
				true
			);

			if ( $saved_parent_id !== $new_parent_id ) {

				wp_delete_nav_menu( $new_menu_id );

				return new WP_Error(
					'menu_hierarchy_failed',
					'Unable to restore the navigation menu hierarchy.'
				);
			}

			/*
			 * Duplicate additional menu item metadata.
			 */
			if ( $include_metadata ) {

				$result = $this->duplicate_item_metadata(
					$source_item_id,
					$new_item_id,
					$item_map
				);

				if ( is_wp_error( $result ) ) {

					wp_delete_nav_menu( $new_menu_id );

					return $result;
				}
			}
		}

		/*
		 * Clear the destination menu term cache.
		 */
		clean_term_cache(
			$new_menu_id,
			'nav_menu'
		);

		/**
		 * Fires after successfully duplicating a navigation menu.
		 *
		 * @param int   $new_menu_id    Destination menu ID.
		 * @param int   $source_menu_id Source menu ID.
		 * @param array $item_map       Original-to-new item ID map.
		 */
		do_action(
			'dealerlux_utils_nav_menu_duplicated',
			$new_menu_id,
			$source_menu_id,
			$item_map
		);

		return $new_menu_id;
	}

	/**
	 * Duplicate an individual navigation menu item.
	 *
	 * @param int     $menu_id Destination navigation menu ID.
	 * @param WP_Post $item    Source navigation menu item.
	 *
	 * @return int|WP_Error
	 */
	private function duplicate_menu_item(
		int $menu_id,
		WP_Post $item
	) {

		$source_item = get_post( $item->ID );

		if ( ! $source_item instanceof WP_Post ) {

			return new WP_Error(
				'invalid_menu_item',
				'Unable to retrieve the source menu item.'
			);
		}

		$args = [
			'menu-item-object-id'   => (int) $item->object_id,
			'menu-item-object'      => $item->object,
			'menu-item-type'        => $item->type,
			'menu-item-title'       => $source_item->post_title,
			'menu-item-url'         => $item->url,
			'menu-item-description' => $source_item->post_content,
			'menu-item-attr-title'  => $source_item->post_excerpt,
			'menu-item-target'      => $item->target,
			'menu-item-classes'     => implode(
				' ',
				(array) $item->classes
			),
			'menu-item-xfn'         => $item->xfn,
			'menu-item-status'      => $source_item->post_status,
			'menu-item-position'    => (int) $source_item->menu_order,
			'menu-item-parent-id'   => 0,
		];

		/**
		 * Filter the arguments before duplicating a menu item.
		 */
		$args = apply_filters(
			'dealerlux_utils_nav_menu_duplicate_item_args',
			$args,
			$item,
			$menu_id
		);

		$new_item_id = wp_update_nav_menu_item(
			$menu_id,
			0,
			wp_slash( $args )
		);

		if ( is_wp_error( $new_item_id ) ) {

			return $new_item_id;
		}

		if ( ! $new_item_id ) {

			return new WP_Error(
				'menu_item_creation_failed',
				sprintf(
					'Unable to duplicate menu item "%s".',
					$item->title
				)
			);
		}

		return (int) $new_item_id;
	}

	/**
	 * Duplicate additional navigation menu item metadata.
	 *
	 * @param int   $source_item_id Source menu item ID.
	 * @param int   $new_item_id    Destination menu item ID.
	 * @param array $item_map       Original-to-new item ID map.
	 *
	 * @return true|WP_Error
	 */
	private function duplicate_item_metadata(
		int $source_item_id,
		int $new_item_id,
		array $item_map
	) {

		/**
		 * Filter metadata keys excluded from duplication.
		 */
		$excluded_keys = apply_filters(
			'dealerlux_utils_nav_menu_duplicate_excluded_meta_keys',
			self::CORE_META_KEYS,
			$source_item_id,
			$new_item_id
		);

		$excluded_keys = (array) $excluded_keys;

		$metadata = get_post_meta(
			$source_item_id
		);

		foreach ( $metadata as $meta_key => $meta_values ) {

			if ( in_array( $meta_key, $excluded_keys, true ) ) {

				continue;
			}

			delete_post_meta(
				$new_item_id,
				$meta_key
			);

			foreach ( $meta_values as $meta_value ) {

				/**
				 * Filter metadata values before duplication.
				 *
				 * Allows third-party integrations to remap
				 * references to original navigation menu IDs.
				 */
				$meta_value = apply_filters(
					'dealerlux_utils_nav_menu_duplicate_meta_value',
					maybe_unserialize( $meta_value ),
					$meta_key,
					$source_item_id,
					$new_item_id,
					$item_map
				);

				$result = add_post_meta(
					$new_item_id,
					$meta_key,
					wp_slash( $meta_value )
				);

				if ( false === $result ) {

					return new WP_Error(
						'menu_metadata_failed',
						sprintf(
							'Unable to duplicate metadata "%s".',
							$meta_key
						)
					);
				}
			}
		}

		return true;
	}

	/**
	 * Retrieve the user-specific admin notice transient key.
	 *
	 * @return string
	 */
	private function get_notice_key(): string {

		return sprintf(
			'dealerlux_nav_menu_notice_%d',
			get_current_user_id()
		);
	}

	/**
	 * Store a temporary admin notice.
	 *
	 * @param string $type    Notice type.
	 * @param string $message Notice message.
	 * @param int    $menu_id Destination menu ID.
	 *
	 * @return void
	 */
	private function set_notice(
		string $type,
		string $message,
		int $menu_id = 0
	): void {

		set_transient(
			$this->get_notice_key(),
			[
				'type'    => $type,
				'message' => $message,
				'menu_id' => $menu_id,
			],
			MINUTE_IN_SECONDS
		);
	}

	/**
	 * Render the stored admin notice.
	 *
	 * @return void
	 */
	private function render_notice(): void {

		$notice = get_transient(
			$this->get_notice_key()
		);

		if ( ! is_array( $notice ) ) {

			return;
		}

		delete_transient(
			$this->get_notice_key()
		);

		$type = 'success' === ( $notice['type'] ?? '' )
			? 'success'
			: 'error';

		$menu_id = absint(
			$notice['menu_id'] ?? 0
		);

		?>

		<div class="notice notice-<?php echo esc_attr( $type ); ?> is-dismissible">

			<p>

				<?php echo esc_html( $notice['message'] ?? '' ); ?>

				<?php if ( 'success' === $type && $menu_id ) : ?>

					<a href="<?php
						echo esc_url(
							add_query_arg(
								[ 'menu' => $menu_id ],
								admin_url( 'nav-menus.php' )
							)
						);
					?>">
						Edit duplicated menu
					</a>

				<?php endif; ?>

			</p>

		</div>

		<?php
	}
}