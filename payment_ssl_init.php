<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../models/RequestModel.php';
require_once __DIR__ . '/../models/PaymentModel.php';

ensure_logged_in();

$rid = (int)($_POST['rid'] ?? 0);
if (!$rid) redirect('/public/dashboard.php');
$req = RequestModel::find($rid);
if (!$req || $req['user_id'] != $_SESSION['user']['id']) redirect('/public/dashboard.php');

$cfg = require __DIR__ . '/../.env.php';
$paycfg = $cfg['payment'] ?? [];
$amount = (float)($paycfg['amount'] ?? 100);
$currency = $paycfg['currency'] ?? 'BDT';
$ssl = $paycfg['sslcommerz'] ?? [];

if (!($ssl['store_id'] ?? '') || !($ssl['store_passwd'] ?? '')) {
    redirect('/public/payment/checkout.php?rid='.$rid);
}

$payment_id = PaymentModel::create($_SESSION['user']['id'], $rid, $amount, 'sslcommerz', 'sslcommerz');

$post_data = [
    'store_id' => $ssl['store_id'],
    'store_passwd' => $ssl['store_passwd'],
    'total_amount' => $amount,
    'currency' => $currency,
    'tran_id' => 'RID'.$rid.'P'.$payment_id,
    'success_url' => BASE_URL . '/public/payment/ssl_success.php?pid='.$payment_id,
    'fail_url' => BASE_URL . '/public/payment/ssl_fail.php?pid='.$payment_id,
    'cancel_url' => BASE_URL . '/public/payment/ssl_cancel.php?pid='.$payment_id,
    'cus_name' => $_SESSION['user']['name'] ?? 'Student',
    'cus_email' => $_SESSION['user']['email'] ?? 'student@example.com',
    'cus_add1' => 'HSTU',
    'cus_city' => 'Dhaka',
    'cus_country' => 'Bangladesh',
    'shipping_method' => 'NO',
    'product_name' => 'Transcript Fee',
    'product_category' => 'Education',
    'product_profile' => 'general'
];

$init_url = ($ssl['sandbox'] ?? true) ? 'https://sandbox.sslcommerz.com/gwprocess/v4/api.php' : 'https://securepay.sslcommerz.com/gwprocess/v4/api.php';

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $init_url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post_data));
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
$response = curl_exec($ch);
$httpcode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
if($response === false){
    PaymentModel::updateStatus($payment_id, 'failed', 'curl_error');
    redirect('/public/payment/checkout.php?rid='.$rid);
}
curl_close($ch);
$result = json_decode($response, true);

if (isset($result['GatewayPageURL']) && $httpcode == 200) {
    header("Location: " . $result['GatewayPageURL']);
    exit;
} else {
    PaymentModel::updateStatus($payment_id, 'failed', 'init_failed');
    redirect('/public/payment/checkout.php?rid='.$rid);
}
