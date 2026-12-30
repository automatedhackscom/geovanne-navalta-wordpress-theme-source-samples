<?php
if (!defined('ABSPATH'))exit;
function cla_has_seo_plugin(){ return defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') || defined('SLIM_SEO_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION'); }
function cla_seo_active(){ return cla_opt('seo_enabled','1')==='1' && !cla_has_seo_plugin(); }
function cla_meta_description(){
 if(is_front_page())return cla_opt('home_meta','Explore Christmas light installation in Atlanta, GA. Residential and commercial holiday lighting design, installation, seasonal maintenance and takedown. Request an estimate.');
 if(is_singular()) {
  $excerpt=get_post_field('post_excerpt',get_queried_object_id());
  $body=$excerpt?:get_post_field('post_content',get_queried_object_id());
  return wp_trim_words(wp_strip_all_tags(strip_shortcodes($body)),26,'…')?:get_the_title(get_queried_object_id()).' | Atlanta Lighting Demo';
 }
 if(is_search())return 'Search services, holiday lighting tips, and pages at Atlanta Lighting Demo.';
 return 'Explore services, projects, tips, and seasonal Christmas light installation around Atlanta, Georgia.';
}
add_action('wp_head',function () {
 if(!cla_seo_active()||is_admin()||is_404())return;
 $desc=cla_meta_description();
 $title=wp_get_document_title();
 $url=is_front_page()?home_url('/'): (is_singular()?get_permalink():(is_search()?get_search_link():get_pagenum_link()));
 echo "\n<!-- Atlanta Lights built-in SEO: disables when a recognized SEO plugin is active -->\n";
 if(!is_singular())echo '<link rel="canonical" href="'.esc_url($url).'">' . "\n";
 echo '<meta name="description" content="'.esc_attr($desc).'">' . "\n";
 echo '<meta property="og:type" content="'.(is_singular('post')?'article':'website').'">' . "\n";
 echo '<meta property="og:locale" content="en_US">' . "\n";
 echo '<meta property="og:site_name" content="'.esc_attr(get_bloginfo('name')).'">' . "\n";
 echo '<meta property="og:title" content="'.esc_attr($title).'">' . "\n";
 echo '<meta property="og:description" content="'.esc_attr($desc).'">' . "\n";
 echo '<meta property="og:url" content="'.esc_url($url).'">' . "\n";
 $image=is_singular() && has_post_thumbnail()?get_the_post_thumbnail_url(get_queried_object_id(),'large'):cla_photo('hero-house','hero-house');
 if($image){ echo '<meta property="og:image" content="'.esc_url($image).'">' . "\n"; }
 echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
 $schemas=[];$business_name=cla_opt('business_name','Atlanta Lighting Demo');
 $site_id=home_url('/#business');
 $business=['@type'=>'LocalBusiness','@id'=>$site_id,'name'=>$business_name,'url'=>home_url('/'),'description'=>cla_meta_description(),'image'=>$image,'priceRange'=>'Contact for estimate',
  'address'=>['@type'=>'PostalAddress','addressLocality'=>cla_opt('city','Atlanta'),'addressRegion'=>cla_opt('state','GA'),'addressCountry'=>'US']];
 if(cla_opt('address'))$business['address']['streetAddress']=cla_opt('address');
 if(cla_opt('zip'))$business['address']['postalCode']=cla_opt('zip');
 if(cla_opt('phone'))$business['telephone']=cla_opt('phone');
 if(cla_opt('email'))$business['email']=cla_opt('email');
 $same_as=[];foreach(['facebook','instagram','pinterest','youtube'] as $key)if(cla_opt($key))$same_as[]=cla_opt($key);
 if($same_as)$business['sameAs']=$same_as;
 $business['areaServed']=array_map(static function($s){return ['@type'=>'Place','name'=>$s.', Georgia'];},cla_areas());
 $schemas[]=$business;
 $schemas[]=['@type'=>'WebSite','@id'=>home_url('/#website'),'url'=>home_url('/'),'name'=>$business_name,'publisher'=>['@id'=>$site_id], 'potentialAction'=>['@type'=>'SearchAction','target'=>home_url('/?s={search_term_string}'),'query-input'=>'required name=search_term_string']];
 if(is_page()){
    foreach(cla_services() as $s)if(is_page($s['slug'])){ $schemas[]=['@type'=>'Service','name'=>$s['title'],'description'=>$s['desc'],'url'=>get_permalink(),'provider'=>['@id'=>$site_id],'areaServed'=>['@type'=>'Place','name'=>'Atlanta, Georgia']];break; }
 }
 if(!is_front_page()) {
  $breadcrumbs=[['@type'=>'ListItem','position'=>1,'name'=>'Home','item'=>home_url('/')]];
  if(is_singular()){
    $anc=is_page()?array_reverse(get_post_ancestors(get_queried_object_id())):[];
    foreach($anc as $parent){$breadcrumbs[]=['@type'=>'ListItem','position'=>count($breadcrumbs)+1,'name'=>get_the_title($parent),'item'=>get_permalink($parent)];}
    $breadcrumbs[]=['@type'=>'ListItem','position'=>count($breadcrumbs)+1,'name'=>get_the_title(),'item'=>get_permalink()];
  }else $breadcrumbs[]=['@type'=>'ListItem','position'=>2,'name'=>$title,'item'=>$url];
  $schemas[]=['@type'=>'BreadcrumbList','itemListElement'=>$breadcrumbs];
 }
 $json=wp_json_encode(['@context'=>'https://schema.org','@graph'=>$schemas],JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
 if($json)echo '<script type="application/ld+json">'.$json.'</script>' . "\n";
},5);
add_filter('wp_robots',function($robots){if(is_search()||is_404())$robots['noindex']=true; $robots['max-image-preview']='large';return $robots;});
