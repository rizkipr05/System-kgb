<?php
require_once '../../core/middleware.php';
requirePegawai();
require_once '../../config/database.php';

$pengajuanId = (int) ($_GET['pengajuan_id'] ?? 0);
if ($pengajuanId <= 0) {
    http_response_code(400);
    exit('Permintaan tidak valid.');
}

$stmt = $pdo->prepare("
    SELECT sk.file_sk, sk.nomor_sk, pk.periode_kgb, p.user_id
    FROM sk_kgb sk
    INNER JOIN pengajuan_kgb pk ON pk.id = sk.pengajuan_id
    INNER JOIN pegawai p ON p.id = pk.pegawai_id
    WHERE sk.pengajuan_id = ? AND pk.status = 'approved'
");
$stmt->execute([$pengajuanId]);
$row = $stmt->fetch();

if (!$row || (int) $row['user_id'] !== (int) $_SESSION['user']['id']) {
    http_response_code(403);
    exit('Akses ditolak.');
}

$relativePath = str_replace('\\', '/', (string) $row['file_sk']);
if (!preg_match('#^uploads/sk_kgb/[a-zA-Z0-9._-]+\.pdf$#', $relativePath)) {
    http_response_code(404);
    exit('File SK tidak valid.');
}

$fullPath = realpath(__DIR__ . '/../../' . $relativePath);
if (!$fullPath || !is_file($fullPath)) {
    http_response_code(404);
    exit('File SK tidak ditemukan.');
}

$safeNoSk = preg_replace('/[^a-zA-Z0-9_-]+/', '_', (string) ($row['nomor_sk'] ?: 'SK_KGB'));
$safePeriode = preg_replace('/[^0-9-]+/', '', (string) $row['periode_kgb']);
$downloadName = trim($safeNoSk . '_' . $safePeriode, '_') . '.pdf';

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($fullPath));
header('Content-Disposition: attachment; filename="' . $downloadName . '"');
header('X-Content-Type-Options: nosniff');
readfile($fullPath);
exit;
