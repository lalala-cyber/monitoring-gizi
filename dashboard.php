<?php 
include 'config.php';
if(!isset($_SESSION['login'])) header("Location: login.php");

// DATA
$total = $conn->query("SELECT COUNT(*) as t FROM anak")->fetch_assoc()['t'];
$normal = $conn->query("SELECT COUNT(*) as t FROM ukuran WHERE status_gizi='Normal'")->fetch_assoc()['t'];
$stunting = $conn->query("SELECT COUNT(*) as t FROM ukuran WHERE status_gizi='Stunting'")->fetch_assoc()['t'];
$obesitas = $conn->query("SELECT COUNT(*) as t FROM ukuran WHERE status_gizi='Obesitas'")->fetch_assoc()['t'];

// DATA TERBARU
$recent = $conn->query("SELECT anak.nisn, anak.nama_anak, anak.tanggal_lahir, ukuran.berat_badan, ukuran.tinggi_badan, ukuran.status_gizi 
                        FROM anak 
                        JOIN ukuran ON anak.id=ukuran.anak_id 
                        ORDER BY ukuran.id DESC LIMIT 5");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Monitoring Gizi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/theme.css" rel="stylesheet">
    <style>
        .chart-container {
            width: 100%;
            height: 420px;
        }
        .card-stat {
            transition: transform var(--dur) var(--ease), box-shadow var(--dur) var(--ease);
        }
        .card-stat:hover {
            transform: translateY(-6px);
            box-shadow: 0 0 0 1px rgba(34, 211, 238, 0.16), 0 24px 60px rgba(34, 211, 238, 0.10);
        }
    </style>
</head>

<body>

<div class="sidebar-backdrop" data-action="toggle-sidebar" aria-hidden="true"></div>

<div class="d-flex">

<div class="sidebar">
    <h4 class="mb-4"><i class="fas fa-chart-line me-2"></i>Monitoring Gizi</h4>
    <hr>
    <nav class="nav flex-column">
        <a href="dashboard.php" class="nav-link text-white mb-2"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
        <a href="input.php" class="nav-link text-white mb-2"><i class="fas fa-plus-circle me-2"></i>Input Data</a>
        <a href="data_siswa.php" class="nav-link text-white mb-2"><i class="fas fa-history me-2"></i>Daftar Riwayat</a>
        <a href="logout.php" class="nav-link text-white"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
    </nav>
</div>

<!-- CONTENT -->
<div class="content">

    <div class="d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-3">
            <button type="button" class="sidebar-toggle-btn" data-action="toggle-sidebar" aria-label="Toggle sidebar">
                <i class="fas fa-bars"></i>
            </button>
            <div>
                <h3 class="mb-1"><i class="fas fa-home me-2"></i>Dashboard Monitoring Gizi</h3>
                <p class="text-muted mb-0">Selamat datang, Admin! Hari ini: <strong><?= date('l, d F Y') ?></strong></p>
            </div>
        </div>
        <div>
            <button class="btn btn-primary" onclick="location.href='input.php'">
                <i class="fas fa-plus me-2"></i>Tambah Data
            </button>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card bg-primary text-white p-3 card-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">Total Siswa</h6>
                        <h3 class="mb-0"><?= $total ?></h3>
                    </div>
                    <i class="fas fa-users fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white p-3 card-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">Normal</h6>
                        <h3 class="mb-0"><?= $normal ?></h3>
                    </div>
                    <i class="fas fa-check-circle fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-warning text-white p-3 card-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">Stunting</h6>
                        <h3 class="mb-0"><?= $stunting ?></h3>
                    </div>
                    <i class="fas fa-exclamation-triangle fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white p-3 card-stat">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="mb-1">Obesitas</h6>
                        <h3 class="mb-0"><?= $obesitas ?></h3>
                    </div>
                    <i class="fas fa-times-circle fa-2x opacity-75"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- GRAFIK -->
    <div class="card mb-4 shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="fas fa-chart-pie me-2"></i>Grafik Status Gizi</h5>
        </div>
        <div class="card-body">
            <div class="chart-container">
                <canvas id="chart" style="width: 100% !important; height: 100% !important;"></canvas>
            </div>
        </div>
    </div>
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <h5 class="mb-0"><i class="fas fa-list me-2"></i>Riwayat Terbaru</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-recent">
                    <thead class="table-light">
                        <tr>
                            <th><i class="fas me-1"></i>No</th>
                            <th><i class="fas fa-id-card me-1"></i>NISN</th>
                            <th><i class="fas fa-user me-1"></i>Nama</th>
                            <th><i class="fas fa-birthday-cake me-1"></i>Umur</th>
                            <th><i class="fas fa-weight me-1"></i>BB (kg)</th>
                            <th><i class="fas fa-ruler-vertical me-1"></i>TB (cm)</th>
                            <th><i class="fas fa-heartbeat me-1"></i>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; while($d = $recent->fetch_assoc()){
                            $umur = date_diff(date_create($d['tanggal_lahir']), date_create('today'))->y;
                            $status_class = $d['status_gizi'] == 'Normal' ? 'text-success' : ($d['status_gizi'] == 'Stunting' ? 'text-warning' : 'text-danger');
                            $status_icon = $d['status_gizi'] == 'Normal' ? 'check-circle' : ($d['status_gizi'] == 'Stunting' ? 'exclamation-triangle' : 'times-circle');
                        ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= $d['nisn'] ?></td>
                            <td><?= $d['nama_anak'] ?></td>
                            <td><?= $umur ?> tahun</td>
                            <td><?= $d['berat_badan'] ?> kg</td>
                            <td><?= $d['tinggi_badan'] ?> cm</td>
                            <td><span class="badge bg-<?= $status_class == 'text-success' ? 'success' : ($status_class == 'text-warning' ? 'warning' : 'danger') ?>"><i class="fas fa-<?= $status_icon ?> me-1"></i><?= $d['status_gizi'] ?></span></td>
                        </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
            <div class="text-center mt-3">
                <a href="data_siswa.php" class="btn btn-outline-primary">
                    <i class="fas fa-eye me-2"></i>Lihat Semua Riwayat
                </a>
            </div>
        </div>
    </div>

</div>
</div>

<footer>
    <p class="mb-0 text-muted">
        <i class="fas fa-copyright me-1"></i>&copy; 2026 Sistem Monitoring Gizi Anak. 
        Dibuat dengan <i class="fas fa-heart text-danger"></i> untuk kesehatan anak.
    </p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>

<script>
(() => {
    const canvas = document.getElementById('chart');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    const root = getComputedStyle(document.documentElement);

    const textColor = root.getPropertyValue('--text').trim() || '#e5e7eb';
    const mutedColor = root.getPropertyValue('--text-muted').trim() || 'rgba(229,231,235,0.72)';
    const borderColor = root.getPropertyValue('--border').trim() || 'rgba(255,255,255,0.12)';

    const colorNormal = root.getPropertyValue('--accent-3').trim() || '#34d399';
    const colorStunting = root.getPropertyValue('--warning').trim() || '#fbbf24';
    const colorObesitas = root.getPropertyValue('--danger').trim() || '#fb7185';

    const dataValues = [<?= $normal ?>, <?= $stunting ?>, <?= $obesitas ?>];
    const total = dataValues.reduce((a, b) => a + b, 0);

    const centerText = {
        id: 'centerText',
        afterDraw(chart) {
            const area = chart.chartArea;
            if (!area) return;

            const x = (area.left + area.right) / 2;
            const y = (area.top + area.bottom) / 2;

            chart.ctx.save();
            chart.ctx.textAlign = 'center';
            chart.ctx.textBaseline = 'middle';

            chart.ctx.fillStyle = textColor;
            chart.ctx.font = '700 26px ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial';
            chart.ctx.fillText(String(total), x, y - 6);

            chart.ctx.fillStyle = mutedColor;
            chart.ctx.font = '600 12px ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial';
            chart.ctx.fillText('Total', x, y + 18);

            chart.ctx.restore();
        }
    };

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: ['Normal', 'Stunting', 'Obesitas'],
            datasets: [{
                data: dataValues,
                backgroundColor: [colorNormal, colorStunting, colorObesitas],
                borderColor: 'rgba(255,255,255,0.25)',
                borderWidth: 2,
                hoverOffset: 10,
                spacing: 2,
                borderRadius: 10
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '68%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: textColor,
                        padding: 18,
                        usePointStyle: true,
                        pointStyle: 'circle',
                        boxWidth: 10
                    }
                },
                tooltip: {
                    backgroundColor: 'rgba(8, 10, 24, 0.92)',
                    titleColor: textColor,
                    bodyColor: textColor,
                    borderColor: borderColor,
                    borderWidth: 1,
                    padding: 12,
                    callbacks: {
                        label(context) {
                            const value = context.parsed || 0;
                            const percentage = total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
                            return `${context.label}: ${value} (${percentage}%)`;
                        }
                    }
                }
            },
            animation: {
                duration: 1200,
                easing: 'easeOutQuart'
            }
        },
        plugins: [centerText]
    });
})();
</script>

</body>
</html>
