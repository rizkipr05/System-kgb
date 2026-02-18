<?php
require_once '../../core/middleware.php';
requireAdmin();
require_once '../../config/database.php';

// statistik
$totalPegawai = $pdo->query("SELECT COUNT(*) FROM pegawai")->fetchColumn();
$totalPengajuan = $pdo->query("SELECT COUNT(*) FROM pengajuan_kgb")->fetchColumn();
$pending = $pdo->query("
    SELECT COUNT(*) FROM pengajuan_kgb 
    WHERE status='submitted'
")->fetchColumn();
$statusRows = $pdo->query("
    SELECT status, COUNT(*) AS total
    FROM pengajuan_kgb
    GROUP BY status
")->fetchAll(PDO::FETCH_KEY_PAIR);
$statusLabels = ['draft', 'submitted', 'revisi', 'approved', 'rejected'];
$statusData = [];
foreach ($statusLabels as $label) {
    $statusData[] = (int) ($statusRows[$label] ?? 0);
}

include '../../templates/header.php';
?>

<h3>Dashboard Admin</h3>

<style>
    .chart-grid {
        display: grid;
        grid-template-columns: 2fr 1fr;
        gap: 16px;
        align-items: start;
    }
    @media (max-width: 992px) {
        .chart-grid {
            grid-template-columns: 1fr;
        }
    }
    .chart-box {
        height: 300px;
        position: relative;
    }
    .chart-box.chart-donut {
        height: 300px;
    }
    .chart-card canvas {
        width: 100% !important;
        height: 100% !important;
    }
</style>

<div class="row">

    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-body">
                <h6>Total Pegawai</h6>
                <h3 class="text-primary"><?= $totalPegawai ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-body">
                <h6>Total Pengajuan</h6>
                <h3 class="text-success"><?= $totalPengajuan ?></h3>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="card shadow">
            <div class="card-body">
                <h6>Menunggu Verifikasi</h6>
                <h3 class="text-danger"><?= $pending ?></h3>
            </div>
        </div>
    </div>

</div>

<div class="chart-grid mt-3">
    <div class="card shadow-sm chart-card">
        <div class="card-body">
            <h6 class="mb-3">Grafik Status Pengajuan</h6>
            <div class="chart-box">
                <canvas id="statusBarChart"></canvas>
            </div>
        </div>
    </div>
    <div class="card shadow-sm chart-card">
        <div class="card-body">
            <h6 class="mb-3">Proporsi Status</h6>
            <div class="chart-box chart-donut">
                <canvas id="statusDonutChart"></canvas>
            </div>
        </div>
    </div>
<!--
    Keep charts side-by-side on desktop, stack only on smaller screens.
-->
</div>

<hr>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const statusLabels = <?= json_encode(array_map('strtoupper', $statusLabels)) ?>;
    const statusData = <?= json_encode($statusData) ?>;
    const colors = ['#6c757d', '#0d6efd', '#ffc107', '#198754', '#dc3545'];

    new Chart(document.getElementById('statusBarChart'), {
        type: 'bar',
        data: {
            labels: statusLabels,
            datasets: [{
                label: 'Jumlah',
                data: statusData,
                backgroundColor: colors,
                borderRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { precision: 0 }
                }
            },
            plugins: {
                legend: { display: false }
            }
        }
    });

    new Chart(document.getElementById('statusDonutChart'), {
        type: 'doughnut',
        data: {
            labels: statusLabels,
            datasets: [{
                data: statusData,
                backgroundColor: colors
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom' }
            }
        }
    });
</script>

<?php include '../../templates/footer.php'; ?>
