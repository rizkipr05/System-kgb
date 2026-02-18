<?php
require_once '../../core/middleware.php';
requireAdmin();
require_once '../../config/database.php';
require_once '../../core/notification_service.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function statusBadge($status)
{
    $map = [
        'draft' => 'secondary',
        'submitted' => 'primary',
        'revisi' => 'warning',
        'approved' => 'success',
        'rejected' => 'danger',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . strtoupper(h($status)) . '</span>';
}

$errors = [];
$success = $_SESSION['verifikasi_flash_success'] ?? null;
unset($_SESSION['verifikasi_flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'verify') {
        $id = (int) ($_POST['id'] ?? 0);
        $newStatus = trim($_POST['new_status'] ?? '');
        $catatanAdmin = trim($_POST['catatan_admin'] ?? '');
        $allowed = ['approved', 'rejected', 'revisi'];

        if (!in_array($newStatus, $allowed, true)) {
            $errors[] = 'Status verifikasi tidak valid.';
        }

        if (in_array($newStatus, ['rejected', 'revisi'], true) && $catatanAdmin === '') {
            $errors[] = 'Catatan admin wajib diisi untuk status revisi/rejected.';
        }

        if (!$errors) {
            $stmt = $pdo->prepare('SELECT id, status FROM pengajuan_kgb WHERE id = ?');
            $stmt->execute([$id]);
            $pengajuan = $stmt->fetch();

            if (!$pengajuan) {
                $errors[] = 'Pengajuan tidak ditemukan.';
            } elseif ($pengajuan['status'] !== 'submitted') {
                $errors[] = 'Hanya pengajuan status SUBMITTED yang bisa diverifikasi.';
            }
        }

        if (!$errors) {
            $stmt = $pdo->prepare("
                UPDATE pengajuan_kgb
                SET status = ?,
                    catatan_admin = ?,
                    tanggal_verifikasi = ?,
                    verified_by = ?
                WHERE id = ?
            ");
            $stmt->execute([
                $newStatus,
                $catatanAdmin !== '' ? $catatanAdmin : null,
                date('Y-m-d'),
                $_SESSION['user']['id'],
                $id
            ]);

            // Create Notification for Employee
            $stmt = $pdo->prepare('SELECT pegawai_id FROM pengajuan_kgb WHERE id = ?');
            $stmt->execute([$id]);
            $pegawaiId = $stmt->fetchColumn();

            if ($pegawaiId) {
                $stmt = $pdo->prepare('SELECT user_id FROM pegawai WHERE id = ?');
                $stmt->execute([$pegawaiId]);
                $userId = $stmt->fetchColumn();

                if ($userId) {
                    $message = '';
                    $type = 'info';
                    switch ($newStatus) {
                        case 'approved':
                            $message = 'Selamat! Pengajuan KGB Anda telah DISETUJUI oleh admin.';
                            $type = 'success';
                            break;
                        case 'revisi':
                            $message = 'Pengajuan KGB Anda PERLU REVISI. Silakan cek catatan admin.';
                            $type = 'warning';
                            break;
                        case 'rejected':
                            $message = 'Mohon maaf, pengajuan KGB Anda DITOLAK. Silakan cek catatan admin.';
                            $type = 'danger';
                            break;
                    }
                    createNotification($pdo, $userId, $message, $type);
                }
            }

            $_SESSION['verifikasi_flash_success'] = 'Pengajuan berhasil diverifikasi.';
            header('Location: verifikasi.php');
            exit;
        }
    }
}

$list = $pdo->query("
    SELECT pk.*, p.nip, p.jabatan, p.golongan, u.nama AS pegawai_nama, u.email AS pegawai_email,
           v.nama AS verifier_nama
    FROM pengajuan_kgb pk
    INNER JOIN pegawai p ON p.id = pk.pegawai_id
    INNER JOIN users u ON u.id = p.user_id
    LEFT JOIN users v ON v.id = pk.verified_by
    ORDER BY
        CASE pk.status
            WHEN 'submitted' THEN 0
            WHEN 'revisi' THEN 1
            WHEN 'draft' THEN 2
            WHEN 'approved' THEN 3
            WHEN 'rejected' THEN 4
            ELSE 9
        END,
        pk.created_at DESC
")->fetchAll();

include '../../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Verifikasi Pengajuan KGB</h3>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong>Proses verifikasi gagal:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm">
    <div class="card-header">
        <strong>Daftar Pengajuan</strong>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-bordered mb-0">
                <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Pegawai</th>
                    <th>Detail Pegawai</th>
                    <th>Periode KGB</th>
                    <th>Status</th>
                    <th>Berkas</th>
                    <th>Catatan Admin</th>
                    <th>Tanggal</th>
                    <th>Aksi</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$list): ?>
                    <tr>
                        <td colspan="9" class="text-center py-3">Belum ada pengajuan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($list as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <?= h($row['pegawai_nama']) ?><br>
                                <small><?= h($row['pegawai_email']) ?></small>
                            </td>
                            <td>
                                NIP: <?= h($row['nip']) ?><br>
                                Jabatan: <?= h($row['jabatan'] ?: '-') ?><br>
                                Golongan: <?= h($row['golongan'] ?: '-') ?>
                            </td>
                            <td><?= h($row['periode_kgb']) ?></td>
                            <td><?= statusBadge($row['status']) ?></td>
                            <td><a href="<?= h(appUrl('/' . $row['file_berkas'])) ?>" target="_blank">Lihat PDF</a></td>
                            <td><?= nl2br(h($row['catatan_admin'] ?: '-')) ?></td>
                            <td>
                                Submit: <?= h($row['tanggal_pengajuan'] ?: '-') ?><br>
                                Verif: <?= h($row['tanggal_verifikasi'] ?: '-') ?><br>
                                Oleh: <?= h($row['verifier_nama'] ?: '-') ?>
                            </td>
                            <td>
                                <?php if ($row['status'] === 'submitted'): ?>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="verify">
                                        <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                        <select name="new_status" class="form-select form-select-sm mb-2" required>
                                            <option value="">Pilih keputusan</option>
                                            <option value="approved">Approve</option>
                                            <option value="revisi">Revisi</option>
                                            <option value="rejected">Reject</option>
                                        </select>
                                        <textarea name="catatan_admin" class="form-control form-control-sm mb-2" rows="2" placeholder="Catatan admin (wajib untuk revisi/reject)"></textarea>
                                        <button class="btn btn-sm btn-primary w-100">Simpan</button>
                                    </form>
                                <?php elseif ($row['status'] === 'approved'): ?>
                                    <a href="sk_kgb.php" class="btn btn-sm btn-success w-100">Buat/Update SK</a>
                                <?php else: ?>
                                    <small class="text-muted">Tidak ada aksi</small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>
