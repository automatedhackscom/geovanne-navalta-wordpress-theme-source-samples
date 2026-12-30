<?php
/** Atlanta Lights Community theme bootstrap. */
if (!defined('ABSPATH')) { exit; }
define('CLA_THEME_VERSION', '1.2.2');
define('CLA_THEME_DIR', get_template_directory());
define('CLA_THEME_URI', get_template_directory_uri());

require_once CLA_THEME_DIR . '/inc/content.php';
require_once CLA_THEME_DIR . '/inc/options.php';
require_once CLA_THEME_DIR . '/inc/leads.php';
require_once CLA_THEME_DIR . '/inc/seo.php';
require_once CLA_THEME_DIR . '/inc/media-import.php';
require_once CLA_THEME_DIR . '/inc/keyword-pages.php';

add_action('after_setup_theme', function () {
    load_theme_textdomain('atlanta-lights-community', CLA_THEME_DIR . '/languages');
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_post_type_support('page', 'excerpt');
    add_theme_support('html5', ['comment-list','comment-form','search-form','gallery','caption','style','script']);
    add_theme_support('responsive-embeds');
    add_theme_support('align-wide');
    add_theme_support('custom-logo', ['height'=>64,'width'=>240,'flex-width'=>true,'flex-height'=>true]);
    add_theme_support('automatic-feed-links');
    register_nav_menus(['primary'=>'Header Navigation','side'=>'Sidebar Navigation','footer'=>'Footer Navigation']);
});
add_action('wp_enqueue_scripts', function () {
    $css = '/assets/css/site.css'; $js = '/assets/js/site.js';
    wp_enqueue_style('cla-fonts', 'https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Manrope:wght@400;500;600;700;800&display=swap', [], null);
    wp_enqueue_style('cla-theme', CLA_THEME_URI . $css, ['cla-fonts'], filemtime(CLA_THEME_DIR . $css));
    // Keep all legacy layout CSS intact; load audited mobile fixes after the base sheet.
    $mobile_css = '/assets/css/mobile-audit-fixes.css';
    wp_enqueue_style('cla-mobile-fixes', CLA_THEME_URI . $mobile_css, ['cla-theme'], filemtime(CLA_THEME_DIR . $mobile_css));
    wp_enqueue_script('cla-script', CLA_THEME_URI . $js, [], filemtime(CLA_THEME_DIR . $js), true);
    wp_localize_script('cla-script', 'CLA_THEME', ['ajaxUrl'=>admin_url('admin-ajax.php'), 'nonce'=>wp_create_nonce('cla_send_estimate'), 'success'=>__('Thank you! Your request has been received. We will contact you soon.','atlanta-lights-community'), 'error'=>__('We could not send your request. Please check your details and try again.','atlanta-lights-community')]);
});
add_filter('body_class', function ($classes) { $classes[] = 'cla-theme'; return $classes; });
add_filter('excerpt_length', function ($length) { return is_admin() ? $length : 26; }, 99);
add_filter('excerpt_more', function () { return '&hellip;'; });

function cla_opt($key, $default = '') {
    $opts = get_option('cla_theme_options', []);
    return isset($opts[$key]) && $opts[$key] !== '' ? $opts[$key] : $default;
}
function cla_page_url($slug) {
    $page = get_page_by_path($slug);
    return $page ? get_permalink($page) : home_url('/' . trim($slug,'/') . '/');
}
/** Media Library first; a bundled image is only a temporary pre-import fallback. */
function cla_img($name) { return esc_url(cla_image_url($name)); }
function cla_photo($key, $fallback) {
    $url=cla_image_url($key);
    if (!$url && $fallback !== $key) $url=cla_image_url($fallback);
    return esc_url($url);
}
function cla_photo_alt($key, $fallback='') { return esc_attr(cla_image_alt($key,$fallback)); }
function cla_icon($icon, $size = 18) {
    $paths = [
        'home'=>'<path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-6v-7h-4v7H4a1 1 0 0 1-1-1z"/>',
        'building'=>'<rect x="4" y="5" width="16" height="16" rx="1"/><path d="M9 21V5M4 10h16M14 10v5"/>',
        'roof'=>'<path d="M2 12 12 3l10 9M5 10v11h14V10"/>',
        'tree'=>'<path d="m12 2-6 9h3l-5 7h16l-5-7h3zM12 18v4"/>',
        'sparkles'=>'<path d="m12 3 1.8 5.2L19 10l-5.2 1.8L12 17l-1.8-5.2L5 10l5.2-1.8zM19 17l1 2.5 2.5 1L20 21.5 19 24l-1-2.5-2.5-1 2.5-1z"/>',
        'image'=>'<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="m21 16-5-5L5 21"/>',
        'star'=>'<path d="m12 2 3.2 6.7 7.3 1-5.3 5.1 1.3 7.2L12 18.6 5.5 22l1.3-7.2-5.3-5.1 7.3-1z"/>',
        'help'=>'<circle cx="12" cy="12" r="9"/><path d="M9.5 9a2.7 2.7 0 1 1 4.4 2.1c-1 .8-1.9 1.3-1.9 2.9M12 17h.01"/>',
        'pin'=>'<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>',
        'gift'=>'<rect x="3" y="8" width="18" height="13" rx="1"/><path d="M12 8v13M3 12h18M12 8c-8 0-7-6-3-6 2 0 3 3 3 6Zm0 0c8 0 7-6 3-6-2 0-3 3-3 6Z"/>',
        'mail'=>'<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 6 10 7 10-7"/>',
        'phone'=>'<path d="M7 3 4 4a2 2 0 0 0-1 2c1 8 7 14 15 15a2 2 0 0 0 2-1l1-3-5-3-2 2a15 15 0 0 1-6-6l2-2z"/>',
        'search'=>'<circle cx="10.8" cy="10.8" r="7"/><path d="m16 16 5 5"/>',
        'shield'=>'<path d="M12 2 3 6v6c0 6 4 9 9 11 5-2 9-5 9-11V6z"/><path d="m9 12 2 2 4-4"/>',
        'clock'=>'<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
        'users'=>'<circle cx="9" cy="8" r="3"/><path d="M3 21v-3a6 6 0 0 1 12 0v3M17 5a3 3 0 0 1 0 6M17 14a5 5 0 0 1 4 5v2"/>',
        'diamond'=>'<path d="M6 3h12l5 6-11 13L1 9zM1 9h22M6 3l6 19 6-19"/>',
        'heart'=>'<path d="M20 5a5 5 0 0 0-8 1 5 5 0 0 0-8-1 6 6 0 0 0 0 8l8 8 8-8a6 6 0 0 0 0-8Z"/>',
        'check'=>'<path d="m4 12 5 5L20 6"/>',
        'arrow'=>'<path d="M4 12h16m-6-6 6 6-6 6"/>',
        'menu'=>'<path d="M4 6h16M4 12h16M4 18h16"/>',
        'x'=>'<path d="M5 5 19 19M19 5 5 19"/>',
        'calendar'=>'<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 2v6M17 2v6M3 11h18"/>',
        'bulb'=>'<path d="M9 18h6m-5 3h4M12 2a7 7 0 0 0-4 13c1 .7 1 2 1 3h6c0-1 0-2.3 1-3a7 7 0 0 0-4-13Z"/>',
        'settings'=>'<circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/>',
    ];
    $path = $paths[$icon] ?? $paths['sparkles'];
    return '<svg width="'.absint($size).'" height="'.absint($size).'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">'.$path.'</svg>';
}
function cla_brand() {
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) { echo '<a class="brand brand-custom" href="'.esc_url(home_url('/')).'">'.wp_get_attachment_image($custom_logo_id,'medium',false,['class'=>'brand-logo','alt'=>get_bloginfo('name')]).'</a>'; return; }
    echo '<a class="brand" href="'.esc_url(home_url('/')).'" aria-label="'.esc_attr(get_bloginfo('name')).'">';
    echo '<span class="brand-mark">'.cla_icon('home',35).'<span class="brand-lamp">✦</span></span>';
    echo '<span class="brand-wordmark"><strong>Christmas Lights</strong><small>ATLANTA GA</small></span></a>';
}
function cla_fallback_nav($args=[]) {
    echo '<ul class="menu">';
    $items = ['Home'=>'', 'Services'=>'services', 'Gallery'=>'gallery', 'Service Areas'=>'service-areas', 'FAQs'=>'faqs', 'About'=>'about', 'Contact'=>'contact'];
    foreach($items as $text=>$slug) {
        $url = $slug ? cla_page_url($slug) : home_url('/');
        $active = ($slug ? is_page($slug) : is_front_page());
        echo '<li class="menu-item'.($active?' current-menu-item':'').'"><a href="'.esc_url($url).'">'.esc_html($text).'</a></li>';
    }
    echo '</ul>';
}
function cla_sidebar_menu() {
    $list = [['Home','','home'],['Residential Lighting','residential-lighting','home'],['Commercial Lighting','commercial-lighting','building'],['Roofline Lighting','roofline-lighting','roof'],['Tree & Shrub Lighting','tree-shrub-lighting','tree'],['Custom Displays','custom-displays','sparkles'],['Gallery','gallery','image'],['Reviews','reviews','star'],['FAQs','faqs','help'],['Service Areas','service-areas','pin'],['Holiday Tips','holiday-tips','gift'],['Contact','contact','mail']];
    echo '<nav class="rail-panel rail-navigation" aria-label="Service navigation">';
    foreach($list as $i) {
        $active=$i[1] ? is_page($i[1]) : is_front_page();
        echo '<a class="rail-nav-link'.($active?' is-active':'').'" href="'.esc_url($i[1]?cla_page_url($i[1]):home_url('/')).'">'.cla_icon($i[2],17).'<span>'.esc_html($i[0]).'</span></a>';
    }
    echo '</nav>';
}
function cla_estimate_button($text='Get Free Estimate', $class='button-primary') {
    return '<a class="'.esc_attr($class).'" href="'.esc_url(is_front_page() ? '#free-estimate' : cla_page_url('contact').'#free-estimate').'"><span>'.esc_html($text).'</span>'.cla_icon('arrow',16).'</a>';
}
function cla_breadcrumbs() {
    if (is_front_page()) return;
    echo '<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="'.esc_url(home_url('/')).'">Home</a><span aria-hidden="true">›</span>';
    if (is_singular('post')) echo '<a href="'.esc_url(cla_page_url('holiday-tips')).'">Holiday Tips</a><span aria-hidden="true">›</span>';
    if (is_page() && wp_get_post_parent_id(get_the_ID())) {
        $ancestors = array_reverse(get_post_ancestors(get_the_ID()));
        foreach ($ancestors as $ancestor) echo '<a href="'.esc_url(get_permalink($ancestor)).'">'.esc_html(get_the_title($ancestor)).'</a><span aria-hidden="true">›</span>';
    }
    echo '<span aria-current="page">'.esc_html(is_search()?'Search results':(is_404()?'Not found':(is_archive()?get_the_archive_title():get_the_title()))).'</span></nav>';
}
add_action('after_switch_theme', 'cla_install_pages');
function cla_install_pages() {
    $pages = cla_seed_pages();
    foreach ($pages as $slug=>$data) {
        if (get_page_by_path($slug)) continue;
        $id = wp_insert_post(['post_type'=>'page', 'post_status'=>'publish','post_name'=>$slug,'post_title'=>$data['title'],'post_content'=>$data['content']], true);
    }
    // Preserve existing menu configurations; only seed the primary menu for a fresh installation.
    $locations = get_theme_mod('nav_menu_locations', []);
    if (empty($locations['primary'])) {
        $menu = wp_get_nav_menu_object('Atlanta Lights Primary');
        $menu_id = $menu ? $menu->term_id : wp_create_nav_menu('Atlanta Lights Primary');
        if (!is_wp_error($menu_id)) {
            foreach (['Home'=>'','Services'=>'services','Gallery'=>'gallery','Service Areas'=>'service-areas','FAQs'=>'faqs','About'=>'about','Contact'=>'contact'] as $label=>$slug) {
                $already=false;
                foreach (wp_get_nav_menu_items($menu_id) ?: [] as $item) { if ($item->title === $label) $already=true; }
                if (!$already) wp_update_nav_menu_item($menu_id,0,['menu-item-title'=>$label,'menu-item-url'=>$slug?cla_page_url($slug):home_url('/'),'menu-item-status'=>'publish','menu-item-type'=>'custom']);
            }
            $locations['primary'] = (int)$menu_id;
            set_theme_mod('nav_menu_locations',$locations);
        }
    }
    flush_rewrite_rules();
}

// Preview safety gate; enable only on a separately configured, authorized installation.
require_once __DIR__ . '/inc/portfolio-release-guard.php';
