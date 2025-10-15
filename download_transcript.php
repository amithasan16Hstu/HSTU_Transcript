<?php
// actions/download_transcript.php
// Streams a transcript PDF (inline for preview, attachment for download).
// Students can open when status is 'issued' or 'approved'. Admins can open anytime.

session_start();
require_once __DIR__ . '/../inc/utils.php';
require_once __DIR__ . '/../inc/config.php';
require_once __DIR__ . '/../inc/auth.php';
require_once __DIR__ . '/../inc/db.php';
require_once __DIR__ . '/../models/RequestModel.php';

ensure_logged_in();

$rid = (int)($_GET['rid'] ?? 0);
if ($rid <= 0) { http_response_code(400); exit('Bad Request'); }

$pdo = DB::pdo();
$st = $pdo->prepare("
  SELECT r.*, u.id AS uid
  FROM requests r
  LEFT JOIN users u ON u.id = r.user_id
  WHERE r.id = ?
");
$st->execute([$rid]);
$req = $st->fetch(PDO::FETCH_ASSOC);
if (!$req) { http_response_code(404); exit('Not found'); }

$me = $_SESSION['user'] ?? null;
$role = $me['role'] ?? '';
$isAdmin = ($role === 'admin');
$isOwner = ((int)$req['uid'] === (int)($me['id'] ?? 0));

if (!$isAdmin && !$isOwner) {
  http_response_code(403); exit('Forbidden');
}

// Students: allow when approved or issued. Admins: always.
if (
  !$isAdmin &&
  !in_array(($req['status'] ?? ''), ['approved','issued'], true)
) {
  http_response_code(403); exit('Not released');
}

// Resolve file path from model/DB; fallback to conventional location.
$rel = null;
if (method_exists('RequestModel', 'getTranscriptFile')) {
  $rel = RequestModel::getTranscriptFile($rid) ?: null;
} else {
  $q = $pdo->prepare("SELECT transcript_file FROM requests WHERE id=?");
  $q->execute([$rid]);
  $rel = $q->fetchColumn() ?: null;
}
if (!$rel) {
  $rel = "uploads/transcripts/{$rid}.pdf";
}

$rel = ltrim((string)$rel, "/\\");
if (preg_match('~^[a-zA-Z]:\\\\|^/~', $rel)) {
  $abs = realpath($rel);
} else {
  $abs = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . $rel);
}
if (!$abs || !is_file($abs)) { http_response_code(404); exit('PDF missing'); }

// Restrict serving to uploads/
$uploadsRoot = realpath(dirname(__DIR__) . '/uploads');
if (!$uploadsRoot || strpos($abs, $uploadsRoot) !== 0) {
  http_response_code(403); exit('Bad path');
}

$filesize = filesize($abs);
$filename = "transcript_{$rid}.pdf";
$dl = isset($_GET['dl']) ? (int)$_GET['dl'] : 0; // 1 => attachment, else inline

// Clean any prior output and disable compression.
while (ob_get_level()) { ob_end_clean(); }
if (function_exists('apache_setenv')) { @apache_setenv('no-gzip', '1'); }
@ini_set('zlib.output_compression', '0');

// Allow same-origin iframe; adjust site-wide CSP if needed.
header('X-Frame-Options: SAMEORIGIN');
header("Content-Security-Policy: frame-ancestors 'self'");

// PDF headers + range support.
header('Content-Type: application/pdf');
header('Accept-Ranges: bytes');
header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');

$range = $_SERVER['HTTP_RANGE'] ?? null;
$fp = fopen($abs, 'rb');

if ($range && preg_match('/bytes=(\d*)-(\d*)/i', $range, $m)) {
  $start = ($m[1] !== '') ? (int)$m[1] : 0;
  $end   = ($m[2] !== '') ? (int)$m[2] : ($filesize - 1);
  if ($start > $end || $end >= $filesize) {
    header('HTTP/1.1 416 Range Not Satisfiable');
    header("Content-Range: bytes */$filesize");
    fclose($fp); exit;
  }
  $length = $end - $start + 1;
  header('HTTP/1.1 206 Partial Content');
  header("Content-Range: bytes $start-$end/$filesize");
  header("Content-Length: $length");
  header("Content-Disposition: " . ($dl ? 'attachment' : 'inline') . "; filename=\"$filename\"");
  fseek($fp, $start);
  $buf = 8192;
  while (!feof($fp) && $length > 0) {
    $read = ($length > $buf) ? $buf : $length;
    echo fread($fp, $read);
    $length -= $read;
    flush();
  }
  fclose($fp); exit;
} else {
  header("Content-Length: $filesize");
  header("Content-Disposition: " . ($dl ? 'attachment' : 'inline') . "; filename=\"$filename\"");
  fpassthru($fp);
  fclose($fp); exit;
}
