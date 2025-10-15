<?php
session_start();
header('Content-Type: application/json');
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';

ensure_logged_in();
$user = $_SESSION['user'] ?? null;
$uid  = (int)($user['id'] ?? 0);
$role = $user['role'] ?? '';

if (!$uid) { echo json_encode(['ok'=>false]); exit; }
$peer = (int)($_GET['peer'] ?? 0);
if (!$peer) { echo json_encode(['ok'=>false]); exit; }

$pdo = DB::pdo();

// Peer info
$st = $pdo->prepare("SELECT id, name, student_id, email FROM users WHERE id=? LIMIT 1");
$st->execute([$peer]);
$peerRow = $st->fetch(PDO::FETCH_ASSOC);
if(!$peerRow){ echo json_encode(['ok'=>false]); exit; }

// Load last 500 messages between them
$sql = "
  SELECT id, sender_id, receiver_id, body, created_at
  FROM messages
  WHERE (sender_id=:me AND receiver_id=:peer)
     OR (sender_id=:peer2 AND receiver_id=:me2)
  ORDER BY id ASC
  LIMIT 500
";
$st = $pdo->prepare($sql);
$st->execute([':me'=>$uid, ':peer'=>$peer, ':peer2'=>$peer, ':me2'=>$uid]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

// mark seen for messages to me from peer
$pdo->prepare("UPDATE messages SET seen_at=NOW() WHERE receiver_id=? AND sender_id=? AND seen_at IS NULL")
    ->execute([$uid, $peer]);

$items = [];
foreach ($rows as $r) {
  $items[] = [
    'id'         => (int)$r['id'],
    'body'       => $r['body'],
    'created_at' => $r['created_at'],
    'mine'       => ((int)$r['sender_id'] === $uid),
  ];
}

echo json_encode([
  'ok'   => true,
  'peer' => [
    'id'         => (int)$peerRow['id'],
    'name'       => $peerRow['name'] ?? 'Student',
    'student_id' => $peerRow['student_id'] ?? null,
    'email'      => $peerRow['email'] ?? null,
  ],
  'items'=> $items
]);
