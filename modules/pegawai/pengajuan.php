<?php
require_once '../../core/middleware.php';
requirePegawai();
require_once '../../config/database.php';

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

$userId = $_SESSION['user']['id'];
$stmt = $pdo->prepare('SELECT * FROM pegawai WHERE user_id = ?');
$stmt->execute([$userId]);
$pegawai = $stmt->fetch();

if (!$pegawai) {
    include '../../templates/header.php';
    echo '<div class="alert alert-danger">Data pegawai belum tersedia. Hubungi admin.</div>';
    include '../../templates/footer.php';
    exit;
}

$errors = [];
$success = $_SESSION['pengajuan_flash_success'] ?? null;
unset($_SESSION['pengajuan_flash_success']);

$stmt = $pdo->prepare("
    SELECT *
    FROM pengajuan_kgb
    WHERE pegawai_id = ? AND status IN ('draft', 'revisi')
    ORDER BY id DESC
    LIMIT 1
");
$stmt->execute([$pegawai['id']]);
$editablePengajuan = $stmt->fetch();

$form = [
    'id' => $editablePengajuan['id'] ?? 0,
    'periode_kgb' => $editablePengajuan['periode_kgb'] ?? '',
    'file_berkas' => $editablePengajuan['file_berkas'] ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $isSubmit = $action === 'submit';
    $isDraft = $action === 'save_draft';

    if ($isSubmit || $isDraft) {
        $id = (int) ($_POST['id'] ?? 0);
        $periodeKgb = trim($_POST['periode_kgb'] ?? '');
        $existingFile = trim($_POST['existing_file'] ?? '');
        $newFilePath = '';

        if ($periodeKgb === '') {
            $errors[] = 'Periode KGB wajib diisi.';
        }

        $existingPengajuan = null;
        if ($id > 0) {
            $stmt = $pdo->prepare('SELECT * FROM pengajuan_kgb WHERE id = ? AND pegawai_id = ?');
            $stmt->execute([$id, $pegawai['id']]);
            $existingPengajuan = $stmt->fetch();

            if (!$existingPengajuan) {
                $errors[] = 'Data pengajuan tidak ditemukan.';
            } elseif (!in_array($existingPengajuan['status'], ['draft', 'revisi'], true)) {
                $errors[] = 'Status pengajuan ini tidak bisa diubah lagi.';
            } else {
                $existingFile = (string) $existingPengajuan['file_berkas'];
            }
        } elseif ($editablePengajuan) {
            $id = (int) $editablePengajuan['id'];
            $existingPengajuan = $editablePengajuan;
            $existingFile = (string) $editablePengajuan['file_berkas'];
        }

        $hasFileUpload = isset($_FILES['file_berkas'])
            && ($_FILES['file_berkas']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

        if ($hasFileUpload) {
            $file = $_FILES['file_berkas'];
            if ($file['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'Upload berkas gagal.';
            } else {
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
                if ($ext !== 'pdf') {
                    $errors[] = 'Berkas harus berformat PDF.';
                }

                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mime = finfo_file($finfo, $file['tmp_name']);
                finfo_close($finfo);
                if ($mime !== 'application/pdf') {
                    $errors[] = 'File yang diupload bukan PDF valid.';
                }

                if ($file['size'] > (5 * 1024 * 1024)) {
                    $errors[] = 'Ukuran berkas maksimal 5MB.';
                }
            }

            if (!$errors) {
                $uploadDir = realpath(__DIR__ . '/../../') . '/uploads/berkas_kgb';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true)) {
                    $errors[] = 'Folder upload tidak dapat dibuat.';
                }

                if (!$errors) {
                    $filename = 'kgb_' . $pegawai['id'] . '_' . time() . '_' . bin2hex(random_bytes(4)) . '.pdf';
                    $target = $uploadDir . '/' . $filename;
                    if (!move_uploaded_file($file['tmp_name'], $target)) {
                        $errors[] = 'Gagal menyimpan berkas ke server.';
                    } else {
                        $newFilePath = 'uploads/berkas_kgb/' . $filename;
                    }
                }
            }
        }

        $finalFile = $newFilePath !== '' ? $newFilePath : $existingFile;
        if ($finalFile === '') {
            $errors[] = 'Berkas PDF wajib diupload.';
        }

        if (!$errors) {
            if ($id > 0 && $existingPengajuan) {
                if ($isSubmit) {
                    $stmt = $pdo->prepare("
                        UPDATE pengajuan_kgb
                        SET periode_kgb = ?,
                            file_berkas = ?,
                            status = 'submitted',
                            catatan_admin = NULL,
                            tanggal_pengajuan = ?,
                            tanggal_verifikasi = NULL,
                            verified_by = NULL
                        WHERE id = ? AND pegawai_id = ? AND status IN ('draft', 'revisi')
                    ");
                    $stmt->execute([$periodeKgb, $finalFile, date('Y-m-d'), $id, $pegawai['id']]);
                } else {
                    $nextDraftStatus = $existingPengajuan['status'] === 'revisi' ? 'revisi' : 'draft';
                    $stmt = $pdo->prepare("
                        UPDATE pengajuan_kgb
                        SET periode_kgb = ?,
                            file_berkas = ?,
                            status = ?,
                            tanggal_pengajuan = NULL,
                            tanggal_verifikasi = NULL,
                            verified_by = NULL
                        WHERE id = ? AND pegawai_id = ? AND status IN ('draft', 'revisi')
                    ");
                    $stmt->execute([$periodeKgb, $finalFile, $nextDraftStatus, $id, $pegawai['id']]);
                }
            } else {
                $status = $isSubmit ? 'submitted' : 'draft';
                $tanggalPengajuan = $isSubmit ? date('Y-m-d') : null;
                $stmt = $pdo->prepare("
                    INSERT INTO pengajuan_kgb (pegawai_id, periode_kgb, file_berkas, status, tanggal_pengajuan)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([$pegawai['id'], $periodeKgb, $finalFile, $status, $tanggalPengajuan]);
            }

            $_SESSION['pengajuan_flash_success'] = $isSubmit
                ? 'Pengajuan berhasil disubmit dan menunggu verifikasi admin.'
                : 'Perubahan draft/revisi berhasil disimpan.';
            header('Location: pengajuan.php');
            exit;
        }

        $form = [
            'id' => $id,
            'periode_kgb' => $periodeKgb,
            'file_berkas' => $existingFile,
        ];
    }
}

$stmt = $pdo->prepare("
    SELECT pk.*, u.nama AS verifier_nama, sk.file_sk, sk.nomor_sk
    FROM pengajuan_kgb pk
    LEFT JOIN users u ON u.id = pk.verified_by
    LEFT JOIN sk_kgb sk ON sk.pengajuan_id = pk.id
    WHERE pk.pegawai_id = ?
    ORDER BY pk.id DESC
");
$stmt->execute([$pegawai['id']]);
$riwayat = $stmt->fetchAll();

include '../../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Pengajuan KGB</h3>
</div>

<?php if ($success): ?>
    <div class="alert alert-success"><?= h($success) ?></div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger">
        <strong>Validasi gagal:</strong>
        <ul class="mb-0 mt-2">
            <?php foreach ($errors as $error): ?>
                <li><?= h($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="card shadow-sm mb-4">
    <div class="card-header">
        <strong><?= (int) $form['id'] > 0 ? 'Edit Draft/Revisi Pengajuan' : 'Buat Pengajuan Baru' ?></strong>
    </div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id" value="<?= h($form['id']) ?>">
            <input type="hidden" name="existing_file" value="<?= h($form['file_berkas']) ?>">

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Periode KGB</label>
                    <input type="date" name="periode_kgb" class="form-control" required value="<?= h($form['periode_kgb']) ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label">Upload Berkas PDF (maks 5MB)</label>
                    <input type="file" name="file_berkas" class="form-control" accept="application/pdf,.pdf">
                    <?php if ($form['file_berkas']): ?>
                        <small class="text-muted">
                            Berkas saat ini:
                            <a href="<?= h(appUrl('/' . $form['file_berkas'])) ?>" target="_blank">Lihat PDF</a>
                        </small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="mt-3 d-flex gap-2">
                <button type="submit" name="action" value="save_draft" class="btn btn-secondary">Simpan Draft</button>
                <button type="submit" name="action" value="submit" class="btn btn-primary">Submit Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header">
        <strong>Riwayat Pengajuan</strong>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-bordered mb-0">
                <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Periode KGB</th>
                    <th>Status</th>
                    <th>Berkas</th>
                    <th>SK KGB</th>
                    <th>Catatan Admin</th>
                    <th>Tgl Pengajuan</th>
                    <th>Tgl Verifikasi</th>
                    <th>Verifier</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$riwayat): ?>
                    <tr>
                        <td colspan="9" class="text-center py-3">Belum ada pengajuan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= h($row['periode_kgb']) ?></td>
                            <td><?= statusBadge($row['status']) ?></td>
                            <td><a href="<?= h(appUrl('/' . $row['file_berkas'])) ?>" target="_blank">Lihat PDF</a></td>
                            <td>
                                <?php if (!empty($row['file_sk'])): ?>
                                    <a href="download_sk.php?pengajuan_id=<?= (int) $row['id'] ?>">Download SK</a>
                                    <?php if (!empty($row['nomor_sk'])): ?>
                                        <br><small>No: <?= h($row['nomor_sk']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td><?= nl2br(h($row['catatan_admin'] ?? '-')) ?></td>
                            <td><?= h($row['tanggal_pengajuan'] ?: '-') ?></td>
                            <td><?= h($row['tanggal_verifikasi'] ?: '-') ?></td>
                            <td><?= h($row['verifier_nama'] ?: '-') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../../templates/footer.php'; ?>
