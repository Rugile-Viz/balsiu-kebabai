<?php
function recentCookieName(): string {
    return 'bk_orders_'.substr(hash('sha256',appConfig('DB_NAME').siteUrl()),0,12);
}

function recentTokens(): array {
    $value=$_COOKIE[recentCookieName()]??'';
    if(!is_string($value))return [];
    return array_slice(array_unique(array_filter(explode('.',$value),
        static fn($token)=>preg_match('/^[a-f0-9]{64}$/D',$token))),0,12);
}

function rememberOrder(string $token): void {
    $tokens=array_slice(array_unique(array_merge([$token],recentTokens())),0,12);
    setcookie(recentCookieName(),implode('.',$tokens),[
        'expires'=>strtotime('tomorrow'),
        'path'=>siteUrl(),
        'secure'=>session_get_cookie_params()['secure'],
        'httponly'=>true,'samesite'=>'Lax',
    ]);
}

// Only return numbers for orders whose private token belongs to this browser.
function recentOrders(): array {
    $hashes=[];
    foreach(recentTokens() as $token)$hashes[]=hash('sha256',$token);
    if(!$hashes)return [];
    $params=implode(',',array_fill(0,count($hashes),'?'));
    return dbStatement("SELECT id FROM orders WHERE tracking_token_hash IN ($params) AND anonymized_at IS NULL ORDER BY id DESC",$hashes)->fetchAll();
}

function recentOrderToken(int $id): string {
    if($id<1 || !recentTokens())return '';
    $hash=dbStatement('SELECT tracking_token_hash FROM orders WHERE id=? AND anonymized_at IS NULL',[$id])->fetchColumn();
    if(is_string($hash))foreach(recentTokens() as $token){
        if(hash_equals($hash,hash('sha256',$token)))return $token;
    }
    return '';
}
