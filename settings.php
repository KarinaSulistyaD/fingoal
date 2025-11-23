<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$name    = $_SESSION['name'] ?? '';
$email   = "";

// Ambil email user
$sql = "SELECT email FROM users WHERE id = ?";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $email = $row['email'];
    }
    mysqli_stmt_close($stmt);
}

$error = "";
$success = "";

// Update profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_name  = trim($_POST['name'] ?? '');
    $new_email = trim($_POST['email'] ?? '');

    if ($new_name === '' || $new_email === '') {
        $error = "Nama dan email wajib diisi.";
    } else {
        $sql = "UPDATE users SET name = ?, email = ? WHERE id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "ssi", $new_name, $new_email, $user_id);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Profil berhasil diperbarui.";
                $_SESSION['name'] = $new_name;
                $name  = $new_name;
                $email = $new_email;
            } else {
                $error = "Gagal memperbarui profil.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Ganti password
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $old = $_POST['old_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $kon = $_POST['confirm_password'] ?? '';

    if ($old === '' || $new === '' || $kon === '') {
        $error = "Semua field password wajib diisi.";
    } elseif ($new !== $kon) {
        $error = "Konfirmasi password baru tidak cocok.";
    } else {
        $sql = "SELECT password FROM users WHERE id = ?";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "i", $user_id);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($row = mysqli_fetch_assoc($res)) {
                if (!password_verify($old, $row['password'])) {
                    $error = "Password lama salah.";
                } else {
                    $hashed = password_hash($new, PASSWORD_BCRYPT);
                    $sql2 = "UPDATE users SET password = ? WHERE id = ?";
                    if ($stmt2 = mysqli_prepare($conn, $sql2)) {
                        mysqli_stmt_bind_param($stmt2, "si", $hashed, $user_id);
                        if (mysqli_stmt_execute($stmt2)) $success = "Password berhasil diubah.";
                        else $error = "Gagal mengubah password.";
                        mysqli_stmt_close($stmt2);
                    }
                }
            }
            mysqli_stmt_close($stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Settings - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .top-nav { background:#6f5bff; color:#fff; padding:10px 28px; display:flex; justify-content:space-between; align-items:center; }
        .top-nav .brand { font-weight:700; letter-spacing:.08em; }
        .top-nav .brand span { color:#20e0ff; }
        .user-badge { width:36px; height:36px; border-radius:50%; background:rgba(0,0,0,.25); display:flex; align-items:center; justify-content:center; }
        .main-wrapper { padding:22px 28px 40px; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<header class="top-nav">
    <div class="brand">Fin<span>Goal</span></div>
    <div></div>
    <div class="user-badge"><?php echo strtoupper(substr($name,0,1)); ?></div>
</header>

<main class="main-wrapper">
    <div class="row g-3">
        <div class="col-md-6">
            <div class="card card-dark p-3">
                <h5>Profil</h5>
                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mt-2"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 mt-2"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="post" class="mt-2">
                    <input type="hidden" name="update_profile" value="1">
                    <div class="mb-2">
                        <label class="form-label">Nama</label>
                        <input type="text" name="name" class="form-control form-control-sm" 
                               value="<?php echo htmlspecialchars($name); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm"
                               value="<?php echo htmlspecialchars($email); ?>" required>
                    </div>
                    <button class="btn btn-info btn-sm fw-bold">Simpan Profil</button>
                </form>

                <hr class="border-secondary my-3">

                <a href="logout.php" class="btn btn-outline-light btn-sm">Logout</a>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card card-dark p-3">
                <h5>Ganti Password</h5>
                <form method="post" class="mt-2">
                    <input type="hidden" name="change_password" value="1">
                    <div class="mb-2">
                        <label class="form-label">Password Lama</label>
                        <input type="password" name="old_password" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Password Baru</label>
                        <input type="password" name="new_password" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" name="confirm_password" class="form-control form-control-sm" required>
                    </div>
                    <button class="btn btn-info btn-sm fw-bold">Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
