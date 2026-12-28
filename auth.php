<?php
ini_set('session.use_strict_mode', '1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start(); header('Cache-Control: no-store');
if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
function escape($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function valid_token() { return hash_equals($_SESSION['csrf'], (string)($_POST['csrf'] ?? '')); }
// PHP guard prevents account data being served by Apache/PHP.
function users_file() {
    $dir=__DIR__.'/data';
    if (!is_dir($dir) && !mkdir($dir,0700,true)) throw new RuntimeException('Account storage unavailable.');
    return $dir.'/users.php';
}
function load_users($handle) {
    rewind($handle); $raw=stream_get_contents($handle);
    if (!$raw) return [];
    $data=json_decode(substr($raw, strpos($raw,"\n")+1),true);
    if (!is_array($data)) throw new RuntimeException('Account storage unavailable.');
    return $data;
}
