<?php
/**
 * One-time, resumable bundled media importer.
 * - Imports 12 assets into WordPress Media Library and writes every metadata field.
 * - Removes ONLY the known staged theme copies, and ONLY after successful import.
 * - The Media Library is the sole runtime source after each copy is removed.
 * - Safe during theme updates; existing attachment IDs are retained.
 */
if (!defined('ABSPATH')) exit;

function al_media_manifest() {
    static $manifest = null;
    if ($manifest === null) {
        $manifest = require __DIR__ . '/media-manifest.php';
    }
    return $manifest;
}

function al_media_staging_path($key) {
    $manifest = al_media_manifest();
    if (!isset($manifest[$key])) return '';
    return get_template_directory() . '/assets/import-staging/' . $manifest[$key]['file'];
}

function al_media_lookup($key) {
    $manifest = al_media_manifest();
    if (!isset($manifest[$key])) return 0;

    $registry = get_option('al_media_registry_v12', array());
    $id = isset($registry[$key]) ? absint($registry[$key]) : 0;
    if ($id && get_post_type($id) === 'attachment' && wp_attachment_is_image($id) && wp_get_attachment_url($id)) {
        return $id;
    }

    // Recover a previously imported item if an update interrupted the option write.
    $found = get_posts(array(
        'post_type' => 'attachment', 'post_status' => 'inherit',
        'posts_per_page' => 1, 'fields' => 'ids',
        'meta_key' => '_al_media_pack_key', 'meta_value' => $key,
        'no_found_rows' => true,
    ));
    if ($found) {
        $id = absint($found[0]);
        if (wp_attachment_is_image($id) && wp_get_attachment_url($id)) {
            $registry[$key] = $id;
            update_option('al_media_registry_v12', $registry, false);
            return $id;
        }
    }
    return 0;
}

/** Permanent first-install artwork. Does not assert a photo is a real customer job. */
function al_media_fallback_url($key) {
 $manifest=al_media_manifest();if (!isset($manifest[$key])) return '';
 $name=in_array($key,array('logo','favicon'),true) ? $key.'.png' : 'fallback-'.$key.'.svg';
 $path=get_template_directory().'/assets/img/'.$name;
 return is_file($path) ? get_template_directory_uri().'/assets/img/'.$name : '';
}
function al_media_fallback_img($key,$attrs=array()) {
 $url=al_media_fallback_url($key);if (!$url)return '';
 $brand=in_array($key,array('logo','favicon'),true);
 $defaults=array('loading'=>'lazy','decoding'=>'async','alt'=>$brand ? 'Christmas Light Installers Atlanta branding' : 'Decorative holiday lighting design illustration: '.str_replace('-', ' ', $key));
 $attrs=wp_parse_args($attrs,$defaults);
 if (!$brand) $attrs['data-design-illustration']='true';
 $html='<img src="'.esc_url($url).'"';
 foreach($attrs as $name=>$value){if(is_scalar($value) && preg_match('/^[a-z][a-z0-9_-]*$/i',(string)$name))$html.=' '.esc_attr($name).'="'.esc_attr((string)$value).'"';}
 return $html.' width="'.($key==='logo'?'900':($brand?'512':'1280')).'" height="'.($key==='logo'?'600':($brand?'512':'720')).'">';
}

/** Safe image markup using attachment-generated srcset, alt text and file dimensions. */
function al_media_img($key, $size = 'large', $attrs = array()) {
    $manifest = al_media_manifest();
    if (!isset($manifest[$key])) return '';
    $item = $manifest[$key];
    $attrs = wp_parse_args($attrs, array('loading' => 'lazy', 'decoding' => 'async'));
    $id = al_media_lookup($key);
    if ($id) {
        // Respect any manual alt-text edits made later in the Media Library.
        return wp_get_attachment_image($id, $size, false, $attrs);
    }
    $attrs['alt'] = $item['alt'];

    // Only used while the first background import is still in progress.
    $source = al_media_staging_path($key);
    if (!is_file($source)) { unset($attrs['alt']); return al_media_fallback_img($key, $attrs); }
    $url = get_template_directory_uri() . '/assets/import-staging/' . $item['file'];
    $html = '<img src="' . esc_url($url) . '"';
    foreach ($attrs as $name => $value) {
        if (is_scalar($value) && preg_match('/^[a-z][a-z0-9_-]*$/i', (string) $name)) {
            $html .= ' ' . esc_attr($name) . '="' . esc_attr((string) $value) . '"';
        }
    }
    return $html . ' width="' . absint($item['width']) . '" height="' . absint($item['height']) . '">';
}

function al_media_info($key, $field = 'title') {
    $manifest = al_media_manifest();
    return isset($manifest[$key][$field]) ? $manifest[$key][$field] : '';
}

function al_page_media_key() {
    if (!is_page()) return '';
    $slug = get_post_field('post_name', get_queried_object_id());
    $map = array(
        'residential-christmas-lights' => 'red-brick-colonial-home',
        'commercial-holiday-lighting' => 'grand-estate-lighted-arches',
        'permanent-outdoor-lighting' => 'contemporary-estate',
        'installation-process' => 'stone-suburban-house',
        'service-areas' => 'single-story-ranch',
        'about' => 'classic-colonial-house',
        'faqs' => 'cape-cod-cottage',
        'contact' => 'modern-farmhouse',
        'atlanta-christmas-light-installation-cost' => 'single-story-ranch',
        'roofline-vs-tree-wrapping-holiday-lights' => 'classic-colonial-house',
        'commercial-holiday-lighting-checklist' => 'grand-estate-lighted-arches',
        'christmas-light-installation-booking-guide' => 'modern-farmhouse',
    );
    return isset($map[$slug]) ? $map[$slug] : '';
}

function al_media_featured_images() {
    $map = array(
        'home' => 'modern-farmhouse',
        'residential-christmas-lights' => 'red-brick-colonial-home',
        'commercial-holiday-lighting' => 'grand-estate-lighted-arches',
        'permanent-outdoor-lighting' => 'contemporary-estate',
        'installation-process' => 'stone-suburban-house',
        'service-areas' => 'single-story-ranch',
        'about' => 'classic-colonial-house',
        'faqs' => 'cape-cod-cottage',
        'contact' => 'modern-farmhouse',
        'atlanta-christmas-light-installation-cost' => 'single-story-ranch',
        'roofline-vs-tree-wrapping-holiday-lights' => 'classic-colonial-house',
        'commercial-holiday-lighting-checklist' => 'grand-estate-lighted-arches',
        'christmas-light-installation-booking-guide' => 'modern-farmhouse',
    );
    foreach ($map as $slug => $key) {
        $id = al_media_lookup($key);
        if (!$id) continue;
        $page = get_page_by_path($slug, OBJECT, 'page');
        if ($page && !has_post_thumbnail($page->ID)) set_post_thumbnail($page->ID, $id);
    }
}

function al_media_apply_brand() {
    // Apply the user's supplied branding once, without overwriting later manual edits.
    $logo = al_media_lookup('logo');
    if ($logo && !get_option('al_media_logo_applied_v12')) {
        if (!get_theme_mod('custom_logo')) set_theme_mod('custom_logo', $logo);
        update_option('al_media_logo_applied_v12', 1, false);
    }
    $icon = al_media_lookup('favicon');
    if ($icon && !get_option('al_media_favicon_applied_v12')) {
        if (!get_option('site_icon')) update_option('site_icon', $icon);
        update_option('al_media_favicon_applied_v12', 1, false);
    }
}

/** Attempt to remove staged bytes. Never touches Media Library uploads. */
function al_media_cleanup_stage($key) {
    if (!al_media_lookup($key)) return false;
    $path = al_media_staging_path($key);
    if (!$path) return false;
    if (is_file($path)) {
        if (!@unlink($path)) return false;
        clearstatcache(true, $path);
    }
    return !file_exists($path);
}

function al_media_complete_cleanup() {
    $manifest = al_media_manifest();
    $all_good = true;
    foreach (array_keys($manifest) as $key) {
        if (!al_media_cleanup_stage($key)) $all_good = false;
    }
    if ($all_good) {
        // Leave the import logic in place for future theme upgrades; only remove assets.
        $root = get_template_directory() . '/assets/import-staging';
        @rmdir($root . '/webp-images');
        @rmdir($root . '/brand');
        @rmdir($root);
        update_option('al_media_pack_completed_v12', gmdate('c'), false);
    }
    return $all_good;
}

function al_media_pack_pending() {
    $unimported = array();
    $not_removed = array();
    foreach (al_media_manifest() as $key => $item) {
        if (al_media_lookup($key)) {
            if (is_file(al_media_staging_path($key))) $not_removed[] = $key;
        } else {
            $unimported[] = $key;
        }
    }
    return array('unimported' => $unimported, 'not_removed' => $not_removed);
}

/**
 * Validate the original file and persist image dimensions without requiring GD/Imagick.
 * WordPress's image editor is only needed for resized sub-sizes; the full original
 * still works in Media Library when those extensions are missing/unsupported.
 * Returns an array containing status/warning, or WP_Error on an actual failure.
 */
function al_media_write_attachment_metadata($attachment_id, $file) {
    $image = @getimagesize($file);
    if (!is_array($image) || empty($image[0]) || empty($image[1]) || empty($image['mime']) ||
        !in_array($image['mime'], array('image/webp', 'image/png'), true)) {
        return new WP_Error('al_invalid_image', 'uploaded file is not a readable PNG/WebP image');
    }

    // WordPress stores the upload-relative path in this field at attachment insertion.
    $relative = get_post_meta($attachment_id, '_wp_attached_file', true);
    if (!is_string($relative) || !$relative || strpos($relative, '://') !== false) {
        if (function_exists('_wp_relative_upload_path')) {
            $relative = _wp_relative_upload_path($file);
        } else {
            $uploads = wp_get_upload_dir();
            $base = trailingslashit(wp_normalize_path($uploads['basedir']));
            $normalized = wp_normalize_path($file);
            $relative = strpos($normalized, $base) === 0 ? substr($normalized, strlen($base)) : '';
        }
    }
    // Never save an absolute filesystem path as the attachment's metadata file.
    if (!is_string($relative) || !$relative || preg_match('~^(?:/|[A-Za-z]:|\\\\)~', $relative) || strpos($relative, '..') !== false) {
        return new WP_Error('al_upload_path', 'WordPress upload-relative file path could not be determined');
    }

    $generated = false;
    $generation_error = '';
    try {
        $generated = wp_generate_attachment_metadata($attachment_id, $file);
    } catch (Throwable $exception) {
        $generation_error = $exception->getMessage();
    }

    // Preserve any valid sub-sizes and EXIF created by WordPress; supplement only
    // the required base fields if image processing failed or returned partial data.
    $meta = is_array($generated) ? $generated : array();
    $meta['width'] = (int) $image[0];
    $meta['height'] = (int) $image[1];
    $meta['file'] = $relative;
    if (empty($meta['sizes']) || !is_array($meta['sizes'])) $meta['sizes'] = array();
    if (empty($meta['image_meta']) || !is_array($meta['image_meta'])) $meta['image_meta'] = array();
    $has_subsizes = !empty($meta['sizes']);

    // update_post_meta can return false on an unchanged value; always verify the
    // persisted metadata instead of interpreting the return value as a failure.
    wp_update_attachment_metadata($attachment_id, $meta);
    $saved = wp_get_attachment_metadata($attachment_id);
    if (!is_array($saved) || empty($saved['file']) ||
        (int) ($saved['width'] ?? 0) !== (int) $image[0] ||
        (int) ($saved['height'] ?? 0) !== (int) $image[1]) {
        return new WP_Error('al_metadata_write', 'image metadata could not be saved in the database');
    }

    return array(
        'status' => $has_subsizes ? 'resized' : 'original_only',
        'warning' => !$has_subsizes
            ? 'Original image imported; resized thumbnails were unavailable on this server.'
              . ($generation_error ? ' Image editor: ' . sanitize_text_field($generation_error) : '')
            : '',
    );
}

function al_media_pack_batch($limit = 3) {
    $limit = max(1, min(6, absint($limit)));
    $lock = 'al_media_pack_import_lock';
    $old_lock = get_option($lock);
    if ($old_lock && (time() - absint($old_lock)) > 900) delete_option($lock);
    // add_option is atomic at the database level, avoiding overlapping cron/admin imports.
    if (!add_option($lock, (string) time(), '', false)) return;
    try {
        $attempted = 0;
        $errors = array();
        $warnings = array();
        foreach (al_media_manifest() as $key => $item) {
            $id = al_media_lookup($key);
            if ($id) {
                al_media_cleanup_stage($key);
                continue;
            }
            if ($attempted >= $limit) continue;
            $attempted++;
            $source = al_media_staging_path($key);
            if (!is_file($source) || !is_readable($source)) {
                $errors[] = $key . ': staged file unavailable';
                continue;
            }
            $data = file_get_contents($source);
            if ($data === false || !$data) {
                $errors[] = $key . ': could not read image';
                continue;
            }
            $name = basename($source);
            $upload = wp_upload_bits($name, null, $data);
            unset($data);
            if (!empty($upload['error']) || empty($upload['file'])) {
                $errors[] = $key . ': ' . (!empty($upload['error']) ? sanitize_text_field($upload['error']) : 'upload failed');
                continue;
            }
            $mime = wp_check_filetype($upload['file']);
            $attachment = array(
                'post_mime_type' => $mime['type'] ? $mime['type'] : 'image/webp',
                'post_title' => $item['title'],
                'post_content' => $item['description'],
                'post_excerpt' => $item['caption'],
                'post_status' => 'inherit',
                'post_author' => get_current_user_id(),
            );
            $new_id = wp_insert_attachment($attachment, $upload['file'], 0, true);
            if (is_wp_error($new_id) || !$new_id) {
                @unlink($upload['file']);
                $errors[] = $key . ': WordPress attachment could not be created';
                continue;
            }
            require_once ABSPATH . 'wp-admin/includes/image.php';
            $result = al_media_write_attachment_metadata($new_id, $upload['file']);
            if (is_wp_error($result)) {
                // Roll back only if the attachment cannot be used. Keep staged copy.
                wp_delete_attachment($new_id, true);
                $errors[] = $key . ': ' . $result->get_error_message();
                continue;
            }
            update_post_meta($new_id, '_al_media_pack_thumbnail_status', $result['status']);
            if ($result['warning']) $warnings[] = $key . ': ' . $result['warning'];
            update_post_meta($new_id, '_wp_attachment_image_alt', $item['alt']);
            update_post_meta($new_id, '_al_media_pack_key', $key);
            update_post_meta($new_id, '_al_media_pack_keywords', $item['keywords']);
            update_post_meta($new_id, '_al_media_pack_is_concept', in_array($key, array('logo','favicon'), true) ? '0' : '1');
            $registry = get_option('al_media_registry_v12', array());
            $registry[$key] = absint($new_id);
            update_option('al_media_registry_v12', $registry, false);
            al_media_cleanup_stage($key);
        }
        al_media_apply_brand();
        al_media_featured_images();
        $completed = al_media_complete_cleanup();
        if ($errors) update_option('al_media_pack_errors_v12', $errors, false);
        else delete_option('al_media_pack_errors_v12');
        if ($warnings) {
            $history = get_option('al_media_pack_warnings_v121', array());
            update_option('al_media_pack_warnings_v121', array_slice(array_unique(array_merge($history, $warnings)), -30), false);
        }
        if ($completed) delete_option('al_media_pack_errors_v12');
    } finally {
        delete_option($lock);
    }
    $pending = al_media_pack_pending();
    $has_stage=false;foreach(array_keys(al_media_manifest()) as $key){if(is_file(al_media_staging_path($key))) {$has_stage=true;break;}}
    if ($has_stage && (!empty($pending['unimported']) || !empty($pending['not_removed']))) {
        // Retry failed uploads less frequently; do not spin forever on permission errors.
        $wait = !empty($errors) || !empty($pending['not_removed']) ? 300 : 15;
        if (!wp_next_scheduled('al_media_pack_event')) wp_schedule_single_event(time() + $wait, 'al_media_pack_event');
    }
}
add_action('al_media_pack_event', 'al_media_pack_batch');

function al_media_pack_schedule() {
    // Fast path: after cleanup, avoid querying attachment data on every page visit.
    if (get_option('al_media_pack_completed_v12') && !is_dir(get_template_directory() . '/assets/import-staging')) return;
    // No work needed when all 12 are imported and the staged files are gone.
    $state = al_media_pack_pending();
    if (!$state['unimported'] && !$state['not_removed']) return;
    // Images absent from staging use permanent SVG fallbacks; no repeated failed cron imports.
    $has_stage=false;foreach(array_keys(al_media_manifest()) as $key){if(is_file(al_media_staging_path($key))) {$has_stage=true;break;}}
    if (!$has_stage) return;
    if (!wp_next_scheduled('al_media_pack_event')) wp_schedule_single_event(time() + 15, 'al_media_pack_event');
}
add_action('init', 'al_media_pack_schedule', 30);

function al_media_pack_admin_import() {
    if (!current_user_can('manage_options')) return;
    if (get_option('al_media_pack_completed_v12') && !is_dir(get_template_directory() . '/assets/import-staging')) return;
    $state = al_media_pack_pending();
    $has_stage=false;foreach(array_keys(al_media_manifest()) as $key){if(is_file(al_media_staging_path($key))) {$has_stage=true;break;}}
    if ($has_stage && ($state['unimported'] || $state['not_removed'])) al_media_pack_batch(3);
}
add_action('admin_init', 'al_media_pack_admin_import', 25);

function al_media_pack_menu() {
    add_theme_page('Atlanta Media Import', 'Atlanta Media Import', 'manage_options', 'al-media-import', 'al_media_pack_admin_page');
}
add_action('admin_menu', 'al_media_pack_menu');

function al_media_pack_admin_page() {
    if (!current_user_can('manage_options')) return;
    $state = al_media_pack_pending();
    $total = count(al_media_manifest());
    $ready = $total - count($state['unimported']);
    $complete = !$state['unimported'] && !$state['not_removed'];
    echo '<div class="wrap"><h1>Christmas Light Installers Atlanta Media Pack</h1>';
    echo '<p><strong>' . esc_html($ready) . ' / ' . esc_html($total) . '</strong> images registered in Media Library (10 WebP inspiration images, logo and favicon).</p>';
    if ($complete) {
        echo '<p style="color:#14642b"><strong>Complete:</strong> Images imported, metadata saved, and all bundled staging images removed from the theme.</p>';
    } else {
        echo '<p>Original images not yet in Media Library: ' . esc_html(count($state['unimported'])) . '. Illustration fallbacks remain visible until authentic or approved image files are imported. Staged files awaiting cleanup: ' . esc_html(count($state['not_removed'])) . '.</p>';
        $staged_count=0;foreach(array_keys(al_media_manifest()) as $key){if(is_file(al_media_staging_path($key)))$staged_count++;}
        if ($staged_count) {
            echo '<form action="' . esc_url(admin_url('admin-post.php')) . '" method="post">';
            wp_nonce_field('al_media_pack_run');
            echo '<input type="hidden" name="action" value="al_media_pack_run"><button type="submit" class="button button-primary">Run Next Import Batch ('.absint($staged_count).' staged)</button></form>';
        } else {
            echo '<p><strong>No import-ready originals are bundled.</strong> Fallback illustrations, fallback logo and favicon are displayed. Upload approved real media to the Media Library and map attachment IDs below instead of repeatedly retrying the missing staged files.</p>';
        }
    }
    $errors = get_option('al_media_pack_errors_v12', array());
    if ($errors) {
        echo '<h2>Latest import errors</h2><ul>';
        foreach ($errors as $error) echo '<li>' . esc_html($error) . '</li>';
        echo '</ul>';
    }
    $warnings = get_option('al_media_pack_warnings_v121', array());
    if ($warnings) {
        echo '<h2>Image processing notices</h2>';
        echo '<p>The original full-resolution images are saved in Media Library, even if this hosting environment cannot create additional thumbnail sizes.</p><ul>';
        foreach ($warnings as $warning) echo '<li>' . esc_html($warning) . '</li>';
        echo '</ul>';
    }
    echo '<p><strong>Image editor diagnostics:</strong> GD: ' . (extension_loaded('gd') ? 'installed' : 'not loaded') .
        '; Imagick: ' . (extension_loaded('imagick') ? 'installed' : 'not loaded') .
        '; WebP editor support: ' . (wp_image_editor_supports(array('mime_type' => 'image/webp')) ? 'yes' : 'no') . '.</p>';
    echo '<p>Permanent artwork fallbacks are used until approved originals are available. Logo and site icon are only set after an actual attachment import. Existing choices and featured images are never replaced. The image collection provides holiday lighting ideas for residential properties; customize each design to match your project.</p>';
    echo '<h2>Link approved Media Library images</h2><p>Upload images in Media → Library, open each image and copy its attachment ID. Link only images you are authorized to publish. This changes only the selected manifest mapping, not any original media file; blank fields keep current selections.</p>';
    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'">';
    wp_nonce_field('al_media_manual_map');
    echo '<input type="hidden" name="action" value="al_media_manual_map"><table class="widefat striped"><thead><tr><th>Visual key</th><th>Assigned attachment</th><th>Map to attachment ID</th></tr></thead><tbody>';
    foreach (al_media_manifest() as $key=>$item) {
        $id=al_media_lookup($key);
        echo '<tr><td>'.esc_html($item['title']).'<br><code>'.esc_html($key).'</code></td><td>'.($id?'#'.absint($id):'Theme illustration fallback').'</td><td><input type="number" min="1" name="map['.esc_attr($key).']" placeholder="Existing Media Library ID" aria-label="Attachment ID for '.esc_attr($key).'"></td></tr>';
    }
    echo '</tbody></table><p><button class="button button-primary" type="submit">Save verified image mappings</button></p></form>';
    echo '<p><a href="' . esc_url(admin_url('upload.php')) . '">Open Media Library &rarr;</a></p></div>';
}
function al_media_pack_manual_run() {
    if (!current_user_can('manage_options')) wp_die('Not allowed', 403);
    check_admin_referer('al_media_pack_run');
    al_media_pack_batch(6);
    wp_safe_redirect(admin_url('themes.php?page=al-media-import'));
    exit;
}
add_action('admin_post_al_media_pack_run', 'al_media_pack_manual_run');


/**
 * One-time, targeted correction for legacy media captions/descriptions.
 * Imported attachments are already in WordPress, so updating the theme manifest
 * alone cannot update their persisted database text.
 * Leave manually customized fields unchanged unless they still include the
 * obsolete image-provenance wording.
 */
function al_media_has_outdated_disclosure($value) {
    if (!is_string($value) || $value === '') return false;
    return (bool) preg_match(
        '/\b(?:[A]I[\s-]*(?:generated|created|made|assisted)|artificial[\s-]+intelligence)\b|not\s+(?:a\s+)?photograph\s+of\s+(?:an?\s+)?actual\s+customer\s+project/iu',
        $value
    );
}

function al_media_refresh_existing_copy() {
    if (get_option('al_media_copy_refresh_v122_done')) return;
    foreach (al_media_manifest() as $key => $item) {
        if ($key === 'logo' || $key === 'favicon') continue;
        $id = al_media_lookup($key);
        if (!$id) continue;
        $attachment = get_post($id);
        if (!$attachment || $attachment->post_type !== 'attachment') continue;

        $changes = array('ID' => $id);
        foreach (array('post_content' => 'description', 'post_excerpt' => 'caption', 'post_title' => 'title') as $field => $manifest_field) {
            if (al_media_has_outdated_disclosure($attachment->$field)) {
                $changes[$field] = $item[$manifest_field];
            }
        }
        if (count($changes) > 1) wp_update_post(wp_slash($changes));

        $alt = get_post_meta($id, '_wp_attachment_image_alt', true);
        if (al_media_has_outdated_disclosure($alt)) {
            update_post_meta($id, '_wp_attachment_image_alt', $item['alt']);
        }
    }
    update_option('al_media_copy_refresh_v122_done', 1, false);
}
add_action('admin_init', 'al_media_refresh_existing_copy', 40);

/** Owner-initiated approved image mapping; never deletes or modifies an attachment. */
function al_media_manual_map_handler() {
    if (!current_user_can('manage_options')) wp_die('Forbidden',403);
    check_admin_referer('al_media_manual_map');
    $choices=isset($_POST['map']) && is_array($_POST['map']) ? wp_unslash($_POST['map']) : array();
    $manifest=al_media_manifest();
    $registry=get_option('al_media_registry_v12',array());
    if (!is_array($registry)) $registry=array();
    $updates=0;
    foreach($choices as $key=>$value) {
        if (!isset($manifest[$key]) || !is_scalar($value)) continue;
        $id=absint($value);if (!$id) continue;
        if (get_post_type($id)!=='attachment' || !wp_attachment_is_image($id) || !wp_get_attachment_url($id)) continue;
        $registry[$key]=$id;$updates++;
    }
    if ($updates) {
        update_option('al_media_registry_v12',$registry,false);
        al_media_featured_images();
        al_media_apply_brand();
        al_media_complete_cleanup();
    }
    wp_safe_redirect(add_query_arg('mapped',$updates,admin_url('themes.php?page=al-media-import')));exit;
}
add_action('admin_post_al_media_manual_map','al_media_manual_map_handler');
