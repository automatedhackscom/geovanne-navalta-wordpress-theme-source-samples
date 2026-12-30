<?php
/** Versioned owner-controlled publishing, homepage edits and authentic project proof. */
if (!defined('ABSPATH')) exit;

function al_editorial_home_customizer($wp) {
 $wp->add_section('al_home_copy',array('title'=>'Homepage SEO & Hero Content','priority'=>32,'description'=>'These fields edit the public H1 and hero paragraphs, without modifying page template markup. Additional Home editor content appears in a separate section once changed from the original seed.'));
 $fields=array('home_h1'=>array('Main H1: beginning','Christmas Light Installation'),
  'home_h1_accent'=>array('Main H1: accented ending','in Atlanta, GA.'),
  'home_tagline'=>array('Hero tagline','Make the season shine.'),
  'home_lead'=>array('Hero description','Explore professional Christmas and holiday light installation for Atlanta homes and commercial properties. Tell us about your roofline, trees, property and desired timeline to request a tailored estimate.'));
 foreach($fields as $id=>$field) {
  $wp->add_setting('al_'.$id,array('default'=>$field[1],'sanitize_callback'=>'sanitize_text_field'));
  $wp->add_control('al_'.$id,array('label'=>$field[0],'section'=>'al_home_copy','type'=>$id==='home_lead'?'textarea':'text'));
 }
}
add_action('customize_register','al_editorial_home_customizer');

function al_home_editor_section() {
 $id=absint(get_option('page_on_front'));if (!$id || get_post_type($id)!=='page') return;
 $actual=get_post_field('post_content',$id);
 $data=al_page_data();$original=isset($data['home'][1]) ? $data['home'][1] : '';
 if (!trim((string)$actual) || trim((string)$actual)===trim((string)$original)) return;
 $old_post=$GLOBALS['post']??null;
 $GLOBALS['post']=get_post($id);
 setup_postdata($GLOBALS['post']);
 $content=apply_filters('the_content',$actual);
 // The fixed hero already contains the sole H1. Prevent accidental duplicate H1 tags.
 $content=preg_replace('~<(/?)h1(\s|>)~i','<$1h2$2',$content);
 wp_reset_postdata();
 if ($old_post instanceof WP_Post) $GLOBALS['post']=$old_post;
 if (trim(wp_strip_all_tags($content))==='') return;
 echo '<section class="al-home-editor" aria-label="Homepage editorial content"><div class="container"><div class="al-home-editor-body prose">'. $content .'</div></div></section>';
}

function al_editorial_seed_catalog() {
 $items=al_page_data();
 foreach(al_growth_guides() as $slug=>$item) $items[$slug]=$item;
 return $items;
}
function al_editorial_manage_menu() {
 add_theme_page('SEO & Editorial Control','SEO & Editorial Control','manage_options','al-editorial','al_editorial_admin_page');
}
add_action('admin_menu','al_editorial_manage_menu');
function al_editorial_admin_page() {
 if (!current_user_can('manage_options')) return;
 $items=al_editorial_seed_catalog();
 echo '<div class="wrap"><h1>SEO & Editorial Control – v'.esc_html(AL_VERSION).'</h1>';
 echo '<p>This panel compares starter copy to the content in WordPress. <strong>No edited page is overwritten during theme upgrades.</strong> Make manual adjustments in the WordPress editor or explicitly approve a single-page replacement below. A WordPress revision is saved before replacing existing text.</p>';
 echo '<p><a class="button button-primary" href="'.esc_url(admin_url('customize.php')).'">Edit hero, operator and SEO settings</a> <a class="button" href="'.esc_url(admin_url('themes.php?page=al-media-import')).'">Review image registry</a></p>';
 echo '<table class="widefat striped"><thead><tr><th>Page</th><th>Source</th><th>Live status</th><th>Options</th></tr></thead><tbody>';
 foreach($items as $slug=>$item) {
  $post=get_page_by_path($slug,OBJECT,'page');
  echo '<tr><td>'.esc_html($item[0]).'<br><code>'.esc_html($slug).'</code></td><td>'.(isset(al_page_data()[$slug])?'Original page seed':'Planning guide seed').'</td>';
  if (!$post) { echo '<td>Not yet created; activation/guide seed may create it.</td><td>—</td></tr>';continue; }
  $edited=trim((string)$post->post_content)!==trim((string)$item[1]);
  echo '<td>'.($edited?'Different from current theme starter copy (may be manually edited)':'Matches current theme starter copy').'</td>';
  echo '<td><a class="button" href="'.esc_url(get_edit_post_link($post->ID,'')).'">Edit in WordPress</a> ';
  if ($edited) {
   echo '<form action="'.esc_url(admin_url('admin-post.php')).'" method="post" style="display:inline" onsubmit="return confirm(\'Replace this page content with the current theme starter copy? A revision will be created first.\');">';
   wp_nonce_field('al_editorial_replace_'.$post->ID);
   echo '<input type="hidden" name="action" value="al_editorial_replace"><input type="hidden" name="post_id" value="'.esc_attr($post->ID).'">';
   echo '<button class="button" type="submit">Explicitly replace seed content</button></form>';
  }
  echo '</td></tr>';
 }
 echo '</tbody></table><h2>Ownership guide</h2><p>Homepage hero: Customize → Homepage SEO & Hero Content. Homepage additional blocks: Pages → Home; starter text is suppressed to prevent duplicate headings. Other page copy: Pages editor; SEO planning modules: inc/growth.php, append-only. Photo proof: approved per-page fields below the editor. Business schema: Customize → Verified Business & Provider Identity. Articles: Posts editor and accurate WordPress author profile.</p>';
 echo '<h2>Items requiring real-world verification</h2><p>Actual operator, installer versus referral model, official NAP, city coverage, service policies, authentic images, permission to publish project examples, real product support, and any credentials or warranties must be confirmed by the site owner before publication.</p></div>';
}
function al_editorial_replace_handler() {
 if (!current_user_can('manage_options')) wp_die('You do not have permission to replace content.',403);
 $id=isset($_POST['post_id'])?absint($_POST['post_id']):0;
 check_admin_referer('al_editorial_replace_'.$id);
 $post=get_post($id);$catalog=al_editorial_seed_catalog();
 if (!$post || $post->post_type!=='page' || !isset($catalog[$post->post_name])) wp_die('Unknown page',400);
 if (function_exists('wp_save_post_revision')) wp_save_post_revision($id);
 $result=wp_update_post(wp_slash(array('ID'=>$id,'post_content'=>$catalog[$post->post_name][1])),true);
 if (is_wp_error($result)) wp_die(esc_html($result->get_error_message()),500);
 update_post_meta($id,'_al_seed_release',AL_VERSION);
 wp_safe_redirect(admin_url('themes.php?page=al-editorial&updated=1'));exit;
}
add_action('admin_post_al_editorial_replace','al_editorial_replace_handler');

/** Authenticated, explicitly verified project detail fields; never publish sample testimonials. */
function al_editorial_proof_box() {
 add_meta_box('al_project_proof','Verified Local Project Evidence (optional)','al_editorial_proof_box_html','page','normal','default');
}
add_action('add_meta_boxes','al_editorial_proof_box');
function al_editorial_proof_box_html($post) {
 wp_nonce_field('al_proof_save','al_proof_nonce');
 $v=array();foreach(array('approved','location','summary','constraints','media_id') as $key)$v[$key]=get_post_meta($post->ID,'_al_proof_'.$key,true);
 echo '<p><strong>Only use real projects with approval from the relevant customer/property owner.</strong> No content appears publicly unless approved and sufficiently complete. Images must be real permitted Media Library attachments, not illustrations.</p>';
 echo '<p><label><input type="checkbox" name="al_proof_approved" value="1" '.checked($v['approved'],'1',false).'> I confirm the project details, permission and photo are authentic and approved for publication.</label></p>';
 foreach(array('location'=>'Verified city (avoid private address)','summary'=>'Original project walkthrough / verifiable completed work','constraints'=>'Actual site constraints, materials, process and scope') as $key=>$label) {
  echo '<p><label for="al-proof-'.esc_attr($key).'"><strong>'.esc_html($label).'</strong></label><br>';
  echo '<textarea id="al-proof-'.esc_attr($key).'" name="al_proof_'.esc_attr($key).'" rows="3" style="width:100%">'.esc_textarea($v[$key]).'</textarea></p>';
 }
 echo '<p><label><strong>Authentic photo Media Library attachment ID</strong> <input type="number" name="al_proof_media_id" min="0" value="'.esc_attr(absint($v['media_id'])).'"></label></p>';
}
function al_editorial_save_proof($post_id) {
 if (!isset($_POST['al_proof_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['al_proof_nonce'])),'al_proof_save')) return;
 if ((defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) || !current_user_can('edit_post',$post_id) || get_post_type($post_id)!=='page') return;
 foreach(array('location','summary','constraints') as $key) {
  $value=isset($_POST['al_proof_'.$key]) ? sanitize_textarea_field(wp_unslash($_POST['al_proof_'.$key])) : '';
  update_post_meta($post_id,'_al_proof_'.$key,$value);
 }
 $id=isset($_POST['al_proof_media_id'])?absint($_POST['al_proof_media_id']):0;
 update_post_meta($post_id,'_al_proof_media_id',$id);
 $verified=isset($_POST['al_proof_approved']) && $_POST['al_proof_approved']==='1';
 update_post_meta($post_id,'_al_proof_approved',$verified?'1':'0');
}
add_action('save_post_page','al_editorial_save_proof');
function al_editorial_append_verified_proof($content) {
 if (!is_singular('page') || !in_the_loop() || !is_main_query()) return $content;
 $id=get_the_ID();if (get_post_meta($id,'_al_proof_approved',true)!=='1') return $content;
 $city=trim((string)get_post_meta($id,'_al_proof_location',true));
 $summary=trim((string)get_post_meta($id,'_al_proof_summary',true));
 $constraints=trim((string)get_post_meta($id,'_al_proof_constraints',true));
 $media=absint(get_post_meta($id,'_al_proof_media_id',true));
 if (!$city || !$summary || !$constraints || !$media || !wp_attachment_is_image($media)) return $content;
 $html='<section class="al-project-proof" aria-label="Verified project evidence"><h2>Verified Atlanta-area project example</h2><p><strong>Location:</strong> '.esc_html($city).'</p>';
 $html.='<p>'.esc_html($summary).'</p><p><strong>Project scope and on-site considerations:</strong> '.esc_html($constraints).'</p>';
 $html.=wp_get_attachment_image($media,'large',false,array('loading'=>'lazy'));
 $html.='</section>';
 return $content.$html;
}
add_filter('the_content','al_editorial_append_verified_proof',35);
