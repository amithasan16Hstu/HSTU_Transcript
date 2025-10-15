<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';

if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) redirect('/public/dashboard.php');

$pid = (int)($_POST['pid'] ?? 0);
$otp = trim($_POST['otp'] ?? '');
$data = $_SESSION['pay_mobile'][$pid] ?? null;

if (!$pid || !$data) redirect('/public/dashboard.php');

if (time() > ($data['exp'] ?? 0)) {
  header('Location: '.BASE_URL.'/public/payment/mobile_otp.php?pid='.$pid.'&err=OTP expired'); exit;
}
if ($otp !== ($data['otp'] ?? '')) {
  header('Location: '.BASE_URL.'/public/payment/mobile_otp.php?pid='.$pid.'&err=Invalid OTP'); exit;
}
$_SESSION['pay_mobile_verified'][$pid] = true;
header('Location: '.BASE_URL.'/public/payment/mobile_password.php?pid='.$pid);
exit;
