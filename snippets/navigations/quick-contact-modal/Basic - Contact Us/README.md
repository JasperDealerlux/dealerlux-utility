
# Custom Menu HTML Container

## Overview

The Custom Menu HTML Container feature allows developers to inject custom HTML into individual WordPress navigation menu items using a dedicated CSS class and a dynamic WordPress filter.

This feature extends the functionality of navigation menus without modifying the existing navigation rendering logic or theme templates.

## Common Use Cases

- Custom Mega Menus
- Quick Contact Modals
- Navigation Contact Forms
- Promotional Banners
- Call-to-Action (CTA) Buttons
- Custom Dropdown Content
- Shortcode-Generated Components
- Interactive Navigation Components

---

## Implementation Guide

### Step 1: Configure the Navigation Menu Item

1. Log in to the WordPress Admin Dashboard.
2. Navigate to **Appearance → Menus**.
3. Select the navigation menu you want to modify.
4. Open **Screen Options** and enable **CSS Classes** if it is not already enabled.
5. Expand the target menu item.
6. Add the following class to the **CSS Classes (optional)** field:

   ```text
   custom-meganav-item
   ```

7. Click **Save Menu**.

The `custom-meganav-item` class identifies the menu item as a placeholder that supports custom HTML rendering.

### Step 2: Identify the Menu Item ID

Each WordPress navigation menu item has a unique ID.

To retrieve the menu item ID:

1. Open the website in your browser.
2. Right-click the target navigation menu item.
3. Select **Inspect** to open the browser's Developer Tools.
4. Locate the corresponding menu item element.

Example:

```html
<li id="menu-item-12345" class="menu-item custom-meganav-item">
    <!-- Menu item content -->
</li>
```

In this example, the menu item ID is `12345`.

> **Note:** The navigation menu item ID is different from the navigation menu ID, page ID, or post ID.

### Step 3: Register the Custom Filter

Add the following code to your site-specific WordPress plugin:

```php
add_filter(
    'custom_menu_placeholder_12345',
    function ( $html, $item, $args, $depth ) {

        $html .= '<div class="custom-menu-content">';
            $html .= '<h3>Custom Menu Content</h3>';
            $html .= '<p>Your custom HTML goes here.</p>';
        $html .= '</div>';

        return $html;

    },
    10,
    4
);
```

Replace `12345` with the actual navigation menu item ID retrieved in the previous step.

The callback appends custom HTML to the existing menu placeholder and returns the modified HTML to the navigation renderer.

---

## Filter Hook Reference

### Dynamic Filter Hook

```text
custom_menu_placeholder_{menu_item_id}
```

### Hook Configuration

| Property | Description |
| --- | --- |
| Hook Type | WordPress Filter |
| Hook Name | `custom_menu_placeholder_{menu_item_id}` |
| Default Priority | `10` |
| Accepted Arguments | `4` |
| Return Type | `string` |
| Required CSS Class | `custom-meganav-item` |

### Callback Parameters

| Parameter | Type | Description |
| --- | --- | --- |
| `$html` | `string` | Existing menu placeholder HTML. |
| `$item` | `object` | Current WordPress navigation menu item object. |
| `$args` | `object` | Navigation menu rendering arguments. |
| `$depth` | `int` | Current navigation menu item nesting depth. |

### Return Value

The callback must return the modified HTML string.

To append content while preserving existing markup:

```php
$html .= '<div>Custom Content</div>';

return $html;
```

To intentionally replace the existing placeholder HTML:

```php
$html = '<div>Replacement Content</div>';

return $html;
```

---

## Reusable Callback Implementation

When the same custom component needs to be displayed across multiple navigation menu items, use a reusable callback instead of registering separate anonymous functions.

### Define the Rendering Callback

```php
/**
 * Append custom HTML to a navigation menu placeholder.
 *
 * @param string $html  Existing menu placeholder HTML.
 * @param object $item  Current navigation menu item.
 * @param object $args  Navigation menu rendering arguments.
 * @param int    $depth Current menu item depth.
 *
 * @return string Modified menu placeholder HTML.
 */
function ssslv_render_custom_menu_content( $html, $item, $args, $depth ) {

    $html .= '<div class="custom-menu-content">';

        $html .= '<h3>Custom Menu Content</h3>';

        $html .= '<p>';
            $html .= 'Your custom HTML content goes here.';
        $html .= '</p>';

    $html .= '</div>';

    return $html;

}
```

### Register Multiple Navigation Menu Items

```php
/**
 * Navigation menu items that support custom HTML.
 *
 * @var int[] $menu_item_ids
 */
$menu_item_ids = [
    12345,
    67890,
];

/**
 * Register custom menu placeholder filters.
 */
foreach ( $menu_item_ids as $menu_item_id ) {

    add_filter(
        "custom_menu_placeholder_{$menu_item_id}",
        'ssslv_render_custom_menu_content',
        10,
        4
    );

}
```

This approach allows developers to manage multiple navigation menu items through a centralized configuration without duplicating rendering logic.

Ensure that every configured menu item contains the `custom-meganav-item` CSS class.

---

## Shortcode Integration

The custom menu placeholder also supports shortcode-generated content.

For example, an existing SSS contact form can be rendered directly inside a navigation menu item.

```php
add_filter(
    'custom_menu_placeholder_12345',
    function ( $html, $item, $args, $depth ) {

        $html .= '<div class="custom-menu-contact-form">';

            $html .= do_shortcode(
                '[sss_create_form name="contact" hide_title="true"]'
            );

        $html .= '</div>';

        return $html;

    },
    10,
    4
);
```

This is particularly useful when implementing:

- Navigation Quick Contact Modals
- Lead Generation Forms
- Request a Quote Forms
- Promotional Components
- Other Shortcode-Based Features

---

## Development Guidelines

- Implement custom menu functionality inside the site-specific plugin.
- Avoid modifying WordPress core files or parent theme files.
- Always return the modified `$html` variable.
- Do not directly echo HTML inside the filter callback.
- Use reusable callbacks to avoid duplicating rendering logic.
- Centralize navigation menu item ID configurations.
- Validate menu item IDs before registering filters.
- Prevent duplicate filter registrations.
- Escape dynamic content using `esc_html()`, `esc_attr()`, and `esc_url()` where appropriate.
- Sanitize untrusted HTML using an appropriate allowlist.
- Generate unique HTML element IDs for reusable interactive components.
- Keep CSS and JavaScript in separate, properly enqueued asset files.
- Ensure interactive components are keyboard accessible.
- Test functionality across desktop and mobile navigation menus.

---

## Troubleshooting

| Issue | Recommended Solution |
| --- | --- |
| CSS Classes field is missing | Enable CSS Classes under Screen Options in the WordPress menu editor. |
| Custom HTML is not displayed | Verify the menu item ID, CSS class, filter name, and plugin activation. |
| Filter callback is not executed | Confirm that the navigation renderer supports the custom filter hook and that the filter is registered before menu rendering. |
| Content appears in the wrong menu item | Verify that the configured ID belongs to the correct navigation menu item. |
| Content disappears after duplicating a menu | Retrieve the newly generated menu item IDs and update the filter configuration. |
| Duplicate content is displayed | Check for duplicate filter registrations. |
| Custom component is not styled | Verify that the required CSS files are properly enqueued. |
| Interactive component is not working | Verify JavaScript initialization, event listeners, and unique element IDs. |
| Changes are not reflected | Clear applicable website, server, and browser caches. |

---

## Important Notes

- `custom-meganav-item` is a custom CSS class supported by the existing navigation implementation.
- `custom_menu_placeholder_{menu_item_id}` is a custom WordPress filter hook and is not part of the native WordPress API.
- The website must use a compatible navigation renderer that recognizes the CSS class and executes the corresponding filter.
- Navigation menu item IDs may change when menu items are deleted, recreated, imported, or duplicated.
- Custom HTML rendering does not automatically provide CSS styling or JavaScript functionality. These must be implemented separately when required.

---

## Feature Classification

| Property | Classification |
| --- | --- |
| Feature Name | Custom Menu HTML Container |
| Primary Category | Navigation & Header Enhancements |
| Secondary Category | Website Extensibility |
| Component Type | Custom Navigation Component |
| Integration Type | WordPress Dynamic Filter Hook |
| Development Type | Custom Feature Development |
| Scope | Global Website Navigation |
| Reusable | Yes |