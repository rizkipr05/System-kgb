<?php
require_once '../../core/middleware.php';
requirePegawai();
require_once '../../config/database.php';
require_once '../../core/kgb.php';
require_once '../../core/reminder_kgb_service.php';
require_once '../../core/notification_service.php';

// Handle Mark As Read
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mark_all_read'])) {
    markAllNotificationsAsRead($pdo, $_SESSION['user']['id']);
    header('Location: dashboard.php');
    exit;
}

// ambil data pegawai
$userId = $_SESSION['user']['id'];

$stmt = $pdo->prepare("
    SELECT p.*, 
    (SELECT status FROM pengajuan_kgb 
     WHERE pegawai_id = p.id 
     ORDER BY id DESC LIMIT 1) as status_pengajuan,
    (SELECT periode_kgb FROM pengajuan_kgb 
     WHERE pegawai_id = p.id AND status='approved'
     ORDER BY periode_kgb DESC LIMIT 1) as latest_approved_periode,
    (SELECT pk.id
     FROM pengajuan_kgb pk
     INNER JOIN sk_kgb sk ON sk.pengajuan_id = pk.id
     WHERE pk.pegawai_id = p.id AND pk.status = 'approved'
     ORDER BY pk.id DESC LIMIT 1) as last_sk_pengajuan_id
    FROM pegawai p
    WHERE p.user_id = ?
");
$stmt->execute([$userId]);
$pegawai = $stmt->fetch();
$jadwalKgbBerikutnya = $pegawai
    ? calculateNextKgbDate($pegawai['tmt_mulai'] ?? null, $pegawai['latest_approved_periode'] ?? null)
    : null;
$jadwalSource = !empty($pegawai['latest_approved_periode']) ? 'Berdasarkan approved terakhir' : 'Berdasarkan TMT mulai';

$reminderSettings = getReminderSettings($pdo);
$daysBefore = (int) ($reminderSettings['days_before'] ?? 30);
$reminderAlert = null;

if ($jadwalKgbBerikutnya) {
    $nextDate = new DateTime($jadwalKgbBerikutnya);
    $today = new DateTime(date('Y-m-d')); // Reset time part
    $diff = $today->diff($nextDate);
    $daysRemaining = (int) $diff->format('%r%a');

    // Check if we should show reminder
    // Condition:
    // 1. Not submitted (waiting verification)
    // 2. Days remaining is within threshold OR overdue
    $statusPengajuan = $pegawai['status_pengajuan'] ?? '';
    
    if ($statusPengajuan !== 'submitted') {
        if ($daysRemaining < 0) {
            // Overdue
            $reminderAlert = [
                'type' => 'danger',
                'message' => "<strong>PERHATIAN:</strong> Jadwal KGB Anda ({$jadwalKgbBerikutnya}) sudah terlewat " . abs($daysRemaining) . " hari. Segera ajukan permohonan!",
            ];
        } elseif ($daysRemaining <= $daysBefore) {
            // Approaching
            $reminderAlert = [
                'type' => 'warning',
                'message' => "<strong>PENGINGAT:</strong> Jadwal KGB Anda jatuh pada {$jadwalKgbBerikutnya} (H-{$daysRemaining}). Persiapkan berkas mulai sekarang.",
            ];
        }
    }
}

include '../../templates/header.php';
?>

<h3>Dashboard Pegawai</h3>

<?php
$unreadNotifs = getUnreadNotifications($pdo, $userId);
?>

<?php if ($unreadNotifs): ?>
    <div class="card shadow-sm mb-4 border-primary">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0"><i class="bi bi-bell-fill"></i> Notifikasi Baru</h5>
            <form method="POST" class="m-0">
                <button type="submit" name="mark_all_read" value="1" class="btn btn-sm btn-light text-primary">
                    Tandai Semua Dibaca
                </button>
            </form>
        </div>
        <div class="list-group list-group-flush">
            <?php foreach ($unreadNotifs as $notif): ?>
                <div class="list-group-item list-group-item-<?= $notif['type'] ?? 'info' ?>">
                    <div class="d-flex w-100 justify-content-between">
                        <p class="mb-1"><?= $notif['message'] ?></p>
                        <small class="text-muted"><?= date('d M H:i', strtotime($notif['created_at'])) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<?php if ($reminderAlert): ?>
    <div class="alert alert-<?= $reminderAlert['type'] ?> shadow-sm">
        <?= $reminderAlert['message'] ?>
    </div>
<?php endif; ?>

<div class="row">

    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-body">
                <h6>Jadwal KGB Berikutnya</h6>
                <h4 class="text-primary">
                    <?= htmlspecialchars($jadwalKgbBerikutnya ?: '-') ?>
                </h4>
                <small class="text-muted"><?= htmlspecialchars($jadwalKgbBerikutnya ? $jadwalSource : 'Data belum cukup') ?></small>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-body">
                <h6>Status Pengajuan</h6>
                <h4 class="text-success">
                    <?= strtoupper($pegawai['status_pengajuan'] ?? 'BELUM ADA') ?>
                </h4>
            </div>
        </div>
    </div>

</div>

<div class="mt-4">
    <a href="pengajuan.php" class="btn btn-primary">
        Ajukan KGB
    </a>
    <a href="riwayat_kgb.php" class="btn btn-outline-dark">
        Riwayat KGB Final
    </a>
    <?php if (!empty($pegawai['last_sk_pengajuan_id'])): ?>
        <a href="download_sk.php?pengajuan_id=<?= (int) $pegawai['last_sk_pengajuan_id'] ?>" class="btn btn-success">
            Download SK Terbaru
        </a>
    <?php endif; ?>
</div>

<?php include '../../templates/footer.php'; ?>
