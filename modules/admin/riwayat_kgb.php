<?php
require_once '../../core/middleware.php';
requireAdmin();
require_once '../../config/database.php';
require_once '../../core/kgb.php';

function h($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$year = trim($_GET['year'] ?? '');
$keyword = trim($_GET['keyword'] ?? '');

$where = ["pk.status = 'approved'"];
$params = [];

if ($year !== '' && preg_match('/^\d{4}$/', $year)) {
    $where[] = 'YEAR(pk.periode_kgb) = ?';
    $params[] = (int) $year;
} else {
    $year = '';
}

if ($keyword !== '') {
    $where[] = '(u.nama LIKE ? OR u.email LIKE ? OR p.nip LIKE ? OR p.unit_kerja LIKE ?)';
    $like = '%' . $keyword . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

$whereSql = 'WHERE ' . implode(' AND ', $where);

$sql = "
    SELECT pk.id,
           pk.periode_kgb,
           pk.tanggal_verifikasi,
           p.nip,
           p.jabatan,
           p.golongan,
           p.unit_kerja,
           u.nama AS pegawai_nama,
           u.email AS pegawai_email,
           sk.nomor_sk,
           sk.file_sk,
           sk.tanggal_approve
    FROM pengajuan_kgb pk
    INNER JOIN pegawai p ON p.id = pk.pegawai_id
    INNER JOIN users u ON u.id = p.user_id
    LEFT JOIN sk_kgb sk ON sk.pengajuan_id = pk.id
    {$whereSql}
    ORDER BY pk.periode_kgb DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$yearRows = $pdo->query("
    SELECT DISTINCT YEAR(periode_kgb) AS tahun
    FROM pengajuan_kgb
    WHERE status = 'approved'
    ORDER BY tahun DESC
")->fetchAll(PDO::FETCH_COLUMN);

$rekapPerTahun = [];
foreach ($rows as $item) {
    $yr = kgbYearFromDate($item['periode_kgb']);
    if (!isset($rekapPerTahun[$yr])) {
        $rekapPerTahun[$yr] = ['total' => 0, 'with_sk' => 0];
    }
    $rekapPerTahun[$yr]['total']++;
    if (!empty($item['file_sk'])) {
        $rekapPerTahun[$yr]['with_sk']++;
    }
}
krsort($rekapPerTahun);

include '../../templates/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h3 class="mb-0">Riwayat KGB Final (Admin)</h3>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-body">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Tahun</label>
                <select name="year" class="form-select">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($yearRows as $yr): ?>
                        <option value="<?= h($yr) ?>" <?= (string) $year === (string) $yr ? 'selected' : '' ?>><?= h($yr) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label">Kata Kunci</label>
                <input type="text" name="keyword" class="form-control" value="<?= h($keyword) ?>" placeholder="Nama, email, NIP, unit kerja">
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button class="btn btn-primary w-100">Filter</button>
                <a href="riwayat_kgb.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row mb-3">
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><small>Total Riwayat</small><h4><?= count($rows) ?></h4></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><small>SK Sudah Terbit</small><h4><?php
        $skCount = 0;
        foreach ($rows as $r) {
            if (!empty($r['file_sk'])) {
                $skCount++;
            }
        }
        echo $skCount;
    ?></h4></div></div></div>
    <div class="col-md-4"><div class="card shadow-sm"><div class="card-body"><small>Tahun Aktif</small><h4><?= count($rekapPerTahun) ?></h4></div></div></div>
</div>

<div class="card shadow-sm mb-3">
    <div class="card-header"><strong>Ringkasan Final Per Tahun</strong></div>
    <div class="card-body">
        <?php if (!$rekapPerTahun): ?>
            <span class="text-muted">Belum ada data riwayat final.</span>
        <?php else: ?>
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($rekapPerTahun as $yr => $data): ?>
                    <span class="badge bg-dark">
                        <?= h($yr) ?>: <?= (int) $data['total'] ?> approved (SK: <?= (int) $data['with_sk'] ?>)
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
                    <th>Pegawai</th>
                    <th>Detail</th>
                    <th>Tahun</th>
                    <th>Periode</th>
                    <th>SK</th>
                    <th>Ringkasan</th>
                </tr>
                </thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="7" class="text-center py-3">Tidak ada data riwayat.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $index => $row): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td><?= h($row['pegawai_nama']) ?><br><small><?= h($row['pegawai_email']) ?></small></td>
                            <td>
                                NIP: <?= h($row['nip']) ?><br>
                                Unit: <?= h($row['unit_kerja'] ?: '-') ?><br>
                                Jabatan: <?= h($row['jabatan'] ?: '-') ?>
                            </td>
                            <td><?= h(kgbYearFromDate($row['periode_kgb'])) ?></td>
                            <td><?= h($row['periode_kgb']) ?><br><small>Verif: <?= h($row['tanggal_verifikasi'] ?: '-') ?></small></td>
                            <td>
                                <?php if (!empty($row['file_sk'])): ?>
                                    No: <?= h($row['nomor_sk'] ?: '-') ?><br>
                                    Tgl: <?= h($row['tanggal_approve'] ?: '-') ?><br>
                                    <a href="<?= h(appUrl('/' . $row['file_sk'])) ?>" target="_blank">Lihat SK</a>
                                <?php else: ?>
                                    <span class="text-muted">Belum ada SK</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                KGB final periode <?= h($row['periode_kgb']) ?> untuk <?= h($row['pegawai_nama']) ?>.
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
