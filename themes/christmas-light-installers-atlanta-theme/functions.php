<?php
if (!defined('ABSPATH')) exit;
define('AL_VERSION','1.5.0');
function al_setup(){
 load_theme_textdomain('christmas-light-installers-atlanta-theme',get_template_directory().'/languages');
 add_theme_support('title-tag'); add_theme_support('post-thumbnails');add_theme_support('automatic-feed-links');add_theme_support('responsive-embeds');add_theme_support('html5',array('search-form','comment-form','comment-list','gallery','caption','style','script'));
 add_theme_support('custom-logo',array('height'=>120,'width'=>360,'flex-height'=>true,'flex-width'=>true));
 register_nav_menus(array('primary'=>'Main Navigation','footer'=>'Footer Navigation'));
}add_action('after_setup_theme','al_setup');
function al_assets(){wp_enqueue_style('al-fonts','https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;700&family=Outfit:wght@400;600;700;800;900&display=swap',array(),null);wp_enqueue_style('al-main',get_template_directory_uri().'/assets/css/main.css',array(),AL_VERSION);wp_enqueue_script('al-main',get_template_directory_uri().'/assets/js/main.js',array(),AL_VERSION,true);}add_action('wp_enqueue_scripts','al_assets');
function al_opt($key,$default=''){return get_theme_mod('al_'.$key,$default);}
function al_phone(){return al_opt('phone','');}
function al_tel(){return preg_replace('/[^+0-9]/','',al_phone());}
function al_cta($text='Get a Free Estimate',$class='btn btn-primary'){return '<a class="'.esc_attr($class).'" href="'.esc_url(home_url('/contact/')).'">'.esc_html($text).' <span aria-hidden="true">↗</span></a>';}
function al_customizer($wp){
 $wp->add_section('al_business',array('title'=>'Verified Business & Provider Identity','priority'=>30,'description'=>'Publish ONLY verified facts. If this is a referral/lead website, use referral model and name the actual operator. Never enter a fictional storefront address.'));
 $fields=array(
  'operator_name'=>array('Actual website operator / legal business identity','sanitize_text_field'),
  'phone'=>array('Verified public phone','sanitize_text_field'),
  'email'=>array('Verified public email','sanitize_email'),
  'street'=>array('Verified physical street address (if publicly eligible)','sanitize_text_field'),
  'city'=>array('Physical address locality (city)','sanitize_text_field'),
  'region'=>array('Physical address state / region','sanitize_text_field'),
  'postal_code'=>array('Physical address ZIP/postal code','sanitize_text_field'),
  'country'=>array('Physical address country (ISO two-letter)','al_seo_country'),
  'hours'=>array('Verified operating hours e.g. Mo-Fr 09:00-17:00','sanitize_text_field'),
  'same_as'=>array('Verified official profile URLs (one per line)','al_seo_clean_social'),
 );
 foreach($fields as $id=>$item){
  $wp->add_setting('al_'.$id,array('default'=>$id==='country'?'US':'','sanitize_callback'=>$item[1]));
  $wp->add_control('al_'.$id,array('label'=>$item[0],'section'=>'al_business','type'=>$id==='same_as'?'textarea':'text'));
 }
 $wp->add_setting('al_business_model',array('default'=>'unconfirmed','sanitize_callback'=>'al_seo_business_model'));
 $wp->add_control('al_business_model',array('section'=>'al_business','label'=>'Verified operating model','type'=>'select','choices'=>array('unconfirmed'=>'Not yet verified / guidance website','installer'=>'Actual installer / service provider','referral'=>'Lead/referral intermediary','information'=>'Independent information publisher')));
 $wp->add_setting('al_publish_address',array('default'=>false,'sanitize_callback'=>'wp_validate_boolean'));
 $wp->add_control('al_publish_address',array('section'=>'al_business','label'=>'I confirm this is a real, eligible, publicly displayed business address','type'=>'checkbox'));
 // Explicitly opt in before claiming each real service as schema.
 foreach (array(
     'verified_residential_service'=>'I confirm our installer actually offers residential holiday-light installation',
     'verified_commercial_service'=>'I confirm our installer actually offers commercial holiday-light installation',
 ) as $setting=>$label) {
     $wp->add_setting('al_'.$setting,array('default'=>false,'sanitize_callback'=>'wp_validate_boolean'));
     $wp->add_control('al_'.$setting,array('section'=>'al_business','label'=>$label.' (enables corresponding Service schema)','type'=>'checkbox'));
 }
}
add_action('customize_register','al_customizer');
function al_breadcrumbs(){if(is_front_page())return;echo '<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="'.esc_url(home_url('/')).'">Home</a><span> / </span><span>'.esc_html(is_singular()?get_the_title():(is_search()?'Search':'Journal')).'</span></nav>';}
function al_schema(){
 if (is_admin() || al_seo_plugin_owns_head()) return;
 $home=home_url('/'); $site_name=get_bloginfo('name');
 $graph=array(array('@type'=>'WebSite','@id'=>$home.'#website','url'=>$home,'name'=>$site_name,'inLanguage'=>get_bloginfo('language') ?: 'en-US'));
 $operator=trim((string) al_opt('operator_name',''));
 $model=al_opt('business_model','unconfirmed');
 if ($operator !== '') {
  $business=array('@type'=>$model === 'installer' ? 'HomeAndConstructionBusiness' : 'Organization','@id'=>$home.'#operator','name'=>$operator,'url'=>$home);
  if ($model === 'installer') {
   $areas=al_growth_verified_areas();
   if ($areas) $business['areaServed']=array_map(static function($area){return array('@type'=>'Place','name'=>$area);},$areas);
   $street=trim((string) al_opt('street',''));$city=trim((string) al_opt('city',''));
   $region=trim((string) al_opt('region',''));$postcode=trim((string) al_opt('postal_code',''));
   $country=trim((string) al_opt('country','US'));
   if (al_opt('publish_address',false) && $street && $city && $region && $country) {
    $address=array('@type'=>'PostalAddress','streetAddress'=>$street,'addressLocality'=>$city,'addressRegion'=>$region,'addressCountry'=>$country);
    if ($postcode) $address['postalCode']=$postcode;
    $business['address']=$address;
   }
  }
  if (al_phone()) $business['telephone']=al_phone();
  if (is_email(al_opt('email'))) $business['email']=al_opt('email');
  $logo=al_media_lookup('logo');
  if ($logo) $business['logo']=wp_get_attachment_url($logo);
  $social=al_seo_same_as();if ($social) $business['sameAs']=$social;
  $hours=trim((string) al_opt('hours',''));
  if ($model === 'installer' && $hours) $business['openingHours']=$hours;
  $graph[]=$business;
  // Connect the publisher to the one verified operator node, not to an invented business.
  $graph[0]['publisher']=array('@id'=>$home.'#operator');
  // A service offering is asserted only after the owner identifies an actual installer.
  $service_types=array(
   'residential-christmas-lights'=>'Residential Christmas Light Installation',
   'commercial-holiday-lighting'=>'Commercial Holiday Lighting Installation',
  );
  $current_service=is_page() ? (string)get_post_field('post_name',get_queried_object_id()) : '';
  $confirmed_services=array('residential-christmas-lights'=>'verified_residential_service','commercial-holiday-lighting'=>'verified_commercial_service');
  if ($model === 'installer' && isset($service_types[$current_service]) && al_opt($confirmed_services[$current_service],false)) {
   $service=array(
    '@type'=>'Service',
    '@id'=>get_permalink().'#service',
    'serviceType'=>$service_types[$current_service],
    'url'=>get_permalink(),
    'provider'=>array('@id'=>$home.'#operator'),
   );
   $areas=al_growth_verified_areas();
   if ($areas) $service['areaServed']=array_map(static function($area){return array('@type'=>'Place','name'=>$area);},$areas);
   $graph[]=$service;
  }
 }
 if (is_page('faqs')) {
  $qa=array();foreach(al_faqs() as $item)$qa[]=array('@type'=>'Question','name'=>$item[0],'acceptedAnswer'=>array('@type'=>'Answer','text'=>$item[1]));
  $graph[]=array('@type'=>'FAQPage','@id'=>get_permalink().'#faq','mainEntity'=>$qa);
 }
 if (is_singular() && !is_front_page()) {
  $graph[]=array('@type'=>'BreadcrumbList','@id'=>get_permalink().'#breadcrumbs','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>$home),array('@type'=>'ListItem','position'=>2,'name'=>get_the_title(),'item'=>get_permalink())));
 }
 if (is_singular('post')) {
  $post=get_queried_object();
  if ($post instanceof WP_Post) {
   $article=array('@type'=>'BlogPosting','@id'=>get_permalink().'#article','headline'=>get_the_title(),'mainEntityOfPage'=>get_permalink(),'datePublished'=>get_the_date(DATE_W3C,$post),'dateModified'=>get_the_modified_date(DATE_W3C,$post),'author'=>array('@type'=>'Person','name'=>get_the_author_meta('display_name',$post->post_author)),'publisher'=>array('@type'=>'Organization','name'=>$operator ?: $site_name));
   if (has_post_thumbnail($post)) $article['image']=get_the_post_thumbnail_url($post,'full');
   $graph[]=$article;
  }
 }
 echo '<script type="application/ld+json">'.wp_json_encode(array('@context'=>'https://schema.org','@graph'=>$graph),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG).'</script>' . "\n";
}
add_action('wp_head','al_schema',20);
function al_faqs(){return array(
 array('What is included in a holiday light installation?','Projects can include a design consultation, roofline and landscape lighting, professional installation, troubleshooting during the display period, removal, and organized storage options. Your written estimate should specify the exact services included.'),
 array('Do you install lights on both homes and businesses?','This site provides guidance for residential and commercial lighting projects. Available services and installation dates must be confirmed with the actual provider for your address. Share photos and your goals to help scope the project.'),
 array('How early should I schedule Christmas light installation?','Advance planning leaves time to discuss the design, scope and site access. Actual installation availability and crew capacity must be confirmed directly; an online request is not a booked appointment.'),
 array('Can I choose warm white or multicolor lights?','Yes. Warm white, classic color, and tailored combinations can each produce a distinctive look. Discuss preferred colors and design details during your estimate.'),
 array('Is removal included?','Removal is commonly offered, but the exact agreement depends on the project. Confirm the removal date, handling of materials, and storage expectations before work begins.'),
 array('Which parts of Metro Atlanta do you serve?','Atlanta is the primary market discussed here. Nearby communities are described in the service-area guide, but actual coverage must be independently verified for your specific address.'),
 array('Do I need to be home for the installation?','That depends on access, the electrical setup, and the final installation plan. Confirm whether someone needs to be present before your appointment.'),
 array('How much does professional holiday lighting cost?','Pricing varies with roofline length, building height, access, design complexity, fixture selection, and ongoing service. An individualized estimate is the most reliable way to understand project costs.')
 );}
/** Dedicated v1.3.0 lead-capture module; preserves the public al_form() API. */
require_once get_template_directory().'/inc/lead-capture.php';
function al_seed(){
 $items=al_page_data();$ids=array();
 foreach($items as $slug=>$record){$existing=get_page_by_path($slug,OBJECT,'page');if($existing){$ids[$slug]=$existing->ID;continue;}$id=wp_insert_post(array('post_title'=>$record[0],'post_name'=>$slug,'post_content'=>$record[1],'post_status'=>'publish','post_type'=>'page','post_author'=>get_current_user_id()));if(!is_wp_error($id))$ids[$slug]=$id;}
 if(isset($ids['home']) && get_option('show_on_front')!=='page'){update_option('show_on_front','page');update_option('page_on_front',$ids['home']);}
 if(!get_theme_mod('nav_menu_locations')){
  $menu=wp_get_nav_menu_object('Atlanta Lumina Main');if(!$menu)$menu=wp_get_nav_menu_object('Christmas Light Installers Atlanta Main');if(!$menu)$menu=wp_create_nav_menu('Christmas Light Installers Atlanta Main');$menu_id=is_object($menu)?$menu->term_id:$menu;
  if($menu_id&&!is_wp_error($menu_id)){
   $existing=wp_get_nav_menu_items($menu_id);
   if(!$existing) al_nav_seed_items($menu_id, $ids);
   set_theme_mod('nav_menu_locations',array('primary'=>$menu_id,'footer'=>$menu_id));
  }
 }
}add_action('after_switch_theme','al_seed');

/**
 * Retain the existing theme settings after renaming the WordPress theme folder.
 * Keep the legacy option only as a migration source. Never overwrite settings
 * already present in the newly named theme.
 */
function al_migrate_legacy_theme_mods($old_name = '', $old_theme = null){
 if (!($old_theme instanceof WP_Theme) || $old_theme->get_stylesheet() !== 'atlanta-lumina') return;
 $legacy = get_option('theme_mods_atlanta-lumina', array());
 if (!is_array($legacy) || !$legacy) return;
 $current = get_theme_mods();
 if (!is_array($current)) $current = array();
 foreach ($legacy as $key => $value){
  if (!array_key_exists($key, $current) || ($key === 'nav_menu_locations' && empty($current[$key]))){
   set_theme_mod($key, $value);
  }
 }
}
add_action('after_switch_theme', 'al_migrate_legacy_theme_mods', 1, 2);

require_once get_template_directory().'/inc/page-data.php';
require_once get_template_directory().'/inc/navigation.php';
require_once get_template_directory().'/inc/media-import.php';

require_once get_template_directory().'/inc/guides.php';
require_once get_template_directory().'/inc/growth.php';

/** Post-audit non-destructive technical SEO, editorial controls and trust modules. */
require_once get_template_directory().'/inc/seo-integrity.php';
require_once get_template_directory().'/inc/editorial-workflow.php';

/** Scheduled 20-day SEO editorial campaign; original module APIs stay intact. */
require_once get_template_directory().'/inc/campaign-2026-10-22.php';

// Preview safety gate; enable only on a separately configured, authorized installation.
require_once __DIR__ . '/inc/portfolio-release-guard.php';
