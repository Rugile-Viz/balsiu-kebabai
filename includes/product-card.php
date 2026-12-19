<?php
 $configuration=$product['configuration']??productConfiguration((int)$product['id']);$name=localized($product);
 $priceLabel=startingPriceLabel($product,$configuration);
 $sold=$priceLabel===null;
 $canOrder=$onlineOrderingActive && !$sold;
 $imageSrcset=responsiveImageSrcset($product['image']);
 ?>
 <article class="product-card"><button class="product-open" type="button" data-dialog="product-<?php echo (int)$product['id']; ?>" aria-label="<?php echo escape(t('menu.open',['name'=>$name])); ?>">
 <div class="product-photo"><picture class="responsive-image"><?php if($imageSrcset): ?><source type="image/webp" srcset="<?php echo escape($imageSrcset); ?>" sizes="(max-width: 359px) 100vw, (max-width: 649px) 50vw, (max-width: 1049px) 33vw, 25vw"><?php endif; ?><img src="<?php echo escape(productImageUrl($product['image'])); ?>" alt="<?php echo escape($name); ?>" loading="lazy" decoding="async" width="600" height="600" data-fallback-src="<?php echo escape(siteUrl('images/product-placeholder.svg')); ?>"></picture><?php if($sold): ?><span class="sold-badge"><?php echo escape(t('menu.sold_out')); ?></span><?php endif; ?></div>
 <div class="product-card-body"><h3><?php echo escape($name); ?></h3>
 <?php require __DIR__.'/stock-notice.php';?>
 <div class="product-card-bottom"><?php if(!$sold): ?><strong><?php echo escape($priceLabel); ?></strong><?php endif; ?><?php if($canOrder): ?><span class="round-add" aria-hidden="true">+</span><?php else: ?><span class="round-add product-info" aria-hidden="true">i</span><?php endif; ?></div></div></button></article>
