<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../models/ChatModel.php';

header('Content-Type: application/json; charset=utf-8');
ensure_logged_in();

$me = $_SESSION['user'] ?? null;
if (($me['role'] ?? '') !== 'admin') { echo json_encode(['ok'=>false,'err'=>'forbidden']); exit; }

$list = ChatModel::recentPeers((int)$me['id'], 60);
echo json_encode(['ok'=>true, 'items'=>$list]);
