<?php if (!defined('ABSPATH'))exit; ?><!doctype html>
<html <?php language_attributes(); ?>><head>
<meta charset="<?php bloginfo('charset'); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head><body <?php body_class(); ?>><?php wp_body_open(); ?>
<a class="skip-link" href="#main-content">Skip to main content</a>
<div class="site-container">
  <div class="utility-bar" aria-label="Business highlights">
    <span><?php echo cla_icon('pin',14); ?> Serving Atlanta, GA &amp; Surrounding Areas</span>
    <span><?php echo cla_icon('shield',14); ?> Residential &amp; Commercial Holiday Lighting</span>
    <span><?php echo cla_icon('clock',14); ?> Request Your Custom Estimate</span>
  </div>
  <header class="site-header" id="site-header">
    <div class="header-top">
      <?php cla_brand(); ?>
      <form class="header-search" role="search" action="<?php echo esc_url(home_url('/')); ?>" method="get"><label class="sr-only" for="header-search-input">Search</label><input id="header-search-input" type="search" name="s" value="<?php echo esc_attr(get_search_query()); ?>" placeholder="Search questions, services, or locations..."><button type="submit" aria-label="Search website"><?php echo cla_icon('search',19); ?></button></form>
      <div class="header-actions"><a href="<?php echo esc_url(cla_page_url('contact')); ?>#free-estimate" class="header-call-mobile" aria-label="Request free estimate"><?php echo cla_icon('mail',19); ?></a><button type="button" class="mobile-menu-button" aria-controls="primary-navigation" aria-expanded="false" aria-label="Open navigation"><?php echo cla_icon('menu',24); ?></button></div>
    </div>
    <div class="header-bottom">
      <nav class="primary-nav" id="primary-navigation" aria-label="Primary navigation"><?php wp_nav_menu(['theme_location'=>'primary','container'=>false,'menu_class'=>'menu','fallback_cb'=>'cla_fallback_nav','depth'=>2]); ?></nav>
      <?php echo cla_estimate_button('Get Free Estimate','button-primary header-cta'); ?>
    </div>
  </header>
