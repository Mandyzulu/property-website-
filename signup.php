<?php
require __DIR__.'/auth.php'; $error=''; $name=''; $email='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $name=trim((string)($_POST['name'] ?? '')); $email=strtolower(trim((string)($_POST['email'] ?? ''))); $password=(string)($_POST['password'] ?? '');
    if (!valid_token()) $error='Please reload the page and try again.';
    elseif (strlen($name)<2 || strlen($name)>100 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254) $error='Please enter your name and a valid email address.';
    elseif (strlen($password)<8 || strlen($password)>72) $error='Use a password between 8 and 72 characters.';
    elseif ($password !== (string)($_POST['confirm'] ?? '')) $error='Your passwords do not match.';
    else {
        $handle=null;
        try {
            $handle=fopen(users_file(),'c+'); if (!$handle || !flock($handle,LOCK_EX)) throw new RuntimeException();
            $users=load_users($handle);
            if (isset($users[$email])) $error='An account already exists for this email. Please sign in.';
            else {
                $users[$email]=['name'=>$name,'hash'=>password_hash($password,PASSWORD_DEFAULT)];
                $payload="<?php exit; ?>\n".json_encode($users,JSON_THROW_ON_ERROR);
                rewind($handle); if (!ftruncate($handle,0) || fwrite($handle,$payload)!==strlen($payload) || !fflush($handle)) throw new RuntimeException();
                flock($handle,LOCK_UN); fclose($handle); $handle=null;
                session_regenerate_id(true); $_SESSION['client']=$name; $_SESSION['email']=$email; $target=$_SESSION['return_to']??'account.php';unset($_SESSION['return_to']);header('Location: '.$target); exit;
            }
        } catch (Throwable $e) { $error='We could not create your account. Please try again later.'; }
        finally { if (is_resource($handle)) { flock($handle,LOCK_UN); fclose($handle); } }
    }
}
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Create your account | Kasi & Suburb Restorations</title><link rel="stylesheet" href="assets/style.css?v=8"></head><body><header><a class="brand" href="index.php"><img src="assets/logo.png" alt="Kasi & Suburb Restorations"></a><a class="nav-login" href="index.php#login">Back to sign in →</a></header><main class="hero"><div class="hero-overlay"></div><div class="hero-inner"><div class="hero-copy"><p class="eyebrow light">YOUR NEXT CHAPTER STARTS HERE</p><h1>New possibilities.<br><em>Your own space.</em></h1><p class="intro">Create your account and start exploring homes with potential.</p><a class="text-link" href="index.php#properties">Browse properties first →</a></div><section class="login-panel"><p class="eyebrow">WELCOME TO KASI & SUBURB</p><h2>Create an account.</h2><p>Let’s start your next chapter.</p><?php if($error): ?><p role="alert"><?= escape($error) ?></p><?php endif; ?><form method="post"><input type="hidden" name="csrf" value="<?= escape($_SESSION['csrf']) ?>"><label for="name">Full name</label><input id="name" name="name" autocomplete="name" required minlength="2" maxlength="100" value="<?= escape($name) ?>"><label for="email">Email address</label><input id="email" name="email" type="email" autocomplete="email" required maxlength="254" value="<?= escape($email) ?>"><label for="password">Password</label><input id="password" name="password" type="password" autocomplete="new-password" required minlength="8" maxlength="72"><label for="confirm">Confirm password</label><input id="confirm" name="confirm" type="password" autocomplete="new-password" required minlength="8" maxlength="72"><button class="button primary sign-in">Create account →</button></form><div class="login-bottom">Already have an account? <a href="index.php#login">Sign in</a></div></section></div></main><a class="whatsapp-float" href="https://wa.me/27624183702" target="_blank" rel="noopener noreferrer" aria-label="Chat with Kasi and Suburb Restorations on WhatsApp" title="Chat on WhatsApp"><svg viewBox="0 0 32 32" aria-hidden="true" focusable="false"><path fill="currentColor" d="M16 3a12 12 0 0 0-10.3 18.15L4 28l7.03-1.64A12 12 0 1 0 16 3zm0 2.3a9.7 9.7 0 1 1-4.48 18.3l-.4-.2-3.9.91.96-3.77-.25-.4A9.7 9.7 0 0 1 16 5.3z"/><path fill="currentColor" d="M12.3 9.8c-.25-.6-.5-.62-.74-.63h-.63c-.23 0-.61.08-.92.42-.32.34-1.2 1.17-1.2 2.86s1.23 3.32 1.4 3.55c.17.23 2.4 3.67 5.82 5.15.81.35 1.45.56 1.95.72.82.26 1.57.23 2.16.14.66-.1 2.03-.83 2.32-1.63.29-.8.29-1.49.2-1.63-.08-.14-.31-.23-.66-.4-.35-.17-2.04-1.01-2.35-1.13-.32-.11-.55-.17-.78.17-.23.35-.89 1.13-1.1 1.36-.2.23-.4.26-.75.09-.35-.18-1.47-.54-2.8-1.73-1.04-.93-1.74-2.08-1.94-2.43-.2-.34-.02-.53.15-.7.16-.16.35-.4.52-.6.17-.2.23-.34.34-.57.12-.23.06-.43-.03-.6-.08-.17-.75-1.85-1.06-2.51z"/></svg><span class="whatsapp-label">Chat with us</span></a></body></html>
