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

if (!$uid || $role !== 'admin') { echo json_encode(['ok'=>false]); exit; }

$pdo = DB::pdo();

// Same query as in chat.php, returned as JSON to refresh the inbox
$sql = "
SELECT
  u.id,
  CONCAT(u.name, IF(u.student_id IS NULL OR u.student_id='', '', CONCAT(' (',u.student_id,')'))) AS name,
  u.student_id,
  MAX(m.created_at) AS last_time,
  SUM(CASE WHEN m.receiver_id = :admin_seen AND m.seen_at IS NULL THEN 1 ELSE 0 END) AS unseen,
  SUBSTRING_INDEX(MAX(CONCAT(m.created_at, '||', m.body)), '||', -1) AS last_body
FROM users u
JOIN messages m
  ON (m.sender_id = u.id OR m.receiver_id = u.id)
WHERE (m.sender_id = :admin_from OR m.receiver_id = :admin_to)
  AND u.role = 'student'
GROUP BY u.id
ORDER BY last_time DESC
LIMIT 200
";
$st = $pdo->prepare($sql);
$st->execute([':admin_seen'=>$uid, ':admin_from'=>$uid, ':admin_to'=>$uid]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(['ok'=>true, 'items'=>$rows ?: []]);
