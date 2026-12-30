<?php
/** Audited SEO fallbacks. WordPress and installed SEO plugins retain primary ownership. */
if (!defined('ABSPATH')) exit;

function al_seo_country($value) {
    $value=strtoupper(trim((string) $value));
    return preg_match('/^[A-Z]{2}$/',$value) ? $value : 'US';
}
function al_seo_business_model($value) {
    return in_array($value,array('unconfirmed','installer','referral','information'),true) ? $value : 'unconfirmed';
}
function al_seo_clean_social($value) {
    $valid=array();
    foreach(preg_split('/\r\n|\r|\n/',(string)$value) as $line) {
        $url=esc_url_raw(trim($line),array('http','https'));
        if ($url && wp_http_validate_url($url)) $valid[]=$url;
    }
    return implode("\n",array_slice(array_unique($valid),0,12));
}
function al_seo_same_as() {
    $raw=al_opt('same_as','');
    return array_values(array_filter(explode("\n",al_seo_clean_social($raw))));
}

/** Detect popular SEO owners via active plugin slugs, constants and classes. */
function al_seo_plugin_owns_head() {
    $known=array(
        'wordpress-seo/wp-seo.php','wordpress-seo-premium/wp-seo-premium.php',
        'seo-by-rank-math/rank-math.php','seo-by-rank-math-pro/rank-math-pro.php',
        'all-in-one-seo-pack/all_in_one_seo_pack.php','wp-seopress/seopress.php',
        'wp-seopress-pro/seopress-pro.php','autodescription/autodescription.php',
        'slim-seo/slim-seo.php','squirrly-seo/squirrly.php','smartcrawl-seo/wpmu-dev-seo.php',
        'seo-framework/seo-framework.php','wp-meta-seo/wp-meta-seo.php',
    );
    $active=(array)get_option('active_plugins',array());
    if (is_multisite()) $active=array_merge($active,array_keys((array)get_site_option('active_sitewide_plugins',array())));
    $detected=(bool)array_intersect($known,$active);
    $detected=$detected || (bool)al_opt('external_seo_owner',false) || defined('WPSEO_VERSION') || defined('RANK_MATH_VERSION') || defined('AIOSEO_VERSION') || defined('SEOPRESS_VERSION') || defined('THE_SEO_FRAMEWORK_VERSION') || class_exists('SlimSEO\\Plugin',false);
    // Custom installations can opt out of theme metadata and graph with a filter.
    return (bool)apply_filters('al_seo_plugin_owns_head',$detected);
}

function al_seo_editorial_description() {
    if (is_search() || is_404() || is_paged()) return '';
    $id=get_queried_object_id();
    if (is_singular() && $id) {
        $custom=trim((string)get_post_meta($id,'_al_meta_description',true));
        if ($custom) return wp_trim_words(wp_strip_all_tags($custom),28,'');
        $post=get_post($id);
        if ($post) {
            $source=has_excerpt($post) ? $post->post_excerpt : $post->post_content;
            $source=strip_shortcodes((string)$source);
            $description=trim(wp_trim_words(wp_strip_all_tags($source),25,''));
            return $description;
        }
    }
    if (is_category() || is_tag() || is_tax()) {
        $description=wp_strip_all_tags(term_description());
        return $description ? trim(wp_trim_words($description,25,'')) : '';
    }
    if (is_home() && !is_front_page()) return 'Atlanta holiday lighting design ideas, installation planning resources and practical guides for residential and commercial properties.';
    return '';
}

function al_seo_current_title() {
    $map=al_growth_seo_map();$slug=al_growth_current_slug();
    if (isset($map[$slug])) return $map[$slug][0];
    return wp_get_document_title();
}
function al_seo_current_description() {
    $map=al_growth_seo_map();$slug=al_growth_current_slug();
    return isset($map[$slug]) ? $map[$slug][1] : al_seo_editorial_description();
}
function al_seo_image_url() {
    if (is_singular() && has_post_thumbnail()) {
        $url=get_the_post_thumbnail_url(get_queried_object_id(),'large');
        if ($url) return $url;
    }
    $key=function_exists('al_page_media_key') ? al_page_media_key() : '';
    if (!$key && is_front_page()) $key='modern-farmhouse';
    if ($key) {
        $id=al_media_lookup($key);
        if ($id) {
            $url=wp_get_attachment_image_url($id,'large');
            if ($url) return $url;
        }
    }
    // PNG works across social crawlers; SVG illustrations remain visual-only fallbacks.
    return get_template_directory_uri().'/assets/img/social-preview.png';
}
function al_seo_social_meta() {
    if (is_admin() || al_seo_plugin_owns_head() || is_search() || is_404()) return;
    $title=al_seo_current_title();$desc=al_seo_current_description();
    $url=is_singular() ? get_permalink() : (is_front_page() ? home_url('/') : get_pagenum_link());
    $image=al_seo_image_url();
    $tags=array(
      'og:type'=>is_singular('post')?'article':'website',
      'og:site_name'=>get_bloginfo('name'),
      'og:title'=>$title,
      'og:description'=>$desc,
      'og:url'=>$url,
      'og:image'=>$image,
      'twitter:card'=>'summary_large_image',
      'twitter:title'=>$title,
      'twitter:description'=>$desc,
      'twitter:image'=>$image,
    );
    foreach($tags as $name=>$value) if ($value !== '') {
      $attr=strpos($name,'og:')===0 ? 'property' : 'name';
      echo '<meta '.$attr.'="'.esc_attr($name).'" content="'.esc_attr($value).'">' . "\n";
    }
}
add_action('wp_head','al_seo_social_meta',8);

/** Do not produce two canonical tags: WordPress core owns singular canonicals. */
function al_seo_search_robots($robots) {
    if (is_search()) { $robots['noindex']=true; unset($robots['index']); }
    return $robots;
}
add_filter('wp_robots','al_seo_search_robots',10);

/** Fix internal source-editor URLs when WordPress is installed below the domain root. */
function al_seo_known_slugs() {
    $slugs=array_keys(al_page_data());
    $slugs=array_merge($slugs,array_keys(al_growth_guides()));
    return array_unique($slugs);
}
function al_seo_normalize_internal_anchors($content) {
    if (is_admin() || !is_string($content) || strpos($content,'href=')===false) return $content;
    foreach(al_seo_known_slugs() as $slug) {
        $old='/'.trim($slug,'/').'/';
        $url=esc_url(home_url($old));
        $content=str_replace('href="'.$old.'"','href="'.$url.'"',$content);
        $content=str_replace("href='".$old."'","href='".$url."'",$content);
    }
    return $content;
}
add_filter('the_content','al_seo_normalize_internal_anchors',99);

/** Admin-verified operator model, without asserting unprovided facts. */
function al_seo_operator_disclosure($style='band') {
    $model=al_opt('business_model','unconfirmed');
    $operator=trim((string)al_opt('operator_name',''));
    if ($model==='installer' && $operator) $message='Services are described by '.esc_html($operator).'. Verify the project scope and current availability before booking.';
    elseif ($model==='referral' && $operator) $message=esc_html($operator).' operates this website as a lead/referral intermediary. The actual installation provider, terms and availability must be confirmed before any agreement.';
    elseif ($model==='information' && $operator) $message=esc_html($operator).' publishes planning information. Contact the website to clarify whether project fulfillment or referrals are currently offered.';
    else $message='This website offers Atlanta holiday lighting planning information and an estimate inquiry form. The operating company, fulfillment provider and location coverage should be confirmed before any agreement.';
    $class=$style==='inline'?' inline':'';
    echo '<div class="al-operator-disclosure'.$class.'"><div class="'.($style==='inline'?'':'container').'"><p><strong>Who handles your request?</strong> '.$message.'</p></div></div>';
}

/** Optional, properly attributed reading pathway for actual blog posts. */
function al_seo_article_resources() {
    return '<nav class="growth-guide-links" aria-label="Related planning guides"><h2>Related Atlanta holiday lighting resources</h2><ul>'
      .'<li><a href="'.esc_url(home_url('/atlanta-christmas-light-installation-cost/')).'">Installation cost considerations</a></li>'
      .'<li><a href="'.esc_url(home_url('/christmas-light-installation-booking-guide/')).'">Booking and timing guide</a></li>'
      .'</ul></nav>';
}

/** Custom metadata overrides are opt-out when an unrecognized SEO plugin controls the head. */
function al_seo_customizer_ownership($wp) {
 $wp->add_section('al_seo_control',array('title'=>'SEO Metadata Ownership','priority'=>33,'description'=>'If a plugin not automatically recognized by this theme emits titles, descriptions, JSON-LD or social tags, switch ownership to the plugin to avoid duplicates.'));
 $wp->add_setting('al_external_seo_owner',array('default'=>false,'sanitize_callback'=>'wp_validate_boolean'));
 $wp->add_control('al_external_seo_owner',array('section'=>'al_seo_control','label'=>'External SEO plugin owns the metadata and JSON-LD (disable theme fallbacks)','type'=>'checkbox'));
}
add_action('customize_register','al_seo_customizer_ownership');

/** Site icon is always available on first install; manually selected WordPress icon takes precedence. */
function al_seo_fallback_site_icon() {
 if (has_site_icon()) return;
 $icon=al_media_fallback_url('favicon');
 if ($icon) echo '<link rel="icon" href="'.esc_url($icon).'" type="image/png" sizes="512x512">' . "\n";
}
add_action('wp_head','al_seo_fallback_site_icon',7);
