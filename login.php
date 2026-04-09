<?php
include 'config.php';

if(isset($_SESSION['login'])){
    header("Location: dashboard.php");
    exit;
}

$error = null;
$username = '';

if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])){
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if($username === '' || $password === ''){
        $error = 'Username dan password wajib diisi.';
    } else {
        $stmt = $conn->prepare("SELECT 1 FROM users WHERE username = ? AND password = ? LIMIT 1");
        if(!$stmt){
            $error = 'Query login gagal.';
        } else {
            $stmt->bind_param('ss', $username, $password);
            $stmt->execute();
            $res = $stmt->get_result();

            if($res && $res->num_rows > 0){
                $_SESSION['login'] = true;
                header("Location: dashboard.php");
                exit;
            } else {
                $error = 'Login gagal. Username atau password salah.';
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Sistem Gizi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/theme.css" rel="stylesheet">
    <style>
        .auth-bg{
            background:
                radial-gradient(1000px 520px at 12% 0%, rgba(34, 211, 238, 0.22) 0%, rgba(34, 211, 238, 0) 60%),
                radial-gradient(900px 560px at 88% 18%, rgba(167, 139, 250, 0.20) 0%, rgba(167, 139, 250, 0) 60%),
                radial-gradient(700px 520px at 50% 120%, rgba(52, 211, 153, 0.10) 0%, rgba(52, 211, 153, 0) 60%),
                var(--app-bg);
        }
        .auth-card{
            border: 0;
            border-radius: 26px;
            box-shadow: var(--shadow-lg);
            background: var(--surface);
            overflow: hidden;
        }
        .brand-icon{
            width: 56px;
            height: 56px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: linear-gradient(135deg, rgba(34, 211, 238, 0.95) 0%, rgba(167, 139, 250, 0.95) 100%);
            color: #fff;
            box-shadow: 0 14px 30px rgba(34, 211, 238, 0.22);
        }
        .input-group-text{
            border-radius: 14px 0 0 14px;
        }
        .form-control{
            border-radius: 0 14px 14px 0;
        }
        .btn-toggle-pass{
            border-radius: 0 14px 14px 0;
        }
    </style>
</head>
<body class="auth-bg">

<div class="min-vh-100 d-flex align-items-center justify-content-center px-3 py-4">
    <div class="card auth-card w-100" style="max-width: 440px;">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <div class="brand-icon mb-3">
                    <i class="fas fa-chart-line fa-lg"></i>
                </div>
                <h4 class="mb-1">Monitoring Gizi</h4>
                <div class="text-muted">Login Admin</div>
            </div>

            <?php if($error){ ?>
                <div class="alert alert-danger" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?= htmlspecialchars($error) ?>
                </div>
            <?php } ?>

            <form method="POST" autocomplete="off">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Username</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fas fa-user"></i></span>
                        <input type="text" name="username" class="form-control" placeholder="Masukkan username" value="<?= htmlspecialchars($username) ?>" required autofocus>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Password</label>
                    <div class="input-group">
                        <span class="input-group-text bg-white"><i class="fas fa-lock"></i></span>
                        <input id="password-input" type="password" name="password" class="form-control" placeholder="Masukkan password" required>
                        <button id="toggle-password" class="btn btn-outline-secondary btn-toggle-pass" type="button" aria-label="Tampilkan password">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" name="login" class="btn btn-primary w-100 py-2">
                    <i class="fas fa-right-to-bracket me-2"></i>Login
                </button>
            </form>

            <div class="text-center mt-4 small text-muted">
                &copy; 2026 Sistem Monitoring Gizi Anak
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const toggle = document.getElementById('toggle-password');
    const input = document.getElementById('password-input');
    if(!toggle || !input) return;

    toggle.addEventListener('click', () => {
        const isHidden = input.type === 'password';
        input.type = isHidden ? 'text' : 'password';
        const icon = toggle.querySelector('i');
        if(icon){
            icon.classList.toggle('fa-eye', !isHidden);
            icon.classList.toggle('fa-eye-slash', isHidden);
        }
    });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
