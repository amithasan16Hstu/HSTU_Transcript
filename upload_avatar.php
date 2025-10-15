<?php
session_start();
$root = dirname(__DIR__);

require_once $root . '/inc/config.php';
require_once $root . '/inc/utils.php';
require_once $root . '/inc/csrf.php';
require_once $root . '/inc/auth.php';

ensure_logged_in();
$userId = (int)($_SESSION['user']['id'] ?? 0);
if (!$userId) redirect('/public/login.php');

/**
 * CSRF verify (compatible):
 * - Tries CSRF::verify / ::check / ::validate / ::match if available
 * - Otherwise falls back to session tokens: $_SESSION['csrf'] / 'csrf_token' / '_csrf'
 */
function csrf_ok(string $token): bool {
  if ($token === '') return false;

  if (class_exists('CSRF')) {
    foreach (['verify','check','validate','match'] as $m) {
      if (method_exists('CSRF', $m)) {
        return (bool) CSRF::$m($token);
      }
    }
    // Some implementations expose current token via CSRF::token()
    if (method_exists('CSRF', 'token')) {
      $current = (string) CSRF::token(); // beware: some libs regenerate; fallback below will catch if mismatch
      if ($current && hash_equals($current, $token)) return true;
    }
  }

  foreach (['csrf', 'csrf_token', '_csrf'] as $k) {
    if (!empty($_SESSION[$k]) && hash_equals((string)$_SESSION[$k], $token)) {
      return true;
    }
  }
  return false;
}

// ---- CSRF check ----
$postedToken = (string)($_POST['csrf'] ?? '');
if (!csrf_ok($postedToken)) {
  redirect('/public/dashboard.php?err=csrf');
}

// ---- File checks ----
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
  redirect('/public/dashboard.php?err=upload');
}

$maxSize = 4 * 1024 * 1024; // 4MB
if ($_FILES['avatar']['size'] > $maxSize) {
  redirect('/public/dashboard.php?err=size');
}

$tmp  = $_FILES['avatar']['tmp_name'];
$info = @getimagesize($tmp);
if (!$info) redirect('/public/dashboard.php?err=type');
$mime = strtolower($info['mime'] ?? '');

// ---- Prepare output dir ----
$dir = $root . '/uploads/avatars';
if (!is_dir($dir)) @mkdir($dir, 0755, true);

// ---- Try to normalize -> 256x256 JPG ----
$ok = false;
if (function_exists('imagecreatetruecolor')) {
  if (strpos($mime,'png')!==false && function_exists('imagecreatefrompng'))      $src = @imagecreatefrompng($tmp);
  elseif (strpos($mime,'jpeg')!==false && function_exists('imagecreatefromjpeg')) $src = @imagecreatefromjpeg($tmp);
  elseif (strpos($mime,'jpg')!==false && function_exists('imagecreatefromjpeg'))  $src = @imagecreatefromjpeg($tmp);
  elseif (strpos($mime,'gif')!==false && function_exists('imagecreatefromgif'))   $src = @imagecreatefromgif($tmp);
  else $src = null;

  if ($src) {
    $w = imagesx($src); $h = imagesy($src);
    $side = min($w,$h);
    $sx = (int)(($w-$side)/2); $sy = (int)(($h-$side)/2);

    $dst = imagecreatetruecolor(256,256);
    $bg = imagecolorallocate($dst, 12, 19, 27);
    imagefilledrectangle($dst,0,0,256,256,$bg);
    imagecopyresampled($dst,$src,0,0,$sx,$sy,256,256,$side,$side);

    $out = $dir . "/{$userId}.jpg";
    // cleanup old formats
    @unlink($dir . "/{$userId}.jpeg"); @unlink($dir . "/{$userId}.png");
    $ok = imagejpeg($dst, $out, 88);
    imagedestroy($src); imagedestroy($dst);
  }
}

// ---- Fallback: just move original file (as .jpg name) ----
if (!$ok) {
  $out = $dir . "/{$userId}.jpg";
  @unlink($out);
  $ok = @move_uploaded_file($tmp, $out);
}

redirect('/public/dashboard.php?avatar='.($ok?'1':'0'));
