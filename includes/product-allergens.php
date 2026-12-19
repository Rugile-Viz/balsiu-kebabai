<?php
$allergenId=$dialogId.'-allergens';
$choices=[];
foreach(['variants','options'] as $source){
    foreach($allergenDetails[$source] as $owner=>$names){
        foreach($names as $allergen){$choices[$allergen][]=$source.'-'.$owner;}
    }
}
?>
<button type="button" class="allergen-trigger" aria-haspopup="dialog" aria-controls="<?php echo escape($allergenId); ?>">
 <span aria-hidden="true">ⓘ</span> <?php echo escape(t('menu.allergens')); ?>
</button>
<dialog class="allergen-popup" id="<?php echo escape($allergenId); ?>" aria-labelledby="<?php echo escape($allergenId); ?>-title">
 <div class="allergen-heading">
  <h3 id="<?php echo escape($allergenId); ?>-title"><?php echo escape(t('menu.allergens')); ?></h3>
  <button type="button" class="allergen-dismiss" aria-label="<?php echo escape(t('close')); ?>">×</button>
 </div>
 <?php if($allergenDetails['base']): ?>
 <div class="allergen-chips">
  <?php foreach(array_unique($allergenDetails['base']) as $allergen): ?>
   <span class="allergen-chip"><?php echo escape($allergen); ?></span>
  <?php endforeach; ?>
 </div>
 <?php endif; ?>
 <?php if($choices): ?>
 <div class="allergen-choices">
  <p><?php echo escape(t($canOrder?'menu.selected_allergens':'menu.choice_allergens')); ?></p>
  <div class="allergen-chips">
   <?php foreach($choices as $allergen=>$owners): ?>
    <span class="allergen-chip" data-sources="<?php echo escape(implode(' ',$owners)); ?>"><?php echo escape($allergen); ?></span>
   <?php endforeach; ?>
  </div>
 </div>
 <?php endif; ?>
 <?php $reviewState=allergenState($product); ?>
 <?php if($reviewState==='none'):?>
 <p><?=escape(t('menu.allergens_none'))?></p>
 <?php elseif($reviewState==='pending'): ?>
 <p class="allergen-review"><?=escape(t('menu.allergens_unknown'))?></p>
 <?php endif; ?>
 <?php if($configuration['groups'] || $configuration['variants']): ?>
 <p class="allergen-help"><?php echo escape(t('menu.choice_allergens_help')); ?></p>
 <?php endif; ?>
</dialog>
