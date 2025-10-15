<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/RequestModel.php';

ensure_logged_in();
if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) redirect('/public/dashboard.php');

$rid = (int)($_POST['rid'] ?? 0);
$provider = strtolower(trim($_POST['provider'] ?? ''));
$msisdn = preg_replace('/\D/','', $_POST['msisdn'] ?? '');

if (!$rid || !in_array($provider, ['bkash','nagad','rocket'], true)) redirect('/public/dashboard.php');
if (!preg_match('/^01\d{9}$/', $msisdn)) redirect('/public/payment/checkout.php?rid='.$rid);

$cfg = require __DIR__ . '/../.env.php';
$amount = (float)($cfg['payment']['amount'] ?? 100);

// init payment row
$pid = PaymentModel::create($_SESSION['user']['id'], $rid, $amount, $provider, 'mobile_mock');
PaymentModel::updateStatus($pid, 'pending', 'otp_sent');

// generate 6-digit OTP (5 min expiry)
$otp = str_pad((string)random_int(0,999999), 6, '0', STR_PAD_LEFT);
$_SESSION['pay_mobile'][$pid] = [
  'provider'=>$provider, 'msisdn'=>$msisdn, 'otp'=>$otp, 'exp'=>time()+300, 'rid'=>$rid
];

header('Location: '.BASE_URL.'/public/payment/mobile_otp.php?pid='.$pid);
exit;
