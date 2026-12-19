<?php
// Called only after ADMIN, CSRF and product field validation.
function storeProductPhoto(?array $file):?string {
    if(!$file || ($file['error']??null)===UPLOAD_ERR_NO_FILE)return null;
    $tmp=$file['tmp_name']??null;
    if(($file['error']??null)!==UPLOAD_ERR_OK || !is_string($tmp) || !is_uploaded_file($tmp)
        || filesize($tmp)>5*1024*1024){
        throw new InvalidArgumentException('Nuotraukos įkelti nepavyko. Pasirinkite iki 5 MB failą.');
    }
    $types=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
    $mime=(new finfo(FILEINFO_MIME_TYPE))->file($tmp);
    $info=@getimagesize($tmp);
    if(!isset($types[$mime]) || !$info || $info['mime']!==$mime || !$info[0] || !$info[1] ||
        $info[0]>6000 || $info[1]>6000 || $info[0]*$info[1]>24000000){
        throw new InvalidArgumentException('Pasirinkite JPG, PNG arba WebP nuotrauką iki 24 megapikselių ir 6000 px vienoje kraštinėje.');
    }
    $name='product-'.bin2hex(random_bytes(16)).'.'.$types[$mime];
    if(!move_uploaded_file($tmp,dirname(__DIR__).'/images/'.$name)){
        throw new InvalidArgumentException('Nepavyko išsaugoti nuotraukos. Patikrinkite aplanko rašymo teises.');
    }
    return $name;
}
