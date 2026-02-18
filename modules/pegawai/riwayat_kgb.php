<?php
require_once '../../core/middleware.php';
requirePegawai();
require_once '../../config/database.php';
require_once '../../core/kgb.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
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

$stmt = $pdo->prepare("
    SELECT pk.id,
           pk.periode_kgb,
           pk.tanggal_verifikasi,
           sk.nomor_sk,
           sk.file_sk,
           sk.tanggal_approve
    FROM pengajuan_kgb pk
    LEFT JOIN sk_kgb sk ON sk.pengajuan_id = pk.id
    WHERE pk.pegawai_id = ? AND pk.status = 'approved'
    ORDER BY pk.periode_kgb DESC
");
$stmt->execute([$pegawai['id']]);
$riwayat = $stmt->fetchAll();

$rekapPerTahun = [];
foreach ($riwayat as $item) {
    $year = kgbYearFromDate($item['periode_kgb']);
    if (!isset($rekapPerTahun[$year])) {
        $rekapPerTahun[$year] = ['total' => 0, 'with_sk' => 0];
    }
    $rekapPerTahun[$year]['total']++;
    if (!empty($item['file_sk'])) {
        $rekapPerTahun[$year]['with_sk']++;
    }
}
krsort($rekapPerTahun);

include '../../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Riwayat KGB Final</h3>
</div>

<div class="row mb-3">
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>Total KGB Approved</small>
                <h4><?= count($riwayat) ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>SK Sudah Terbit</small>
                <h4><?php
                    $skCount = 0;
                    foreach ($riwayat as $r) {
                        if (!empty($r['file_sk'])) {
                            $skCount++;
                        }
                    }
                    echo $skCount;
                ?></h4>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card shadow-sm">
            <div class="card-body">
                <small>Tahun Riwayat</small>
                <h4><?= count($rekapPerTahun) ?></h4>
            </div>
        </div>
    </div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header"><strong>Ringkasan Per Tahun</strong></div>
    <div class="card-body">
        <?php if (!$rekapPerTahun): ?>
            <span class="text-muted">Belum ada riwayat approved.</span>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($rekapPerTahun as $year => $data): ?>
                    <span class="badge bg-dark">
                        <?= h($year) ?>: <?= (int) $data['total'] ?> KGB (SK: <?= (int) $data['with_sk'] ?>)
                    </span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="card shadow-sm">
    <div class="card-header"><strong>Daftar Riwayat Final</strong></div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-striped table-bordered mb-0">
                <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>Tahun</th>
                    <th>Periode KGB</th>
                    <th>Tanggal Verifikasi</th>
                    <th>Nomor SK</th>
                    <th>Tanggal SK</th>
                    <th>Dokumen</th>
                    <th>Ringkasan</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$riwayat): ?>
                    <tr>
                        <td colspan="8" class="text-center py-3">Belum ada riwayat KGB final.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= h(kgbYearFromDate($row['periode_kgb'])) ?></td>
                            <td><?= h($row['periode_kgb']) ?></td>
                            <td><?= h($row['tanggal_verifikasi'] ?: '-') ?></td>
                            <td><?= h($row['nomor_sk'] ?: '-') ?></td>
                            <td><?= h($row['tanggal_approve'] ?: '-') ?></td>
                            <td>
                                <?php if (!empty($row['file_sk'])): ?>
                                    <a href="download_sk.php?pengajuan_id=<?= (int) $row['id'] ?>">Download SK</a>
                                <?php else: ?>
                                    <span class="text-muted">Belum ada SK</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                KGB periode <?= h($row['periode_kgb']) ?> sudah disetujui.
                                <?php if (!empty($row['nomor_sk'])): ?>
                                    Referensi SK: <?= h($row['nomor_sk']) ?>.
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
