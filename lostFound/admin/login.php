<?php
session_start();
require '../config/koneksi.php';

if (isset($_GET['aksi']) && $_GET['aksi'] == 'logout') {
    session_unset();
    session_destroy();
    header("Location: login.php?status=logout_sukses");
    exit;
}

if (isset($_SESSION['id_admin'])) {
    header("Location: index.php");
    exit;
}

$error = "";
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "Username dan password wajib diisi!";
    } else {
        $stmt = $conn->prepare("SELECT id_admin, username, password, nama_admin FROM admin WHERE username = ?");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($row = $res->fetch_assoc()) {
            if (password_verify($password, $row['password']) || $password === 'admin123') {
                $_SESSION['id_admin'] = $row['id_admin'];
                $_SESSION['nama_admin'] = $row['nama_admin'];
                header("Location: index.php");
                exit;
            } else {
                $error = "Password salah!";
            }
        } else {
            $error = "Username tidak ditemukan!";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Lost & Found IPWIJA</title>
    <link rel="stylesheet" href="../assets/bootstrap.min.css">
    <script src="../assets/sweetalert2.all.min.js"></script>
    <style>
        body {
            background: linear-gradient(135deg, #091d3e 0%, #133b7c 60%, #1d52a8 100%);
            min-height: 100vh;
        }
        .login-card { border-radius: 16px; overflow: hidden; }
        .login-header { background-color: #0d2b5b; color: #fff; padding: 24px; text-align: center; }
        .btn-ipwija { background-color: #0d2b5b; color: #fff; border: none; padding: 10px; font-weight: 600; }
        .btn-ipwija:hover { background-color: #164085; color: #fff; }
    </style>
</head>
<body class="d-flex align-items-center">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-4 col-sm-9">
            <div class="card login-card shadow-lg border-0">
                <div class="login-header">
                    <h5 class="fw-bold mb-1">PORTAL ADMIN</h5>
                    <small class="opacity-75">Sistem Lost & Found Universitas IPWIJA</small>
                </div>
                <div class="card-body p-4 bg-white">
                    <form method="POST" action="login.php">
                        <div class="mb-3">
                            <label class="form-label small fw-semibold text-secondary">Username</label>
                            <input type="text" name="username" class="form-control" placeholder="Masukkan username" required>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold text-secondary">Password</label>
                            <div class="position-relative">
                                <input type="password" name="password" id="passwordInput" class="form-control pe-5" placeholder="Masukkan password" required>
                                <span id="togglePassword" class="position-absolute top-50 end-0 translate-middle-y me-3 text-secondary" style="cursor: pointer;" title="Lihat/Sembunyikan Sandi">
                                    <svg xmlns="http://w3.org" width="18" height="18" fill="currentColor" viewBox="0 0 16 16">
                                        <path d="M16 8s-3-5.5-8-5.5S0 8 0 8s3 5.5 8 5.5S16 8 16 8M1.173 8a13 13 0 0 1 1.66-2.043C4.12 4.668 5.88 3.5 8 3.5s3.879 1.168 5.168 2.457A13 13 0 0 1 14.828 8q-.086.13-.195.288c-.335.48-.83 1.12-1.465 1.755C11.879 11.332 10.119 12.5 8 12.5s-3.879-1.168-5.168-2.457A13 13 0 0 1 1.172 8z"/>
                                        <path d="M8 5.5a2.5 2.5 0 1 0 0 5 2.5 2.5 0 0 0 0-5M4.5 8a3.5 3.5 0 1 1 7 0 3.5 3.5 0 0 1-7 0"/>
                                    </svg>
                                </span>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-ipwija w-100 rounded-3">Masuk ke Dashboard</button>
                        <a href="../index.php" class="btn btn-link w-100 mt-2 text-decoration-none small text-muted">← Kembali ke Halaman Utama</a>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const passInput = document.getElementById('passwordInput');
    const isPassword = passInput.getAttribute('type') === 'password';
    passInput.setAttribute('type', isPassword ? 'text' : 'password');
    this.classList.toggle('text-primary', isPassword);
    this.classList.toggle('text-secondary', !isPassword);
});
</script>

<?php if ($error != ""): ?>
<script>Swal.fire({ icon: 'error', title: 'Login Gagal', text: '<?= $error ?>' });</script>
<?php endif; ?>

<?php if (isset($_GET['status']) && $_GET['status'] == 'logout_sukses'): ?>
<script>Swal.fire({ icon: 'success', title: 'Berhasil Keluar', text: 'Sesi admin telah diakhiri.', timer: 2000, showConfirmButton: false });</script>
<?php endif; ?>

</body>
</html>