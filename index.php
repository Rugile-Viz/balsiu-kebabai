<?php
require_once __DIR__ . '/includes/bootstrap.php';

$onlineOrderingActive=customerOrderingState()==='open';
$pageTitle=publicBusinessName();
$pageDescription=t('seo.home');
[$first,$rest]=array_pad(explode(' ',$pageTitle,2),2,'');
$isHome = true;
$productsByKey=array_column(getMenuItems(true,['current-wrap','current-plate','current-fries','current-dumplings']),null,'menu_key');
$products=[];foreach(['current-wrap','current-plate','current-fries','current-dumplings'] as $key){if(isset($productsByKey[$key]))$products[]=$productsByKey[$key];}
$heroImageFilename='kiauliena_kebabas_lavase.png';
$heroImageSrcset=responsiveImageSrcset($heroImageFilename);
require_once __DIR__.'/includes/schedule.php';
$publicHours=array_map('scheduleHours',weeklySchedule());
$specialHours=scheduleExceptions();
$contact=require __DIR__.'/includes/business-contact.php';
$mapsUrl='https://www.google.com/maps/search/?api=1&query='.rawurlencode($contact['address']);


require __DIR__ . '/includes/header.php';
?>

<main id="main-content">
<section class="hero"><div class="container hero-inner"><div class="hero-content"><h1><?php echo escape($first); ?> <span><?php echo escape($rest); ?></span></h1><p class="hero-description"><?php echo escape(t('home.intro')); ?></p><div class="hero-actions"><a class="btn" href="<?php echo escape(siteUrl('menu.php')); ?>"><?php echo escape(t('cart.browse')); ?> ↗</a><a class="btn btn-secondary" href="#kontaktai"><?php echo escape(t('home.find')); ?></a></div></div><div class="hero-image"><picture class="responsive-image"><?php if($heroImageSrcset): ?><source type="image/webp" srcset="<?php echo escape($heroImageSrcset); ?>" sizes="(max-width: 700px) 100vw, 600px"><?php endif; ?><img src="<?php echo escape(productImageUrl($heroImageFilename)); ?>" alt="<?php echo escape(t('menu.wrap_alt')); ?>" width="700" height="700" fetchpriority="high"></picture></div></div></section>
<section class="popular-products"><div class="container"><div class="section-heading"><h2><?php echo escape(t('home.popular')); ?></h2><a href="<?php echo escape(siteUrl('menu.php')); ?>"><?php echo escape(t('home.full')); ?> ↗</a></div><div class="product-grid">
<?php foreach($products as $product){require __DIR__.'/includes/product-card.php';} ?>
</div></div></section>
<section class="contact-section" id="kontaktai"><div class="container contact-grid"><div><h2><?php echo escape(t('contacts')); ?></h2>
<dl class="contact-details"><dt><?php echo escape(t('address')); ?></dt><dd><?php echo escape($contact['address']); ?></dd><dt><?php echo escape(t('phone')); ?></dt><dd><a href="tel:<?php echo escape($contact['phone_uri']); ?>"><?php echo escape($contact['phone']); ?></a></dd></dl>
<a class="maps-link" href="<?php echo escape($mapsUrl); ?>" target="_blank" rel="noopener noreferrer"><?php echo escape(t('home.maps')); ?> ↗</a>
</div><div><h2><?php echo escape(t('hours')); ?></h2><dl class="opening-hours"><?php foreach($publicHours as $weekday=>$hours): ?><div><dt><?php echo escape(t('weekday.'.$weekday)); ?></dt><dd><?php echo escape($hours); ?></dd></div><?php endforeach; ?></dl><?php if($specialHours):?>
<h3><?=escape(t('hours.special'))?></h3>
<dl class="opening-hours"><?php foreach($specialHours as $group):?>
<div><dt><?=scheduleDates($group)?></dt><dd><?=escape(scheduleHours($group['hours']))?></dd></div>
<?php endforeach;?></dl>
<?php endif;?><p class="holiday-note"><?php echo escape(t('home.holidays')); ?></p></div></div></section>
<?php foreach($products as $product){require __DIR__.'/includes/product-dialog.php';} ?>
<noscript><p class="container"><a href="<?php echo escape(siteUrl('menu.php')); ?>"><?php echo escape(t('home.full')); ?></a></p></noscript>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
