<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/RequestModel.php';

ensure_logged_in();
$rid = (int)($_POST['rid'] ?? 0);
$method = trim($_POST['method'] ?? '');
$txn = trim($_POST['txn'] ?? '');
if (!$rid || !$method || !$txn) redirect('/public/dashboard.php');

$cfg = require __DIR__ . '/../.env.php';
$amount = (float)($cfg['payment']['amount'] ?? 100);

$pid = PaymentModel::create($_SESSION['user']['id'], $rid, $amount, $method, 'manual');
PaymentModel::updateStatus($pid, 'paid', $txn);

// Request update
$pdo = DB::pdo();
$pdo->prepare("UPDATE requests SET payment_status='paid', payment_txn=? WHERE id=?")
    ->execute([$txn, $rid]);

RequestModel::updateStatus($rid, 'pending', 'Manual payment received');

redirect('/public/request_view.php?id=' . $rid);
