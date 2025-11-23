<?php
session_start();
require_once "koneksi.php";

// Jika sudah login, tidak perlu register lagi
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } else {
        header("Location: dashboard.php");
        exit;
    }
}

$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = trim($_POST['name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $password2 = trim($_POST['password2'] ?? '');

    if ($name === '' || $email === '' || $password === '' || $password2 === '') {
        $error = "Semua field wajib diisi.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";
    } elseif ($password !== $password2) {
        $error = "Konfirmasi password tidak cocok.";
    } else {
        // cek email sudah dipakai atau belum
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_store_result($stmt);

        if (mysqli_stmt_num_rows($stmt) > 0) {
            $error = "Email sudah terdaftar.";
        } else {
            mysqli_stmt_close($stmt);
            $hashed = password_hash($password, PASSWORD_BCRYPT);

            $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, 'user')");
            mysqli_stmt_bind_param($stmt, "sss", $name, $email, $hashed);

            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                // redirect ke login dengan pesan sukses
                header("Location: login.php?registered=1");
                exit;
            } else {
                $error = "Gagal menyimpan data. Silakan coba lagi.";
            }
        }

        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Register - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at bottom, #3b3bff 0, #070b24 45%, #050618 100%);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .auth-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 32px 28px 28px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, 0.45);
            width: 100%;
            max-width: 420px;
        }
        .auth-header {
            height: 10px;
            border-radius: 12px 12px 0 0;
            background: #6e5bff;
            margin: -32px -28px 24px;
        }
        .logo-small {
            width: 80px;
            display: block;
            margin: 0 auto 12px;
        }
        .btn-main {
            background-color: #20e0ff;
            border: none;
            color: #001120;
            font-weight: 700;
            width: 100%;
            padding: 10px;
            border-radius: 999px;
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.28);
        }
        .btn-main:hover {
            background-color: #17c7e3;
            color: #001120;
        }
        .link-small {
            font-size: 0.9rem;
            text-align: center;
            margin-top: 10px;
        }
        .link-small a {
            text-decoration: none;
            color: #20a0ff;
        }
    </style>
</head>
<body>

<div class="auth-card">
    <div class="auth-header"></div>

    <img src="assets/fingoal.png" alt="FinGoal" class="logo-small">

    <h5 class="text-center mb-3">Create your FinGoal account</h5>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <form method="post" action="">
        <div class="mb-3">
            <label class="form-label">Nama Lengkap</label>
            <input type="text" name="name" class="form-control" required value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Password</label>
            <input type="password" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Konfirmasi Password</label>
            <input type="password" name="password2" class="form-control" required>
        </div>
        <button type="submit" class="btn btn-main mt-2">Register</button>
    </form>

    <div class="link-small">
        Sudah punya akun?
        <a href="login.php">Login</a>
    </div>

</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
