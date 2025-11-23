<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$error = "";
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title   = trim($_POST['title'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if ($title === '' || $message === '') {
        $error = "Judul dan pesan wajib diisi.";
    } else {
        $sql = "INSERT INTO complains (user_id, title, message, status, admin_approved, user_approved)
                VALUES (?, ?, ?, 'open', 0, 0)";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "iss", $user_id, $title, $message);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Complain berhasil dikirim.";
            } else {
                $error = "Gagal mengirim complain.";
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
    <title>New Complain - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .main-wrapper { max-width:720px; margin:40px auto; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="card card-dark p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Buat Complain / Pertanyaan</h5>
            <a href="complain_list.php" class="btn btn-sm btn-outline-light">Kembali ke daftar</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success py-2"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <form method="post" class="mt-2">
            <div class="mb-2">
                <label class="form-label">Judul</label>
                <input type="text" name="title" class="form-control form-control-sm" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Pesan / Deskripsi Masalah</label>
                <textarea name="message" rows="5" class="form-control form-control-sm" required></textarea>
            </div>
            <button class="btn btn-info btn-sm fw-bold">Kirim Complain</button>
        </form>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
