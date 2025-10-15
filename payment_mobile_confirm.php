<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../models/PaymentModel.php';
require_once __DIR__ . '/../models/RequestModel.php';

if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) {
  redirect('/public/dashboard.php');
}

$pid = (int)($_POST['pid'] ?? 0);
$pin = (string)($_POST['pin'] ?? '');

$data = $_SESSION['pay_mobile'][$pid] ?? null;
$ok   = $_SESSION['pay_mobile_verified'][$pid] ?? false;

if (!$pid || !$data || !$ok) redirect('/public/dashboard.php');
if (strlen($pin) < 4 || strlen($pin) > 8) {
  header('Location: '.BASE_URL.'/public/payment/mobile_password.php?pid='.$pid);
  exit;
}

$provider = strtoupper($data['provider']);
$msisdn   = $data['msisdn'];
$rid      = (int)$data['rid'];

// ---- mark paid ----
$txn = $provider.'-'.substr($msisdn, -4).'-'.date('YmdHis');
PaymentModel::updateStatus($pid, 'paid', $txn);

// ---- update request payment fields ----
$pdo = DB::pdo();
$pdo->prepare("UPDATE requests SET payment_status='paid', payment_txn=? WHERE id=?")->execute([$txn, $rid]);

// keep as 'pending' with note after payment
RequestModel::updateStatus($rid, 'pending', 'Mobile payment received');


// =================== Courier notification on payment success ===================
$root = dirname(__DIR__);
require_once $root . '/inc/notify.php'; // Notifier helper

// (1) Request + user meta
if (method_exists('RequestModel', 'findWithUser')) {
  $req = RequestModel::findWithUser($rid);
} else {
  // fallback: base request + user join
  $req = RequestModel::find($rid);
  if ($req) {
    $st = $pdo->prepare("SELECT student_id, name, email FROM users WHERE id=? LIMIT 1");
    $st->execute([(int)$req['user_id']]);
    if ($u = $st->fetch(PDO::FETCH_ASSOC)) {
      $req = array_merge($req, $u);
    }
  }
}

// (2) Payment meta
if (method_exists('PaymentModel', 'findById')) {
  $payment = PaymentModel::findById($pid);
} else {
  // fallback using env
  $cfg = require $root . '/.env.php';
  $payment = [
    'id'      => $pid,
    'method'  => 'mobile_banking',
    'txn'     => $txn,
    'amount'  => (float)($cfg['payment']['amount'] ?? 100),
    'currency'=> $cfg['payment']['currency'] ?? 'BDT',
  ];
}

// (3) Notify only if courier delivery + provider present
if ($req && ($req['delivery_method'] ?? '') === 'courier') {
  $prov = trim((string)($req['courier_provider'] ?? ''));
  if ($prov !== '') {
    Notifier::courier('PAYMENT_RECEIVED', $req, $payment);
  }
}
// ===============================================================================


// ---- cleanup session & redirect ----
unset($_SESSION['pay_mobile'][$pid], $_SESSION['pay_mobile_verified'][$pid]);

//header('Location: '.BASE_URL.'/public/request_view.php?id='.$rid);
header('Location: '.BASE_URL.'/public/payment/success.php?pid='.$pid);
exit;
