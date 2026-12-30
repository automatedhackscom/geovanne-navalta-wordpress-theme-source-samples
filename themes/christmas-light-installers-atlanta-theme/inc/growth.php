<?php
/** Report-led content, SEO, owner-configured measurement and honest service claims. */
if (!defined('ABSPATH')) exit;

function al_growth_customizer($wp) {
    $wp->add_section('al_growth', array('title'=>'Atlanta Growth & Lead Measurement','priority'=>31,'description'=>'Leave IDs blank until configured and tested. Existing GTM, analytics and SEO plugins should be checked to avoid duplicate events. Only list independently confirmed service areas.'));
    $settings = array(
      'verified_areas'=>array('Approved service cities / neighborhoods (comma separated; leave blank until owner verifies)','sanitize_text_field'),
      'gtm_id'=>array('Google Tag Manager container ID (; optional)','al_growth_clean_gtm'),
      'ga4_id'=>array('Direct GA4 measurement ID (G-XXXX; used only without GTM)','al_growth_clean_ga4'),
      'ads_id'=>array('Google Ads tag ID (; optional, no auto spend)','al_growth_clean_ads'),
      'ads_label'=>array('Verified Google Ads lead conversion label (only for actual form success)','al_growth_clean_label'),
    );
    foreach ($settings as $key=>$data) {
      $wp->add_setting('al_'.$key,array('default'=>'','sanitize_callback'=>$data[1]));
      $wp->add_control('al_'.$key,array('label'=>$data[0],'section'=>'al_growth','type'=>'text'));
    }
}
function al_growth_clean_gtm($value) { $value = strtoupper(trim((string)$value)); return preg_match('/^GTM-[A-Z0-9]+$/',$value) ? $value : ''; }
function al_growth_clean_ga4($value) { $value = strtoupper(trim((string)$value)); return preg_match('/^G-[A-Z0-9]+$/',$value) ? $value : ''; }
function al_growth_clean_ads($value) { $value = strtoupper(trim((string)$value)); return preg_match('/^AW-\d+$/',$value) ? $value : ''; }
function al_growth_clean_label($value) { $value = trim((string)$value); return preg_match('/^[a-zA-Z0-9_-]{2,90}$/',$value) ? $value : ''; }
add_action('customize_register','al_growth_customizer');

function al_growth_verified_areas() {
    $raw = trim((string) al_opt('verified_areas',''));
    if (!$raw) return array();
    return array_slice(array_values(array_unique(array_filter(array_map('trim', explode(',', $raw))))),0,30);
}

function al_growth_seo_map() {
  return array(
    'home'=>array('Christmas Light Installation Atlanta, GA | Free Estimate','Explore Atlanta Christmas light installation for homes and commercial properties. Plan your holiday display and request a project-specific estimate.'),
    'residential-christmas-lights'=>array('Residential Christmas Lights Atlanta | Rooflines & Trees','Plan residential Christmas light installation in Atlanta, including roofline, porch and tree lighting options, cost factors and a tailored estimate.'),
    'commercial-holiday-lighting'=>array('Commercial Holiday Lighting Atlanta | Businesses & HOAs','Plan Christmas and holiday lighting for Atlanta retail, offices, hospitality properties and shared spaces. Explore site requirements and request an estimate.'),
    'permanent-outdoor-lighting'=>array('Permanent Outdoor Lighting Atlanta | Explore Installation Options','Learn how permanent outdoor architectural lighting is planned in Atlanta, including fixtures, control options, maintenance and local service availability.'),
    'service-areas'=>array('Christmas Light Installation Areas Near Atlanta | Coverage','Explore Atlanta and surrounding community lighting options. Confirm service availability for your property address before requesting a quote.'),
    'contact'=>array('Request a Christmas Light Installation Estimate in Atlanta, GA','Request a project-specific holiday lighting estimate. Tell us your property city, lighting service and preferred installation timeframe.'),
    'installation-process'=>array('Christmas Light Installation Process | Atlanta, GA','Learn how holiday lighting projects are planned, estimated, prepared, installed and removed in the Atlanta area.'),
    'faqs'=>array('Atlanta Christmas Light Installation FAQs','Answers to common questions about Christmas light installation, scheduling, pricing factors, maintenance and service areas near Atlanta.'),
    'about'=>array('About Christmas Light Installers Atlanta | Planning & Quotes','Explore the design-focused approach behind Christmas Light Installers Atlanta and learn how to start your project-specific estimate.'),
    'privacy-policy'=>array('Privacy Policy | Christmas Light Installers Atlanta','Read how Christmas Light Installers Atlanta handles estimate request details, contact information, and website privacy practices.'),
    'atlanta-christmas-light-installation-cost'=>array('Christmas Light Installation Cost in Atlanta','Explore Christmas light installation pricing factors in Atlanta, compare scopes and learn what to ask before requesting an accurate quote.'),
    'roofline-vs-tree-wrapping-holiday-lights'=>array('Roofline vs. Tree Wrapping Lights | Atlanta','Compare roofline lights and tree-wrapping for holiday displays, with design, electrical, access and planning questions.'),
    'commercial-holiday-lighting-checklist'=>array('Commercial Holiday Lighting Checklist | Atlanta Business Planning','A practical holiday lighting planning checklist for Atlanta offices, restaurants, retail locations and community properties.'),
    'christmas-light-installation-booking-guide'=>array('When to Book Christmas Lights in Atlanta','Find out what to prepare before scheduling Atlanta holiday lights and which timing, maintenance and removal questions to ask.'),
  );
}
function al_growth_seo_plugin() {
    return al_seo_plugin_owns_head();
}
function al_growth_current_slug() {
    return is_front_page() ? 'home' : (is_page() ? (string) get_post_field('post_name', get_queried_object_id()) : '');
}
function al_growth_title($parts) {
    if (al_growth_seo_plugin()) return $parts;
    $map=al_growth_seo_map(); $slug=al_growth_current_slug();
    if (isset($map[$slug])) $parts['title']=$map[$slug][0];
    if (isset($map[$slug])) { unset($parts['site']); unset($parts['tagline']); }
    return $parts;
}
add_filter('document_title_parts','al_growth_title',20);
function al_growth_meta() {
    if (al_growth_seo_plugin()) return;
    $map=al_growth_seo_map(); $slug=al_growth_current_slug();
    $description=isset($map[$slug]) ? $map[$slug][1] : al_seo_editorial_description();
    if (!$description) return;
    echo '<meta name="description" content="'.esc_attr($description).'">' . "\n";
}
add_action('wp_head','al_growth_meta',3);

function al_growth_guide_links() {
  $items=array(
   'atlanta-christmas-light-installation-cost'=>'Atlanta installation cost factors',
   'roofline-vs-tree-wrapping-holiday-lights'=>'Roofline vs. tree-wrapping ideas',
   'commercial-holiday-lighting-checklist'=>'Commercial planning checklist',
   'christmas-light-installation-booking-guide'=>'When to plan installation',
  );
  $html='<nav class="growth-guide-links" aria-label="Helpful holiday lighting planning guides"><h2>Plan with confidence</h2><ul>';
  foreach ($items as $slug=>$label) $html.='<li><a href="'.esc_url(home_url('/'.$slug.'/')).'">'.esc_html($label).' <span aria-hidden="true">↗</span></a></li>';
  return $html.'</ul></nav>';
}

/** Template-rendered additions also apply to pre-existing WP pages whose stored DB content is not reseeded. */
function al_growth_page_modules($content) {
    if (!is_page() || !is_main_query() || !in_the_loop() || !is_singular('page')) return $content;
    $slug=al_growth_current_slug();
    if (strpos($content,'<!-- al-growth-v130 -->') !== false) return $content;
    $blocks=array(
      'residential-christmas-lights'=><<<'HTML'
<section class="growth-module" aria-label="Atlanta residential installation planning"><h2>Residential Christmas Light Installation in Atlanta, GA</h2><p>Looking for roofline Christmas light hanging, outdoor Christmas lights or a complete residential holiday display? Share the exact Atlanta-area property address, preferred style and any challenging access conditions. A responsible quote should identify which roof sections, trees and landscape zones are included rather than promising a fixed package for every home.</p><h3>Planning your residential display</h3><ul><li><strong>Roofline:</strong> Define eaves, dormers, gables and high-access areas before design approval.</li><li><strong>Trees and landscape:</strong> Pick the focal trees, safe routing and maintenance access.</li><li><strong>Materials and seasonal care:</strong> Confirm light ownership, troubleshooting, removal and storage in writing.</li><li><strong>Timing:</strong> Provide preferred dates, but confirm actual crew availability before assuming an appointment.</li></ul><p>For a better comparison of service estimates, read <a href="/atlanta-christmas-light-installation-cost/">what affects Atlanta Christmas light installation costs</a> and our <a href="/roofline-vs-tree-wrapping-holiday-lights/">roofline and tree-lighting guide</a>. <a href="/contact/">Request a residential quote with your property details</a>.</p></section>
HTML,
      'commercial-holiday-lighting'=><<<'HTML'
<section class="growth-module" aria-label="Commercial lighting quote requirements"><h2>Commercial Christmas Light Installation for Atlanta Properties</h2><p>Holiday lighting for retail storefronts, restaurants, offices, hotels and HOA common areas requires more than a seasonal design idea. A commercial inquiry should document decision-makers, pedestrian and vehicle access, permitted installation hours, electrical responsibility, signage clearances and planned removal.</p><h3>Before requesting a commercial estimate</h3><ul><li>List all locations and property types included in the proposed work.</li><li>Confirm property-owner or HOA approvals, building restrictions and access windows.</li><li>Request written confirmation of any required credentials and insurance documentation rather than relying on advertising claims.</li><li>Set expectations for maintenance contact, removal, operational disruptions and site handoff.</li></ul><p>Use the <a href="/commercial-holiday-lighting-checklist/">commercial holiday lighting checklist</a> before approval. Review <a href="/installation-process/">how installation planning works</a> or <a href="/contact/">submit commercial project details</a>.</p></section>
HTML,
      'permanent-outdoor-lighting'=><<<'HTML'
<section class="growth-module" aria-label="Permanent lighting availability and specifications"><h2>Permanent Outdoor Lighting: What to Verify First</h2><p>Permanent exterior lighting is different from temporary Christmas light hanging. Before any agreement, confirm whether permanent systems are currently supplied and installed in your service area. Product brand, fixture type, controller compatibility, app functions, support, electrical work, system warranty and replacement-part availability must be specified by the actual provider.</p><p>Site assessment should account for roofline integration, fixture visibility in daylight, power routing and future access for repairs. No specific brand, permanent-lighting warranty or crew capability is guaranteed by this general guide. <a href="/contact/">Ask whether a permanent lighting project can be quoted</a>, or compare <a href="/residential-christmas-lights/">seasonal residential Christmas lights</a>.</p></section>
HTML,
      'service-areas'=><<<'HTML'
<section class="growth-module" aria-label="Service coverage confirmation"><h2>Confirm Your Atlanta-Area Christmas Light Installation Address</h2><p>This site discusses lighting possibilities in Atlanta, Buckhead, Brookhaven, Sandy Springs, Decatur, Dunwoody, Roswell, Alpharetta, Marietta, Smyrna and Vinings. Mentioning a location does not guarantee that a crew accepts every property there. Share your city and ZIP code to verify current travel limits, service availability and installation timing before scheduling or paying.</p><p>Area-specific keyword demand and capacity must be verified independently before broader advertising. We do not publish duplicate neighborhood pages or imply that concept images show completed work in each city. <a href="/contact/">Check coverage for your exact location</a>.</p></section>
HTML,
      'contact'=><<<'HTML'
<section class="growth-module" aria-label="Estimate request information"><h2>Request an Atlanta Christmas Light Installation Estimate</h2><p>Whether you found us while searching for Christmas light installers in Atlanta or holiday lighting services near you, describe the actual property and lighting work you are considering. A submitted request begins the estimate process; it does not reserve an installation date. Pricing, confirmed coverage and available service options require individual review.</p><p>For preparation, see <a href="/atlanta-christmas-light-installation-cost/">what shapes an estimate</a> and <a href="/christmas-light-installation-booking-guide/">when to plan</a>.</p></section>
HTML,
      'installation-process'=><<<'HTML'
<section class="growth-module"><h2>Helpful Steps Before Your Estimate</h2><p>Provide your service type, property city and ZIP, daytime exterior photos when available, preferred installation window and design priorities. For businesses, describe any HOA, landlord or management approvals. An inquiry is not a confirmed appointment and site-specific details must be agreed in writing.</p><p>Review our <a href="/commercial-holiday-lighting-checklist/">commercial site checklist</a> or <a href="/christmas-light-installation-booking-guide/">booking timeline guide</a> before <a href="/contact/">requesting an estimate</a>.</p></section>
HTML,
      'privacy-policy'=><<<'HTML'
<section class="growth-module"><h2>Lead Inbox and optional analytics</h2><p>Estimate submissions are stored privately in the WordPress administrator-only Lead Inbox along with the contact details, property city, service, requested timing, message and any campaign attribution parameters supplied by your browser. The website may also attempt an email notification. The website operator is responsible for reviewing the retention period, handling access/deletion requests and verifying its privacy policy and applicable laws.</p><p>Analytics or ad tracking tags configured in this theme are not loaded unless you choose optional analytics cookies in the website preferences. You can revisit this choice using the footer link. If you decline, your estimate form still works.</p></section>
HTML,
    );
    if (isset($blocks[$slug])) $content .= "\n<!-- al-growth-v130 -->\n".$blocks[$slug];
    if (in_array($slug, array('residential-christmas-lights','commercial-holiday-lighting','installation-process','faqs','about'),true)) $content.=al_growth_guide_links();
    return $content;
}
add_filter('the_content','al_growth_page_modules',25);

function al_growth_concept_image($type, $above_fold = false) {
    $filenames=array('commercial'=>'commercial-lighting-concept.svg', 'permanent'=>'permanent-lighting-concept.svg');
    $alts=array('commercial'=>'Illustrated Atlanta-style commercial storefront with warm holiday lights at the entrance', 'permanent'=>'Architectural illustration showing a modern building with integrated permanent outdoor accent lighting');
    if (!isset($filenames[$type])) return '';
    return '<img src="'.esc_url(get_template_directory_uri().'/assets/img/'.$filenames[$type]).'" alt="'.esc_attr($alts[$type]).'" width="1000" height="660" loading="'.($above_fold ? 'eager' : 'lazy').'" decoding="async">';
}

function al_growth_enqueue_data() {
    wp_enqueue_script('al-growth',get_template_directory_uri().'/assets/js/growth.js',array('al-main'),AL_VERSION,true);
    $config=array(
      'ajaxUrl'=>admin_url('admin-ajax.php'),
      'gtmId'=>al_growth_clean_gtm(al_opt('gtm_id','')),
      'ga4Id'=>al_growth_clean_ga4(al_opt('ga4_id','')),
      'adsId'=>al_growth_clean_ads(al_opt('ads_id','')),
      'adsLabel'=>al_growth_clean_label(al_opt('ads_label','')),
      'receipt'=>is_page('contact') && isset($_GET['lead_token']) && is_string($_GET['lead_token']) && preg_match('/^[A-Za-z0-9]{32}$/',$_GET['lead_token']) ? sanitize_text_field(wp_unslash($_GET['lead_token'])) : '',
    );
    wp_add_inline_script('al-main','window.alGrowthConfig = '.wp_json_encode($config).';','before');
}
add_action('wp_enqueue_scripts','al_growth_enqueue_data',20);

function al_growth_consent_banner() {
    if (!(al_opt('gtm_id','') || al_opt('ga4_id','') || al_opt('ads_id',''))) return;
    echo '<div class="al-consent-panel" id="al-consent-panel" hidden role="region" aria-label="Optional analytics preferences"><div><strong>Privacy choices</strong><p>Optional analytics help us understand how estimate requests reach this website. Your estimate form works without analytics or advertising cookies. You can change your preference later.</p></div><div class="al-consent-actions"><button type="button" data-consent="reject" class="btn btn-outline">Essential only</button><button type="button" data-consent="accept" class="btn btn-primary">Allow analytics</button></div></div>';
}
add_action('wp_footer','al_growth_consent_banner',8);
function al_growth_footer_privacy_button() {
    if (!(al_opt('gtm_id','') || al_opt('ga4_id','') || al_opt('ads_id',''))) return;
    echo '<button type="button" class="al-privacy-reset" id="al-privacy-reset">Analytics preferences</button>';
}

function al_growth_admin_notice() {
    if (!current_user_can('manage_options') || get_option('al_growth_notice_dismissed')) return;
    if (!empty($_GET['al_growth_dismiss']) && check_admin_referer('al_growth_notice')) {
        update_option('al_growth_notice_dismissed', 1, false); return;
    }
    $url=wp_nonce_url(add_query_arg('al_growth_dismiss',1,admin_url('themes.php')), 'al_growth_notice');
    echo '<div class="notice notice-info is-dismissible"><p><strong>Atlanta Growth v1.4.0:</strong> The quote form now stores inquiries under <a href="'.esc_url(admin_url('edit.php?post_type=al_inquiry')).'">Lead Inbox</a>. Review operator identity, honest service model, business email, approved cities, site imagery, optional GTM/GA4 IDs, privacy policy and SMTP delivery under <a href="'.esc_url(admin_url('customize.php')).'">Customize</a>. Test a real form submission before running ads. <a href="'.esc_url($url).'">Dismiss this reminder</a>.</p></div>';
}
add_action('admin_notices','al_growth_admin_notice');
