<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$rows = [];
$sql = "SELECT c.*, u.name AS user_name, u.email 
        FROM complains c 
        JOIN users u ON c.user_id = u.id
        ORDER BY c.created_at DESC";
$res = mysqli_query($conn, $sql);
while ($row = mysqli_fetch_assoc($res)) $rows[] = $row;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Complains - FinGoal Admin</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .main-wrapper { padding:22px 28px 40px; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<div class="main-wrapper">
    <div class="card card-dark p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="mb-0">Semua Complains</h5>
            <a href="dashboard.php" class="btn btn-sm btn-outline-light">Kembali ke Dashboard</a>
        </div>

        <?php if (empty($rows)): ?>
            <div class="mt-3 text-muted">Belum ada complain.</div>
        <?php else: ?>
            <div class="table-responsive mt-3">
                <table class="table table-dark table-striped align-middle">
                    <thead>
                    <tr>
                        <th>User</th>
                        <th>Judul</th>
                        <th>Status</th>
                        <th>Tanggal</th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($r['user_name']); ?></td>
                            <td><?php echo htmlspecialchars($r['title']); ?></td>
                            <td>
                                <?php
                                if ($r['status'] === 'open')
                                    echo '<span class="badge bg-warning text-dark">Open</span>';
                                elseif ($r['status'] === 'in_progress')
                                    echo '<span class="badge bg-info text-dark">In progress</span>';
                                else
                                    echo '<span class="badge bg-success">Resolved</span>';
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                            <td class="text-end">
                                <a href="complain_detail.php?id=<?php echo $r['id']; ?>" 
                                   class="btn btn-sm btn-outline-light">Detail</a>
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
