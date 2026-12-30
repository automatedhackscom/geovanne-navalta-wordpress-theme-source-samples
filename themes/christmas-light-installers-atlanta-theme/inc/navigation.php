<?php
/**
 * Accessible two-level site navigation and a conservative upgrade of the
 * ORIGINAL auto-generated flat menu. Hand-edited WordPress menus are retained.
 *
 * @package Christmas_Light_Installers_Atlanta
 */
if (!defined('ABSPATH')) exit;

/** Decorative SVG is hidden from assistive technology. */
function al_nav_chevron() {
    return '<svg viewBox="0 0 20 20" width="17" height="17" fill="none" aria-hidden="true" focusable="false"><path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>';
}

/** Keep native WordPress nav links, active states and menu editing support. */
function al_nav_add_toggle($html, $item, $depth, $args) {
    if (empty($args->theme_location) || $args->theme_location !== 'primary' || $depth !== 0) {
        return $html;
    }
    if (!in_array('menu-item-has-children', (array) $item->classes, true)) {
        return $html;
    }
    $label = sprintf('Toggle %s submenu', wp_strip_all_tags($item->title));
    return $html . '<button class="submenu-toggle" type="button" aria-expanded="false" aria-label="' . esc_attr($label) . '">' . al_nav_chevron() . '</button>';
}
add_filter('walker_nav_menu_start_el', 'al_nav_add_toggle', 10, 4);

/** Structured fallback if no menu location is assigned. */
function al_nav_fallback($args = array()) {
    $is_home = is_front_page() ? ' class="current-menu-item"' : '';
    echo '<ul class="nav-list">';
    echo '<li' . $is_home . '><a href="' . esc_url(home_url('/')) . '">Home</a></li>';
    echo '<li class="menu-item-has-children"><a href="' . esc_url(home_url('/#services')) . '">Christmas Light Services</a>';
    echo '<button class="submenu-toggle" type="button" aria-expanded="false" aria-label="Toggle Christmas Light Services submenu">' . al_nav_chevron() . '</button>';
    echo '<ul class="sub-menu">';
    foreach (array(
        'residential-christmas-lights' => 'Residential Christmas Light Installation',
        'commercial-holiday-lighting' => 'Commercial Holiday Lighting',
        'permanent-outdoor-lighting' => 'Permanent Outdoor Lighting',
        'installation-process' => 'Our Installation Process',
    ) as $slug => $label) {
        echo '<li><a href="' . esc_url(home_url('/' . $slug . '/')) . '">' . esc_html($label) . '</a></li>';
    }
    echo '</ul></li>';
    echo '<li><a href="' . esc_url(home_url('/service-areas/')) . '">Service Areas</a></li>';
    echo '<li class="menu-item-has-children"><a href="' . esc_url(home_url('/about/')) . '">About Us</a>';
    echo '<button class="submenu-toggle" type="button" aria-expanded="false" aria-label="Toggle About Us submenu">' . al_nav_chevron() . '</button>';
    echo '<ul class="sub-menu"><li><a href="' . esc_url(home_url('/faqs/')) . '">Frequently Asked Questions</a></li>';
    echo '<li><a href="' . esc_url(home_url('/contact/')) . '">Contact &amp; Estimates</a></li></ul></li>';
    echo '</ul>';
}

/** Create one WP menu item; keep WP post-type relationships for SEO/permalinks. */
function al_nav_add_page($menu_id, $page_id, $label, $parent_id = 0, $position = 0) {
    return wp_update_nav_menu_item($menu_id, 0, array(
        'menu-item-title'     => $label,
        'menu-item-object'    => 'page',
        'menu-item-object-id' => (int) $page_id,
        'menu-item-type'      => 'post_type',
        'menu-item-parent-id' => (int) $parent_id,
        'menu-item-position'  => (int) $position,
        'menu-item-status'    => 'publish',
    ));
}

/** Creates nested items only for a new, empty theme-generated menu. */
function al_nav_seed_items($menu_id, $ids) {
    $position = 1;
    if (!empty($ids['home'])) al_nav_add_page($menu_id, $ids['home'], 'Home', 0, $position++);

    $services_id = wp_update_nav_menu_item($menu_id, 0, array(
        'menu-item-title'    => 'Christmas Light Services',
        'menu-item-url'      => home_url('/#services'),
        'menu-item-type'     => 'custom',
        'menu-item-position' => $position++,
        'menu-item-status'   => 'publish',
    ));
    $services_parent = is_wp_error($services_id) ? 0 : (int) $services_id;
    foreach (array(
        'residential-christmas-lights' => 'Residential Christmas Light Installation',
        'commercial-holiday-lighting' => 'Commercial Holiday Lighting',
        'permanent-outdoor-lighting' => 'Permanent Outdoor Lighting',
        'installation-process' => 'Our Installation Process',
    ) as $slug => $label) {
        if (!empty($ids[$slug])) al_nav_add_page($menu_id, $ids[$slug], $label, $services_parent, $position++);
    }
    if (!empty($ids['service-areas'])) al_nav_add_page($menu_id, $ids['service-areas'], 'Service Areas', 0, $position++);
    $about_id = 0;
    if (!empty($ids['about'])) {
        $result = al_nav_add_page($menu_id, $ids['about'], 'About Us', 0, $position++);
        if (!is_wp_error($result)) $about_id = (int) $result;
    }
    if (!empty($ids['faqs'])) al_nav_add_page($menu_id, $ids['faqs'], 'Frequently Asked Questions', $about_id, $position++);
    if (!empty($ids['contact'])) al_nav_add_page($menu_id, $ids['contact'], 'Contact & Estimates', $about_id, $position++);
}

/**
 * Upgrade only the exact eight-item untouched menu created by v1.0.0.
 * No customer-created or previously customized navigation is overwritten.
 */
function al_nav_upgrade_original_menu() {
    if (get_option('al_navigation_schema_version') === '1.1.0') return;
    $menu = wp_get_nav_menu_object('Atlanta Lumina Main');
    $locations = get_nav_menu_locations();
    if (!$menu || is_wp_error($menu) || empty($locations['primary']) || (int) $locations['primary'] !== (int) $menu->term_id) {
        update_option('al_navigation_schema_version', '1.1.0', false);
        return;
    }
    $items = wp_get_nav_menu_items($menu->term_id, array('post_status' => 'publish'));
    $expected = array('home', 'residential-christmas-lights', 'commercial-holiday-lighting', 'permanent-outdoor-lighting', 'service-areas', 'about', 'faqs', 'contact');
    $found = array();
    if (is_array($items) && count($items) === count($expected)) {
        foreach ($items as $item) {
            if ($item->type !== 'post_type' || $item->object !== 'page' || (int) $item->menu_item_parent !== 0) break;
            $slug = get_post_field('post_name', (int) $item->object_id);
            if (!isset($expected[count($found)]) || $slug !== $expected[count($found)]) break;
            // If someone manually renamed a menu item, consider the menu custom.
            if ($item->title !== get_the_title((int) $item->object_id)) break;
            $found[$slug] = $item;
        }
    }
    if (count($found) !== count($expected)) {
        update_option('al_navigation_schema_version', '1.1.0', false);
        return;
    }
    $services_id = wp_update_nav_menu_item($menu->term_id, 0, array(
        'menu-item-title'    => 'Christmas Light Services',
        'menu-item-url'      => home_url('/#services'),
        'menu-item-type'     => 'custom',
        'menu-item-position' => 2,
        'menu-item-status'   => 'publish',
    ));
    if (is_wp_error($services_id)) return; // Retry if WordPress could not write.

    $entries = array(
        array('home', 'Home', 0, 1),
        array('residential-christmas-lights', 'Residential Christmas Light Installation', $services_id, 3),
        array('commercial-holiday-lighting', 'Commercial Holiday Lighting', $services_id, 4),
        array('permanent-outdoor-lighting', 'Permanent Outdoor Lighting', $services_id, 5),
        array('service-areas', 'Service Areas', 0, 7),
        array('about', 'About Us', 0, 8),
        array('faqs', 'Frequently Asked Questions', (int) $found['about']->ID, 9),
        array('contact', 'Contact & Estimates', (int) $found['about']->ID, 10),
    );
    foreach ($entries as $entry) {
        list($slug, $label, $parent, $position) = $entry;
        $item = $found[$slug];
        $result = wp_update_nav_menu_item($menu->term_id, (int) $item->ID, array(
            'menu-item-title'     => $label,
            'menu-item-object'    => 'page',
            'menu-item-object-id' => (int) $item->object_id,
            'menu-item-type'      => 'post_type',
            'menu-item-parent-id' => (int) $parent,
            'menu-item-position'  => $position,
            'menu-item-status'    => 'publish',
        ));
        if (is_wp_error($result)) return;
    }
    $process = get_page_by_path('installation-process', OBJECT, 'page');
    if ($process) al_nav_add_page($menu->term_id, $process->ID, 'Our Installation Process', (int) $services_id, 6);
    update_option('al_navigation_schema_version', '1.1.0', false);
}
add_action('admin_init', 'al_nav_upgrade_original_menu');
