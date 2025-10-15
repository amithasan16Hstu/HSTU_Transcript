<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../models/RequestModel.php';

ensure_logged_in();
if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) redirect('/public/dashboard.php');

$program = trim($_POST['program'] ?? '');
$session = trim($_POST['session'] ?? '');
$copies = (int)($_POST['copies'] ?? 1);
$delivery = trim($_POST['delivery'] ?? '');
$address = trim($_POST['address'] ?? '');
$payment_status = trim($_POST['payment_status'] ?? 'unpaid');
$payment_txn = trim($_POST['payment_txn'] ?? '');

if (!$program || !$session || $copies < 1 || !in_array($delivery, ['pickup','courier','email'], true)) {
    redirect('/public/dashboard.php');
}

$id = RequestModel::create($_SESSION['user']['id'], $program, $session, $copies, $delivery, $address, $payment_status, $payment_txn);
//redirect('/public/request_view.php?id=' . $id);
//redirect('/public/request_view.php?id=' . $id);
redirect('/public/payment/checkout.php?rid=' . $id);

