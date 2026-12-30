<?php
if (!defined('ABSPATH')) exit;
function cla_services() {
    return [
        ['slug'=>'residential-lighting','title'=>'Residential Lighting','short'=>'Beautiful, custom designs for your home.','desc'=>'Enhance your home with a custom holiday lighting design. Our approach covers design, installation, seasonal care and takedown options.','image'=>'residential','icon'=>'home'],
        ['slug'=>'commercial-lighting','title'=>'Commercial Lighting','short'=>'Professional holiday lighting for businesses.','desc'=>'Welcome customers with carefully planned lighting for offices, retail spaces, restaurants and commercial properties.','image'=>'commercial','icon'=>'building'],
        ['slug'=>'roofline-lighting','title'=>'Roofline Lighting','short'=>'Clean, elegant roofline installations.','desc'=>'Frame your home with balanced roofline lighting that complements your architecture.','image'=>'roofline','icon'=>'roof'],
        ['slug'=>'tree-shrub-lighting','title'=>'Tree & Shrub Lighting','short'=>'Add depth and beauty to your landscape.','desc'=>'Turn trees, hedges and shrubs into a holiday focal point with thoughtfully placed illumination.','image'=>'tree-shrub','icon'=>'tree'],
        ['slug'=>'custom-displays','title'=>'Custom Displays','short'=>'Unique designs for one-of-a-kind spaces.','desc'=>'Bring a personal vision to life with thoughtful seasonal displays and custom lighting concepts.','image'=>'custom-displays','icon'=>'sparkles'],
        ['slug'=>'maintenance-takedown','title'=>'Maintenance & Takedown','short'=>'Keep lights glowing throughout the season.','desc'=>'Ask about mid-season maintenance and post-season removal when planning your display.','image'=>'maintenance','icon'=>'settings'],
    ];
}
function cla_areas() {
    $custom = cla_opt('service_areas');
    if ($custom) { $areas=array_map('trim',preg_split('/[\r\n,]+/', $custom)); return array_values(array_filter($areas)); }
    return ['Atlanta','Buckhead','Alpharetta','Marietta','Roswell','Sandy Springs','Johns Creek','Cumming','Duluth','Peachtree Corners','Suwanee','Woodstock','Kennesaw','East Cobb','Decatur'];
}
function cla_faqs() {
    return [
        ['q'=>'How much does Christmas light installation cost in Atlanta?','a'=>'Pricing depends on the property size, lighting design, roofline complexity, materials, and installation and takedown needs. Request a customized estimate for your property.'],
        ['q'=>'When is the best time to book Christmas lights?','a'=>'Planning in early fall generally gives you more flexibility. October and early November are popular booking periods, so contacting us before peak season is helpful.'],
        ['q'=>'Do you provide commercial Christmas lighting?','a'=>'Commercial lighting can be planned for retail buildings, offices, venues, and other business properties. Describe your property in the estimate request.'],
        ['q'=>'Do you take the lights down and offer storage?','a'=>'Takedown and storage options depend on the service package. Ask about available options when requesting your estimate.'],
        ['q'=>'What areas do you serve?','a'=>'We focus on Atlanta and surrounding areas. Share your property address to confirm service availability.'],
    ];
}
function cla_service_content($s) {
    $copy = [
        'residential-lighting'=>[
            'Planning a welcoming residential holiday display','Residential Christmas light installation starts with your home’s architecture, your landscaping, and the atmosphere you want guests and family to enjoy. A subtle warm-white roofline can highlight the shape of a home, while illuminated trees and shrubs add depth to the front yard. The best result is usually a coordinated design rather than an assortment of unrelated light strands.',
            'What to consider for your home','Roof pitch, entryway height, outdoor electrical access, tree size, and the visibility of walkways can all influence a proposed design. If you prefer classic warm lighting, colorful accents, or a more contemporary look, share examples in your estimate request. Consider whether you also want support during the season and removal afterward.',
            'Ideas for a cohesive design','Start with the roofline, then introduce accents around the porch, selected shrubs, or a prominent tree. Avoid overwhelming small architectural details. For a larger display, combine lighting zones that feel connected from the street.'],
        'commercial-lighting'=>[
            'Seasonal lighting for commercial properties','Holiday lighting can support a welcoming atmosphere outside storefronts, restaurants, offices, hotels, and venues. A commercial plan should make the property visually appealing without interfering with entrances, customer pathways, or day-to-day operations. The right style depends on the building, the audience, and the available installation window.',
            'Considerations for businesses','Discuss access arrangements, signage visibility, public walkways, operating hours, and where lighting can be safely attached. Larger spaces may benefit from coordinated roofline lighting, entrance accents, landscaping illumination, or focal displays. A proposed installation should account for site-specific restrictions and operational needs.',
            'A consistent look across your property','Commercial displays work best when color temperature, spacing, and brightness are intentional. A coordinated concept can highlight a main entrance and carry through surrounding landscape areas without making the property feel cluttered.'],
        'roofline-lighting'=>[
            'Emphasize your home’s architecture','Roofline Christmas lights are one of the most recognizable ways to create a polished holiday look. Straight eaves, gables, peaks, and porch lines can be accented with a consistent light pattern. A carefully planned layout helps the display look balanced from the street, day and night.',
            'Rooflines are not one-size-fits-all','Different roof materials, pitches, heights, and architectural features call for different approaches. When requesting a quote, explain your preferred colors, the sections of roof you want illuminated, and whether there are difficult-to-reach areas. Plan for attachment methods that are appropriate for the property.',
            'Warm white or multicolor?','Warm white lighting often complements traditional homes and landscaping. Multicolor layouts can create a more playful look. You can also use a limited palette to highlight specific architectural elements without compromising the overall design.'],
        'tree-shrub-lighting'=>[
            'Bring trees and landscaping into your holiday design','Illuminated trees, branches, hedges, and shrubs help create visual depth and seasonal warmth. Lighting can draw attention to a signature tree, frame a path, or complement an already illuminated roofline. The design should work with the size and shape of the plants, not obscure them.',
            'Design around your landscape','Tree height, branch structure, shrub density, walkways, irrigation, and available outdoor outlets all affect a lighting plan. Even small trees can make a striking focal point when the placement is deliberate. Consider whether you want a soft glow or a more celebratory display with brighter accents.',
            'Balance the scene','For an inviting exterior, combine a few well-lit focal points with darker areas that let the display breathe. If the home itself is strongly illuminated, use landscape lights to complement rather than compete with the roofline.'],
        'custom-displays'=>[
            'Design an experience unique to your property','A custom Christmas lighting concept lets you go beyond standard roofline lights. Depending on the property, it might feature a coordinated entrance, colorful landscape accents, decorative focal points, or a combination of residential and commercial lighting elements. The goal is to create a scene that looks intentional from multiple viewpoints.',
            'Start with your idea','Share reference pictures, your preferred colors, key viewing angles, and areas you want visitors to notice first. For commercial spaces, identify any branding or operating constraints that need to be considered. A custom proposal should account for property layout and installation practicality.',
            'Focus on quality over quantity','A distinctive display is not necessarily the brightest or largest. Consistent color, thoughtful spacing, and a few visual anchors can create an attractive result while keeping the design clean and welcoming.'],
        'maintenance-takedown'=>[
            'Plan beyond installation day','Seasonal holiday lighting is easier to manage when you decide early how repairs, inspections, removal, and potential storage will be handled. Weather, outdoor activity, and changing seasonal conditions can affect the performance of a display. Ask about the support offered with your proposed service package.',
            'What to clarify before booking','Questions worth asking include what happens if a lighting section stops working, whether adjustments are included, when takedown is scheduled, and whether materials can be reused in future seasons. Policies and availability may depend on the exact package and property.',
            'Prepare for next season','Document the lighting layout and note any areas you might want to change in the future. A clear removal plan helps preserve your property and makes next year’s holiday lighting decisions simpler.'],
    ];
    $x=$copy[$s['slug']]??[];
    if(!$x)return esc_html($s['desc']);
    $other=array_values(array_filter(cla_services(),static function($o)use($s){return $o['slug']!==$s['slug'];}));
    $related=array_slice($other,0,3);$links=[];
    foreach($related as $o)$links[]='<a href="'.esc_url(cla_page_url($o['slug'])).'">'.esc_html($o['title']).'</a>';
    return '<p>'.esc_html($s['desc']).'</p>'
       .'<h2>'.esc_html($x[0]).'</h2><p>'.esc_html($x[1]).'</p>'
       .'<h2>'.esc_html($x[2]).'</h2><p>'.esc_html($x[3]).'</p>'
       .'<h2>'.esc_html($x[4]).'</h2><p>'.esc_html($x[5]).'</p>'
       .'<h2>Planning a Christmas lighting project in Atlanta, GA</h2><p>For properties in Atlanta and surrounding communities, the right display depends on the site, your preferred style, and your timing. View our <a href="'.esc_url(cla_page_url('gallery')).'">holiday lighting inspiration gallery</a> for ideas, and check our <a href="'.esc_url(cla_page_url('service-areas')).'">service area information</a> before getting in touch. We recommend discussing installation details and available services directly rather than assuming every package includes the same options.</p>'
       .'<h2>Related lighting services</h2><p>Explore '.implode(', ',$links).' for complementary lighting ideas.</p>'
       .'<p><a href="'.esc_url(cla_page_url('contact')).'">Request a customized Christmas lighting estimate</a> for your Atlanta-area home or business.</p>';
}
function cla_seed_pages() {
    $base = [
      'services'=>['title'=>'Christmas Light Installation Services', 'content'=>'<p>Explore Christmas light installation options for residential and commercial properties throughout the Atlanta region. Every property is different, so holiday lighting works best when the concept is tailored to the roofline, outdoor landscaping, visibility, and preferred seasonal style.</p><h2>Find the right lighting approach</h2><p>Residential displays can highlight architectural features and landscaping. Commercial holiday lighting can add warmth to entrances, storefronts, and public-facing spaces. Roofline outlines, light-wrapped trees, and custom accents can be combined to create one cohesive look.</p><h2>Request a custom plan</h2><p>When contacting our team, describe your property, the areas you want illuminated, and your ideal timing. You can also ask about available maintenance and takedown services. See the service options below for more details.</p>'],
      'gallery'=>['title'=>'Christmas Lighting Gallery', 'content'=>'<p>Browse holiday lighting ideas for homes and landscaped properties in and around Atlanta, Georgia. The example images below are design inspiration, not a claim that the pictured installations are completed projects of this business.</p><h2>Lighting inspiration for your property</h2><p>Classic warm-white rooflines create a timeless effect, while trees and shrubs add layers and depth. Consider which architectural features deserve emphasis and which portions of the landscape could benefit from seasonal lighting.</p><p>Interested in a similar look? Share your ideas and property details through our <a href="'.esc_url(cla_page_url('contact')).'">estimate request form</a>.</p>'],
      'service-areas'=>['title'=>'Atlanta Christmas Light Installation Service Areas', 'content'=>'<p>Atlanta Lighting Demo focuses on helping customers explore holiday lighting in Atlanta and nearby Georgia communities. Service availability can depend on project type, distance, installation scheduling, and location-specific conditions.</p><h2>Atlanta and surrounding communities</h2><p>Areas of interest include Atlanta, Buckhead, Alpharetta, Marietta, Roswell, Sandy Springs, Johns Creek, Cumming, Duluth, Peachtree Corners, Suwanee, Woodstock, Kennesaw, East Cobb, and Decatur. This list is informational and does not guarantee an available installation appointment in every neighborhood.</p><h2>Confirm service at your address</h2><p>For accurate availability, please provide the property address and requested lighting services through the <a href="'.esc_url(cla_page_url('contact')).'">contact page</a>. We can then review the details of your request.</p>'],
      'faqs'=>['title'=>'Christmas Light Installation FAQs', 'content'=>'<p>Explore common questions about professional Christmas light installation, scheduling, design, maintenance, and estimates in Atlanta, Georgia. Pricing and the exact services available vary by property and project requirements.</p><h2>Christmas lighting questions answered</h2><p>Use the expandable questions below to learn about popular service considerations. If your property has unusual access requirements or you are planning a custom display, include the details in your estimate request.</p>'],
      'about'=>['title'=>'About Atlanta Lighting Demo', 'content'=>'<p>Atlanta Lighting Demo provides a convenient way to explore holiday lighting options and request custom information for Atlanta-area properties. A well-planned seasonal display can highlight architectural details, create a welcoming entry, and add warmth to landscaping.</p><h2>Thoughtful lighting for Atlanta properties</h2><p>Our website focuses on residential and commercial Christmas lighting, rooflines, trees and shrubs, custom displays, and seasonal planning. Each type of property brings different design considerations, and we encourage customers to describe their goals in detail before choosing a solution.</p><h2>Planning starts with a conversation</h2><p>Tell us which areas you want illuminated, whether you prefer warm-white or colorful lighting, and the ideal timing for your display. We can use those details to discuss the next steps and service availability.</p><p>See our <a href="'.esc_url(cla_page_url('services')).'">services</a>, browse <a href="'.esc_url(cla_page_url('gallery')).'">holiday lighting examples</a>, or <a href="'.esc_url(cla_page_url('contact')).'">request an estimate</a>.</p>'],
      'contact'=>['title'=>'Contact Us for a Free Christmas Lights Estimate','content'=>'<p>Interested in Christmas light installation in Atlanta, GA? Tell us about your home or business, your preferred style of holiday display, and the timing you have in mind. Your property address helps us understand your location and assess potential service availability.</p><h2>What to include in your request</h2><p>Share the areas you would like decorated—such as rooflines, trees, shrubs, entryways, or commercial spaces—and describe any special design goals. You can also ask about maintenance, takedown, and other seasonal details.</p><p>Complete the secure request form below. Submitted details are stored privately in WordPress and forwarded to the configured notification inbox when mail delivery is functioning.</p>'],
      'reviews'=>['title'=>'Customer Feedback','content'=>'<p>Feedback from real customers can help property owners understand a service provider’s approach and results. When genuine, permissioned reviews become available, they can be added here to provide helpful context.</p><h2>What to look for in a lighting provider</h2><p>Consider clear estimates, responsive communication, transparent installation and removal terms, relevant project examples, and services matched to your property. Always verify any licensing, insurance, or guarantee information directly before booking.</p>'],
      'holiday-tips'=>['title'=>'Holiday Lighting Tips','content'=>'<p>Good Christmas lighting plans begin before installation day. From design choices to seasonal scheduling, the tips below can help you prepare a holiday display that complements your home or business.</p><h2>Choose a consistent lighting style</h2><p>Pick a primary color temperature and coordinate rooflines, trees, and other accents around it. Decide which parts of the exterior should be the main focus and which areas should remain understated.</p><h2>Plan scheduling and seasonal care</h2><p>Discuss the timing of installation, ongoing support, and post-season takedown as part of the same plan. Ask questions early to reduce surprises during a busy holiday season.</p>'],
    ];
    foreach(cla_services() as $s)$base[$s['slug']]=['title'=>$s['title'].' in Atlanta, GA','content'=>cla_service_content($s)];
    return $base;
}
function cla_service_cards($limit=0) {
    $items = cla_services(); if ($limit) $items = array_slice($items,0,$limit);
    echo '<div class="service-grid">';
    foreach($items as $s) {
        echo '<article class="service-card"><a class="service-image" href="'.esc_url(cla_page_url($s['slug'])).'"><img src="'.cla_photo($s['image'],$s['image']).'" alt="'.cla_photo_alt($s['image'],$s['title'].' holiday lighting inspiration'). '" loading="lazy" width="460" height="310"></a><div class="service-card-body"><h3><a href="'.esc_url(cla_page_url($s['slug'])).'">'.esc_html($s['title']).'</a></h3><p>'.esc_html($s['short']).'</p><a class="text-link" href="'.esc_url(cla_page_url($s['slug'])).'">Learn More '.cla_icon('arrow',13).'</a></div></article>';
    }
    echo '</div>';
}
function cla_section_heading($eyebrow,$heading,$sub='') {
    echo '<div class="section-heading"><p class="eyebrow">'.esc_html($eyebrow).'</p><h2>'.esc_html($heading).'</h2>';
    if ($sub) echo '<p class="section-intro">'.esc_html($sub).'</p>';
    echo '</div>';
}
function cla_faq_markup($count=0) {
    $faqs=cla_faqs();if($count)$faqs=array_slice($faqs,0,$count);
    echo '<div class="faq-list">';
    foreach($faqs as $idx=>$item) echo '<details class="faq-item"><summary>'.esc_html($item['q']).'<span class="chevron">⌄</span></summary><div class="faq-answer">'.esc_html($item['a']).'</div></details>';
    echo '</div>';
}
function cla_estimate_form($context='sidebar') { ?>
    <form class="estimate-form" id="<?php echo esc_attr('free-estimate'); ?>" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post" data-cla-estimate-form>
        <input type="hidden" name="action" value="cla_send_estimate">
        <input type="hidden" name="cla_nonce" value="<?php echo esc_attr(wp_create_nonce('cla_send_estimate')); ?>">
        <input type="hidden" name="source_url" value="<?php echo esc_url((is_ssl()?'https://':'http://').(isset($_SERVER['HTTP_HOST'])?sanitize_text_field(wp_unslash($_SERVER['HTTP_HOST'])):'').(isset($_SERVER['REQUEST_URI'])?esc_url_raw(wp_unslash($_SERVER['REQUEST_URI'])):'/')); ?>">
        <span class="cla-trap" aria-hidden="true"><label for="website_<?php echo esc_attr($context); ?>">Leave this field empty</label><input type="text" id="website_<?php echo esc_attr($context); ?>" name="website" tabindex="-1" autocomplete="off"></span>
        <label class="sr-only" for="name_<?php echo esc_attr($context); ?>">Your full name</label><input id="name_<?php echo esc_attr($context); ?>" name="lead_name" type="text" placeholder="♙  Full Name *" maxlength="120" autocomplete="name" required>
        <label class="sr-only" for="email_<?php echo esc_attr($context); ?>">Email address</label><input id="email_<?php echo esc_attr($context); ?>" name="lead_email" type="email" placeholder="✉  Email Address *" maxlength="190" autocomplete="email" required>
        <label class="sr-only" for="phone_<?php echo esc_attr($context); ?>">Phone number</label><input id="phone_<?php echo esc_attr($context); ?>" name="lead_phone" type="tel" placeholder="☎  Phone Number *" maxlength="45" autocomplete="tel" required>
        <label class="sr-only" for="address_<?php echo esc_attr($context); ?>">Property address</label><input id="address_<?php echo esc_attr($context); ?>" name="lead_address" type="text" placeholder="⌖  Property Address (Atlanta, GA)" maxlength="255" autocomplete="street-address">
        <label class="sr-only" for="service_<?php echo esc_attr($context); ?>">Select service</label><select id="service_<?php echo esc_attr($context); ?>" name="lead_service"><option value="">Select Service Type</option><?php foreach(cla_services() as $s) echo '<option value="'.esc_attr($s['title']).'">'.esc_html($s['title']).'</option>'; ?></select>
        <label class="sr-only" for="message_<?php echo esc_attr($context); ?>">Tell us about your project</label><textarea id="message_<?php echo esc_attr($context); ?>" name="lead_message" rows="4" maxlength="2000" placeholder="Tell us about your project..."></textarea>
        <label class="consent"><input type="checkbox" name="lead_consent" value="1" required><span>I agree to be contacted about my estimate request.</span></label>
        <button type="submit" class="button-primary button-wide">Request Free Estimate <?php echo cla_icon('arrow',16); ?></button>
        <div class="form-feedback" role="status" aria-live="polite"></div>
        <p class="fineprint">We respect your privacy. No spam, ever.</p>
    </form>
<?php }
function cla_right_rail($include_form=true) { ?>
    <aside class="right-rail" aria-label="Estimate and information">
      <?php if ($include_form): ?><section class="rail-panel estimate-widget"><h2>Get Your Free Estimate</h2><p>Tell us about your project and we'll get back to you.</p><?php cla_estimate_form('sidebar'); ?></section><?php endif; ?>
      <section class="rail-panel reassurance-widget"><div class="mini-widget-title"><?php echo cla_icon('shield',18); ?> Why Plan With Us?</div><p>Explore lighting options for homes and businesses, then request a personalized design consultation.</p><ul class="checklist"><li>Design options for your property</li><li>Atlanta-area service focus</li><li>Seasonal lighting information</li></ul></section>
      <section class="rail-panel areas-widget"><h3><?php echo cla_icon('pin',19); ?> Top Service Areas</h3><div class="area-pills"><?php foreach(array_slice(cla_areas(),0,9) as $area) echo '<span>'.esc_html($area).'</span>'; ?></div><a class="text-link" href="<?php echo esc_url(cla_page_url('service-areas')); ?>">View all service areas <?php echo cla_icon('arrow',13); ?></a></section>
      <section class="rail-panel tips-widget"><h3><?php echo cla_icon('bulb',18); ?> Holiday Planning Tips</h3><img src="<?php echo cla_photo('tips','tips'); ?>" alt="<?php echo cla_photo_alt('tips'); ?>" loading="lazy" width="430" height="258"><h4>When should you book Christmas light installation?</h4><p>Planning in early fall helps you explore design options and scheduling.</p><a class="text-link" href="<?php echo esc_url(cla_page_url('holiday-tips')); ?>">Read More Tips <?php echo cla_icon('arrow',13); ?></a></section>
    </aside>
<?php }
function cla_left_rail() { ?>
  <aside class="left-rail" aria-label="Browse services"><?php cla_sidebar_menu(); ?>
    <section class="rail-panel popular-questions"><h3>Popular Questions</h3><?php foreach(cla_faqs() as $faq) echo '<a href="'.esc_url(cla_page_url('faqs')).'">'.esc_html($faq['q']).' <span>→</span></a>'; ?><a class="all-link" href="<?php echo esc_url(cla_page_url('faqs')); ?>">View all questions →</a></section>
  </aside>
<?php }
