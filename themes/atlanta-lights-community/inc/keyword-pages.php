<?php
/** PPC-informed, editor-owned planning library. No campaign changes or invented business claims. */
if (!defined('ABSPATH')) { exit; }

function cla_kb_library() {
    static $records = null;
    if ($records !== null) { return $records; }
    $records = [];
    $path = CLA_THEME_DIR . '/inc/keyword-content.json';
    if (!is_readable($path)) { return $records; }
    $data = json_decode((string) file_get_contents($path), true);
    if (empty($data['content']) || !is_array($data['content'])) { return $records; }
    foreach ($data['content'] as $entry) {
        if (empty($entry['slug']) || !is_array($entry)) { continue; }
        $slug = sanitize_title($entry['slug']);
        if ($slug !== $entry['slug']) { continue; }
        $records[$slug] = $entry;
    }
    return $records;
}

function cla_kb_render_body($entry) {
    $html = '<p>' . esc_html($entry['intro']) . '</p>';
    foreach ($entry['sections'] as $section) {
        $html .= '<h2>' . esc_html($section['title']) . '</h2><p>' . esc_html($section['body']) . '</p>';
        if (!empty($section['checks'])) {
            $html .= '<ul>';
            foreach ($section['checks'] as $point) { $html .= '<li>' . esc_html($point) . '</li>'; }
            $html .= '</ul>';
        }
    }
    if (!empty($entry['faqs'])) {
        $html .= '<h2>Questions to clarify before requesting an estimate</h2>';
        foreach ($entry['faqs'] as $faq) {
            $html .= '<h3>' . esc_html($faq['question']) . '</h3><p>' . esc_html($faq['answer']) . '</p>';
        }
    }
    return $html;
}

/** Safe one-time import. Existing WordPress pages and editorial changes remain untouched. */
function cla_kb_seed_pages() {
    if (!current_user_can('manage_options')) { return; }
    $records = cla_kb_library();
    if (!$records) { return; }
    foreach ($records as $slug => $entry) {
        // get_page_by_path() also detects existing pages not created by this theme.
        if (get_page_by_path($slug, OBJECT, 'page')) { continue; }
        $is_location = ($entry['group'] === 'location');
        $parent_id = 0;
        $args = [
            'post_type'    => 'page',
            // Never auto-publish location landing pages before service-area confirmation.
            'post_status'  => $is_location ? 'draft' : 'publish',
            'post_name'    => $slug,
            'post_title'   => sanitize_text_field($entry['title']),
            'post_excerpt' => sanitize_text_field($entry['description']),
            'post_content' => wp_kses_post(cla_kb_render_body($entry)),
            'post_parent'  => $parent_id,
            'meta_input'   => [
                '_cla_kb_source' => 'Atlanta-city PPC Keyword Planner, 2026-10-27',
                '_cla_kb_slug' => $slug,
                '_cla_kb_status' => $is_location ? 'requires-service-verification' : 'evergreen-planning',
            ],
        ];
        wp_insert_post($args, true);
    }
}

// Runs once when the new theme version is first opened in the WordPress admin.
add_action('admin_init', function () {
    if (!current_user_can('manage_options')) { return; }
    if (get_option('cla_kb_seed_version') === '1.2.0') { return; }
    cla_kb_seed_pages();
    $count = 0;
    foreach (cla_kb_library() as $slug => $entry) {
        if (get_page_by_path($slug, OBJECT, 'page')) { ++$count; }
    }
    if ($count === count(cla_kb_library()) && $count > 0) {
        update_option('cla_kb_seed_version', '1.2.0', false);
    }
}, 20);

/** Reuse the original site media (illustrative), respecting editor-assigned thumbnails. */
function cla_kb_image_slot($slug) {
    $mapping = [
        'holiday-lighting-guides' => 'tips',
        'christmas-light-installation-project-checklist' => 'residential',
        'christmas-light-installation-pricing-factors' => 'residential',
        'roofline-christmas-light-design-guide' => 'roofline',
        'commercial-holiday-lighting-planning-checklist' => 'commercial',
        'tree-and-landscape-christmas-lighting-guide' => 'tree-shrub',
        'christmas-light-maintenance-guide' => 'maintenance',
        'christmas-light-removal-and-storage-guide' => 'maintenance',
        'christmas-light-hanging-and-decorating-options' => 'custom-displays',
        'holiday-light-installation-seasonal-timeline' => 'tips',
    ];
    if (isset($mapping[$slug])) { return $mapping[$slug]; }
    $records = cla_kb_library();
    return isset($records[$slug]) && $records[$slug]['group'] === 'location' ? 'residential' : '';
}

/** Link only to actually published and available pages, never to drafts. */
function cla_kb_public_page($slug) {
    $page = get_page_by_path($slug, OBJECT, 'page');
    return ($page && $page->post_status === 'publish') ? $page : null;
}
function cla_kb_link($slug, $label = '') {
    $page = cla_kb_public_page($slug);
    if (!$page) { return ''; }
    return '<a href="' . esc_url(get_permalink($page)) . '">' . esc_html($label ?: get_the_title($page)) . '</a>';
}
function cla_kb_cards($slugs = [], $heading = 'Plan your holiday lights') {
    $records = cla_kb_library();
    if (!$slugs) { $slugs = array_keys($records); }
    $cards = '';
    foreach ($slugs as $slug) {
        if (empty($records[$slug])) { continue; }
        $page = cla_kb_public_page($slug);
        if (!$page) { continue; }
        $records_excerpt = $records[$slug]['description'];
        $cards .= '<article class="cla-kb-card"><h3>' . cla_kb_link($slug) . '</h3><p>' . esc_html($records_excerpt) . '</p><a class="text-link" href="' . esc_url(get_permalink($page)) . '">Read the guide →</a></article>';
    }
    if (!$cards) { return ''; }
    return '<section class="cla-kb-panel" aria-label="Holiday lighting resource links">' . ($heading !== '' ? '<h2>' . esc_html($heading) . '</h2>' : '') . '<div class="cla-kb-grid">' . $cards . '</div></section>';
}
function cla_kb_related_content($slug) {
    if ($slug === 'holiday-lighting-guides') {
        return cla_kb_cards(array_values(array_diff(array_keys(cla_kb_library()), [$slug])), 'Browse Atlanta holiday lighting guides');
    }
    $records = cla_kb_library();
    $mapping = [
        'services' => ['christmas-light-installation-project-checklist','christmas-light-installation-pricing-factors','christmas-light-hanging-and-decorating-options'],
        'service-areas' => ['christmas-light-installation-alpharetta','christmas-light-installation-sandy-springs','christmas-light-installation-marietta','christmas-light-installation-roswell','christmas-light-installation-buckhead'],
        'holiday-tips' => ['holiday-light-installation-seasonal-timeline','christmas-light-installation-project-checklist','christmas-light-maintenance-guide'],
        'residential-lighting' => ['christmas-light-installation-project-checklist','roofline-christmas-light-design-guide','tree-and-landscape-christmas-lighting-guide'],
        'commercial-lighting' => ['commercial-holiday-lighting-planning-checklist','christmas-light-installation-pricing-factors'],
        'roofline-lighting' => ['roofline-christmas-light-design-guide','christmas-light-installation-pricing-factors'],
        'tree-shrub-lighting' => ['tree-and-landscape-christmas-lighting-guide','holiday-light-installation-seasonal-timeline'],
        'custom-displays' => ['christmas-light-hanging-and-decorating-options','roofline-christmas-light-design-guide'],
        'maintenance-takedown' => ['christmas-light-maintenance-guide','christmas-light-removal-and-storage-guide'],
        'faqs' => ['christmas-light-installation-pricing-factors','christmas-light-removal-and-storage-guide'],
    ];
    $links = isset($records[$slug]) ? $records[$slug]['related'] : ($mapping[$slug] ?? []);
    // Existing standard service pages are valid related references, too.
    if (empty($links)) { return ''; }
    $available = [];
    foreach ($links as $other_slug) {
        if ($other_slug === $slug || !cla_kb_public_page($other_slug)) { continue; }
        $available[] = $other_slug;
    }
    $display = cla_kb_cards(array_slice($available, 0, 4), 'Related resources');
    if (!empty($records[$slug])) {
        $service_links = [];
        foreach ($links as $other_slug) {
            if (!isset($records[$other_slug]) && $other_slug !== $slug) {
                $link = cla_kb_link($other_slug);
                if ($link) { $service_links[] = $link; }
            }
        }
        if ($service_links) {
            $display .= '<div class="cla-kb-service-links"><strong>Explore related services:</strong> ' . implode(' · ', $service_links) . '</div>';
        }
    }
    return $display;
}

add_action('admin_enqueue_scripts', function ($hook) {
    if (strpos((string) $hook, 'cla-content-planner') !== false) {
        wp_enqueue_style('cla-admin', CLA_THEME_URI . '/assets/css/admin.css', [], CLA_THEME_VERSION);
    }
});

add_action('admin_menu', function () {
    add_submenu_page('cla-settings', 'Content & Keyword Planner', 'Content Planner', 'manage_options', 'cla-content-planner', 'cla_kb_admin_screen');
});

/** Requires explicit verification by a site administrator to publish city pages. */
add_action('admin_post_cla_kb_publish_location', function () {
    if (!current_user_can('manage_options')) { wp_die('Not authorized.'); }
    check_admin_referer('cla_kb_publish_location');
    $slug = isset($_POST['slug']) ? sanitize_title(wp_unslash($_POST['slug'])) : '';
    $records = cla_kb_library();
    if (empty($records[$slug]) || $records[$slug]['group'] !== 'location' || empty($_POST['coverage_verified'])) {
        wp_safe_redirect(add_query_arg('cla_content_notice', 'verify', admin_url('admin.php?page=cla-content-planner')));
        exit;
    }
    $page = get_page_by_path($slug, OBJECT, 'page');
    if (!$page || $page->post_status !== 'draft' || get_post_meta($page->ID, '_cla_kb_slug', true) !== $slug) {
        wp_safe_redirect(add_query_arg('cla_content_notice', 'unchanged', admin_url('admin.php?page=cla-content-planner')));
        exit;
    }
    $updated = wp_update_post(['ID' => $page->ID, 'post_status' => 'publish'], true);
    if (!is_wp_error($updated)) { update_post_meta($page->ID, '_cla_kb_status', 'coverage-confirmed'); }
    wp_safe_redirect(add_query_arg('cla_content_notice', is_wp_error($updated) ? 'error' : 'published', admin_url('admin.php?page=cla-content-planner')));
    exit;
});

function cla_kb_admin_screen() {
    if (!current_user_can('manage_options')) { wp_die('Not authorized.'); }
    $records = cla_kb_library();
    $live = 0; $draft = 0; $missing = 0;
    foreach ($records as $slug => $entry) {
        $p = get_page_by_path($slug, OBJECT, 'page');
        if (!$p) { ++$missing; } elseif ($p->post_status === 'publish') { ++$live; } else { ++$draft; }
    }
    echo '<div class="wrap cla-content-admin"><h1>Content & Keyword Planner · 2026 Atlanta City Research</h1>';
    echo '<p>This research supports useful site pages. It does not verify customer leads, installation pricing, business coverage or Google Ads campaign performance. Existing pages are never overwritten.</p>';
    if (isset($_GET['cla_content_notice'])) {
        $notices = ['verify'=>'Confirm the check box to publish a city page.','unchanged'=>'The page was not eligible for publishing.','error'=>'WordPress could not publish the page.','published'=>'The selected city page was published.'];
        $n = sanitize_key(wp_unslash($_GET['cla_content_notice']));
        if (isset($notices[$n])) { echo '<div class="notice notice-info"><p>' . esc_html($notices[$n]) . '</p></div>'; }
    }
    echo '<div class="cla-kb-stats"><div><strong>' . count($records) . '</strong><span>Unique planned pages</span></div><div><strong>' . $live . '</strong><span>Published</span></div><div><strong>' . $draft . '</strong><span>Awaiting review / draft</span></div><div><strong>' . $missing . '</strong><span>Not yet imported</span></div></div>';
    echo '<h2>Research interpretation</h2><ul><li><strong>17 high-intent keyword suggestions</strong>, organized into service and city-specific intents. Six service themes already have core pages.</li><li><strong>Atlanta city targeting</strong>, not statewide reach. Five locality pages start as draft pending actual service coverage.</li><li><strong>Historical seasonality</strong>: monthly keyword estimates are not actual leads, bookings or ranking forecasts.</li><li><strong>25 PPC negative-keyword review candidates</strong> (jobs, DIY, retail-only and unrelated lighting topics). No negatives were applied to Google Ads or blocked in site search.</li><li><strong>No verified website-only Search campaign</strong> was present. No live CPC, conversion rate, CPA or ROI conclusions are supported.</li></ul>';
    echo '<p><strong>Before publishing a city page:</strong> verify business coverage for that city, add original city-specific proof and photos where available, confirm service packages, and review the wording with the business owner. Avoid publishing near-duplicate doorway pages.</p>';
    // Private read-only detail tables sourced from every relevant workbook worksheet.
    $research_path = CLA_THEME_DIR . '/inc/keyword-research.php';
    $research = is_readable($research_path) ? require $research_path : [];
    if ($research) {
        echo '<details class="cla-kb-research"><summary><strong>Show all 19 Keyword Planner ideas and search metrics</strong></summary>';
        echo '<p>Target: ' . esc_html($research['geo']) . '. Reported advertising CPC is in ' . esc_html($research['currency']) . '; it is NOT the price of lighting installation. A zero volume estimate is not proof of zero demand.</p>';
        echo '<div class="cla-kb-research-scroll"><table class="widefat striped"><thead><tr><th>Search phrase</th><th>Average monthly searches</th><th>Competition</th><th>Planner Avg CPC (PHP)</th><th>Close variants</th></tr></thead><tbody>';
        foreach ($research['raw_keyword_ideas'] as $r) {
            echo '<tr><td>' . esc_html($r['keyword']) . '</td><td>' . esc_html(is_numeric($r['volume']) ? number_format_i18n($r['volume']) : 'Not reported') . '</td><td>' . esc_html($r['competition']) . '</td><td>' . esc_html(is_numeric($r['cpc_php']) ? number_format_i18n($r['cpc_php'], 2) : 'Not reported') . '</td><td>' . esc_html($r['variant'] ?: '—') . '</td></tr>';
        }
        echo '</tbody></table></div></details>';
        echo '<details class="cla-kb-research"><summary><strong>Show all 17 scored high-intent phrases</strong></summary>';
        echo '<p>Intent score is a research prioritization aid and is not an SEO ranking or conversion forecast.</p>';
        echo '<div class="cla-kb-research-scroll"><table class="widefat striped"><thead><tr><th>Priority</th><th>Keyword</th><th>Planner monthly volume</th><th>Competition</th><th>Intent score</th></tr></thead><tbody>';
        foreach ($research['ranked_keywords'] as $r) {
            echo '<tr><td>' . esc_html($r['rank']) . '</td><td>' . esc_html($r['keyword']) . '</td><td>' . esc_html(is_numeric($r['volume']) ? number_format_i18n($r['volume']) : 'Not reported') . '</td><td>' . esc_html($r['competition']) . '</td><td>' . esc_html($r['score']) . '</td></tr>';
        }
        echo '</tbody></table></div></details>';
        echo '<details class="cla-kb-research"><summary><strong>Show 60 historical monthly keyword observations</strong></summary>';
        echo '<p>Historical, city-targeted estimates only. September–December planning relevance should not be read as a current booking forecast.</p>';
        echo '<div class="cla-kb-research-scroll"><table class="widefat striped"><thead><tr><th>Keyword</th><th>Month</th><th>Estimated searches</th></tr></thead><tbody>';
        foreach ($research['seasonality'] as $r) {
            echo '<tr><td>' . esc_html($r['keyword']) . '</td><td>' . esc_html($r['month']) . '</td><td>' . esc_html(number_format_i18n($r['searches'])) . '</td></tr>';
        }
        echo '</tbody></table></div></details>';
        echo '<details class="cla-kb-research"><summary><strong>Show 25 PPC negative-keyword review candidates</strong></summary>';
        echo '<p>These are advertising review suggestions ONLY. They are not inserted as WordPress noindex rules, deleted from articles, or applied to Google Ads.</p>';
        echo '<div class="cla-kb-research-scroll"><table class="widefat striped"><thead><tr><th>Keyword</th><th>Suggested match</th><th>Reason</th></tr></thead><tbody>';
        foreach ($research['negative_review_candidates'] as $r) {
            echo '<tr><td>' . esc_html($r['keyword']) . '</td><td>' . esc_html($r['match_type']) . '</td><td>' . esc_html($r['reason']) . '</td></tr>';
        }
        echo '</tbody></table></div></details>';
    }
    echo '<h2>WordPress page inventory</h2><table class="widefat striped"><thead><tr><th>Page / primary intent</th><th>Type</th><th>Status</th><th>WordPress actions</th></tr></thead><tbody>';
    foreach ($records as $slug => $entry) {
        $page = get_page_by_path($slug, OBJECT, 'page');
        echo '<tr><td><strong>' . esc_html($entry['title']) . '</strong><br><small>' . esc_html($entry['keyword']) . '</small></td><td>' . esc_html($entry['group'] === 'location' ? 'City-specific (verify)' : 'Evergreen guide') . '</td>';
        echo '<td>' . esc_html($page ? ucfirst($page->post_status) : 'Missing') . '</td><td>';
        if ($page) {
            echo '<a class="button button-small" href="' . esc_url(get_edit_post_link($page->ID)) . '">Edit / verify</a> ';
            if ($page->post_status === 'publish') { echo '<a class="button button-small" target="_blank" rel="noopener" href="' . esc_url(get_permalink($page)) . '">View</a>'; }
            else {
                echo '<a class="button button-small" target="_blank" rel="noopener" href="' . esc_url(get_preview_post_link($page)) . '">Preview</a>';
                if ($entry['group'] === 'location' && get_post_meta($page->ID, '_cla_kb_slug', true) === $slug) {
                    echo '<form method="post" action="' . esc_url(admin_url('admin-post.php')) . '" class="cla-kb-publish-form">';
                    echo '<input type="hidden" name="action" value="cla_kb_publish_location"><input type="hidden" name="slug" value="' . esc_attr($slug) . '">';
                    wp_nonce_field('cla_kb_publish_location');
                    echo '<label><input type="checkbox" name="coverage_verified" value="1" required> I have confirmed genuine service coverage and reviewed this page</label> ';
                    echo '<button type="submit" class="button button-primary button-small">Publish</button></form>';
                }
            }
        }
        echo '</td></tr>';
    }
    echo '</tbody></table>';
    echo '<h2>Keyword clusters from the workbook</h2><table class="widefat striped"><thead><tr><th>Cluster</th><th>Search intent</th><th>Relevant existing / new content</th></tr></thead><tbody>';
    $clusters = [
        ['Core Atlanta installation','Christmas light installation Atlanta GA; lights installation Atlanta; holiday light installation Atlanta','Homepage (unchanged), Services, Project Checklist, Pricing Guide'],
        ['Residential and rooflines','Residential installation; roofline installation; professional installers','Residential Lighting, Roofline Lighting, Roofline Design Guide'],
        ['Business and decorating','Commercial installation; hanging service; decorating; custom displays','Commercial Lighting, Commercial Checklist, Decorating Options'],
        ['Trees and aftercare','Tree lighting; maintenance; removal','Tree & Shrub Lighting, Landscape Guide, Maintenance Guide, Removal Guide'],
        ['Geo-local intent','Alpharetta; Sandy Springs; Marietta; Roswell; Buckhead','Five review-first local drafts, parent Service Areas page'],
    ];
    foreach ($clusters as $c) { echo '<tr><td><strong>' . esc_html($c[0]) . '</strong></td><td>' . esc_html($c[1]) . '</td><td>' . esc_html($c[2]) . '</td></tr>'; }
    echo '</tbody></table><p><strong>Important:</strong> negative keywords are Google Ads review candidates, not evidence that educational queries are harmful for organic SEO. The theme does not edit Google Ads, Search Console, existing homepage metadata, installed SEO plugins or prior posts.</p></div>';
}
