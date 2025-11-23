<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$error = "";
$success = "";

// Update jawaban admin & status
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $response = trim($_POST['admin_response'] ?? '');
    $status   = $_POST['status'] ?? 'open';
    $approve  = isset($_POST['admin_approved']) ? 1 : 0;

    $sql = "UPDATE complains 
            SET admin_response = ?, status = ?, admin_approved = ?, 
                status = CASE 
                    WHEN user_approved = 1 AND ? = 1 THEN 'resolved'
                    ELSE ?
                END
            WHERE id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ssissi", $response, $status, $approve, $approve, $status, $id);
        if (mysqli_stmt_execute($stmt)) $success = "Complain berhasil diperbarui.";
        else $error = "Gagal menyimpan perubahan.";
        mysqli_stmt_close($stmt);
    }
}

// Ambil complain
$sql = "SELECT c.*, u.name AS user_name, u.email 
        FROM complains c 
        JOIN users u ON c.user_id = u.id
        WHERE c.id = ?";
$complain = null;
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $complain = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);
}
if (!$complain) {
    die("Complain tidak ditemukan.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complain Detail - Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .main-wrapper { max-width:900px; margin:40px auto; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="card card-dark p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Detail Complain (Admin)</h5>
            <a href="complain_list.php" class="btn btn-sm btn-outline-light">Kembali</a>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success py-2"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <div class="mb-3">
            <h6>User</h6>
            <p>
                <?php echo htmlspecialchars($complain['user_name']); ?><br>
                <small class="text-muted"><?php echo htmlspecialchars($complain['email']); ?></small>
            </p>
        </div>

        <div class="mb-3">
            <h6>Judul</h6>
            <p><?php echo htmlspecialchars($complain['title']); ?></p>
        </div>

        <div class="mb-3">
            <h6>Pesan User</h6>
            <p><?php echo nl2br(htmlspecialchars($complain['message'])); ?></p>
        </div>

        <form method="post" class="mt-3">
            <div class="mb-2">
                <label class="form-label">Balasan Admin</label>
                <textarea name="admin_response" rows="5" class="form-control form-control-sm"><?php 
                    echo htmlspecialchars($complain['admin_response'] ?? ''); ?></textarea>
            </div>

            <div class="mb-2">
                <label class="form-label">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="open" <?php if($complain['status']=='open') echo 'selected'; ?>>Open</option>
                    <option value="in_progress" <?php if($complain['status']=='in_progress') echo 'selected'; ?>>In progress</option>
                    <option value="resolved" <?php if($complain['status']=='resolved') echo 'selected'; ?>>Resolved</option>
                </select>
            </div>

            <div class="form-check mb-3">
                <input class="form-check-input" type="checkbox" name="admin_approved" id="admin_approved"
                       <?php if ($complain['admin_approved']) echo 'checked'; ?>>
                <label class="form-check-label" for="admin_approved">
                    Saya sebagai admin menyetujui bahwa masalah ini sudah terselesaikan
                </label>
            </div>

            <button class="btn btn-info btn-sm fw-bold">Simpan Perubahan</button>
        </form>

        <?php if ($complain['user_approved']): ?>
            <p class="mt-3 text-success">User telah menyetujui bahwa masalah ini terselesaikan.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
