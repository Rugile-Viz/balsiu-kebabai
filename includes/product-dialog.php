<?php
$configuration=$product['configuration']??productConfiguration((int)$product['id']);
$allergenDetails=$product['allergen_details']??productAllergenDetails((int)$product['id']);
$allergenDetails['variants']=array_intersect_key($allergenDetails['variants'],array_column($configuration['variants'],null,'id'));
$visibleOptions=[];
foreach($configuration['groups'] as $g)$visibleOptions+=array_column($g['options'],null,'id');
$allergenDetails['options']=array_intersect_key($allergenDetails['options'],$visibleOptions);
$hotDog=($product['menu_key']??'')==='current-hot-dog';
if($hotDog){
    foreach($configuration['groups'] as &$hotGroup){
        if(!in_array($hotGroup['name'],['Pasirinkite padažą','Padažas'],true))continue;
        $hotGroup['options']=array_map(fn($o)=>menuOptionLabel($o,'current-hot-dog'),$hotGroup['options']);
        $priority=['Kečupas'=>0,'Garstyčių'=>1,'Be padažo'=>2];
        usort($hotGroup['options'],fn($a,$b)=>($priority[$a['name']]??3)<=>($priority[$b['name']]??3));
    }
    unset($hotGroup);
}
$name=localized($product);
$imageFilename=productPhotoFilename($product,$editingItem['options']??[]);
$imageSrcset=responsiveImageSrcset($imageFilename);

$dialogId=isset($editingItem)?'edit-'.$editingItem['line_id']:'product-'.(int)$product['id'];
$priceLabel=startingPriceLabel($product,$configuration);
 $sold=$priceLabel===null;
 $canOrder=$onlineOrderingActive && !$sold;
 ?>
<dialog id="<?php echo escape($dialogId); ?>" class="product-dialog<?php echo $canOrder?'':' product-info-dialog'; ?>" aria-labelledby="<?php echo escape($dialogId); ?>-title">
<form method="dialog" id="<?php echo escape($dialogId); ?>-close" hidden></form>
<?php if(!$canOrder): ?><div class="detail-tools"><?php endif; ?>
<button type="submit" form="<?php echo escape($dialogId); ?>-close" class="dialog-close" aria-label="<?php echo escape(t('close')); ?>" data-close>×</button>
<?php if(!$canOrder): ?></div><div class="product-info-view"><div class="detail-hero"><?php else: ?><div class="dialog-photo"><?php endif; ?>
<picture class="responsive-image"><?php if($imageSrcset): ?><source type="image/webp" srcset="<?php echo escape($imageSrcset); ?>" sizes="(max-width: 699px) 92vw, 640px"><?php endif; ?><img class="dialog-image" src="<?php echo escape(productImageUrl($imageFilename)); ?>" alt="<?php echo escape($name); ?>" width="700" height="700" loading="lazy" decoding="async" data-fallback-src="<?php echo escape(siteUrl('images/product-placeholder.svg')); ?>"></picture>
<?php if($canOrder): ?></div><?php endif; ?>
<?php if(!$canOrder): ?>
 <header class="product-info-heading">
  <h2 id="<?php echo escape($dialogId); ?>-title"><?php echo escape($name); ?></h2>
  <?php if(localized($product,'description')!==''): ?><p class="dialog-description"><?php echo escape(localized($product,'description')); ?></p><?php endif; ?>
 <?php require __DIR__.'/stock-notice.php';?>
  <?php if(!$sold): ?><p class="product-info-price"><?php echo escape($priceLabel); ?></p><?php endif; ?>
  <?php if($sold): ?><p class="availability-badge"><?php echo escape(t('menu.product_unavailable')); ?></p><?php endif; ?>
 </header></div>
 <?php if($configuration['variants']): ?><section class="detail-section"><h3><?php echo escape(t('menu.sizes')); ?></h3><div class="info-price-list">
  <?php foreach($configuration['variants'] as $variant): ?><div class="info-price-row<?php echo $variant['availability']==='AVAILABLE'?'':' info-unavailable'; ?>"><span><?php echo escape(localized($variant)); ?><?php if($variant['availability']!=='AVAILABLE'): ?><small><?php echo escape(t('menu.option_unavailable')); ?></small><?php endif; ?></span><strong><?php echo money($variant['price']); ?></strong>
  </div><?php endforeach; ?>
 </div></section><?php endif; ?>
 <?php foreach($configuration['groups'] as $group):
 $meat=$group['name']==='Pasirinkite mėsą';
 $sauce=in_array($group['name'],['Pasirinkite padažą','Padažas'],true);
 $groupTitle=match($group['name']){
    'Pasirinkite mėsą'=>t('menu.meat_options'),
    'Pasirinkite padažą','Padažas'=>t('menu.sauces'),
    'Pasirinkite gėrimą'=>t('menu.drinks'),
    'Papildomai'=>t('menu.extras_title'),
    default=>localized($group),
 };
 $layout=$meat?'detail-meats':($sauce?'detail-sauces':'detail-extras');
 if(!$group['options']){continue;}
 ?>
 <section class="detail-section">
  <h3><?php echo escape($groupTitle); ?></h3>
  <div class="info-choice-list <?php echo $layout; ?>">
   <?php foreach($group['options'] as $option):
     $available=$option['availability']==='AVAILABLE';
     $delta=(float)$option['price_delta'];
     $label=$meat?shortMeatName(localized($option)):localized($option);
   ?>
   <div class="info-choice<?php echo $available?'':' info-unavailable'; ?>">
    <span><?php echo escape($label); ?><?php if(!$available): ?><small><?php echo escape(t('menu.option_unavailable')); ?></small><?php endif; ?></span>
    <?php if($delta>0): ?><strong>+<?php echo money($delta); ?></strong>
    <?php elseif($meat && $available): ?><small><?php echo escape(t('menu.included_price')); ?></small><?php endif; ?>
   </div>
   <?php endforeach; ?>
  </div>
 </section>
 <?php endforeach; ?>
 <?php require __DIR__.'/product-allergens.php'; ?>
 <button type="submit" form="<?php echo escape($dialogId); ?>-close" class="btn product-info-close" data-close><?php echo escape(t('menu.details_close')); ?></button>
</div>
<?php else: ?>
<form method="post" action="<?php echo escape(siteUrl(isset($editingItem)?'cart.php':'menu.php')); ?>" class="configuration-form" data-ordering-enabled="1" data-base-cents="<?php echo (int)round((float)$product['price']*100); ?>" data-start-label="<?php echo escape($priceLabel); ?>">
 <div class="dialog-content"><h2 id="<?php echo escape($dialogId); ?>-title"><?php echo escape($name); ?></h2>
 <?php if(localized($product,'description')!==''): ?><p class="dialog-description"><?php echo escape(localized($product,'description')); ?></p><?php endif; ?>
 <?php require __DIR__.'/stock-notice.php';?>
 <?php if(!$sold): ?><p class="product-info-price"><?php echo escape($priceLabel); ?></p><?php endif; ?>
 <?php if($sold): ?><p class="availability-badge"><?php echo escape(t('menu.product_unavailable')); ?></p><?php endif; ?>
 <?php if(isset($editingItem)): ?><input type="hidden" name="action" value="configure"><input type="hidden" name="line_id" value="<?php echo escape($editingItem['line_id']); ?>"><?php endif; ?>
 <input type="hidden" name="cart_token" value="<?php echo escape(cartToken()); ?>"><input type="hidden" name="product_id" value="<?php echo (int)$product['id']; ?>">
 <?php if($configuration['variants']): ?><fieldset class="option-group" data-min="1" data-max="1"><legend><?php echo escape(t('menu.size')); ?> <small><?php echo escape(t('menu.required')); ?></small></legend>
 <?php foreach($configuration['variants'] as $variant): ?><label class="option-card"><input type="radio" name="variant_id" value="<?php echo (int)$variant['id']; ?>" data-cents="<?php echo (int)round((float)$variant['price']*100); ?>" <?php echo isset($editingItem) && (int)($editingItem['variant_id']??0)===(int)$variant['id']?'checked':''; ?> required <?php echo $variant['availability']!=='AVAILABLE'?'disabled':''; ?>><span><?php echo escape(localized($variant)); ?><?php if($variant['availability']!=='AVAILABLE'): ?><small><?php echo escape(t('menu.option_unavailable')); ?></small><?php endif; ?></span><strong><?php echo money($variant['price']); ?></strong></label><?php endforeach; ?></fieldset><?php endif; ?>
 <?php foreach($configuration['groups'] as $group):
 $serving=$group['name']==='Padažo pateikimas';
 $useDefault=$serving && !array_intersect(array_column($group['options'],'id'),$editingItem['selected_options']??[]);
 ?><fieldset class="option-group" <?=$serving?'data-sauce-serving':''?> data-min="<?php echo (int)$group['min_selected']; ?>" data-max="<?php echo (int)$group['max_selected']; ?>"><legend><?php echo escape(localized($group)); ?> <small><?php echo escape(t((int)$group['min_selected']>0?'menu.required':'menu.optional')); ?></small></legend><p class="option-hint"><?php echo escape(t('menu.limits',['min'=>$group['min_selected'],'max'=>$group['max_selected']])); ?></p>
 <?php
 $isSauce=in_array($group['name'],['Pasirinkite padažą','Padažas','Padažas pasirinktinai'],true);
 $mainOptions=$otherSauces=[];
 foreach($group['options'] as $choice){
     if($isSauce && ($hotDog ? !isset($priority[$choice['name']]) : in_array($choice['name'],['Pomidorų','Saldžiarūgštis čili','Garstyčių'],true))){
         $otherSauces[]=$choice;
     }else{
         $mainOptions[]=$choice;
     }
 }
 if(!$serving && $group['selection_type']==='SINGLE' && (int)$group['min_selected']===0): ?><label class="option-card"><input type="radio" name="options[g<?php echo (int)$group['id']; ?>]" value="" data-cents="0" <?php echo !isset($editingItem) || !array_intersect(array_column($group['options'],'id'),$editingItem['selected_options'])?'checked':''; ?>><span><?php echo escape(t($isSauce?'menu.no_sauce':'menu.none')); ?></span></label><?php endif; ?>
 <?php foreach([$mainOptions,$otherSauces] as $secondary=>$choices):
 if(!$choices)continue;
 if($secondary): ?>
 <details class="other-sauces" <?=array_intersect(array_column($choices,'id'),$editingItem['selected_options']??[])?'open':''?>>
 <summary><?=escape(t('menu.other_sauces'))?></summary>
 <?php endif;
 foreach($choices as $option):
 $image=null;$optionImageSrcset=null;
 if(($product['menu_key']??'')==='current-wrap' && str_contains($group['name'],'mėsą')){$filename=['Kiaulienos kebabo mėsa'=>'kiauliena_kebabas_lavase.png','Vištienos kebabo mėsa'=>'vistiena_kebabas_lavase.png','Jautienos kebabo mėsa'=>'jautiena_kebabas_lavase.png'][$option['name']]??null;if($filename){$image=productImageUrl($filename);$optionImageSrcset=responsiveImageSrcset($filename);}}
 ?><label class="option-card"><input type="<?php echo $group['selection_type']==='SINGLE'?'radio':'checkbox'; ?>" name="options[<?php echo $group['selection_type']==='SINGLE'?'g'.(int)$group['id']:'o'.(int)$option['id']; ?>]" value="<?php echo (int)$option['id']; ?>" <?=$isSauce && $option['name']==='Be padažo'?'data-no-sauce':''?> <?=$useDefault && $option['name']==='Ant patiekalo' && $option['availability']==='AVAILABLE'?'checked':''?> data-cents="<?php echo (int)round((float)$option['price_delta']*100); ?>" <?php echo isset($editingItem) && in_array((int)$option['id'],$editingItem['selected_options'],true)?'checked':''; ?> <?php if($image): ?>data-image="<?php echo escape($image); ?>" data-image-srcset="<?php echo escape($optionImageSrcset??''); ?>"<?php endif; ?> <?php echo $option['availability']!=='AVAILABLE'?'disabled':''; ?> <?php echo $group['selection_type']==='SINGLE' && (int)$group['min_selected']>0?'required':''; ?>><span><?php echo escape(localized($option)); ?><?php if($option['availability']!=='AVAILABLE'): ?><small><?php echo escape(t('menu.option_unavailable')); ?></small><?php endif; ?></span><strong><?php echo (float)$option['price_delta']>0?'+ '.money($option['price_delta']):''; ?></strong></label><?php endforeach; ?><?php if($secondary): ?></details><?php endif; endforeach; ?></fieldset><?php endforeach; ?>
 <?php require __DIR__.'/product-allergens.php'; ?>
 <label class="item-note-field"><?=escape(t('cart.note'))?>
 <textarea name="item_note" rows="2" maxlength="250"><?=escape($editingItem['item_note']??'')?></textarea></label>
 </div>
 <div class="dialog-actions"><div class="quantity-stepper"><button type="button" data-step="-1" aria-label="<?php echo escape(t('decrease')); ?>">−</button><input type="number" name="quantity" min="1" max="99" value="<?php echo (int)($editingItem['quantity']??1); ?>" required aria-label="<?php echo escape(t('quantity')); ?>"><button type="button" data-step="1" aria-label="<?php echo escape(t('increase')); ?>">+</button></div><button class="btn modal-add" type="submit"><span><?php echo escape(t(isset($editingItem)?'cart.save':'menu.add')); ?></span> · <output class="live-total"><?php echo escape($priceLabel); ?></output></button><small class="configuration-status" aria-live="polite"></small></div>
</form>
<?php endif; ?>
</dialog>
