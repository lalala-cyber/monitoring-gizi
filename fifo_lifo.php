<?php
include 'config.php';
if(!isset($_SESSION['login'])) header("Location: login.php");

header("Location: dashboard.php");
exit;

if(!isset($_SESSION['fifo_queue']) || !is_array($_SESSION['fifo_queue'])) $_SESSION['fifo_queue'] = [];
if(!isset($_SESSION['lifo_stack']) || !is_array($_SESSION['lifo_stack'])) $_SESSION['lifo_stack'] = [];

$fifoQueue = &$_SESSION['fifo_queue'];
$lifoStack = &$_SESSION['lifo_stack'];

$alert = null;

function formatRiwayatItem($item){
    $id = isset($item['id']) ? (int)$item['id'] : 0;
    $nisn = isset($item['nisn']) ? (string)$item['nisn'] : '-';
    $nama = isset($item['nama_anak']) ? (string)$item['nama_anak'] : '-';
    $tanggal = isset($item['tanggal']) && $item['tanggal'] ? date('d-m-Y', strtotime($item['tanggal'])) : '-';
    $bb = isset($item['berat_badan']) ? (string)$item['berat_badan'] : '-';
    $tb = isset($item['tinggi_badan']) ? (string)$item['tinggi_badan'] : '-';
    return "#$id | $nisn - $nama | $tanggal | BB: $bb kg | TB: $tb cm";
}

function fetchRiwayatByUkuranId($conn, $ukuranId){
    $ukuranId = (int)$ukuranId;
    if($ukuranId <= 0) return null;

    $stmt = $conn->prepare("SELECT ukuran.id, ukuran.tanggal, anak.nisn, anak.nama_anak, ukuran.berat_badan, ukuran.tinggi_badan
                            FROM ukuran
                            JOIN anak ON anak.id = ukuran.anak_id
                            WHERE ukuran.id = ?
                            LIMIT 1");
    if(!$stmt) return null;
    $stmt->bind_param("i", $ukuranId);
    if(!$stmt->execute()){
        $stmt->close();
        return null;
    }
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';

    if($action === 'reset'){
        $fifoQueue = [];
        $lifoStack = [];
        $alert = ['type' => 'success', 'message' => 'Struktur FIFO & LIFO berhasil di-reset.'];
    } elseif($action === 'load_latest'){
        $limit = 25;
        $items = [];
        $res = $conn->query("SELECT ukuran.id, ukuran.tanggal, anak.nisn, anak.nama_anak, ukuran.berat_badan, ukuran.tinggi_badan
                             FROM ukuran
                             JOIN anak ON anak.id = ukuran.anak_id
                             ORDER BY ukuran.id DESC
                             LIMIT $limit");
        if($res){
            while($row = $res->fetch_assoc()){
                $items[] = $row;
            }
        }

        $items = array_reverse($items); // oldest -> newest (sesuai urutan masuk)
        $fifoQueue = $items;
        $lifoStack = $items;
        $alert = ['type' => 'success', 'message' => 'Berhasil memuat 25 riwayat terakhir ke FIFO & LIFO (urut masuk: lama → baru).'];
    } elseif(in_array($action, ['enqueue','push','add_both'], true)){
        $ukuranId = isset($_POST['ukuran_id']) ? (int)$_POST['ukuran_id'] : 0;
        $item = fetchRiwayatByUkuranId($conn, $ukuranId);
        if(!$item){
            $alert = ['type' => 'danger', 'message' => 'Data riwayat tidak ditemukan.'];
        } else {
            if($action === 'enqueue' || $action === 'add_both'){
                array_push($fifoQueue, $item); // ENQUEUE
            }
            if($action === 'push' || $action === 'add_both'){
                array_push($lifoStack, $item); // PUSH
            }
            $target = $action === 'enqueue' ? 'FIFO' : ($action === 'push' ? 'LIFO' : 'FIFO & LIFO');
            $alert = ['type' => 'success', 'message' => 'Berhasil menambahkan item ke ' . $target . ': ' . formatRiwayatItem($item)];
        }
    } elseif($action === 'dequeue'){
        if(count($fifoQueue) === 0){
            $alert = ['type' => 'warning', 'message' => 'FIFO kosong. Tidak ada item yang bisa diambil.'];
        } else {
            $removed = array_shift($fifoQueue); // DEQUEUE
            $alert = ['type' => 'primary', 'message' => 'DEQUEUE (FIFO) mengambil item pertama masuk: ' . formatRiwayatItem($removed)];
        }
    } elseif($action === 'pop'){
        if(count($lifoStack) === 0){
            $alert = ['type' => 'warning', 'message' => 'LIFO kosong. Tidak ada item yang bisa diambil.'];
        } else {
            $removed = array_pop($lifoStack); // POP
            $alert = ['type' => 'primary', 'message' => 'POP (LIFO) mengambil item terakhir masuk: ' . formatRiwayatItem($removed)];
        }
    }
}

$options = [];
$optRes = $conn->query("SELECT ukuran.id, ukuran.tanggal, anak.nisn, anak.nama_anak, ukuran.berat_badan, ukuran.tinggi_badan
                        FROM ukuran
                        JOIN anak ON anak.id = ukuran.anak_id
                        ORDER BY ukuran.id DESC
                        LIMIT 50");
if($optRes){
    while($row = $optRes->fetch_assoc()){
        $options[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Simulasi FIFO & LIFO - Sistem Gizi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        body {
            background: #f3f6ff;
        }
        .sidebar {
            width: 250px;
            background: #1e293b;
            color: white;
            height: 100vh;
            padding: 20px;
            position: fixed;
            left: 0;
            top: 0;
            overflow-y: auto;
        }
        .sidebar .nav-link.active {
            background: rgba(255, 255, 255, 0.12);
            border-radius: 10px;
        }
        .sidebar hr {
            border-color: rgba(255,255,255,.15);
        }
        .content {
            margin-left: 250px;
            width: calc(100% - 250px);
            padding: 28px 32px 36px;
            min-height: 100vh;
            box-sizing: border-box;
        }
        .page-header {
            background: #ffffff;
            border-radius: 22px;
            box-shadow: 0 18px 45px rgba(15,23,42,0.08);
            padding: 26px 28px;
            margin-bottom: 24px;
        }
        .card-soft {
            border-radius: 18px;
            box-shadow: 0 14px 30px rgba(15,23,42,0.06);
            border: 0;
        }
        .list-scroll {
            max-height: 340px;
            overflow: auto;
        }
        footer {
            margin-left: 250px;
            background: #ffffff;
            padding: 18px 15px;
            text-align: center;
            border-top: 1px solid #e5e7eb;
        }
    </style>
</head>
<body>

<div class="d-flex">
    <div class="sidebar">
        <h4 class="mb-4"><i class="fas fa-chart-line me-2"></i>Monitoring Gizi</h4>
        <hr class="border-secondary">
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link text-white mb-2"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
            <a href="input.php" class="nav-link text-white mb-2"><i class="fas fa-plus-circle me-2"></i>Input Data</a>
            <a href="data_siswa.php" class="nav-link text-white mb-2"><i class="fas fa-history me-2"></i>Daftar Riwayat</a>
            <a href="fifo_lifo.php" class="nav-link text-white mb-2 active"><i class="fas fa-layer-group me-2"></i>FIFO & LIFO</a>
            <a href="logout.php" class="nav-link text-white"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
        </nav>
    </div>

    <div class="content">
        <div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div>
                <h3 class="mb-1"><i class="fas fa-layer-group me-2"></i>Simulasi FIFO & LIFO</h3>
                <p class="text-muted mb-0">
                    FIFO (Queue): <strong>Enqueue</strong> tambah di belakang, <strong>Dequeue</strong> ambil dari depan. |
                    LIFO (Stack): <strong>Push</strong> tambah di atas, <strong>Pop</strong> ambil dari atas.
                </p>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
                </a>
            </div>
        </div>

        <?php if($alert){ ?>
            <div class="alert alert-<?= htmlspecialchars($alert['type']) ?> shadow-sm">
                <?= htmlspecialchars($alert['message']) ?>
            </div>
        <?php } ?>

        <div class="card card-soft mb-4">
            <div class="card-body p-4">
                <div class="d-flex flex-column flex-lg-row gap-3 justify-content-between align-items-start align-items-lg-center">
                    <div>
                        <h5 class="mb-1"><i class="fas fa-sliders-h me-2"></i>Kontrol Struktur</h5>
                        <div class="text-muted small">Gunakan tombol di bawah untuk membuktikan beda FIFO vs LIFO dengan data riwayat.</div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <form method="POST" class="m-0">
                            <input type="hidden" name="action" value="load_latest">
                            <button type="submit" class="btn btn-primary btn-sm">
                                <i class="fas fa-download me-2"></i>Muat 25 Riwayat Terakhir
                            </button>
                        </form>
                        <form method="POST" class="m-0">
                            <input type="hidden" name="action" value="reset">
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="fas fa-rotate-left me-2"></i>Reset
                            </button>
                        </form>
                    </div>
                </div>

                <hr class="my-4">

                <form method="POST">
                    <div class="row g-2 align-items-end">
                        <div class="col-lg-8">
                            <label class="form-label fw-semibold">Pilih Data Riwayat (50 terbaru)</label>
                            <select class="form-select" name="ukuran_id" required>
                                <option value="">-- pilih --</option>
                                <?php foreach($options as $opt){ ?>
                                    <?php
                                        $optLabel = formatRiwayatItem($opt);
                                    ?>
                                    <option value="<?= (int)$opt['id'] ?>"><?= htmlspecialchars($optLabel) ?></option>
                                <?php } ?>
                            </select>
                            <div class="form-text">Item yang dipilih bisa dimasukkan ke FIFO (enqueue) dan/atau LIFO (push).</div>
                        </div>
                        <div class="col-lg-4">
                            <div class="d-flex flex-wrap gap-2">
                                <button type="submit" name="action" value="enqueue" class="btn btn-outline-success w-100">
                                    <i class="fas fa-right-to-bracket me-2"></i>Enqueue ke FIFO
                                </button>
                                <button type="submit" name="action" value="push" class="btn btn-outline-warning w-100">
                                    <i class="fas fa-arrow-up me-2"></i>Push ke LIFO
                                </button>
                                <button type="submit" name="action" value="add_both" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-copy me-2"></i>Tambah ke Keduanya
                                </button>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-lg-6">
                <div class="card card-soft h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0"><i class="fas fa-stream me-2"></i>FIFO (Queue)</h5>
                                <div class="text-muted small">Keluar dari depan: <code>array_shift()</code></div>
                            </div>
                            <form method="POST" class="m-0">
                                <input type="hidden" name="action" value="dequeue">
                                <button type="submit" class="btn btn-success btn-sm" <?= count($fifoQueue) === 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-arrow-right-from-bracket me-2"></i>Dequeue
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="mb-2 small text-muted">Jumlah item: <strong><?= count($fifoQueue) ?></strong></div>
                        <div class="list-group list-scroll">
                            <?php if(count($fifoQueue) === 0){ ?>
                                <div class="text-center text-muted py-4">FIFO masih kosong.</div>
                            <?php } else { ?>
                                <?php foreach($fifoQueue as $idx => $item){ ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start">
                                        <div class="me-2">
                                            <div class="fw-semibold"><?= htmlspecialchars(formatRiwayatItem($item)) ?></div>
                                            <div class="text-muted small"><?= $idx === 0 ? 'FRONT (akan keluar duluan)' : '' ?></div>
                                        </div>
                                        <span class="badge bg-primary rounded-pill"><?= (int)($idx + 1) ?></span>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-6">
                <div class="card card-soft h-100">
                    <div class="card-header bg-white border-0 pt-4 px-4">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h5 class="mb-0"><i class="fas fa-layer-group me-2"></i>LIFO (Stack)</h5>
                                <div class="text-muted small">Keluar dari atas: <code>array_pop()</code></div>
                            </div>
                            <form method="POST" class="m-0">
                                <input type="hidden" name="action" value="pop">
                                <button type="submit" class="btn btn-warning btn-sm" <?= count($lifoStack) === 0 ? 'disabled' : '' ?>>
                                    <i class="fas fa-arrow-down me-2"></i>Pop
                                </button>
                            </form>
                        </div>
                    </div>
                    <div class="card-body px-4 pb-4">
                        <div class="mb-2 small text-muted">Jumlah item: <strong><?= count($lifoStack) ?></strong></div>
                        <div class="list-group list-scroll">
                            <?php if(count($lifoStack) === 0){ ?>
                                <div class="text-center text-muted py-4">LIFO masih kosong.</div>
                            <?php } else { ?>
                                <?php foreach($lifoStack as $idx => $item){ ?>
                                    <?php $isTop = $idx === (count($lifoStack) - 1); ?>
                                    <div class="list-group-item d-flex justify-content-between align-items-start">
                                        <div class="me-2">
                                            <div class="fw-semibold"><?= htmlspecialchars(formatRiwayatItem($item)) ?></div>
                                            <div class="text-muted small"><?= $isTop ? 'TOP (akan keluar duluan)' : '' ?></div>
                                        </div>
                                        <span class="badge bg-secondary rounded-pill"><?= (int)($idx + 1) ?></span>
                                    </div>
                                <?php } ?>
                            <?php } ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<footer>
    <p class="mb-0 text-muted">
        <i class="fas fa-copyright me-1"></i>&copy; 2026 Sistem Monitoring Gizi Anak.
    </p>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
