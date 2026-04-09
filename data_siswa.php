<?php 
include 'config.php';
if(!isset($_SESSION['login'])) header("Location: login.php");

$csrfToken = isset($_SESSION['csrf_token']) ? (string)$_SESSION['csrf_token'] : '';
if($csrfToken === ''){
    $csrfToken = bin2hex(random_bytes(16));
    $_SESSION['csrf_token'] = $csrfToken;
}

$order = isset($_GET['order']) ? strtolower((string)$_GET['order']) : 'lifo';
$order = $order === 'fifo' ? 'fifo' : 'lifo';
$orderSql = $order === 'fifo' ? 'ASC' : 'DESC';

$search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$statusFilter = isset($_GET['status']) ? trim((string)$_GET['status']) : '';
$allowedStatus = ['Normal', 'Stunting', 'Obesitas'];
if(!in_array($statusFilter, $allowedStatus, true)) $statusFilter = '';

$paramsForOrder = [];
if($search !== '') $paramsForOrder['q'] = $search;
if($statusFilter !== '') $paramsForOrder['status'] = $statusFilter;
$paramsForThisPage = array_merge($paramsForOrder, ['order' => $order]);
$hrefLifo = 'data_siswa.php?' . http_build_query(array_merge($paramsForOrder, ['order' => 'lifo']));
$hrefFifo = 'data_siswa.php?' . http_build_query(array_merge($paramsForOrder, ['order' => 'fifo']));
$hrefReset = 'data_siswa.php?' . http_build_query(['order' => $order]);

$flash = null;
if(isset($_SESSION['flash']) && is_array($_SESSION['flash'])){
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
}

if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $action = isset($_POST['action']) ? (string)$_POST['action'] : '';
    if($action === 'delete_anak'){
        $postedToken = isset($_POST['csrf']) ? (string)$_POST['csrf'] : '';
        $anakId = isset($_POST['anak_id']) ? (int)$_POST['anak_id'] : 0;

        if(!hash_equals($csrfToken, $postedToken)){
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Aksi ditolak. Token tidak valid.'];
            header('Location: data_siswa.php?' . http_build_query($paramsForThisPage));
            exit;
        }
        if($anakId <= 0){
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal menghapus: ID anak tidak valid.'];
            header('Location: data_siswa.php?' . http_build_query($paramsForThisPage));
            exit;
        }

        $anakInfo = null;
        $stmtInfo = $conn->prepare("SELECT nisn, nama_anak FROM anak WHERE id = ? LIMIT 1");
        if($stmtInfo){
            $stmtInfo->bind_param('i', $anakId);
            if($stmtInfo->execute()){
                $resInfo = $stmtInfo->get_result();
                $anakInfo = $resInfo ? $resInfo->fetch_assoc() : null;
            }
            $stmtInfo->close();
        }

        try {
            $conn->begin_transaction();

            $stmt1 = $conn->prepare("DELETE FROM ukuran WHERE anak_id = ?");
            if(!$stmt1) throw new Exception($conn->error);
            $stmt1->bind_param('i', $anakId);
            if(!$stmt1->execute()) throw new Exception($stmt1->error);
            $stmt1->close();

            $stmt2 = $conn->prepare("DELETE FROM anak WHERE id = ?");
            if(!$stmt2) throw new Exception($conn->error);
            $stmt2->bind_param('i', $anakId);
            if(!$stmt2->execute()) throw new Exception($stmt2->error);
            $affected = $stmt2->affected_rows;
            $stmt2->close();

            $conn->commit();

            if($affected > 0){
                $label = $anakInfo ? ($anakInfo['nisn'] . ' - ' . $anakInfo['nama_anak']) : ('ID ' . $anakId);
                $_SESSION['flash'] = ['type' => 'success', 'message' => 'Data anak berhasil dihapus: ' . $label . ' (beserta seluruh riwayat ukur).'];
            } else {
                $_SESSION['flash'] = ['type' => 'warning', 'message' => 'Data anak tidak ditemukan atau sudah terhapus.'];
            }
        } catch(Exception $e){
            $conn->rollback();
            $_SESSION['flash'] = ['type' => 'danger', 'message' => 'Gagal menghapus data. Error: ' . $e->getMessage()];
        }

        header('Location: data_siswa.php?' . http_build_query($paramsForThisPage));
        exit;
    }
}

$sql = "SELECT 
                        ukuran.tanggal AS tanggal_ukur,
                        anak.id AS anak_id,
                        anak.nisn,
                        anak.nama_anak,
                        anak.jenis_kelamin,
                        anak.nama_sekolah,
                        anak.tanggal_lahir,
                        COALESCE(instansi.jenjang, '-') AS jenjang,
                        ukuran.berat_badan,
                        ukuran.tinggi_badan,
                        ukuran.status_gizi
                    FROM ukuran
                    JOIN anak ON anak.id = ukuran.anak_id
                    LEFT JOIN instansi ON instansi.nama_sekolah = anak.nama_sekolah
                    ";

$conditions = [];
if($search !== '') $conditions[] = "(anak.nisn LIKE ? OR anak.nama_anak LIKE ? OR anak.nama_sekolah LIKE ? OR ukuran.status_gizi LIKE ?)";
if($statusFilter !== '') $conditions[] = "ukuran.status_gizi = ?";
if(count($conditions) > 0){
    $sql .= " WHERE " . implode(" AND ", $conditions);
}
$sql .= " ORDER BY ukuran.tanggal $orderSql, ukuran.id $orderSql";

if($search === '' && $statusFilter === ''){
    $q = $conn->query($sql);
} else {
    $stmt = $conn->prepare($sql);
    if(!$stmt){
        die("Query gagal: " . htmlspecialchars($conn->error));
    }

    if($search !== '' && $statusFilter !== ''){
        $like = '%' . $search . '%';
        $stmt->bind_param('sssss', $like, $like, $like, $like, $statusFilter);
    } elseif($search !== ''){
        $like = '%' . $search . '%';
        $stmt->bind_param('ssss', $like, $like, $like, $like);
    } else {
        $stmt->bind_param('s', $statusFilter);
    }

    if(!$stmt->execute()){
        die("Query gagal: " . htmlspecialchars($stmt->error));
    }
    $q = $stmt->get_result();
}
$total = $q->num_rows;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Riwayat - Sistem Gizi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/theme.css" rel="stylesheet">
</head>
<body>

<div class="sidebar-backdrop" data-action="toggle-sidebar" aria-hidden="true"></div>

<div class="d-flex">
    <div class="sidebar">
        <h4 class="mb-4"><i class="fas fa-chart-line me-2"></i>Monitoring Gizi</h4>
        <hr class="border-secondary">
        <nav class="nav flex-column">
            <a href="dashboard.php" class="nav-link text-white mb-2"><i class="fas fa-tachometer-alt me-2"></i>Dashboard</a>
            <a href="input.php" class="nav-link text-white mb-2"><i class="fas fa-plus-circle me-2"></i>Input Data</a>
            <a href="data_siswa.php" class="nav-link text-white mb-2 active"><i class="fas fa-history me-2"></i>Daftar Riwayat</a>
            <a href="logout.php" class="nav-link text-white"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
        </nav>
    </div>

    <div class="content">
                <div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="sidebar-toggle-btn" data-action="toggle-sidebar" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <h3 class="mb-0"><i class="fas fa-history me-2"></i>Daftar Riwayat</h3>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
                </a>
            </div>
        </div>

        <?php if($flash && isset($flash['type'], $flash['message'])){ ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> shadow-sm">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php } ?>

        <div class="summary-box d-flex justify-content-between align-items-center">
            <div>
                <small>Total riwayat yang diinput</small>
                <h2 class="mb-0"><?= $total ?></h2>
            </div>
            <div class="text-muted">
                <i class="fas fa-user-graduate fa-2x"></i>
            </div>
        </div>

        <div class="card shadow-sm table-card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0"><i class="fas fa-list me-2"></i>Tabel Daftar Riwayat</h5>
                </div>
                <div class="d-flex align-items-center gap-2">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Urutan data">
                        <a href="<?= htmlspecialchars($hrefLifo) ?>" class="btn btn-outline-primary <?= $order === 'lifo' ? 'active' : '' ?>" aria-pressed="<?= $order === 'lifo' ? 'true' : 'false' ?>" title="Terbaru dulu" aria-label="Terbaru dulu">
                            <i class="fas fa-redo"></i>
                        </a>
                        <a href="<?= htmlspecialchars($hrefFifo) ?>" class="btn btn-outline-primary <?= $order === 'fifo' ? 'active' : '' ?>" aria-pressed="<?= $order === 'fifo' ? 'true' : 'false' ?>" title="Terlama dulu" aria-label="Terlama dulu">
                            <i class="fas fa-undo"></i>
                        </a>
                    </div>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="p-3 p-md-4 border-bottom">
                    <form method="GET">
                        <input type="hidden" name="order" value="<?= htmlspecialchars($order) ?>">
                        <div class="row g-2 align-items-center">
                            <div class="col-12 col-md-6">
                                <label for="search-input" class="visually-hidden">Cari</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-white"><i class="fas fa-search"></i></span>
                                    <input id="search-input" type="text" name="q" value="<?= htmlspecialchars($search) ?>" class="form-control" placeholder="Cari NISN / nama / sekolah / status">
                                </div>
                            </div>
                            <div class="col-12 col-md-3">
                                <label for="status-filter" class="visually-hidden">Status gizi</label>
                                <select id="status-filter" name="status" class="form-select">
                                    <option value="">Semua Status</option>
                                    <option value="Normal" <?= $statusFilter === 'Normal' ? 'selected' : '' ?>>Normal</option>
                                    <option value="Stunting" <?= $statusFilter === 'Stunting' ? 'selected' : '' ?>>Stunting</option>
                                    <option value="Obesitas" <?= $statusFilter === 'Obesitas' ? 'selected' : '' ?>>Obesitas</option>
                                </select>
                            </div>
                            <div class="col-12 col-md-3 d-grid gap-2 d-md-flex justify-content-md-end">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-2"></i>Cari
                                </button>
                                <a href="<?= htmlspecialchars($hrefReset) ?>" class="btn btn-outline-secondary">
                                    <i class="fas fa-rotate-left me-2"></i>Reset
                                </a>
                            </div>
                        </div>
                    </form>
                    <?php if($search !== '' || $statusFilter !== ''){ ?>
                        <div class="small text-muted mt-2">
                            Hasil ditemukan: <strong><?= $total ?></strong>
                        </div>
                    <?php } ?>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th><i class="fas me-1"></i>No</th>
                                <th><i class="fas fa-calendar me-1"></i>Tanggal</th>
                                <th><i class="fas fa-id-card me-1"></i>NISN</th>
                                <th><i class="fas fa-user me-1"></i>Nama</th>
                                <th><i class="fas fa-venus-mars me-1"></i>JK</th>
                                <th><i class="fas fa-birthday-cake me-1"></i>Tgl Lahir</th>
                                <th><i class="fas fa-school me-1"></i>Sekolah</th>
                                <th><i class="fas fa-layer-group me-1"></i>Jenjang</th>
                                <th><i class="fas fa-hourglass-half me-1"></i>Umur</th>
                                <th><i class="fas fa-weight me-1"></i>BB (kg)</th>
                                <th><i class="fas fa-ruler-vertical me-1"></i>TB (cm)</th>
                                <th><i class="fas fa-heartbeat me-1"></i>Status</th>
                                <th><i class="fas fa-trash me-1"></i>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if($q->num_rows === 0){ ?>
                                <tr>
                                    <td colspan="13" class="text-center text-muted py-4">Belum ada data riwayat.</td>
                                </tr>
                            <?php } else {
                                $no = 1;
                                while($d = $q->fetch_assoc()){
                                    $tglUkur = !empty($d['tanggal_ukur']) ? $d['tanggal_ukur'] : 'today';
                                    $umur = date_diff(date_create($d['tanggal_lahir']), date_create($tglUkur))->y;
                                    $tglLabel = !empty($d['tanggal_ukur']) ? date('d-m-Y', strtotime($d['tanggal_ukur'])) : '-';
                                    $tglLahirLabel = !empty($d['tanggal_lahir']) ? date('d-m-Y', strtotime($d['tanggal_lahir'])) : '-';
                                    $jkLabel = '-';
                                    if($d['jenis_kelamin'] === 'L'){
                                        $jkLabel = 'L';
                                    } elseif($d['jenis_kelamin'] === 'P'){
                                        $jkLabel = 'P';
                                    }
                                    $badge = 'secondary';
                                    $icon = 'question-circle';
                                    if($d['status_gizi'] === 'Normal'){
                                        $badge = 'success';
                                        $icon = 'check-circle';
                                    } elseif($d['status_gizi'] === 'Stunting'){
                                        $badge = 'warning';
                                        $icon = 'exclamation-triangle';
                                    } elseif($d['status_gizi'] === 'Obesitas'){
                                        $badge = 'danger';
                                        $icon = 'times-circle';
                                    }
                            ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($tglLabel) ?></td>
                                <td><?= htmlspecialchars($d['nisn']) ?></td>
                                <td><?= htmlspecialchars($d['nama_anak']) ?></td>
                                <td><?= htmlspecialchars($jkLabel) ?></td>
                                <td><?= htmlspecialchars($tglLahirLabel) ?></td>
                                <td><?= htmlspecialchars($d['nama_sekolah']) ?></td>
                                <td><?= htmlspecialchars($d['jenjang']) ?></td>
                                <td><?= $umur ?> tahun</td>
                                <td><?= htmlspecialchars($d['berat_badan']) ?> kg</td>
                                <td><?= htmlspecialchars($d['tinggi_badan']) ?> cm</td>
                                <td><span class="badge bg-<?= $badge ?> status-badge"><i class="fas fa-<?= $icon ?> me-1"></i><?= htmlspecialchars($d['status_gizi']) ?></span></td>
                                <td>
                                    <form method="POST" action="<?= htmlspecialchars('data_siswa.php?' . http_build_query($paramsForThisPage)) ?>" class="d-inline">
                                        <input type="hidden" name="action" value="delete_anak">
                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrfToken) ?>">
                                        <input type="hidden" name="anak_id" value="<?= (int)$d['anak_id'] ?>">
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus anak & seluruh riwayat" onclick="return confirm('Yakin hapus data anak ini? Semua riwayat BB/TB juga akan terhapus.');">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                            <?php }
                            } ?>
                        </tbody>
                    </table>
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
<script src="assets/js/app.js"></script>
</body>
</html>
