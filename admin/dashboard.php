<?php
session_start();
require_once "../koneksi.php";

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$admin_name = $_SESSION['name'] ?? 'Admin';

// Hitung summary
$total_users = $total_goals = $complain_open = $complain_all = 0;

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM users WHERE role='user'");
if ($row = mysqli_fetch_assoc($res)) $total_users = $row['c'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM goals");
if ($row = mysqli_fetch_assoc($res)) $total_goals = $row['c'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM complains");
if ($row = mysqli_fetch_assoc($res)) $complain_all = $row['c'];

$res = mysqli_query($conn, "SELECT COUNT(*) AS c FROM complains WHERE status='open'");
if ($row = mysqli_fetch_assoc($res)) $complain_open = $row['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .top-nav { background:#6f5bff; color:#fff; padding:10px 28px; display:flex; justify-content:space-between; align-items:center; }
        .top-nav .brand { font-weight:700; letter-spacing:.08em; }
        .top-nav .brand span { color:#20e0ff; }
        .main-wrapper { padding:22px 28px 40px; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<header class="top-nav">
    <div class="brand">Fin<span>Goal</span> Admin</div>
    <div>Hi, <?php echo htmlspecialchars($admin_name); ?></div>
</header>

<main class="main-wrapper">
    <div class="row g-3">
        <div class="col-md-3">
            <div class="card card-dark p-3">
                <div class="text-muted">Users</div>
                <h4><?php echo $total_users; ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-dark p-3">
                <div class="text-muted">Goals</div>
                <h4><?php echo $total_goals; ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-dark p-3">
                <div class="text-muted">All Complains</div>
                <h4><?php echo $complain_all; ?></h4>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card card-dark p-3">
                <div class="text-muted">Open Complains</div>
                <h4><?php echo $complain_open; ?></h4>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex gap-2">
        <a href="users.php" class="btn btn-sm btn-outline-light">Manage Users</a>
        <a href="complain_list.php" class="btn btn-sm btn-outline-info">Manage Complains</a>
        <a href="../logout.php" class="btn btn-sm btn-outline-danger ms-auto">Logout</a>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
