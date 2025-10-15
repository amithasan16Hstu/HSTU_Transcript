<?php
session_start();
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../inc/auth.php';

header('Content-Type: application/json; charset=utf-8');
ensure_logged_in();

$me  = $_SESSION['user'];
$pdo = DB::pdo();

$st = $pdo->prepare("SELECT COUNT(*) FROM `messages` WHERE receiver_id=? AND seen_at IS NULL");
$st->execute([(int)$me['id']]);
$cnt = (int)$st->fetchColumn();

echo json_encode(['ok'=>true,'count'=>$cnt]);
