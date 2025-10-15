<?php
// /actions/chat_send.php
session_start();
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/utils.php';
ensure_logged_in();

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !CSRF::check($_POST['csrf'] ?? '')) {
  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'bad-request']); exit;
}

$me   = (int)($_SESSION['user']['id'] ?? 0);
$peer = (int)($_POST['peer'] ?? 0);
$body = trim((string)($_POST['body'] ?? ''));

if (!$me || !$peer || $body === '') {
  echo json_encode(['ok'=>false,'error'=>'missing']); exit;
}

$pdo = DB::pdo();
$st = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, body, created_at) VALUES (?,?,?,NOW())");
$st->execute([$me, $peer, $body]);

echo json_encode([
  'ok'=>true,
  'id'=>$pdo->lastInsertId(),
  'at'=>date('Y-m-d H:i:s'),
]);
