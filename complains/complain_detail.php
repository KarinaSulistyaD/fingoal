<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$id      = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Update "user_approved"
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['approve_resolved'])) {
    $sql = "UPDATE complains 
            SET user_approved = 1, 
                status = CASE WHEN admin_approved = 1 THEN 'resolved' ELSE status END
            WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }
}

// Ambil complain
$sql = "SELECT * FROM complains WHERE id = ? AND user_id = ?";
$complain = null;
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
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
    <title>Complain Detail - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .main-wrapper { max-width:800px; margin:40px auto; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="card card-dark p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Detail Complain</h5>
            <a href="complain_list.php" class="btn btn-sm btn-outline-light">Kembali</a>
        </div>

        <h6 class="mt-2"><?php echo htmlspecialchars($complain['title']); ?></h6>
        <small class="text-muted">Dibuat: <?php echo htmlspecialchars($complain['created_at']); ?></small>

        <div class="mt-3">
            <h6>Pesan Anda</h6>
            <p><?php echo nl2br(htmlspecialchars($complain['message'])); ?></p>
        </div>

        <div class="mt-3">
            <h6>Balasan Admin</h6>
            <?php if ($complain['admin_response']): ?>
                <div class="p-2 rounded" style="background:#151935;">
                    <?php echo nl2br(htmlspecialchars($complain['admin_response'])); ?>
                </div>
            <?php else: ?>
                <p class="text-muted">Belum ada balasan dari admin.</p>
            <?php endif; ?>
        </div>

        <div class="mt-3">
            <h6>Status</h6>
            <?php
            $status = $complain['status'];
            if ($status === 'open') {
                echo '<span class="badge bg-warning text-dark">Open</span>';
            } elseif ($status === 'in_progress') {
                echo '<span class="badge bg-info text-dark">In progress</span>';
            } else {
                echo '<span class="badge bg-success">Resolved</span>';
            }
            ?>
        </div>

        <?php if ($complain['status'] !== 'resolved' && $complain['user_approved'] == 0 && $complain['admin_response']): ?>
            <form method="post" class="mt-3">
                <button name="approve_resolved" class="btn btn-success btn-sm">
                    Saya setuju masalah ini sudah terselesaikan
                </button>
            </form>
        <?php elseif ($complain['status'] === 'resolved'): ?>
            <p class="mt-3 text-success">Complain ini telah disepakati selesai oleh Anda dan admin.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
