<?php
session_start();
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/csrf.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../models/RequestModel.php';

ensure_logged_in();
if (($_SESSION['user']['role'] ?? '') !== 'admin') redirect('/public/index.php');

if (!is_post() || !CSRF::check($_POST['csrf'] ?? '')) redirect('/public/admin/requests.php?err=csrf');

$rid = (int)($_POST['rid'] ?? 0);
if (!$rid) redirect('/public/admin/requests.php?err=rid');

if (!isset($_FILES['pdf']) || $_FILES['pdf']['error'] !== UPLOAD_ERR_OK) {
  redirect('/public/admin/requests.php?err=file');
}

$file = $_FILES['pdf'];
if ($file['size'] > 7*1024*1024) redirect('/public/admin/requests.php?err=size');

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']); finfo_close($finfo);
if ($mime !== 'application/pdf') redirect('/public/admin/requests.php?err=mime');

$root = dirname(__DIR__); // C:\xampp\htdocs\transcript
$dir  = $root . '/uploads/transcripts';
if (!is_dir($dir)) @mkdir($dir, 0775, true);

$destRel = "uploads/transcripts/{$rid}.pdf";
$destAbs = $root . '/uploads/transcripts/' . $rid . '.pdf';

if (!@move_uploaded_file($file['tmp_name'], $destAbs)) {
  redirect('/public/admin/requests.php?err=move');
}
@chmod($destAbs, 0644);

RequestModel::setTranscriptFile($rid, $destRel);

$back = $_POST['back'] ?? (BASE_URL . '/public/admin/requests.php');
header('Location: ' . $back . (str_contains($back,'?')?'&':'?') . 'ok=pdf#r'.$rid);
exit;
