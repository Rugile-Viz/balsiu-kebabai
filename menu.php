<?php
require_once __DIR__.'/includes/bootstrap.php';
$onlineOrderingActive=customerOrderingState()==='open';
$pageTitle=t('nav.menu');
$pageDescription=t('seo.menu');
if($_SERVER['REQUEST_METHOD']==='POST'){
 $json=($_SERVER['HTTP_ACCEPT']??'')==='application/json';
 if($json)header('Content-Type: application/json; charset=utf-8');
 if(!$onlineOrderingActive){
  http_response_code(403);
  exit($json?json_encode(['error'=>orderingNotice()]):escape(orderingNotice()));
 }
 try {
  validateCartToken($_POST['cart_token']??null);
  $variant=($_POST['variant_id']??'')!==''?cartInteger($_POST['variant_id']):null;
  $options=$_POST['options']??[];
  if(!is_array($options)){throw new InvalidArgumentException('Netinkami pasirinkimai.');}
  $options=array_values(array_filter($options,fn($v)=>$v!==''));
  $_SESSION['cart']=addProductToCart($_SESSION['cart'],cartInteger($_POST['product_id']??null),cartInteger($_POST['quantity']??'1',1,99),$variant,$options,$_POST['item_note']??'');
  if($json){
   $count=getCartCount($_SESSION['cart']);
   exit(json_encode(['count'=>$count,'summary'=>t('cart.items',['count'=>$count]).' · '.money(getCartTotal($_SESSION['cart']))]));
  }
  $_SESSION['cart_message']=t('menu.added');
 }catch(InvalidArgumentException $e){
  if($json){http_response_code(422);exit(json_encode(['error'=>publicMessage($e->getMessage())]));}
  $_SESSION['cart_message']=publicMessage($e->getMessage());}
 header('Location: '.siteUrl('cart.php'),true,303);exit;
}
$categories=getMenuByCategory();
$preview=isset($_GET['preview']) && adminLoggedIn() && ($_SESSION['staff_role']??'')==='ADMIN';
if($preview){
 try{$previewId=cartInteger($_GET['preview']);}catch(InvalidArgumentException $e){$previewId=0;}
 $previewProduct=dbStatement('SELECT p.*,c.name category_name,c.name_en category_name_en FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=?',[$previewId])->fetch();
 if($previewProduct){$categories=[['id'=>(int)$previewProduct['category_id'],'name'=>$previewProduct['category_name'],'name_en'=>$previewProduct['category_name_en'],'products'=>[$previewProduct]]];}
}
require __DIR__.'/includes/header.php';
?>
<main id="main-content" class="menu-main">
 <noscript><style>.product-dialog{display:block;position:static;margin:20px auto;max-height:none;border-radius:22px}.dialog-close,.product-open{pointer-events:none}.dialog-close{display:none}</style><p class="container"><?php echo $onlineOrderingActive?escape(t('menu.no_js')):''; ?></p></noscript>
 <div class="container menu-heading"><h1><?php echo escape(t('menu.title')); ?></h1>
 <?php if(!$onlineOrderingActive && customerOrderingState()!=='off'): ?><p class="ordering-notice" role="status"><?php echo escape(orderingNotice()); ?></p><?php endif; ?>
 <?php if($preview): ?><p class="ordering-notice"><?php echo escape(t('menu.preview')); ?></p><?php endif; ?></div>
 <nav class="category-nav" aria-label="<?php echo escape(t('menu.categories')); ?>"><div class="category-chips container">
 <?php foreach($categories as $category): ?><a href="#category-<?php echo (int)$category['id']; ?>"><?php echo escape(localized($category)); ?></a><?php endforeach; ?>
 </div></nav>
 <div class="container menu-content">
 <?php if(!$categories): ?><p class="empty-state"><?php echo escape(t('menu.empty')); ?></p><?php endif; ?>
 <?php foreach($categories as $category): ?><section class="menu-section" id="category-<?php echo (int)$category['id']; ?>" aria-labelledby="heading-<?php echo (int)$category['id']; ?>"><div class="category-heading"><h2 id="heading-<?php echo (int)$category['id']; ?>"><?php echo escape(localized($category)); ?></h2></div><div class="product-grid">
 <?php foreach($category['products'] as $product):
 require __DIR__.'/includes/product-card.php'; ?>
 <?php endforeach; ?></div></section><?php endforeach; ?>
 </div>
 <?php foreach($categories as $category){foreach($category['products'] as $product){require __DIR__.'/includes/product-dialog.php';}} ?>
</main>
<?php require __DIR__.'/includes/footer.php'; ?>
