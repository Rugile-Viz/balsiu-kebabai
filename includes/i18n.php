<?php
/** Server-rendered localization. Canonical catalog/cart data never depends on language. */
function language(): string { return ($_SESSION['language'] ?? 'lt') === 'en' ? 'en' : 'lt'; }
function initLanguage(): void {
    $requested=$_GET['lang']??null;
    if(is_string($requested) && in_array($requested,['lt','en'],true)){$_SESSION['language']=$requested;}
}
function translations(): array {
    static $messages;
    return $messages ??= require __DIR__.'/translations.php';
}
function t(string $key,array $values=[]): string {
    $entry=translations()[$key]??null;
    $text=is_array($entry)?($entry[language()==='en'?1:0]??$entry[0]):$key;
    foreach($values as $name=>$value){$text=str_replace('{'.$name.'}',(string)$value,$text);}
    return $text;
}
function localized(array $row,string $field='name'): string {
    $english=$row[$field.'_en']??'';
    return (language()==='en' && is_string($english) && trim($english)!=='')?$english:(string)($row[$field]??'');
}
function money(float|string $value): string {
    return number_format((float)$value,2,language()==='lt'?',':'.',' ').' €';
}
function shortMeatName(string $name): string {
    return match($name){
            'Kiaulienos kebabo mėsa'=>'Kiauliena', 'Vištienos kebabo mėsa'=>'Vištiena', 'Jautienos kebabo mėsa'=>'Jautiena',
            'Pork kebab meat'=>'Pork', 'Chicken kebab meat'=>'Chicken', 'Beef kebab meat'=>'Beef',
            default=>$name,
        };
}
/** Compact customer summary only; canonical option data and prices remain unchanged. */
function cartOptionSummary(array $option): string {
    $group=match($option['group_name']??''){
        'Pasirinkite mėsą'=>t('selection.meat'),
        'Pasirinkite padažą','Padažas'=>t('selection.sauce'),
        default=>localized($option,'group_name'),
    };
    $name=localized($option);
    if(($option['group_name']??'')==='Pasirinkite mėsą'){
        $name=mb_strtolower(shortMeatName($name),'UTF-8');
    }elseif(in_array($option['group_name']??'',['Pasirinkite padažą','Padažas'],true)){
        $name=mb_strtolower($name,'UTF-8');
    }
    $delta=(float)($option['price_delta']??0);
    return $group.': '.$name.($delta>0?' (+'.money($delta).')':'');
}
function languageUrl(string $lang): string {
    $params=$_GET;$params['lang']=$lang;
    return '?'.http_build_query($params);
}
/** Legacy procedural validation stays canonical; translate at the public presentation boundary. */
function publicMessage(string $message): string {
    if(language()==='lt'){return $message;}
    foreach(translations() as $pair){if(is_array($pair) && $pair[0]===$message){return $pair[1];}}
    if(preg_match('/^Patikrinkite grupės „(.+)“ pasirinkimų skaičių\.$/u',$message,$m)){
        $group=dbStatement('SELECT name,name_en FROM modifier_groups WHERE name=? LIMIT 1',[$m[1]])->fetch();
        return t('error.group',['group'=>$group?localized($group):$m[1]]);
    }
    return $message;
}
