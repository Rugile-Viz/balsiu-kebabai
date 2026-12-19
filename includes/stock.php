<?php
const STOCK_TARGETS=['products','product_variants','modifier_options'];
const STOCK_LABELS=['AVAILABLE'=>'Yra','LOW'=>'Baigiasi','OUT'=>'Pasibaigė'];

// Use current locking reads at checkout, even if a cart was rendered earlier.
function stockState(bool $lock=false):array {
    $suffix=$lock?' LOCK IN SHARE MODE':'';
    $state=['out'=>[],'links'=>[],'mix'=>[]];
    foreach(dbStatement('SELECT id,status,notice_only,name,name_en FROM stock_resources'.$suffix) as $row){
        if($row['notice_only'])$state['notices'][$row['id']]=localized($row);
        if($row['status']==='OUT')$state['out'][$row['id']]=true;
    }
    foreach(STOCK_TARGETS as $type){
        foreach(dbStatement("SELECT resource_id,target_id FROM stock_$type".$suffix) as $row){
            if($type==='products' && isset($state['notices'][$row['resource_id']])){
                $state['salad'][$row['target_id']][$row['resource_id']]=$state['notices'][$row['resource_id']];
            }else{
                $state['links'][$type][$row['target_id']][$row['resource_id']]=true;
            }
        }
    }
    foreach(dbStatement('SELECT mix_id,sauce_id FROM sauce_components'.$suffix) as $row){
        $state['mix'][$row['mix_id']][]=$row['sauce_id'];
    }
    foreach($state['mix'] as $mix=>$components){
        foreach($components as $id){
            $state['links']['modifier_options'][$mix]=($state['links']['modifier_options'][$mix]??[])+($state['links']['modifier_options'][$id]??[]);
        }
    }
    return $state;
}

function stockMissing(array $state,string $type,int $id):bool {
    return (bool)array_intersect_key($state['links'][$type][$id]??[],$state['out']);
}

// Never turn an exhausted set of required sizes into a size-free product.
function stockConfiguration(int $id,array $config,array $state):array {
    $blocked=stockMissing($state,'products',$id);
    $config['missing']=array_intersect_key($state['salad'][$id]??[],$state['out']);
    $variants=$config['variants'];
    $config['variants']=array_values(array_filter($variants,fn($v)=>!stockMissing($state,'product_variants',$v['id'])));
    if(count($variants)!==count($config['variants']) && !array_filter($config['variants'],fn($v)=>$v['availability']==='AVAILABLE'))$blocked=true;
    foreach($config['groups'] as &$group){
        $options=$group['options'];
        $group['options']=array_values(array_filter($options,fn($o)=>!stockMissing($state,'modifier_options',$o['id'])));
        if(count($options)!==count($group['options']) && count(array_filter($group['options'],fn($o)=>$o['availability']==='AVAILABLE'))<$group['min_selected'])$blocked=true;
    }
    unset($group);
    $config['groups']=array_values(array_filter($config['groups'],fn($g)=>$g['options'] || $g['min_selected']));
    $config['blocked']=$blocked;
    return $config;
}

function stockPreview(int $resource,array $state):array {
    $next=$state;
    $next['out'][$resource]=true;
    $changes=['hidden'=>[],'choices'=>[],'notice'=>[]];
    foreach(getMenuItems(false) as $p){
        $id=(int)$p['id'];
        $raw=rawConfiguration($id);
        $before=stockConfiguration($id,$raw,$state);
        $after=stockConfiguration($id,$raw,$next);
        if($before['blocked'] || $before===$after)continue;
        $label=$p['category_name'].' · '.$p['name'];
        if($after['blocked']){
            $changes['hidden'][]=$label;
        }else{
            if(isset($after['missing'][$resource]))$changes['notice'][]=$label;
            $lost=[];
            foreach($before['variants'] as $v)if(stockMissing($next,'product_variants',$v['id']))$lost[]=$v['name'];
            foreach($before['groups'] as $g)foreach($g['options'] as $o)if(stockMissing($next,'modifier_options',$o['id']))$lost[]=$o['name'];
            if($lost)$changes['choices'][]=$label.' — '.implode(', ',$lost);
        }
    }
    return $changes;
}
