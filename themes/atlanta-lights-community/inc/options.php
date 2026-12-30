<?php
if (!defined('ABSPATH')) exit;
function cla_setting_fields() {
 return [
 'business_name'=>['Business Display Name','text','Atlanta Lighting Demo'],
 'tagline'=>['Business Tagline','text','Professional Holiday Lighting Services in Atlanta'],
 'phone'=>['Business Phone','tel',''],
 'email'=>['Public Contact Email','email',''],
 'address'=>['Street Address (only if publicly verifiable)','text',''],
 'city'=>['City','text','Atlanta'],
 'state'=>['State','text','GA'],
 'zip'=>['ZIP Code','text',''],
 'service_areas'=>['Service Areas (comma-separated)','textarea','Atlanta, Buckhead, Alpharetta, Marietta, Roswell, Sandy Springs, Johns Creek, Cumming, Duluth, Peachtree Corners, Suwanee, Woodstock, Kennesaw, East Cobb, Decatur'],
 'notification_email'=>['Estimate Notification Email','email',''],
 'hero_heading'=>['Homepage Heading','textarea','Looking for professional Christmas light installation in Atlanta, GA?'],
 'hero_description'=>['Homepage Introduction','textarea','Design a warm, welcoming holiday display for your property. Explore custom roofline, tree, residential, and commercial holiday lighting services in Atlanta and surrounding communities.'],
 'facebook'=>['Facebook Profile URL','url',''],
 'instagram'=>['Instagram Profile URL','url',''],
 'pinterest'=>['Pinterest Profile URL','url',''],
 'youtube'=>['YouTube Channel URL','url',''],
 'home_meta'=>['Homepage SEO Description','textarea','Explore Christmas light installation in Atlanta, GA. Residential and commercial holiday lighting design, installation, seasonal maintenance and takedown. Request an estimate.'],
 'seo_enabled'=>['Enable Built-in SEO Metadata + Schema','checkbox','1'],
 ];
}
add_action('admin_menu', function() {
 add_menu_page('Atlanta Lights Theme', 'Atlanta Lights', 'manage_options','cla-settings','cla_settings_screen','dashicons-admin-appearance',58);
 add_submenu_page('cla-settings','Theme Settings','Theme Settings','manage_options','cla-settings','cla_settings_screen');
});
add_action('admin_init', function () {
 register_setting('cla_theme_settings','cla_theme_options',['type'=>'array','sanitize_callback'=>'cla_sanitize_options','default'=>[]]);
});
function cla_sanitize_options($input) {
 if (!current_user_can('manage_options')) return get_option('cla_theme_options',[]);
 $out=[]; $fields=cla_setting_fields(); $input=is_array($input)?$input:[];
 foreach ($fields as $key=>$item) {
   $type=$item[1];$value=$input[$key]??'';
   if ($type==='checkbox') $out[$key]=!empty($value)?'1':'0';
   elseif ($type==='email') $out[$key]=sanitize_email($value);
   elseif ($type==='url') $out[$key]=esc_url_raw($value);
   elseif ($type==='textarea') $out[$key]=sanitize_textarea_field($value);
   else $out[$key]=sanitize_text_field($value);
 }
 foreach (array_keys(cla_media_fields()) as $key) $out['image_'.$key]=absint($input['image_'.$key]??0);
 return $out;
}
function cla_media_fields() {
 return ['hero-house'=>'Hero Home Image','residential'=>'Residential Service Image','commercial'=>'Commercial Service Image','roofline'=>'Roofline Service Image','tree-shrub'=>'Tree and Shrub Service Image','custom-displays'=>'Custom Displays Image','maintenance'=>'Maintenance Image','gallery-house'=>'Gallery Image 1','gallery-landscape'=>'Gallery Image 2','gallery-home-alt'=>'Gallery Image 3','gallery-trees'=>'Gallery Image 4','tips'=>'Holiday Tips Image'];
}
add_action('admin_enqueue_scripts',function($hook){
 if (strpos($hook,'cla-settings')===false) return;
 wp_enqueue_media();
 wp_enqueue_style('cla-admin',CLA_THEME_URI.'/assets/css/admin.css',[],CLA_THEME_VERSION);
 wp_enqueue_script('cla-admin',CLA_THEME_URI.'/assets/js/admin.js',['jquery'],CLA_THEME_VERSION,true);
});
function cla_settings_field($key) {
 $all=cla_setting_fields();$item=$all[$key];$type=$item[1];$val=cla_opt($key,$item[2]);$id='cla_'.$key;
 echo '<div class="cla-setting"><label for="'.esc_attr($id).'">'.esc_html($item[0]).'</label>';
 if ($type==='textarea') echo '<textarea rows="3" id="'.esc_attr($id).'" name="cla_theme_options['.esc_attr($key).']">'.esc_textarea($val).'</textarea>';
 elseif ($type==='checkbox') echo '<label class="cla-toggle"><input type="checkbox" id="'.esc_attr($id).'" name="cla_theme_options['.esc_attr($key).']" value="1" '.checked($val,'1',false).'> Enabled (automatically skips if a recognized SEO plugin is active)</label>';
 else echo '<input id="'.esc_attr($id).'" type="'.esc_attr($type).'" name="cla_theme_options['.esc_attr($key).']" value="'.esc_attr($val).'">';
 echo '</div>';
}
function cla_settings_screen() {
 if (!current_user_can('manage_options')) wp_die('Not authorized.');
 $sections=['business'=>['Business Profile',['business_name','tagline','phone','email','address','city','state','zip','service_areas']],
 'homepage'=>['Homepage Content',['hero_heading','hero_description']],
 'leads'=>['Estimate Notifications',['notification_email']],
 'social'=>['Social Links',['facebook','instagram','pinterest','youtube']],
 'seo'=>['Search Engine Optimization',['home_meta','seo_enabled']]];
 $cla_import=cla_media_import_progress();
 echo '<div class="wrap cla-admin"><div class="cla-admin-header"><div><span class="cla-admin-eyebrow">ATLANTA LIGHTS COMMUNITY · VERSION '.esc_html(CLA_THEME_VERSION).'</span><h1>Theme Settings</h1><p>Edit your website identity, homepage, imagery, SEO and lead notifications in one place.</p></div><a class="button" href="'.esc_url(home_url('/')).'" target="_blank" rel="noopener">View Website ↗</a></div>';
 settings_errors();
 echo '<div class="cla-admin-shell"><nav class="cla-admin-nav" aria-label="Theme settings sections">';
 foreach ($sections as $key=>$section) echo '<a href="#cla-section-'.esc_attr($key).'">'.esc_html($section[0]).'</a>';
 echo '<a href="#cla-section-images">Website Images</a><a href="#cla-section-help">Setup Checklist</a><a href="'.esc_url(admin_url('edit.php?post_type=cla_lead')).'">Estimate Requests ↗</a></nav>';
 echo '<div class="cla-admin-main"><form method="post" action="options.php">';settings_fields('cla_theme_settings');
 foreach ($sections as $key=>$section) {
   echo '<section class="cla-admin-card" id="cla-section-'.esc_attr($key).'"><h2>'.esc_html($section[0]).'</h2>';
   foreach($section[1] as $field) cla_settings_field($field);
   echo '</section>';
 }
 echo '<section class="cla-admin-card" id="cla-section-images"><h2>Website Images</h2><p>New images are automatically imported into WordPress Media Library. Each image has its own title, alt text, caption and description; the import removes its original file from this theme only after successful verification.</p><div class="cla-media-grid">';
 foreach (cla_media_fields() as $key=>$label) {
   $id=absint(cla_opt('image_'.$key));$url=$id?wp_get_attachment_image_url($id,'medium'):cla_img($key);
   echo '<div class="cla-media-field"><strong>'.esc_html($label).'</strong><img class="cla-media-preview" src="'.esc_url($url).'" alt=""><input class="cla-media-id" type="hidden" name="cla_theme_options[image_'.esc_attr($key).']" value="'.esc_attr($id).'"><div><button type="button" class="button cla-media-choose">Choose image</button> <button type="button" class="button cla-media-clear">Reset</button></div><small>Reset uses the automatically imported default image.</small></div>';
 }
 echo '</div><p><strong>Media Library import:</strong> '.esc_html($cla_import['ready'].' / '.$cla_import['total'].' verified images; '.$cla_import['pending_files'].' pending theme files.').'</p></section><section class="cla-admin-card" id="cla-section-help"><h2>Setup Checklist</h2><ol><li>Set the correct phone, email, business address (if public) and notification inbox.</li><li>Confirm all 10 imported images appear in Media → Library, with their metadata.</li><li>Set a custom logo under Appearance → Customize → Site Identity.</li><li>Check the automatically created pages in Pages and replace introductory content with your authentic service details.</li><li>Go to Settings → Permalinks and click Save Changes if links show 404 errors.</li><li>Test your contact form and mail delivery (SMTP plugin recommended if WordPress emails are unreliable).</li><li>Use only verified customer testimonials and confirmed insurance or certification claims.</li><li>Connect Google Search Console and check WordPress native /wp-sitemap.xml.</li></ol><p>Existing published pages are not overwritten when the theme is activated.</p></section>';
 submit_button('Save Theme Settings'); echo '</form></div></div></div>';
}
