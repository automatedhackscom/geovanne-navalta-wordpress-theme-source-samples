<?php
/** Site-wide accessible header and primary navigation. */
if (!defined('ABSPATH')) exit;
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main">Skip to main content</a>
<div class="announcement">
    <div class="container announcement-inner">
        <span><span class="sparkle" aria-hidden="true">✦</span> Make your property the brightest part of the season</span>
        <a href="<?php echo esc_url(home_url('/contact/')); ?>">Plan your display <span aria-hidden="true">↗</span></a>
    </div>
</div>
<header class="site-header" id="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?> — home">
            <?php
            // Official supplied PNG logo is served from the Media Library after import.
            $al_header_logo = al_media_img('logo', 'medium', array('class' => 'brand-logo-image', 'loading' => 'eager', 'decoding' => 'async', 'sizes' => '(max-width: 680px) 115px, (max-width: 1150px) 140px, 155px'));
            if ($al_header_logo) echo $al_header_logo;
            else echo '<span class="brand-copy"><strong>CHRISTMAS LIGHT INSTALLERS</strong><small>ATLANTA</small></span>';
            ?>
        </a>
        <nav id="primary-nav" class="primary-nav" aria-label="Primary navigation">
            <?php
            wp_nav_menu(array(
                'theme_location' => 'primary',
                'container'      => false,
                'menu_class'     => 'nav-list',
                'fallback_cb'    => 'al_nav_fallback',
                'depth'          => 2,
            ));
            ?>
            <a class="mobile-nav-cta" href="<?php echo esc_url(home_url('/contact/')); ?>">
                Get a Free Estimate <span aria-hidden="true">↗</span>
            </a>
        </nav>
        <a class="header-cta" href="<?php echo esc_url(home_url('/contact/')); ?>">
            Get a Free Estimate <span aria-hidden="true">↗</span>
        </a>
        <button class="menu-toggle" type="button" aria-controls="primary-nav" aria-expanded="false" aria-label="Open navigation menu">
            <span class="menu-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span>
            <span class="menu-toggle-text">Menu</span>
        </button>
    </div>
</header>
