<?php if(!empty($configuration['missing'])):?>
<span class="stock-notice"><?=escape(t('menu.missing_stock',['items'=>implode(', ',$configuration['missing'])]))?></span>
<?php endif;?>
