<?php get_header(); ?>
<main id="main-content" class="main-content home-main">
<div class="home-top-layout">
 <?php cla_left_rail(); ?>
 <div class="home-core">
    <section class="panel featured-story" aria-labelledby="hero-title"><p class="eyebrow">Featured Question</p>
      <h1 id="hero-title"><?php echo esc_html(cla_opt('hero_heading','Looking for professional Christmas light installation in Atlanta, GA?')); ?></h1>
      <div class="byline"><span class="byline-avatar" aria-hidden="true">🎄</span><span><strong><?php echo esc_html(cla_opt('business_name','Atlanta Lighting Demo')); ?></strong><span class="verified-mark" title="Atlanta-area lighting services">✦</span><small><?php echo esc_html(cla_opt('tagline','Professional Holiday Lighting Services in Atlanta')); ?></small></span></div>
      <p class="hero-description"><?php echo esc_html(cla_opt('hero_description','Design a warm, welcoming holiday display for your property. Explore custom roofline, tree, residential, and commercial holiday lighting services in Atlanta and surrounding communities.')); ?></p>
      <img class="hero-image" src="<?php echo cla_photo('hero-house','hero-house'); ?>" alt="<?php echo cla_photo_alt('hero-house'); ?>" fetchpriority="high" width="978" height="465">
      <div class="hero-buttons"><?php echo cla_estimate_button(); ?><a class="button-outline" href="<?php echo esc_url(cla_page_url('gallery')); ?>">View Gallery <?php echo cla_icon('image',16); ?></a></div>
      <ul class="hero-points"><li><?php echo cla_icon('shield',18); ?> Local Service Information</li><li><?php echo cla_icon('users',18); ?> Atlanta Area Focus</li><li><?php echo cla_icon('diamond',18); ?> Custom Lighting Designs</li><li><?php echo cla_icon('calendar',18); ?> Seasonal Planning</li></ul>
    </section>
    <section class="panel services-section" aria-labelledby="services-heading"><div class="section-heading"><p class="eyebrow">Our Services</p><h2 id="services-heading">What Christmas lighting services do we offer?</h2><p class="section-intro">Explore holiday lighting options for residential and commercial properties in Atlanta.</p></div><?php cla_service_cards(); ?></section>
    <section class="panel why-section"><?php cla_section_heading('Why Choose Us','Why do Atlanta homeowners explore our services?','Holiday lighting information, planning help, and a simple way to request a quote.'); ?><div class="benefits-grid">
      <?php foreach([['star','Design Ideas'],['users','Local Focus'],['shield','Planning Info'],['settings','Service Options'],['heart','Personalized Quotes']] as $benefit)echo '<div class="benefit"><span>'.cla_icon($benefit[0],26).'</span><strong>'.esc_html($benefit[1]).'</strong></div>'; ?>
    </div></section>
 </div>
 <?php cla_right_rail(); ?>
</div>
<section class="panel full-section recent-work-section"><?php cla_section_heading('Design Inspiration','What can Christmas lighting projects look like?','Browse holiday decorating inspiration for Atlanta-style homes, trees, and landscaping.'); ?><a class="section-action" href="<?php echo esc_url(cla_page_url('gallery')); ?>">View Full Gallery <?php echo cla_icon('arrow',15); ?></a><div class="gallery-grid">
 <?php foreach(['gallery-house'=>'Simple Christmas lights on a small home','gallery-landscape'=>'Colorful Christmas lights and shrubs','gallery-home-alt'=>'Single-story house holiday lights','gallery-trees'=>'Roofline lights and small illuminated trees'] as $key=>$alt)echo '<a href="'.esc_url(cla_page_url('gallery')).'"><img src="'.cla_photo($key,$key).'" loading="lazy" alt="'.cla_photo_alt($key,$alt).'" width="420" height="275"></a>'; ?></div></section>
<section class="panel full-section process-section"><?php cla_section_heading('Our Process','How does the process work?','From your first message to the end of the holiday season, planning should feel straightforward.'); ?><div class="process-steps">
 <?php foreach([['Consultation','Tell us about your property and vision.'],['Design','Discuss a lighting plan for your space.'],['Installation','Review available installation services.'],['Maintenance','Ask about ongoing seasonal support.'],['Removal','Plan for takedown after the season.']] as $i=>$step)echo '<div class="process-step"><span>'.($i+1).'</span><strong>'.esc_html($step[0]).'</strong><p>'.esc_html($step[1]).'</p></div>'; ?></div></section>
<?php // Discoverable topical resources; the homepage title, meta and H1 stay unchanged. ?>
<?php if (cla_kb_public_page('holiday-lighting-guides')): ?>
<section class="panel full-section cla-kb-home"><div class="section-heading"><p class="eyebrow">Holiday Planning Library</p><h2>Helpful guides for planning Atlanta Christmas lighting</h2><p class="section-intro">Compare roofline designs, seasonal pricing factors, commercial requirements and maintenance questions.</p></div><?php echo cla_kb_cards(['christmas-light-installation-project-checklist','christmas-light-installation-pricing-factors','commercial-holiday-lighting-planning-checklist','christmas-light-maintenance-guide'], ''); ?><p class="cla-kb-more"><a class="text-link" href="<?php echo esc_url(cla_page_url('holiday-lighting-guides')); ?>">View all holiday lighting guides <?php echo cla_icon('arrow',14); ?></a></p></section>
<?php endif; ?>
<section class="panel full-section area-section"><?php cla_section_heading('Service Areas','Which Atlanta areas do we serve?','We focus on Atlanta and surrounding communities. Contact us to confirm availability at your address.'); ?><div class="area-layout"><div><div class="area-pills area-pills-large"><?php foreach(cla_areas() as $area)echo '<span>'.esc_html($area).'</span>'; ?></div><a class="text-link" href="<?php echo esc_url(cla_page_url('service-areas')); ?>">View All Service Areas <?php echo cla_icon('arrow',14); ?></a></div><div class="area-map"><img src="<?php echo cla_photo('atlanta-map','atlanta-map'); ?>" alt="<?php echo cla_photo_alt('atlanta-map'); ?>" loading="lazy" width="752" height="375"><span>Holiday lighting inspiration for Atlanta-area homes</span></div></div></section>
<section class="panel full-section trust-section"><?php cla_section_heading('Customer Experience','What can you expect from an estimate request?','We make it easy to start discussing your holiday lighting goals.'); ?><div class="trust-grid">
  <div><span><?php echo cla_icon('mail',22); ?></span><h3>Tell us your project</h3><p>Share your property information and the type of display you have in mind.</p></div>
  <div><span><?php echo cla_icon('users',22); ?></span><h3>Discuss your options</h3><p>We can review service details and design considerations based on your needs.</p></div>
  <div><span><?php echo cla_icon('calendar',22); ?></span><h3>Plan your season</h3><p>Ask about scheduling, maintenance, and takedown when you request an estimate.</p></div>
 </div></section>
<section class="panel full-section faq-section"><?php cla_section_heading('Common Questions','Frequently asked questions'); ?><a class="section-action" href="<?php echo esc_url(cla_page_url('faqs')); ?>">View All FAQs <?php echo cla_icon('arrow',15); ?></a><?php cla_faq_markup(4); ?></section>
</main>
<?php get_footer(); ?>
