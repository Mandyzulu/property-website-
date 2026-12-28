<?php
session_name('KASI_ADMIN');require __DIR__.'/../auth.php';
if(!empty($_SESSION['admin_authenticated'])){header('Location: ../admin.php');exit;}
$error='';$credentials=require __DIR__.'/credentials.php';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!valid_token())$error='Please reload this page and try again.';
 elseif(($_SESSION['admin_retry_after']??0)>time())$error='Please wait a minute before trying again.';
 else {
  $email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
  if($email===$credentials['email']&&strlen($password)<=72&&password_verify($password,$credentials['password_hash'])){
   session_regenerate_id(true);$_SESSION=['admin_authenticated'=>true,'email'=>$email,'client'=>'Khumo','csrf'=>bin2hex(random_bytes(32))];header('Location: ../admin.php');exit;
  }
  $_SESSION['admin_attempts']=($_SESSION['admin_attempts']??0)+1;
  if($_SESSION['admin_attempts']>=5){$_SESSION['admin_retry_after']=time()+60;$_SESSION['admin_attempts']=0;}
  $error='The administrator email or password is incorrect.';
 }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Administrator Sign In | Kasi & Suburb Restorations</title><link rel="stylesheet" href="../assets/style.css?v=9"><link rel="stylesheet" href="../assets/pages.css?v=9"></head><body><header><a class="brand" href="../index.php"><img src="../assets/logo.png" alt="Kasi & Suburb Restorations"></a><a class="nav-login" href="../index.php">Visit client website ↗</a></header><main class="hero" style="background-image:url('../assets/hero-craft.jpg')"><div class="hero-overlay"></div><div class="hero-inner"><div class="hero-copy"><p class="eyebrow light">KASI & SUBURB RESTORATIONS</p><h1>Behind every home,<br><em>a clear plan.</em></h1><p class="intro">Your dedicated administrator workspace for properties, viewings and client enquiries.</p></div><section class="login-panel"><p class="eyebrow">ADMINISTRATOR ACCESS</p><h2>Welcome back.</h2><p>Sign in to manage your website.</p><?php if($error): ?><p class="notice error" role="alert"><?= escape($error) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>"><label for="email">Administrator email</label><input type="email" id="email" name="email" autocomplete="username" required maxlength="254" value="<?= escape($_POST['email']??'') ?>"><label for="password">Password</label><div class="password-wrap"><input type="password" id="password" name="password" autocomplete="current-password" required maxlength="72"><button type="button" id="show" aria-pressed="false">Show</button></div><button class="button primary sign-in">Sign in to Admin Workspace →</button></form><div class="login-bottom">Looking for your client account? <a href="../index.php#login">Client sign in →</a></div></section></div></main><script>const b=document.getElementById('show'),p=document.getElementById('password');b.addEventListener('click',()=>{const on=p.type==='password';p.type=on?'text':'password';b.textContent=on?'Hide':'Show';b.setAttribute('aria-pressed',String(on))});</script></body></html>
