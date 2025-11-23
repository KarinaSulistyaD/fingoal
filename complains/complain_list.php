<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';

// Ambil complain milik user ini
$rows = [];
$sql = "SELECT * FROM complains WHERE user_id = ? ORDER BY created_at DESC";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) $rows[] = $row;
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>My Complains - FinGoal</title>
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
<!-- Back Button -->
<a href="../dashboard.php" class="back-btn">
    <img src="../assets/back.png" alt="Back">
</a>

<style>
.back-btn img {
    width: 42px;
    height: 42px;
    cursor: pointer;
    padding: 6px;
    border-radius: 12px;
    background: rgba(255,255,255,0.08);
    backdrop-filter: blur(6px);
    position: fixed;
    top: 20px;
    left: 20px;
    box-shadow: 0 8px 20px rgba(0,0,0,0.4);
    transition: 0.2s;
    z-index: 999;
}

.back-btn img:hover {
    transform: translateX(-4px);
    box-shadow: 0 12px 32px rgba(0,0,0,0.55);
}
</style>

<div class="main-wrapper">
    <div class="card card-dark p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Daftar Complain Saya</h5>
            <a href="complain_new.php" class="btn btn-sm btn-info fw-bold">Buat Complain</a>
        </div>

        <?php if (empty($rows)): ?>
            <div class="mt-3 text-muted">Belum ada complain.</div>
        <?php else: ?>
            <div class="table-responsive mt-3">
                <table class="table table-dark table-striped align-middle">
                    <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Status</th>
                        <th>Dibuat</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['title']); ?></td>
                            <td>
                                <?php
                                $status = $r['status'];
                                if ($status === 'open') {
                                    echo '<span class="badge bg-warning text-dark">Open</span>';
                                } elseif ($status === 'in_progress') {
                                    echo '<span class="badge bg-info text-dark">In progress</span>';
                                } else {
                                    echo '<span class="badge bg-success">Resolved</span>';
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                            <td class="text-end">
                                <a href="complain_detail.php?id=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-light">
                                    Detail
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
