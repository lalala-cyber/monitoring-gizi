<?php
include 'config.php';
if(!isset($_SESSION['login'])) header("Location: login.php");

$schoolQuery = $conn->query("SELECT DISTINCT nama_sekolah FROM instansi WHERE nama_sekolah <> '' ORDER BY nama_sekolah");
if($schoolQuery && $schoolQuery->num_rows === 0){
    $schoolQuery = $conn->query("SELECT DISTINCT nama_sekolah FROM anak WHERE nama_sekolah <> '' ORDER BY nama_sekolah");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Data Siswa - Sistem Gizi</title>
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
            <a href="input.php" class="nav-link text-white mb-2 active"><i class="fas fa-plus-circle me-2"></i>Input Data</a>
            <a href="data_siswa.php" class="nav-link text-white mb-2"><i class="fas fa-history me-2"></i>Daftar Riwayat</a>
            <a href="logout.php" class="nav-link text-white"><i class="fas fa-sign-out-alt me-2"></i>Logout</a>
        </nav>
    </div>

    <div class="content">
        <div class="page-header d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <button type="button" class="sidebar-toggle-btn" data-action="toggle-sidebar" aria-label="Toggle sidebar">
                    <i class="fas fa-bars"></i>
                </button>
                <div>
                    <h3 class="mb-1"><i class="fas fa-plus-circle me-2"></i>Input Data Siswa</h3>
                    <p>Masukkan data siswa baru untuk pemantauan gizi.</p>
                </div>
            </div>
            <div>
                <a href="dashboard.php" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-arrow-left me-2"></i>Kembali ke Dashboard
                </a>
            </div>
        </div>

        <div class="form-card">
            <form method="POST" autocomplete="off" id="inputForm">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">NISN</label>
                        <input type="text" name="nisn" autocomplete="off" class="form-control" placeholder="Masukkan NISN" required autofocus>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Lengkap</label>
                        <input type="text" name="nama" autocomplete="off" class="form-control" placeholder="Masukkan nama lengkap" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Jenis Kelamin</label>
                        <select name="jk" class="form-select" required>
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            <option value="L">Laki-laki</option>
                            <option value="P">Perempuan</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Lahir</label>
                        <input type="date" name="tgl" class="form-control" min="1900-01-01" max="<?= date('Y-m-d') ?>" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Nama Sekolah</label>
                        <input type="text" name="sekolah" autocomplete="off" class="form-control" placeholder="Pilih atau ketik nama sekolah" list="sekolah-list" required>
                        <datalist id="sekolah-list">
                            <?php if($schoolQuery && $schoolQuery->num_rows > 0){
                                while($row = $schoolQuery->fetch_assoc()) {
                                    echo '<option value="' . htmlspecialchars($row['nama_sekolah']) . '">';
                                }
                            } ?>
                        </datalist>
                        <div class="form-text">Pilih sekolah dari daftar atau tulis nama baru jika belum tersedia.</div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Jenjang</label>
                        <select name="jenjang" class="form-select" required>
                            <option value="">-- Pilih Jenjang --</option>
                            <option value="TK">TK</option>
                            <option value="SD">SD</option>
                            <option value="SMP">SMP</option>
                            <option value="SMA">SMA</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Berat Badan (kg)</label>
                        <input type="number" step="0.1" min="0" name="bb" class="form-control" placeholder="Contoh: 25.5" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Tinggi Badan (cm)</label>
                        <input type="number" step="0.1" min="0" name="tb" class="form-control" placeholder="Contoh: 120.5" required>
                    </div>
                </div>
                <div class="mt-4">
                    <button type="submit" name="simpan" class="btn btn-primary">
                        <i class="fas fa-save me-2"></i>Simpan Data
                    </button>
                </div>
            </form>
        </div>

        <?php
        if($_SERVER['REQUEST_METHOD'] === 'POST'){
            $nisn = $conn->real_escape_string($_POST['nisn']);
            $nama = $conn->real_escape_string($_POST['nama']);
            $jk = $conn->real_escape_string($_POST['jk']);
            $tgl = $conn->real_escape_string($_POST['tgl']);
            $sekolah = $conn->real_escape_string($_POST['sekolah']);
            $jenjang = $conn->real_escape_string($_POST['jenjang']);
            $bb = $conn->real_escape_string($_POST['bb']);
            $tb = $conn->real_escape_string($_POST['tb']);

            // HITUNG BMI
            $tb_m = $tb / 100;
            $bmi = $bb / ($tb_m * $tb_m);

            if($bmi < 18.5) $status = "Stunting";
            elseif($bmi > 25) $status = "Obesitas";
            else $status = "Normal";

            // SIMPAN KE TABEL ANAK
            $query1 = "INSERT INTO anak(nisn,nama_anak,jenis_kelamin,tanggal_lahir,nama_sekolah) VALUES('$nisn','$nama','$jk','$tgl','$sekolah')";
            $result1 = $conn->query($query1);
            if(!$result1) {
                echo '<div class="alert alert-danger mt-3" role="alert">'
                    . '<i class="fas fa-exclamation-triangle me-2"></i>Gagal menyimpan data anak. Error: ' . htmlspecialchars($conn->error) . '</div>';
                exit;
            }
            $id = $conn->insert_id;
            if($id == 0) {
                echo '<div class="alert alert-danger mt-3" role="alert">'
                    . '<i class="fas fa-exclamation-triangle me-2"></i>Gagal mendapatkan ID anak. Pastikan tabel anak memiliki AUTO_INCREMENT.</div>';
                exit;
            }

            // SIMPAN KE TABEL UKURAN
            $query2 = "INSERT INTO ukuran(anak_id,tanggal,berat_badan,tinggi_badan,status_gizi) VALUES('$id',CURDATE(),'$bb','$tb','$status')";
            $result2 = $conn->query($query2);
            if(!$result2) {
                echo '<div class="alert alert-danger mt-3" role="alert">'
                    . '<i class="fas fa-exclamation-triangle me-2"></i>Gagal menyimpan data ukuran. Error: ' . htmlspecialchars($conn->error) . '</div>';
                exit;
            }

            // SIMPAN KE INSTANSI (jika belum ada)
            $query3 = "INSERT INTO instansi(nama_sekolah,jenjang,alamat,provinsi) SELECT '$sekolah','$jenjang','-','-' FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM instansi WHERE nama_sekolah = '$sekolah')";
            $result3 = $conn->query($query3);
            if(!$result3) {
                echo '<div class="alert alert-warning mt-3" role="alert">'
                    . '<i class="fas fa-exclamation-triangle me-2"></i>Data siswa tersimpan, tapi gagal menyimpan data sekolah. Error: ' . htmlspecialchars($conn->error) . '</div>';
            }

            if($result1 && $result2){
                echo '<div class="alert alert-success mt-3" role="alert">'
                    . '<i class="fas fa-check-circle me-2"></i>Data berhasil disimpan! Status gizi: <strong>' . $status . '</strong>'
                    . '</div>';
            } else {
                $dbError = $conn->error;
                echo '<div class="alert alert-danger mt-3" role="alert">'
                    . '<i class="fas fa-exclamation-triangle me-2"></i>Gagal menyimpan data. Error: ' . htmlspecialchars($dbError) . '</div>';
            }
        }
        ?>
    </div>
</div>

<footer>
    <p class="mb-0 text-muted">
        <i class="fas fa-copyright me-1"></i>&copy; 2024 Sistem Monitoring Gizi Anak.
    </p>
</footer>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('inputForm');
        const fields = Array.from(form.querySelectorAll('input, select')).filter(el => el.type !== 'submit' && !el.disabled);

        fields.forEach((field, index) => {
            field.addEventListener('keydown', function(event) {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    const next = fields[index + 1];
                    if (next) {
                        next.focus();
                        if (next.tagName.toLowerCase() === 'input') {
                            next.select();
                        }
                    } else {
                        form.submit();
                    }
                }
            });
        });
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
