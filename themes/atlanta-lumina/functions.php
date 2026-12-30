<?php
if (!defined('ABSPATH')) exit;
define('AL_VERSION','1.2.2');
function al_setup(){
 load_theme_textdomain('atlanta-lumina',get_template_directory().'/languages');
 add_theme_support('title-tag'); add_theme_support('post-thumbnails');add_theme_support('automatic-feed-links');add_theme_support('responsive-embeds');add_theme_support('html5',array('search-form','comment-form','comment-list','gallery','caption','style','script'));
 add_theme_support('custom-logo',array('height'=>120,'width'=>360,'flex-height'=>true,'flex-width'=>true));
 register_nav_menus(array('primary'=>'Main Navigation','footer'=>'Footer Navigation'));
}add_action('after_setup_theme','al_setup');
function al_assets(){wp_enqueue_style('al-fonts','https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Outfit:wght@400;500;600;700;800;900&display=swap',array(),null);wp_enqueue_style('al-main',get_template_directory_uri().'/assets/css/main.css',array(),AL_VERSION);wp_enqueue_script('al-main',get_template_directory_uri().'/assets/js/main.js',array(),AL_VERSION,true);}add_action('wp_enqueue_scripts','al_assets');
function al_opt($key,$default=''){return get_theme_mod('al_'.$key,$default);}
function al_phone(){return al_opt('phone','');}
function al_tel(){return preg_replace('/[^+0-9]/','',al_phone());}
function al_cta($text='Get a Free Estimate',$class='btn btn-primary'){return '<a class="'.esc_attr($class).'" href="'.esc_url(home_url('/contact/')).'">'.esc_html($text).' <span aria-hidden="true">↗</span></a>';}
function al_customizer($wp){
 $wp->add_section('al_business',array('title'=>'Atlanta Lumina Business Details','priority'=>30));
 foreach(array('phone'=>array('Phone Number','sanitize_text_field'),'email'=>array('Business Email','sanitize_email'),'address'=>array('Business Address (optional)','sanitize_text_field'),'hours'=>array('Business Hours (optional)','sanitize_text_field')) as $id=>$data){$wp->add_setting('al_'.$id,array('default'=>'','sanitize_callback'=>$data[1]));$wp->add_control('al_'.$id,array('label'=>$data[0],'section'=>'al_business','type'=>'text'));}
}add_action('customize_register','al_customizer');
function al_breadcrumbs(){if(is_front_page())return;echo '<nav class="breadcrumbs" aria-label="Breadcrumb"><a href="'.esc_url(home_url('/')).'">Home</a><span> / </span><span>'.esc_html(is_singular()?get_the_title():(is_search()?'Search':'Journal')).'</span></nav>';}
function al_schema(){
 if(is_admin())return;
 $graph=array(array('@type'=>'WebSite','@id'=>home_url('/').'#website','url'=>home_url('/'),'name'=>get_bloginfo('name'),'inLanguage'=>'en-US'),array('@type'=>'HomeAndConstructionBusiness','@id'=>home_url('/').'#business','name'=>get_bloginfo('name'),'url'=>home_url('/'),'description'=>'Residential and commercial holiday lighting design, installation, maintenance, and removal in Metro Atlanta.','areaServed'=>array_map(function($n){return array('@type'=>'City','name'=>$n);},array('Atlanta','Sandy Springs','Buckhead','Brookhaven','Decatur','Dunwoody','Roswell','Alpharetta','Marietta','Smyrna','Vinings'))));
 if(al_phone())$graph[1]['telephone']=al_phone();if(al_opt('email'))$graph[1]['email']=al_opt('email');
 if(is_page('faqs')){$q=array();foreach(al_faqs() as $item)$q[]=array('@type'=>'Question','name'=>$item[0],'acceptedAnswer'=>array('@type'=>'Answer','text'=>$item[1]));$graph[]=array('@type'=>'FAQPage','mainEntity'=>$q);}
 if(is_singular() && !is_front_page())$graph[]=array('@type'=>'BreadcrumbList','itemListElement'=>array(array('@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>home_url('/')),array('@type'=>'ListItem','position'=>2,'name'=>get_the_title(),'item'=>get_permalink())));
 echo '<script type="application/ld+json">'.wp_json_encode(array('@context'=>'https://schema.org','@graph'=>$graph),JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE).'</script>';
}add_action('wp_head','al_schema',20);
function al_faqs(){return array(
 array('What is included in a holiday light installation?','Projects can include a design consultation, roofline and landscape lighting, professional installation, troubleshooting during the display period, removal, and organized storage options. Your written estimate should specify the exact services included.'),
 array('Do you install lights on both homes and businesses?','Yes. Residential displays and commercial lighting have different needs, including site access, visibility, electrical planning, and scheduling. Share photos and your goals to help scope the project.'),
 array('How early should I schedule Christmas light installation?','Planning in late summer or early fall provides more flexibility for design and installation dates. Availability becomes more limited as the holiday season approaches.'),
 array('Can I choose warm white or multicolor lights?','Yes. Warm white, classic color, and tailored combinations can each produce a distinctive look. Discuss preferred colors and design details during your estimate.'),
 array('Is removal included?','Removal is commonly offered, but the exact agreement depends on the project. Confirm the removal date, handling of materials, and storage expectations before work begins.'),
 array('Which parts of Metro Atlanta do you serve?','The service area focuses on Atlanta and nearby communities, including Sandy Springs, Brookhaven, Decatur, Roswell, Alpharetta, Marietta, Dunwoody, Smyrna, Buckhead, and Vinings. Contact us to confirm availability at your address.'),
 array('Do I need to be home for the installation?','That depends on access, the electrical setup, and the final installation plan. Confirm whether someone needs to be present before your appointment.'),
 array('How much does professional holiday lighting cost?','Pricing varies with roofline length, building height, access, design complexity, fixture selection, and ongoing service. An individualized estimate is the most reliable way to understand project costs.')
 );}
function al_handle_lead(){
 if(!isset($_POST['al_nonce'])||!wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['al_nonce'])),'al_lead'))wp_die('Security check failed.',403);
 $name=sanitize_text_field(wp_unslash($_POST['name']??''));$email=sanitize_email(wp_unslash($_POST['email']??''));$phone=sanitize_text_field(wp_unslash($_POST['phone']??''));$service=sanitize_text_field(wp_unslash($_POST['service']??''));$message=sanitize_textarea_field(wp_unslash($_POST['message']??''));
 if(!empty($_POST['website'])||!$name||!is_email($email)||!$message){wp_safe_redirect(add_query_arg('estimate','invalid',home_url('/contact/')));exit;}
 $to=al_opt('email',get_option('admin_email'));if(!is_email($to))$to=get_option('admin_email');
 $body="New estimate inquiry\nName: $name\nEmail: $email\nPhone: $phone\nService: $service\n\n$message";
 $sent=wp_mail($to,'New lighting estimate request: '.$name,$body,array('Reply-To: '.$email));
 wp_safe_redirect(add_query_arg('estimate',$sent?'sent':'error',home_url('/contact/')));exit;
}add_action('admin_post_nopriv_al_lead','al_handle_lead');add_action('admin_post_al_lead','al_handle_lead');
function al_form(){ob_start();?>
<form class="estimate-form" action="<?php echo esc_url(admin_url('admin-post.php'));?>" method="post">
 <input type="hidden" name="action" value="al_lead"><?php wp_nonce_field('al_lead','al_nonce');?>
 <div class="hide-honey" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
 <div class="form-grid"><label>Full name <input name="name" required maxlength="100" autocomplete="name" placeholder="Your name"></label><label>Email address <input type="email" name="email" required maxlength="160" autocomplete="email" placeholder="you@example.com"></label></div>
 <div class="form-grid"><label>Phone number <input type="tel" name="phone" maxlength="30" autocomplete="tel" placeholder="(404) 555-0123"></label><label>Service <select name="service"><option>Residential holiday lighting</option><option>Commercial holiday lighting</option><option>Permanent outdoor lighting</option><option>Maintenance or removal</option><option>Other / not sure</option></select></label></div>
 <label>Tell us about your project <textarea name="message" required maxlength="4000" rows="5" placeholder="Location, property type, preferred dates, and what you have in mind..."></textarea></label>
 <button class="btn btn-primary" type="submit">Send My Request <span aria-hidden="true">↗</span></button><p class="form-note">Your message goes to the website administrator. No obligation to book.</p>
</form><?php return ob_get_clean();}
add_shortcode('atlanta_estimate_form','al_form');
function al_seed(){
 $items=al_page_data();$ids=array();
 foreach($items as $slug=>$record){$existing=get_page_by_path($slug,OBJECT,'page');if($existing){$ids[$slug]=$existing->ID;continue;}$id=wp_insert_post(array('post_title'=>$record[0],'post_name'=>$slug,'post_content'=>$record[1],'post_status'=>'publish','post_type'=>'page','post_author'=>get_current_user_id()));if(!is_wp_error($id))$ids[$slug]=$id;}
 if(isset($ids['home']) && get_option('show_on_front')!=='page'){update_option('show_on_front','page');update_option('page_on_front',$ids['home']);}
 if(!get_theme_mod('nav_menu_locations')){
  $menu=wp_get_nav_menu_object('Atlanta Lumina Main');if(!$menu)$menu=wp_create_nav_menu('Atlanta Lumina Main');$menu_id=is_object($menu)?$menu->term_id:$menu;
  if($menu_id&&!is_wp_error($menu_id)){
   $existing=wp_get_nav_menu_items($menu_id);
   if(!$existing) al_nav_seed_items($menu_id, $ids);
   set_theme_mod('nav_menu_locations',array('primary'=>$menu_id,'footer'=>$menu_id));
  }
 }
}add_action('after_switch_theme','al_seed');
require_once get_template_directory().'/inc/page-data.php';
require_once get_template_directory().'/inc/navigation.php';
require_once get_template_directory().'/inc/media-import.php';
