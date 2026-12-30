<?php if(!defined('ABSPATH'))exit; ?>
<footer class="site-footer" id="site-footer">
  <div class="footer-columns">
    <div class="footer-about"><?php cla_brand(); ?><p>Holiday lighting ideas, service information, and custom estimate requests for homes and businesses in Atlanta, Georgia.</p>
      <div class="footer-social"><?php foreach(['facebook'=>'f','instagram'=>'◎','pinterest'=>'p','youtube'=>'▶'] as $key=>$icon)if(cla_opt($key))echo '<a href="'.esc_url(cla_opt($key)).'" target="_blank" rel="noopener noreferrer" aria-label="'.esc_attr(ucfirst($key)).'">'.esc_html($icon).'</a>'; ?></div>
    </div>
    <div><h3>Quick Links</h3><ul><li><a href="<?php echo esc_url(home_url('/')); ?>">Home</a></li><?php foreach(['Services'=>'services','Gallery'=>'gallery','Service Areas'=>'service-areas','FAQs'=>'faqs','About'=>'about','Contact'=>'contact'] as $label=>$slug)echo '<li><a href="'.esc_url(cla_page_url($slug)).'">'.esc_html($label).'</a></li>'; ?></ul></div>
    <div><h3>Our Services</h3><ul><?php foreach(cla_services() as $s)echo '<li><a href="'.esc_url(cla_page_url($s['slug'])).'">'.esc_html($s['title']).'</a></li>'; ?></ul></div>
    <div><h3>Get In Touch</h3><div class="footer-contact">
    <?php if(cla_opt('phone'))echo '<a href="tel:'.esc_attr(preg_replace('/[^0-9+]/','',cla_opt('phone'))).'">'.cla_icon('phone',17).' '.esc_html(cla_opt('phone')).'</a>'; ?>
    <?php if(cla_opt('email'))echo '<a href="mailto:'.esc_attr(cla_opt('email')).'">'.cla_icon('mail',17).' '.esc_html(cla_opt('email')).'</a>'; ?>
    <span><?php echo cla_icon('pin',17); ?> <?php echo esc_html(cla_opt('city','Atlanta').', '.cla_opt('state','GA')); ?> &amp; Surrounding Areas</span></div>
    <?php echo cla_estimate_button(); ?></div>
  </div>
  <div class="footer-bottom">
    <span>© <?php echo esc_html(wp_date('Y')); ?> <?php echo esc_html(cla_opt('business_name','Atlanta Lighting Demo')); ?>. All rights reserved.</span>
    <?php
      $cla_privacy_url = get_privacy_policy_url();
      $cla_has_terms = (bool) get_page_by_path('terms-of-service');
      if ($cla_privacy_url || $cla_has_terms) :
    ?>
      <span>
        <?php if ($cla_privacy_url) : ?><a href="<?php echo esc_url($cla_privacy_url); ?>">Privacy Policy</a><?php endif; ?>
        <?php if ($cla_privacy_url && $cla_has_terms) : ?><span class="footer-separator"> | </span><?php endif; ?>
        <?php if ($cla_has_terms) : ?><a href="<?php echo esc_url(cla_page_url('terms-of-service')); ?>">Terms of Service</a><?php endif; ?>
      </span>
    <?php endif; ?>
  </div>
</footer>
</div><?php wp_footer(); ?></body></html>
