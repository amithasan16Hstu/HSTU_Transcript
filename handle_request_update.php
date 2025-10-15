<?php
// actions/handle_request_update.php
session_start();

require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../models/RequestModel.php';

// optional (থাকলে courier/email নোটিফাই করবে)
$notifyAvailable = @include_once __DIR__ . '/../inc/notify.php';

ensure_logged_in();
if (($_SESSION['user']['role'] ?? '') !== 'admin') {
  redirect('/public/index.php');
}

if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) {
  redirect('/public/admin/requests.php?err=csrf');
}

$rid     = (int)($_POST['id'] ?? 0);
$status  = trim((string)($_POST['status'] ?? ''));
$remarks = trim((string)($_POST['remarks'] ?? ''));

$allowed = ['pending','approved','rejected','issued'];
if (!$rid || !in_array($status, $allowed, true)) {
  redirect('/public/admin/requests.php?err=badreq');
}

// রিকোয়েস্ট লোড
$pdo = DB::pdo();
$st = $pdo->prepare("SELECT r.*, u.name, u.email, u.student_id
                     FROM requests r
                     LEFT JOIN users u ON u.id = r.user_id
                     WHERE r.id=? LIMIT 1");
$st->execute([$rid]);
$req = $st->fetch(PDO::FETCH_ASSOC);
if (!$req) {
  redirect('/public/admin/requests.php?err=notfound');
}

// Issued করার আগে transcript PDF আছে কিনা যাচাই
$needPdf = ($status === 'issued');
$transcriptRel = null;

if ($needPdf) {
  if (method_exists('RequestModel', 'getTranscriptFile')) {
    $transcriptRel = RequestModel::getTranscriptFile($rid);
  } else {
    // fallback query (যদি মডেলে মেথড না থাকে)
    $q = $pdo->prepare("SELECT transcript_file FROM requests WHERE id=?");
    $q->execute([$rid]);
    $transcriptRel = $q->fetchColumn() ?: null;
  }

  // ফাইল পাথ DB-তে থাকলেও ডিস্কে আছে কিনা চেক করি
  if (!$transcriptRel || !is_file(dirname(__DIR__) . '/' . $transcriptRel)) {
    // অ্যাঙ্কর সহ রিডাইরেক্ট যাতে একই রোতে ফিরে আসে
    redirect('/public/admin/requests.php?err=need_pdf#r' . $rid);
  }
}

// === Status update ===
// যদি RequestModel::updateStatus থাকে, সেটাই ব্যবহার করি; নইলে fallback
if (method_exists('RequestModel','updateStatus')) {
  RequestModel::updateStatus($rid, $status, $remarks);
} else {
  $u = $pdo->prepare("UPDATE requests SET status=?, status_note=?, updated_at=NOW() WHERE id=?");
  $u->execute([$status, $remarks, $rid]);
}

// === Optional notifications ===
try {
  // courier ডেলিভারি হলে payment-এর পরের ধাপগুলোতে কুরিয়ারকে জানানোর সাপোর্ট
  if (!empty($notifyAvailable) && ($req['delivery_method'] ?? '') === 'courier') {
    if ($status === 'approved' && class_exists('Notifier')) {
      // অ্যাডমিন অ্যাপ্রুভ করল
      Notifier::courier('ADMIN_APPROVED', $req, null);
    } elseif ($status === 'issued' && class_exists('Notifier')) {
      // ট্রান্সক্রিপ্ট ইস্যু — চাইলে অন্য ইভেন্ট
      Notifier::courier('ISSUED_READY', $req, [
        'transcript_file' => $transcriptRel
      ]);
    }
  }
} catch (Throwable $e) {
  // নোটিফাইয়ে সমস্যা হলে UI ভাঙবে না — চাইলে লগ করো
  // error_log($e->getMessage());
}

// ফিরে যাই লিস্টে
$back = $_POST['back'] ?? (BASE_URL . '/public/admin/requests.php');
$sep  = (strpos($back, '?') === false) ? '?' : '&';
header('Location: ' . $back . $sep . 'ok=updated#r' . $rid);
exit;
