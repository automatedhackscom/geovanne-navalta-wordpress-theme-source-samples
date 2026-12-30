<?php
/**
 * 20-day Atlanta Holiday Lighting campaign, October 22–November 10, 2026.
 * Does not rewrite existing posts, pages, site permalink rules, or editorial copy.
 * Import is automatic once on theme activation/first subsequent admin visit,
 * and can be retried by an authorized administrator from the campaign screen.
 */
if (!defined('ABSPATH')) exit;

function al_campaign_manifest() {
    static $entries = null;
    if ($entries !== null) return $entries;
    $path = get_template_directory() . '/inc/campaign-2026-10-22/manifest.json';
    $json = is_readable($path) ? file_get_contents($path) : false;
    $raw = $json !== false ? json_decode($json, true) : null;
    $entries = is_array($raw) && isset($raw['entries']) && is_array($raw['entries']) ? $raw['entries'] : array();
    return $entries;
}

function al_campaign_post_for_slug($slug) {
    return get_page_by_path($slug, OBJECT, 'post');
}

/** Find an imported entry even if a human has changed its URL slug. */
function al_campaign_find_existing($entry) {
    $by_slug = al_campaign_post_for_slug($entry['slug']);
    if ($by_slug) return $by_slug;
    $matches = get_posts(array(
        'post_type' => 'post',
        'post_status' => array('publish','future','draft','pending','private','trash'),
        'posts_per_page' => 1, 'fields' => 'ids',
        'meta_query' => array(
            array('key' => '_al_campaign_id', 'value' => 'atlanta-christmas-lights-2026-10-22'),
            array('key' => '_al_campaign_day', 'value' => (int)$entry['day']),
        ),
    ));
    return $matches ? get_post((int)$matches[0]) : null;
}

function al_campaign_date($entry) {
    try {
        $source = new DateTimeZone('America/New_York');
        $planned = DateTimeImmutable::createFromFormat('!Y-m-d H:i', $entry['date'] . ' ' . $entry['time'], $source);
        if (!$planned || $planned->format('Y-m-d H:i') !== $entry['date'] . ' ' . $entry['time']) return null;
        return $planned;
    } catch (Exception $e) {
        return null;
    }
}

/** Always render production-domain links against the actual WordPress home URL. */
function al_campaign_rewrite_local_links($html) {
    return preg_replace_callback('~href="/__al_campaign_internal__/([a-zA-Z0-9/_-]+)"~', static function ($m) {
        return 'href="' . esc_url(home_url('/' . ltrim($m[1], '/'))) . '"';
    }, $html);
}

function al_campaign_author_id() {
    $current = get_current_user_id();
    if ($current && current_user_can('publish_posts')) return $current;
    $admin = get_user_by('email', (string) get_option('admin_email', ''));
    if ($admin && user_can($admin, 'publish_posts')) return (int) $admin->ID;
    $users = get_users(array('role' => 'administrator', 'number' => 1, 'fields' => 'ID'));
    return $users ? (int) $users[0] : 0;
}

/** Creates a native Posts index without taking over a customized blog configuration. */
function al_campaign_ensure_blog_index() {
    $configured = (int) get_option('page_for_posts', 0);
    if ($configured && get_post_status($configured)) return;
    if (get_option('show_on_front') !== 'page') return;
    $existing = get_page_by_path('blog', OBJECT, 'page');
    if ($existing) {
        // Don't hijack an existing, authored page or a site with a stale assignment.
        if (trim((string)$existing->post_content) !== '' || $existing->post_status !== 'publish' || $configured) return;
        $page_id = $existing->ID;
    } else {
        $page_id = wp_insert_post(array(
            'post_type' => 'page', 'post_title' => 'Blog', 'post_name' => 'blog',
            'post_content' => '', 'post_status' => 'publish',
            'post_author' => al_campaign_author_id(),
        ), true);
        if (is_wp_error($page_id) || !$page_id) return;
        update_post_meta($page_id, '_al_campaign_blog_index', '2026-10-22');
    }
    update_option('page_for_posts', (int)$page_id);
}

function al_campaign_import($manual = false) {
    $results = array('created' => 0, 'existing' => 0, 'failed' => array(), 'total' => 0);
    if (!current_user_can('manage_options') && !$manual) return $results;
    if (!current_user_can('manage_options')) return $results;
    $entries = al_campaign_manifest();
    $results['total'] = count($entries);
    if (count($entries) !== 20) {
        $results['failed'][] = 'The package must contain exactly 20 valid campaign records.';
        update_option('al_campaign_20261022_last_result', $results, false);
        return $results;
    }
    $lock_key = 'al_campaign_20261022_import_lock';
    $previous = (int)get_option($lock_key, 0);
    if ($previous > 0 && $previous < time() - 300) delete_option($lock_key);
    if (!add_option($lock_key, time(), '', 'no')) {
        $results['failed'][] = 'Another campaign import is already running. Retry after it finishes.';
        return $results;
    }
    try {
        al_campaign_ensure_blog_index();
        $cat = get_category_by_slug('holiday-lighting-guides');
        if ($cat) {
            $category_id = (int)$cat->term_id;
        } else {
            $term = wp_insert_term('Holiday Lighting Guides', 'category', array('slug'=>'holiday-lighting-guides'));
            $category_id = is_wp_error($term) ? 0 : (int)$term['term_id'];
            if (is_wp_error($term) && $term->get_error_code() === 'term_exists') {
                $category_id = (int)$term->get_error_data();
            }
        }
        $author = al_campaign_author_id();
        if (!$author) $results['failed'][] = 'No valid WordPress post author was found.';
        if (!$category_id) $results['failed'][] = 'The Holiday Lighting Guides category could not be created.';
        if ($author && $category_id) foreach ($entries as $entry) {
            $slug = isset($entry['slug']) ? (string)$entry['slug'] : '';
            if (!preg_match('/^[a-z0-9-]+$/', $slug)) {
                $results['failed'][] = 'Invalid campaign slug';
                continue;
            }
            // Never overwrite any post, including a draft, scheduled, or trashed post.
            if (al_campaign_find_existing($entry) || get_page_by_path($slug, OBJECT, 'page')) {
                $results['existing']++;
                continue;
            }
            $planned = al_campaign_date($entry);
            if (!$planned) {
                $results['failed'][] = $slug . ': invalid publishing date';
                continue;
            }
            $path = get_template_directory() . '/inc/campaign-2026-10-22/' . $entry['content_file'];
            // Every record is generated with a fixed relative path and a signed SHA-256 digest.
            if (!preg_match('~^posts/[a-z0-9-]+\.html$~', $entry['content_file']) || !is_readable($path)) {
                $results['failed'][] = $slug . ': missing article body';
                continue;
            }
            $body = file_get_contents($path);
            if ($body === false || hash('sha256', $body) !== $entry['sha256']) {
                $results['failed'][] = $slug . ': article integrity validation failed';
                continue;
            }
            $body = wp_kses_post(al_campaign_rewrite_local_links($body));
            $utc = $planned->setTimezone(new DateTimeZone('UTC'));
            $local = $planned->setTimezone(wp_timezone());
            // A late upload publishes dates already elapsed; future dates remain scheduled.
            $is_future = $utc->getTimestamp() > time();
            $post_data = array(
                'post_type' => 'post', 'post_status' => $is_future ? 'future' : 'publish',
                'post_name' => $slug, 'post_title' => $entry['title'],
                'post_content' => $body, 'post_excerpt' => $entry['description'],
                'post_date' => $local->format('Y-m-d H:i:s'),
                'post_date_gmt' => $utc->format('Y-m-d H:i:s'),
                'post_author' => $author, 'post_category' => array($category_id),
                'comment_status' => 'closed', 'ping_status' => 'closed',
            );
            $id = wp_insert_post(wp_slash($post_data), true);
            if (is_wp_error($id) || !$id) {
                $results['failed'][] = $slug . ': ' . (is_wp_error($id) ? $id->get_error_message() : 'WP insert failed');
                continue;
            }
            $meta = array(
                '_al_campaign_id' => 'atlanta-christmas-lights-2026-10-22',
                '_al_campaign_day' => (int)$entry['day'],
                '_al_campaign_source' => $entry['source'],
                '_al_campaign_timezone' => 'America/New_York',
                '_al_campaign_seo_title' => $entry['seo_title'],
                '_al_meta_description' => $entry['description'],
                '_al_campaign_primary_keyword' => $entry['primary_keyword'],
                '_al_campaign_secondary_keywords' => $entry['secondary_keywords'],
                '_al_campaign_search_intent' => $entry['intent'],
                '_al_campaign_image_brief' => $entry['image_brief'],
                '_al_campaign_image_alt' => $entry['image_alt'],
                // Recognized SEO plugins use their own fields and output the SEO head.
                '_yoast_wpseo_title' => $entry['seo_title'],
                '_yoast_wpseo_metadesc' => $entry['description'],
                '_yoast_wpseo_focuskw' => $entry['primary_keyword'],
                'rank_math_title' => $entry['seo_title'],
                'rank_math_description' => $entry['description'],
                'rank_math_focus_keyword' => $entry['primary_keyword'],
            );
            foreach ($meta as $key => $value) update_post_meta($id, $key, $value);
            // Core WP cron ordinarily registers this during wp_insert_post. Repair if absent.
            if ($is_future && !wp_next_scheduled('publish_future_post', array($id))) {
                wp_schedule_single_event($utc->getTimestamp(), 'publish_future_post', array($id));
            }
            $results['created']++;
        }
        $results['last_run_utc'] = gmdate('Y-m-d H:i:s');
        update_option('al_campaign_20261022_last_result', $results, false);
        if (!$results['failed'] && $results['created'] + $results['existing'] === 20) {
            update_option('al_campaign_20261022_imported', 'yes', false);
        }
    } finally {
        delete_option($lock_key);
    }
    return $results;
}

function al_campaign_auto_import() {
    if (get_option('al_campaign_20261022_imported') === 'yes') return;
    if (!current_user_can('manage_options')) return;
    al_campaign_import();
}
add_action('after_switch_theme', 'al_campaign_auto_import', 30);
add_action('admin_init', 'al_campaign_auto_import', 40);

function al_campaign_import_action() {
    if (!current_user_can('manage_options')) wp_die('Permission denied', 403);
    check_admin_referer('al_campaign_import');
    al_campaign_import(true);
    wp_safe_redirect(admin_url('themes.php?page=al-campaign&al_run=1'));
    exit;
}
add_action('admin_post_al_campaign_import', 'al_campaign_import_action');

function al_campaign_admin_menu() {
    add_theme_page('20-Day SEO Blog Campaign', '20-Day Blog Campaign', 'manage_options', 'al-campaign', 'al_campaign_admin_page');
}
add_action('admin_menu', 'al_campaign_admin_menu');

function al_campaign_admin_page() {
    if (!current_user_can('manage_options')) return;
    $items = al_campaign_manifest();
    $counts = array('publish'=>0,'future'=>0,'other'=>0,'missing'=>0);
    foreach ($items as $item) {
        $post = al_campaign_find_existing($item);
        if (!$post) $counts['missing']++;
        elseif ($post->post_status === 'publish') $counts['publish']++;
        elseif ($post->post_status === 'future') $counts['future']++;
        else $counts['other']++;
    }
    echo '<div class="wrap"><h1>20-Day SEO Blog Campaign</h1>';
    echo '<p>Original campaign: <strong>October 22–November 10, 2026</strong>, 09:00 <strong>America/New_York</strong> every day. WordPress stores exact UTC instants, including the November 1 DST change. Published posts become visible on the public blog; future posts are hidden until their scheduled time.</p>';
    echo '<p><strong>'.count($items).' articles in package</strong> · Published: '.(int)$counts['publish'].' · Scheduled: '.(int)$counts['future'].' · Draft/private/trashed: '.(int)$counts['other'].' · Missing: '.(int)$counts['missing'].'</p>';
    $last = get_option('al_campaign_20261022_last_result', array());
    if (is_array($last) && !empty($last['last_run_utc'])) echo '<p>Last import attempt: '.esc_html($last['last_run_utc']).' UTC. New posts: '.(int)$last['created'].'. Existing preserved: '.(int)$last['existing'].'.</p>';
    if (is_array($last) && !empty($last['failed'])) {
        echo '<div class="notice notice-error"><p><strong>Import warnings</strong></p><ul>';
        foreach ($last['failed'] as $error) echo '<li>'.esc_html($error).'</li>';
        echo '</ul></div>';
    }
    echo '<p>Re-running creates <strong>missing posts only</strong>. Existing scheduled and published posts, WordPress editor changes, SEO fields and images are never replaced.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('al_campaign_import');
    echo '<input type="hidden" name="action" value="al_campaign_import">';
    submit_button('Import / Repair Missing Campaign Posts', 'primary', 'submit', false);
    echo '</form>';
    $blog_id = (int)get_option('page_for_posts', 0);
    if ($blog_id) echo '<p>Public archive: <a href="'.esc_url(get_permalink($blog_id)).'" target="_blank" rel="noopener noreferrer">'.esc_html(get_permalink($blog_id)).'</a></p>';
    else echo '<p><strong>Blog archive not configured.</strong> Assign a Posts page under Settings → Reading; the importer never takes over an existing edited page.</p>';
    echo '<p><strong>Editorial checklist:</strong> verify operator/service claims, active URLs, local coverage, source accuracy, photo usage rights, author profile and scheduled times before going live. Featured images are NOT bundled; image briefs are preserved below. Confirm Settings → Permalinks uses a human-readable URL structure. WordPress cron requires site traffic or a reliable server cron to publish on time.</p>';
    echo '<table class="widefat striped"><thead><tr><th>Day / Atlanta time</th><th>Article / URL slug</th><th>Keyword</th><th>WP status</th><th>Admin action</th></tr></thead><tbody>';
    foreach ($items as $item) {
        $post = al_campaign_find_existing($item);
        $state = $post ? $post->post_status : 'missing';
        if ($post && get_post_meta($post->ID, '_al_campaign_id', true) !== 'atlanta-christmas-lights-2026-10-22') $state .= ' (existing, left intact)';
        echo '<tr><td>'.(int)$item['day'].'<br>'.esc_html($item['date']).'<br>09:00 Eastern</td>';
        echo '<td><strong>'.esc_html($item['title']).'</strong><br><code>/'.esc_html($item['slug']).'/</code><details><summary>SEO &amp; image notes</summary><p>SEO title: '.esc_html($item['seo_title']).'</p><p>Meta description: '.esc_html($item['description']).'</p><p>Secondary keywords: '.esc_html($item['secondary_keywords']).'</p><p>Image brief: '.esc_html($item['image_brief']).'</p><p>Proposed alt: '.esc_html($item['image_alt']).'</p></details></td>';
        echo '<td>'.esc_html($item['primary_keyword']).'</td><td>'.esc_html($state).'</td>';
        echo '<td>'.($post ? '<a class="button" href="'.esc_url(get_edit_post_link($post->ID, '')).'">Edit post</a>' : 'Import to create').'</td></tr>';
    }
    echo '</tbody></table></div>';
}

/** SEO title fallback when no supported SEO plugin owns the document head. */
function al_campaign_title_fallback($title) {
    if (!is_singular('post') || al_seo_plugin_owns_head()) return $title;
    $seo = trim((string)get_post_meta(get_queried_object_id(), '_al_campaign_seo_title', true));
    return $seo !== '' ? $seo : $title;
}
add_filter('pre_get_document_title', 'al_campaign_title_fallback', 20);

/** Show contextual links only to published related posts; never link future URLs. */
function al_campaign_related_articles() {
    $id = get_the_ID();
    if (!$id || !get_post_meta($id, '_al_campaign_id', true)) return '';
    $query = new WP_Query(array(
        'post_type'=>'post', 'post_status'=>'publish', 'posts_per_page'=>3,
        'post__not_in'=>array($id), 'category_name'=>'holiday-lighting-guides',
        'no_found_rows'=>true, 'ignore_sticky_posts'=>true,
    ));
    if (!$query->have_posts()) return '';
    $html = '<nav class="al-campaign-related" aria-label="More Atlanta holiday lighting articles"><h2>More Atlanta holiday lighting articles</h2><ul>';
    foreach ($query->posts as $related) {
        $html .= '<li><a href="'.esc_url(get_permalink($related)).'">'.esc_html(get_the_title($related)).'</a></li>';
    }
    return $html . '</ul></nav>';
}

function al_campaign_blog_url() {
    $id = (int)get_option('page_for_posts', 0);
    return $id && get_post_status($id) ? get_permalink($id) : '';
}

/** Optional homepage discovery section: only links to already-public posts. */
function al_campaign_home_latest() {
    $url = al_campaign_blog_url();
    if (!$url) return;
    $query = new WP_Query(array('post_type'=>'post', 'post_status'=>'publish',
        'posts_per_page'=>3, 'category_name'=>'holiday-lighting-guides',
        'ignore_sticky_posts'=>true, 'no_found_rows'=>true));
    if (!$query->have_posts()) return;
    echo '<section class="section al-campaign-home" aria-labelledby="al-campaign-home-title"><div class="container"><div class="section-heading split"><div><span class="kicker">ATLANTA CHRISTMAS LIGHTING BLOG</span><h2 id="al-campaign-home-title">Fresh ideas for <em>your holiday display.</em></h2></div><p>Design considerations, seasonal planning and practical questions for Atlanta-area properties. <a href="'.esc_url($url).'">Browse all articles →</a></p></div><div class="post-grid">';
    foreach ($query->posts as $post) {
        echo '<article class="post-card"><a href="'.esc_url(get_permalink($post)).'"><span class="post-meta">'.esc_html(get_the_date('M j, Y', $post)).'</span><h3>'.esc_html(get_the_title($post)).'</h3><p>'.esc_html(wp_trim_words(get_the_excerpt($post), 23)).'</p><span class="text-arrow">Read article →</span></a></article>';
    }
    echo '</div></div></section>';
}
