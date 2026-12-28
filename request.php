<?php
require_once __DIR__.'/layout.php';
if(in_array($kind,['viewing','sell']) || $_SERVER['REQUEST_METHOD']==='POST')must_login();
$error='';$success=''; date_default_timezone_set('Africa/Johannesburg');
function valid_date($value){$d=DateTimeImmutable::createFromFormat('!Y-m-d',(string)$value);return $d && $d->format('Y-m-d')===$value;}
if ($_SERVER['REQUEST_METHOD']==='POST') {
 $name=trim((string)($_POST['name']??''));$email=strtolower(trim((string)($_POST['email']??'')));$phone=trim((string)($_POST['phone']??''));$body=trim((string)($_POST['message']??''));
 if (!valid_token()) $error='Please reload this page and try again.';
 elseif(strlen($name)<2 || strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254 || !preg_match('/^[+0-9 ()-]{7,25}$/',$phone) || strlen($body)>3000) $error='Please check your name, email, phone and message.';
 elseif(empty($_POST['consent'])) $error='Please allow us to use your details to respond to your request.';
 elseif($kind==='viewing' && ((!isset($properties[(int)($_POST['property']??0)]) || ($properties[(int)($_POST['property']??0)]['status']??'')!=='Available') || !valid_date($_POST['date']??'') || ($_POST['date']??'')<date('Y-m-d') || !in_array($_POST['time']??'',['09:00','10:00','11:00','12:00','13:00','14:00','15:00']) || (int)($_POST['people']??0)<1 || (int)($_POST['people']??0)>6)) $error='Select a property, a current or future date, a viewing time and 1–6 attendees.';
 elseif($kind==='sell' && (strlen(trim((string)($_POST['address']??'')))<5 || strlen((string)($_POST['address']??''))>300 || !in_array($_POST['condition']??'',['Needs repairs','Vacant / neglected','Partially renovated','Other']))) $error='Please enter the property address and its condition.';
 else {
  try { $ref=strtoupper(substr($kind,0,3)).'-'.date('ymd').'-'.strtoupper(bin2hex(random_bytes(3)));
   $item=['ref'=>$ref,'kind'=>$kind,'owner'=>owner_id(),'name'=>$name,'email'=>$email,'phone'=>$phone,'message'=>$body,'created'=>date('c'),'status'=>'Pending'];
   if($kind==='viewing')$item['property_title']=$properties[(int)$_POST['property']]['title'];
   foreach(['property','date','time','people','address','condition'] as $key) if(isset($_POST[$key])) $item[$key]=substr((string)$_POST[$key],0,300);
   records('requests',function($r)use($item){$r[]=$item;return $r;});$_SESSION['csrf']=bin2hex(random_bytes(32));$success='Your request has been received. Reference: '.$ref.'. Our team will contact you. A viewing is confirmed only after approval.';
  } catch(Throwable $e){$error='We could not save your request. Please try again later.';}
 }
}
function contact_fields(){ ?><label for="name">Full name *</label><input id="name" name="name" autocomplete="name" required minlength="2" maxlength="100" value="<?= escape($_POST['name']??$_SESSION['client']??'') ?>"><label for="email">Email address *</label><input id="email" type="email" name="email" autocomplete="email" required maxlength="254" value="<?= escape($_POST['email']??owner_id()) ?>"><label for="phone">Phone number *</label><input id="phone" type="tel" name="phone" autocomplete="tel" required maxlength="25" value="<?= escape($_POST['phone']??'') ?>"><?php }
function consent_fields(){ ?><label for="message">Message / special requests</label><textarea id="message" name="message" rows="4" maxlength="3000"><?= escape($_POST['message']??'') ?></textarea><label class="checkbox"><input type="checkbox" name="consent" value="1" required> I agree that my details may be used to respond to this request.</label><?php }
function feedback(){global $error,$success;if($error)echo '<p class="notice error" role="alert">'.escape($error).'</p>';if($success)echo '<p class="notice" role="status">'.escape($success).'</p>';}
