<?php
/**
 * Render the Quick Contact Modal for a navigation menu placeholder.
 *
 * Appends the Quick Contact Modal markup and the dynamically generated
 * SSS contact form to the existing menu placeholder HTML.
 *
 * The callback is reusable across multiple navigation menu items
 * registered through the custom_menu_placeholder_{$menu_item_id} filter.
 *
 * @param string $html Existing menu placeholder HTML.
 *
 * @return string Modified HTML containing the Quick Contact Modal.
 */
function ssslv_render_nav_contact_modal( $html, $item, $args, $depth ) {

    $dialog_id = wp_unique_id( 'sss-nav-contact-dialog-' );

    $html .= '<div class="sss-nav-contact">';

        // Navigation Toggle.
        $html .= '<button type="button" class="nav-link sss-nav-contact__toggle" aria-haspopup="dialog" aria-controls="' . esc_attr( $dialog_id ) . '">';
            $html .= '<span>Contact Us</span>';
            $html .= '<i class="fa-solid fa-envelope" aria-hidden="true"></i>';
        $html .= '</button>';

        // Contact Modal.
        $html .= '<dialog id="' . esc_attr( $dialog_id ) . '" class="sss-nav-contact__dialog" aria-label="Contact Our Sales Team">';

            $html .= '<div class="sss-nav-contact__container">';

                // Modal Header.
                $html .= '<header class="sss-nav-contact__header">';

                    // Close Button.
                    $html .= '<button type="button" class="sss-nav-contact__close" aria-label="Close contact form" autofocus>';
                        $html .= '<i class="fa-solid fa-xmark" aria-hidden="true"></i>';
                    $html .= '</button>';

                    $html .= '<span class="sss-nav-contact__eyebrow">Let&rsquo;s Connect</span>';

                    $html .= '<h2 class="sss-nav-contact__title">How Can We Help You?</h2>';

                    $html .= '<p class="sss-nav-contact__description">';
                        $html .= 'Connect with our team to find the right solution for your home.';
                    $html .= '</p>';

                    // Click-to-Call Phone Number.
                    $html .= '<a href="tel:+18002366647" class="sss-nav-contact__phone">';
                        $html .= '<i class="fa-solid fa-phone" aria-hidden="true"></i>';
                        $html .= '<span>(800) 236-6647</span>';
                    $html .= '</a>';

                $html .= '</header>';

                // Modal Body.
                $html .= '<div class="sss-nav-contact__body">';

                    $html .= '<div class="sss-nav-contact__intro">';

                        $html .= '<h3 class="sss-nav-contact__form-title">Send Us a Message</h3>';

                        $html .= '<p class="sss-nav-contact__form-description">';
                            $html .= 'Complete the form below and a member of our team will be in touch.';
                        $html .= '</p>';

                    $html .= '</div>';

                    // Existing SSS Contact Form.
                    $html .= '<div class="sss-nav-contact__form">';

                        $html .= do_shortcode( '[sss_create_form name="contact" hide_title="true"]' );

                    $html .= '</div>';

                $html .= '</div>';

                // Modal Footer.
                $html .= '<footer class="sss-nav-contact__footer">';

                    $html .= '<a href="' . esc_url( home_url( '/contact-us/' ) ) . '" class="sss-nav-contact__link">';
                        $html .= '<span>Visit Full Contact Page</span>';
                        $html .= '<i class="fa-solid fa-arrow-right" aria-hidden="true"></i>';
                    $html .= '</a>';

                $html .= '</footer>';

            $html .= '</div>';

        $html .= '</dialog>';

    $html .= '</div>';

    return $html;

}

/**
 * Register the Quick Contact Modal for configured navigation menu items.
 *
 * Dynamically registers the custom menu placeholder filter for each
 * valid WordPress navigation menu item ID.
 *
 * Validation:
 * - Ensures the menu item configuration is not empty.
 * - Ensures the rendering callback is callable.
 * - Accepts positive integers and valid integer strings only.
 * - Skips invalid, zero, and negative menu item IDs.
 * - Prevents duplicate callback registrations.
 *
 * @param array $menu_item_ids List of navigation menu item IDs.
 *
 * @return void
 */
function ssslv_register_nav_contact_modal_filters( array $menu_item_ids ): void {

    // Rendering callback for the Quick Contact Modal.
    $callback = 'ssslv_render_nav_contact_modal';

    // Ensure menu item IDs are provided and the callback is valid.
    if ( empty( $menu_item_ids ) || ! is_callable( $callback ) ) {
        return;
    }

    foreach ( $menu_item_ids as $menu_item_id ) {

        // Reject unsupported value types.
        if ( ! is_int( $menu_item_id ) && ! is_string( $menu_item_id ) ) {
            continue;
        }

        // Validate and normalize the menu item ID as a positive integer.
        $menu_item_id = filter_var(
            $menu_item_id,
            FILTER_VALIDATE_INT,
            [
                'options' => [
                    'min_range' => 1,
                ],
            ]
        );

        // Skip invalid menu item IDs.
        if ( false === $menu_item_id ) {
            continue;
        }

        // Build the dynamic custom menu placeholder hook.
        $hook_name = "custom_menu_placeholder_{$menu_item_id}";

        // Prevent duplicate registration of the same callback.
        if ( false !== has_filter( $hook_name, $callback ) ) {
            continue;
        }

        /**
         * Register the Quick Contact Modal rendering callback.
         *
         * Dynamic Hook: custom_menu_placeholder_{$menu_item_id}
         *
         * The hook modifies the HTML generated by the custom
         * navigation menu placeholder.
         *
         * Callback: ssslv_render_nav_contact_modal()
         * Priority: 10
         * Accepted Arguments: 1
         */
        add_filter( $hook_name, $callback, 10, 4 );
    }
}

/**
 * Quick Contact Modal — Navigation Menu Configuration.
 *
 * Define the WordPress navigation menu item IDs where the
 * Quick Contact Modal should be rendered.
 *
 * Add or remove IDs as needed without modifying the registration
 * or rendering functionality.
 *
 * @var int[] $contact_menu_item_ids
 */
$contact_menu_item_ids = [
	18893,
    // 16593,
    // 16407,
];

// Register the configured Quick Contact Modal filters.
ssslv_register_nav_contact_modal_filters( $contact_menu_item_ids );