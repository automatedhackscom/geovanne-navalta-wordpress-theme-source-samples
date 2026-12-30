<?php get_header(); ?>
<main id="main-content" class="main-content inner-main"><div class="inner-layout">
<?php cla_left_rail(); ?>
<div class="inner-core">
 <?php while(have_posts()):the_post(); ?>
 <article <?php post_class('panel inner-article'); ?>><?php cla_breadcrumbs(); ?><p class="eyebrow">Atlanta Lighting Demo</p><h1><?php the_title(); ?></h1>
  <?php if(has_post_thumbnail()): ?><figure class="inner-hero-image"><?php the_post_thumbnail('large',['loading'=>'eager']); ?></figure><?php else: $cla_kb_slot = cla_kb_image_slot(get_post_field('post_name',get_the_ID())); if($cla_kb_slot && cla_image_url($cla_kb_slot)): ?><figure class="inner-hero-image"><img src="<?php echo cla_photo($cla_kb_slot,$cla_kb_slot); ?>" alt="<?php echo cla_photo_alt($cla_kb_slot); ?>" width="980" height="520" loading="eager" decoding="async"><figcaption>Illustrative holiday lighting design inspiration</figcaption></figure><?php endif; endif; ?>
  <div class="prose-content"><?php the_content(); wp_link_pages(['before'=>'<div class="pagination">Pages: ','after'=>'</div>']); ?></div>
  <?php // Contextual library links do not alter the saved WordPress page content. ?>
  <?php echo cla_kb_related_content(get_post_field('post_name', get_the_ID())); ?>
  <?php if(is_page('services')): ?><?php cla_service_cards(); ?><?php endif; ?>
  <?php if(is_page('gallery')): ?><div class="inner-gallery-grid"><?php foreach(['gallery-house'=>'Simple Christmas lights on a small home','gallery-landscape'=>'Colorful Christmas lights and shrubs','gallery-home-alt'=>'Single-story house holiday lights','gallery-trees'=>'Roofline lights and small illuminated trees'] as $key=>$label)echo '<figure><img src="'.cla_photo($key,$key).'" loading="lazy" alt="'.cla_photo_alt($key,$label).'"><figcaption>'.esc_html($label).'</figcaption></figure>'; ?></div><?php endif; ?>
  <?php if(is_page('service-areas')): ?><div class="area-pills area-pills-large"><?php foreach(cla_areas() as $area)echo '<span>'.esc_html($area).'</span>'; ?></div><?php endif; ?>
  <?php if(is_page('faqs')): ?><?php cla_faq_markup(); ?><?php endif; ?>
  <?php if(is_page('contact')): ?><div class="contact-form-panel"><h2>Request Your Free Estimate</h2><p>Fill in the details below and our team can contact you about your request.</p><?php cla_estimate_form('contact'); ?></div><?php endif; ?>
  <?php if (is_page('holiday-tips')): ?>
  <h2>Planning your Christmas lights</h2>
  <div class="tip-highlight"><img src="<?php echo cla_photo('tips','tips'); ?>" alt="<?php echo cla_photo_alt('tips'); ?>" loading="lazy"><div><h3>Book early for more flexibility</h3><p>Consider your design, installation dates, maintenance needs, and takedown plan before the holiday rush.</p></div></div>
  <?php
  // IMPORTANT: WordPress makes the global $posts a reference to $wp_query->posts.
  // Do not assign a secondary WP_Query to $posts: it corrupts the main Loop and
  // causes "Cannot use object of type WP_Query as array" on its next rewind.
  $cla_holiday_tips_query = new WP_Query([
      'post_type'      => 'post',
      'post_status'    => 'publish',
      'posts_per_page' => 6,
  ]);
  if ($cla_holiday_tips_query->have_posts()) {
      echo '<div class="post-grid">';
      while ($cla_holiday_tips_query->have_posts()) {
          $cla_holiday_tips_query->the_post();
          get_template_part('template-parts/post-card');
      }
      echo '</div>';
  }
  wp_reset_postdata();
  unset($cla_holiday_tips_query);
  ?>
  <?php endif; ?>
  <?php if(is_page('reviews')): ?><p>Customer reviews and project testimonials should be provided only by real clients. Add verified feedback here through the WordPress editor when available.</p><?php endif; ?>
  <?php foreach(cla_services() as $s)if(is_page($s['slug'])): ?><img class="service-detail-image" src="<?php echo cla_photo($s['image'],$s['image']); ?>" alt="<?php echo cla_photo_alt($s['image'],$s['title'].' example'); ?>" loading="lazy"><h2>Plan your <?php echo esc_html(strtolower($s['title'])); ?> project</h2><p>Every property is different. Tell us about the building, your ideal look, and your preferred installation timeline to receive a custom response.</p><?php echo cla_estimate_button('Request a Project Estimate'); ?><?php endif; ?>
  <?php if(!is_page('contact')): ?><div class="article-cta"><h2>Have questions about your Christmas lights?</h2><p>Share your property details and find out which service options may fit your plans.</p><?php echo cla_estimate_button('Get Your Free Estimate'); ?></div><?php endif; ?>
 </article><?php endwhile; ?>
</div>
<?php cla_right_rail(!is_page('contact')); ?>
</div></main>
<?php get_footer(); ?>
