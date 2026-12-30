<?php
/** Media Library image migration for theme bundle 2026-10-27. No external plugin required. */
if (!defined('ABSPATH')) { exit; }
require_once __DIR__ . '/image-manifest.php';

/** Existing layout slots: map onto the new 10-image library without duplicates. */
function cla_image_slot_map() {
 return [
  'hero-house' => 'photo-01',
  'residential' => 'photo-05',
  'commercial' => 'photo-07',
  'roofline' => 'photo-02',
  'tree-shrub' => 'photo-06',
  'custom-displays' => 'photo-04',
  'maintenance' => 'photo-10',
  'gallery-house' => 'photo-03',
  'gallery-landscape' => 'photo-06',
  'gallery-home-alt' => 'photo-08',
  'gallery-trees' => 'photo-05',
  'tips' => 'photo-09',
  'atlanta-map' => 'photo-08',
 ];
}


/** Retrieve and validate the imported attachment, without stale attachment IDs. */
function cla_image_attachment($source_key) {
    $known = cla_image_manifest();
    if (!isset($known[$source_key])) return 0;
    $ids = get_option('cla_media_import_20261027_ids', []);
    $id = isset($ids[$source_key]) ? absint($ids[$source_key]) : 0;
    if ($id && get_post_type($id) === 'attachment' && wp_attachment_is_image($id) && get_attached_file($id) && file_exists(get_attached_file($id))) return $id;
    return 0;
}

/** Default Media Library ID for a legacy layout slot. */
function cla_image_default_id($slot) {
    $map=cla_image_slot_map();
    return isset($map[$slot]) ? cla_image_attachment($map[$slot]) : 0;
}

/** Honor manual overrides in theme settings. Migrated defaults are stored in those settings. */
function cla_image_url($slot) {
    $id=absint(cla_opt('image_'.$slot));
    if (!$id) $id=cla_image_default_id($slot);
    if ($id && get_post_type($id)==='attachment') {
        $url=wp_get_attachment_image_url($id, 'large');
        if ($url) return $url;
    }
    $slots=cla_image_slot_map();
    $all=cla_image_manifest();
    $source=isset($slots[$slot]) ? $slots[$slot] : '';
    if ($source && isset($all[$source])) {
        $filename=$all[$source]['file'];
        if (is_file(CLA_THEME_DIR.'/assets/import-pending/'.$filename)) {
            return CLA_THEME_URI.'/assets/import-pending/'.rawurlencode($filename);
        }
    }
    // If an image is deleted later from Media Library, prefer another valid imported image.
    foreach (array_keys($all) as $key) {
        $other=cla_image_attachment($key);
        if ($other && ($url=wp_get_attachment_image_url($other, 'large'))) return $url;
    }
    return '';
}
function cla_image_alt($slot, $fallback='Christmas light installation inspiration for Atlanta, Georgia') {
    $id=absint(cla_opt('image_'.$slot));
    if (!$id) $id=cla_image_default_id($slot);
    if ($id) {
        $alt=get_post_meta($id,'_wp_attachment_image_alt',true);
        if (is_string($alt) && $alt!=='') return $alt;
    }
    $slots=cla_image_slot_map();$all=cla_image_manifest();
    if (isset($slots[$slot],$all[$slots[$slot]])) return $all[$slots[$slot]]['alt'];
    return $fallback;
}
function cla_media_import_progress() {
    $manifest=cla_image_manifest(); $ready=0;$pending=0;
    foreach ($manifest as $key=>$info) {
        if (cla_image_attachment($key)) ++$ready;
        if (is_file(CLA_THEME_DIR.'/assets/import-pending/'.$info['file'])) ++$pending;
    }
    return ['ready'=>$ready,'total'=>count($manifest),'pending_files'=>$pending,'complete'=>($ready===count($manifest) && $pending===0), 'error'=>(string)get_option('cla_media_import_20261027_error','')];
}

/** Associate all design slots with their Media Library images; retain all unrelated site settings. */
function cla_apply_imported_images() {
    $opts=get_option('cla_theme_options',[]);
    if (!is_array($opts)) $opts=[];
    $changed=false;
    foreach (cla_image_slot_map() as $slot=>$key) {
        // The area image is not an admin setting; every other slot is.
        if ($slot==='atlanta-map') continue;
        $id=cla_image_attachment($key);
        if ($id && (int)($opts['image_'.$slot]??0)!==$id) {
            $opts['image_'.$slot]=$id;$changed=true;
        }
    }
    if ($changed) update_option('cla_theme_options',$opts);
}
/** Read-only lookups by unique source ID to make retries idempotent. */
function cla_find_existing_import($key) {
    $ids=get_posts(['post_type'=>'attachment','post_status'=>'inherit','numberposts'=>1,'fields'=>'ids',
        'meta_key'=>'_cla_bundle_image_key','meta_value'=>'affordable-20261027:'.$key]);
    foreach ($ids as $id) {
        $file=get_attached_file($id);
        if (wp_attachment_is_image($id) && $file && is_file($file) && wp_get_attachment_image_url($id,'full')) return (int)$id;
    }
    return 0;
}
function cla_verify_image_import($id) {
    if (!$id || get_post_type($id)!=='attachment' || !wp_attachment_is_image($id)) return false;
    $path=get_attached_file($id);
    if (!$path || !is_file($path) || filesize($path)<1000 || !wp_get_attachment_image_url($id,'full')) return false;
    $meta=wp_get_attachment_metadata($id);
    return is_array($meta) && !empty($meta['width']) && !empty($meta['height']) && !empty($meta['file']);
}
/** Remove strictly the new theme's own pending WebP, never WordPress Media Library uploads. */
function cla_delete_pending_source($filename) {
    if (!preg_match('/^\d{2}-[a-z0-9-]+-1920\.webp$/D',$filename)) return false;
    $dir=CLA_THEME_DIR.'/assets/import-pending/';
    $file=$dir.$filename;
    if (!is_file($file)) return true;
    // Direct unlink is reliable when PHP can edit theme files, but some managed hosting blocks it.
    if (@unlink($file)) return true;
    // WordPress filter-aware file removal, only for our exact local theme file.
    wp_delete_file($file);
    return !is_file($file);
}
/** Import one source per AJAX request to avoid hitting shared-host time and memory limits. */
function cla_import_one_photo() {
    if (!current_user_can('manage_options')) return new WP_Error('cla_permissions','Administrator permission is required.');
    $lock_key='cla_import_image_lock_20261027';
    if (get_transient($lock_key)) return new WP_Error('cla_busy','Another import request is running. Reload the dashboard to resume.');
    set_transient($lock_key,1,120);
    try {
        $all=cla_image_manifest();
        foreach ($all as $key=>$info) {
            $id=cla_image_attachment($key);
            if (!$id) $id=cla_find_existing_import($key);
            if ($id && cla_verify_image_import($id)) {
                $ids=get_option('cla_media_import_20261027_ids',[]);
                if (!is_array($ids)) $ids=[];
                if ((int)($ids[$key]??0)!==$id) {$ids[$key]=$id;update_option('cla_media_import_20261027_ids',$ids,false);}
                cla_apply_imported_images();
                if (!cla_delete_pending_source($info['file'])) {
                    return new WP_Error('cla_remove_failed','Photo is in Media Library but the hosting server cannot delete theme file '.$info['file'].'. Grant PHP write access to this theme directory and retry.');
                }
                continue;
            }
            $source=CLA_THEME_DIR.'/assets/import-pending/'.$info['file'];
            if (!is_file($source)) return new WP_Error('cla_source_missing','Bundled source is missing before a verified Media Library import: '.$info['file']);
            if (!function_exists('wp_generate_attachment_metadata')) require_once ABSPATH.'wp-admin/includes/image.php';
            if (!function_exists('wp_insert_attachment')) require_once ABSPATH.'wp-admin/includes/post.php';
            if (!function_exists('wp_handle_upload')) require_once ABSPATH.'wp-admin/includes/file.php';
            $uploads=wp_upload_dir();
            if (!empty($uploads['error'])) return new WP_Error('cla_uploads_error',$uploads['error']);
            if (!wp_mkdir_p($uploads['path'])) return new WP_Error('cla_no_upload_path','Cannot create WordPress upload directory.');
            $filename=wp_unique_filename($uploads['path'],$info['file']);
            $target=trailingslashit($uploads['path']).$filename;
            if (!@copy($source,$target)) return new WP_Error('cla_copy_failed','Cannot copy image to wp-content/uploads: '.$filename);
            $page=$info['page'] ? get_page_by_path($info['page']) : (get_option('show_on_front')==='page' ? get_post((int)get_option('page_on_front')) : null);
            $parent=($page && $page instanceof WP_Post) ? (int)$page->ID : 0;
            $attachment=['post_mime_type'=>'image/webp','post_title'=>$info['title'], 'post_excerpt'=>$info['caption'],
                'post_content'=>$info['description'],'post_status'=>'inherit','post_parent'=>$parent];
            $id=wp_insert_attachment($attachment,$target,$parent,true);
            if (is_wp_error($id) || !$id) { @unlink($target);return new WP_Error('cla_insert_failed','WordPress could not create the attachment record.'); }
            update_post_meta($id,'_wp_attachment_image_alt',$info['alt']);
            update_post_meta($id,'_cla_bundle_image_key','affordable-20261027:'.$key);
            $meta=wp_generate_attachment_metadata($id,$target);
            if (!is_wp_error($meta) && is_array($meta)) wp_update_attachment_metadata($id,$meta);
            if (!cla_verify_image_import($id)) {
                // Retain the theme file for a safe retry, do not leave a broken upload record.
                wp_delete_attachment($id,true);
                return new WP_Error('cla_verify_failed','WordPress did not generate valid image metadata for '.$filename.'. Check WebP and image-editor support.');
            }
            $ids=get_option('cla_media_import_20261027_ids',[]);
            if (!is_array($ids)) $ids=[];
            $ids[$key]=$id;
            update_option('cla_media_import_20261027_ids',$ids,false);
            cla_apply_imported_images();
            if (!cla_delete_pending_source($info['file'])) {
                return new WP_Error('cla_remove_failed','Image imported, but PHP cannot delete its original from the theme. Check theme folder permissions; image remains safely in Media Library.');
            }
            delete_option('cla_media_import_20261027_error');
            return cla_media_import_progress();
        }
        cla_apply_imported_images();
        delete_option('cla_media_import_20261027_error');
        return cla_media_import_progress();
    } finally {
        delete_transient($lock_key);
    }
}
add_action('wp_ajax_cla_import_next_photo',function(){
    check_ajax_referer('cla_import_media_20261027','nonce');
    if (!current_user_can('manage_options')) wp_send_json_error(['message'=>'Administrator access required.'],403);
    $result=cla_import_one_photo();
    if (is_wp_error($result)) {
        update_option('cla_media_import_20261027_error',$result->get_error_message(),false);
        wp_send_json_error(['message'=>$result->get_error_message(),'progress'=>cla_media_import_progress()],500);
    }
    wp_send_json_success($result);
});
/** Automatically start the import when an administrator opens WP Admin after theme install/update. */
add_action('admin_enqueue_scripts',function(){
    if (!current_user_can('manage_options')) return;
    $progress=cla_media_import_progress();
    if ($progress['complete']) return;
    wp_enqueue_script('cla-auto-image-import',CLA_THEME_URI.'/assets/js/auto-image-import.js',[],CLA_THEME_VERSION,true);
    wp_localize_script('cla-auto-image-import','CLA_IMAGE_IMPORT',[
        'url'=>admin_url('admin-ajax.php'),'nonce'=>wp_create_nonce('cla_import_media_20261027'),
        'total'=>$progress['total'], 'ready'=>$progress['ready']
    ]);
});
add_action('admin_notices',function(){
    if (!current_user_can('manage_options')) return;
    $status=cla_media_import_progress();
    if ($status['complete']) return;
    echo '<div class="notice notice-info" id="cla-image-import-notice"><p><strong>Atlanta Lights: new website images</strong> <span id="cla-image-import-status">'.esc_html($status['ready'].' / '.$status['total'].' photos imported into the Media Library').'</span></p>';
    if ($status['error']) echo '<p class="cla-image-import-error">'.esc_html($status['error']).'</p>';
    echo '<p>The import runs automatically while this admin page remains open. After each verified upload, its temporary theme copy is removed. <button type="button" class="button" id="cla-image-import-retry">Resume / Retry Import</button></p></div>';
});
