<?php
require_once __DIR__.'/auth.php';
function records($name, $mutate=null) {
 $file=__DIR__.'/data/'.$name.'.php';
 if (!is_dir(dirname($file))) mkdir(dirname($file),0700,true);
 $h=fopen($file,'c+'); if (!$h || !flock($h,LOCK_EX)) throw new RuntimeException('Storage unavailable');
 try { $items=load_users($h); if ($mutate) { $before=$items; $items=$mutate($items); if($items===$before)return $items; $raw="<?php exit; ?>\n".json_encode($items,JSON_THROW_ON_ERROR); rewind($h); if (!ftruncate($h,0) || fwrite($h,$raw)!==strlen($raw) || !fflush($h)) throw new RuntimeException('Storage unavailable'); } return $items; }
 finally { flock($h,LOCK_UN); fclose($h); }
}
function owner_id(){return $_SESSION['email'] ?? '';}
function must_login(){if (!owner_id()){$route=basename(parse_url($_SERVER['REQUEST_URI']??'',PHP_URL_PATH)??'');$allowed=['viewing.php','sell.php','account.php','property.php','area.php','admin.php'];if(in_array($route,$allowed)){$_SESSION['return_to']=$route;$id=(int)($_GET['id']??0);if($id>0&&in_array($route,['viewing.php','property.php']))$_SESSION['return_to'].='?id='.$id;}header('Location: index.php#login');exit;}}
$initial_properties=[
1=>['title'=>'A solid foundation.','area'=>'Vereeniging','price'=>450000,'description'=>'Brick character and room to reimagine. A project for someone who sees the possibilities.'],
2=>['title'=>'Make it your own.','area'=>'Johannesburg','price'=>520000,'description'=>'An established home awaiting thoughtful repairs, a refreshed garden and a new beginning.'],
3=>['title'=>'Character worth keeping.','area'=>'Soweto','price'=>400000,'description'=>'Warm character, mature trees and a chance to bring a much-loved home back to life.'],
4=>['title'=>'A new chapter awaits.','area'=>'Bophelong','price'=>460000,'description'=>'A practical home ready for exterior improvements and a fresh approach to everyday living.']];

// One shared catalogue drives public listings, clients and administration.
$all_properties=records('properties',function($items)use($initial_properties){
 if($items)return $items;
 foreach($initial_properties as $id=>&$house){$house['image']='assets/house-'.$id.'.jpg';$house['status']='Available';$house['condition']='Restoration opportunity';$house['bedrooms']='';$house['bathrooms']='';$house['parking']='';$house['updated']=date('c');}
 return $initial_properties;
});
$properties=array_filter($all_properties,fn($h)=>in_array($h['status']??'Available',['Available','Under offer','Sold']));
function is_admin(){return session_name()==='KASI_ADMIN' && !empty($_SESSION['admin_authenticated']);}
function must_admin(){if(!is_admin()){header('Location: admin/');exit;}}
function property_image($h){$path=$h['image']??'assets/hero.jpg';return preg_match('#^assets/(?:house-[0-9]+\.jpg|uploads/[a-f0-9]+\.(?:jpg|png|webp))$#',$path)?$path:'assets/hero.jpg';}
function audit_event($action,$subject){records('activity',function($r)use($action,$subject){$r[]=['when'=>date('c'),'actor'=>owner_id(),'action'=>$action,'subject'=>$subject];return array_slice($r,-1000);});}

function client_sync_hash(){
 $mine=array_values(array_filter(records('requests'),fn($r)=>($r['owner']??'')===owner_id()));
 $saved=records('saved')[owner_id()]??[];
 return hash('sha256',json_encode([$mine,$saved,records('properties')]));
}
