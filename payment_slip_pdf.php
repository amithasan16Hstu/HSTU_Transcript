<?php
// Payment Slip PDF with PNG/JPEG logo support + ASCII currency (Tk) to avoid mojibake
session_start();

$root = dirname(__DIR__); // project root
require_once $root . '/inc/config.php';
require_once $root . '/inc/utils.php';
require_once $root . '/inc/db.php';
require_once $root . '/models/PaymentModel.php';
require_once $root . '/models/RequestModel.php';

$pid = (int)($_GET['pid'] ?? 0);
$pay = $pid ? PaymentModel::findById($pid) : null;
if (!$pay) { http_response_code(404); exit('Not found'); }

$req = RequestModel::find((int)$pay['request_id']);
if (!$req) { http_response_code(404); exit('Not found'); }

if (($_SESSION['user']['role'] ?? '') !== 'admin' && (int)$pay['user_id'] !== (int)($_SESSION['user']['id'] ?? 0)) {
  http_response_code(403); exit('Forbidden');
}

$cfg      = require $root . '/.env.php';
$amount   = (float)($cfg['payment']['amount']   ?? $pay['amount']);
$currency =           $cfg['payment']['currency'] ?? 'BDT';

$now   = (new DateTime('now', new DateTimeZone('Asia/Dhaka')))->format('Y-m-d H:i:s');
$title = 'HSTU Online Academic Transcript Distribution System';
$slip  = 'Payment Slip';

// ------- helpers -------
function esc_pdf($s){ return str_replace(['\\','(',')'], ['\\\\','\\(','\\)'], (string)$s); }

/** Load logo (PNG/JPG) and return as JPEG bytes + w/h. */
function load_logo_as_jpeg(array $candidates): array {
  foreach ($candidates as $p) {
    if (!file_exists($p)) continue;
    $info = @getimagesize($p);
    if (!$info) continue;
    $mime = strtolower($info['mime'] ?? '');
    $w = (int)($info[0] ?? 0); $h = (int)($info[1] ?? 0);
    if ($w<=0 || $h<=0) continue;

    // already JPEG
    if (strpos($mime,'jpeg')!==false || strpos($mime,'jpg')!==false) {
      $bytes = @file_get_contents($p);
      if ($bytes!==false) return [$bytes,$w,$h];
      continue;
    }

    // PNG/GIF -> convert (needs GD)
    if ((strpos($mime,'png')!==false || strpos($mime,'gif')!==false) && function_exists('imagecreatetruecolor')) {
      if (strpos($mime,'png')!==false && function_exists('imagecreatefrompng')) $src = @imagecreatefrompng($p);
      elseif (strpos($mime,'gif')!==false && function_exists('imagecreatefromgif')) $src = @imagecreatefromgif($p);
      else $src = null;

      if ($src) {
        $w = imagesx($src); $h = imagesy($src);
        $dst = imagecreatetruecolor($w,$h);
        $white = imagecolorallocate($dst,255,255,255);
        imagefilledrectangle($dst,0,0,$w,$h,$white);
        imagealphablending($dst,true); imagesavealpha($src,true);
        imagecopy($dst,$src,0,0,0,0,$w,$h);
        ob_start(); imagejpeg($dst,null,92); $bytes = ob_get_clean();
        imagedestroy($src); imagedestroy($dst);
        if ($bytes!==false) return [$bytes,$w,$h];
      }
    }
  }
  return [null,0,0];
}

// robust logo search (put your file in any of these)
$logoCandidates = [
  $root.'/assets/img/hstu_logo.jpg',
  $root.'/assets/img/hstu_logo.jpeg',
  $root.'/assets/img/hstu_logo.png',
  $root.'/assets/img/hstu.png',
  $root.'/images/hstu_logo.jpg',
  $root.'/images/hstu_logo.jpeg',
  $root.'/images/hstu_logo.png',
  $root.'/images/hstu.png', // you mentioned this path
];
[$logoData,$logoW,$logoH] = load_logo_as_jpeg($logoCandidates);

// ------- content -------
$amtText = (strtoupper($currency)==='BDT' ? 'Tk ' : '') . number_format($amount,2) . ' ' . $currency;

$lines = [
  ['Request ID',     '#'.$req['id']],
  ['Student Name',   $req['name'] ?? ''],
  ['Student ID',     $req['student_id'] ?? ''],
  ['Program',        $req['program'] ?? ''],
  ['Session',        $req['session'] ?? ''],
  ['Transaction ID', $pay['txn'] ?: '—'],
  ['Payment Method', strtoupper($pay['method'])],
  ['Amount',         $amtText],
  ['Paid At',        $now],
];

// ------- build pdf stream -------
$W = 595; $H = 842; // A4 pt
$content = []; $y = $H - 80;

$useImg = ($logoData && $logoW && $logoH);
$imgCmd = '';
if ($useImg){
  $targetW = 120;
  $targetH = $targetW * ($logoH / $logoW);
  $x = 60; $yTop = $H - 70;
  $imgCmd = sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /Im1 Do Q\n", $targetW, $targetH, $x, $yTop - $targetH);
}

$titleX = $useImg ? 60 + 130 : 60;
$content[] = "BT /F1 20 Tf $titleX $y Td (".esc_pdf($title).") Tj ET"; $y -= 28;
$content[] = "BT /F1 14 Tf $titleX $y Td (".esc_pdf($slip).") Tj ET"; $y -= 12;
$content[] = "0.8 w 60 ".$y." m 535 ".$y." l S"; $y -= 26;

foreach ($lines as [$k,$v]) {
  $content[] = "BT /F1 12 Tf 60 $y Td (".esc_pdf($k).":) Tj ET";
  $content[] = "BT /F1 12 Tf 220 $y Td (".esc_pdf($v).") Tj ET";
  $y -= 20;
}

$y = 80;
$content[] = "0.5 w 60 ".($y+8)." m 535 ".($y+8)." l S";
$content[] = "BT /F1 9 Tf 60 $y Td (This is a computer generated receipt.) Tj ET";
$content[] = "BT /F1 9 Tf 430 $y Td (Page 1/1) Tj ET";

$stream = ($useImg ? $imgCmd : '') . implode("\n",$content);
$len = strlen($stream);

// ------- objects -------
$out = []; $out[] = "%PDF-1.4";
$objs = [];
$objs[] = "<< /Type /Catalog /Pages 2 0 R >>"; //1
$objs[] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>"; //2

if ($useImg){
  $objs[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $W $H] /Resources << /Font << /F1 5 0 R >> /XObject << /Im1 6 0 R >> >> /Contents 4 0 R >>";
} else {
  $objs[] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 $W $H] /Resources << /Font << /F1 5 0 R >> >> /Contents 4 0 R >>";
}
$objs[] = "<< /Length $len >>\nstream\n$stream\nendstream"; //4
$objs[] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>"; //5
if ($useImg){
  $imgLen = strlen($logoData);
  $objs[] = "<< /Type /XObject /Subtype /Image /Width $logoW /Height $logoH /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length $imgLen >>\nstream\n".$logoData."\nendstream"; //6
}

$offsets=[]; $buf = implode("\n",$out)."\n"; $ofs = strlen($buf); $out = [$buf];
for($i=0;$i<count($objs);$i++){
  $id = $i+1; $offsets[$id] = $ofs;
  $chunk = $id." 0 obj\n".$objs[$i]."\nendobj\n";
  $out[] = $chunk; $ofs += strlen($chunk);
}
$xref = "xref\n0 ".(count($objs)+1)."\n0000000000 65535 f \n";
for($i=1;$i<=count($objs);$i++){ $xref .= sprintf("%010d 00000 n \n",$offsets[$i]); }
$trailer = "trailer << /Size ".(count($objs)+1)." /Root 1 0 R >>\nstartxref\n".$ofs."\n%%EOF";
$pdf = implode("",$out).$xref.$trailer;

$fname = 'payment_slip_'.$pid.'.pdf';
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="'.$fname.'"');
header('Content-Length: '.strlen($pdf));
echo $pdf; exit;
