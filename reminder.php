<?php
session_start();
require_once "koneksi.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}
$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';
$error = "";
$success = "";

// Tambah reminder
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_reminder'])) {
    $title         = trim($_POST['title'] ?? '');
    $reminder_date = $_POST['reminder_date'] ?? '';

    if ($title === '' || $reminder_date === '') {
        $error = "Judul dan tanggal pengingat wajib diisi.";
    } else {
        $sql = "INSERT INTO reminders (user_id, title, reminder_date, status) VALUES (?, ?, ?, 'pending')";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "iss", $user_id, $title, $reminder_date);
            if (mysqli_stmt_execute($stmt)) $success = "Reminder berhasil ditambahkan.";
            else $error = "Gagal menyimpan reminder.";
            mysqli_stmt_close($stmt);
        }
    }
}

// Ubah status reminder
if (isset($_GET['done'])) {
    $id = (int) $_GET['done'];
    $sql = "UPDATE reminders SET status='done' WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = "Reminder ditandai selesai.";
    }
}

// Hapus reminder
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $sql = "DELETE FROM reminders WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = "Reminder dihapus.";
    }
}

// Ambil semua reminder
$rows = [];
$sql = "SELECT * FROM reminders WHERE user_id = ? ORDER BY reminder_date ASC";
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
    <title>Reminder - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body { background:#050821; color:#fff; font-family:system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif; }
        .top-nav { background:#6f5bff; color:#fff; padding:10px 28px; display:flex; justify-content:space-between; align-items:center; }
        .top-nav .brand { font-weight:700; letter-spacing:.08em; }
        .top-nav .brand span { color:#20e0ff; }
        .top-nav .menu a { color:#e3deff; margin-right:24px; text-decoration:none; font-weight:500; }
        .top-nav .menu a.active { color:#fff; border-bottom:2px solid #20e0ff; padding-bottom:4px; }
        .user-badge { width:36px; height:36px; border-radius:50%; background:rgba(0,0,0,.25); display:flex; align-items:center; justify-content:center; }
        .main-wrapper { padding:22px 28px 40px; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
    </style>
</head>
<body>

<header class="top-nav">
    <div class="brand">Fin<span>Goal</span></div>
    <nav class="menu d-none d-md-block">
        <a href="dashboard.php">Dashboard</a>
        <a href="target.php">Plan</a>
        <a href="cashflow.php">Cashflow</a>
        <a href="reminder.php" class="active">Reminder</a>
    </nav>
    <div class="dropdown">
        <a href="#" data-bs-toggle="dropdown" style="text-decoration:none;">
            <div class="user-badge"><?php echo strtoupper(substr($user_name,0,1)); ?></div>
        </a>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="settings.php">Settings</a></li>
            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
        </ul>
    </div>
</header>

<main class="main-wrapper">
    <div class="row g-3">
        <div class="col-lg-4">
            <div class="card card-dark p-3">
                <h5>Buat Reminder</h5>
                <small class="text-muted">Form sederhana Bootstrap.</small>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mt-2"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 mt-2"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="post" class="mt-2">
                    <input type="hidden" name="add_reminder" value="1">
                    <div class="mb-2">
                        <label class="form-label">Judul</label>
                        <input type="text" name="title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tanggal Pengingat</label>
                        <input type="date" name="reminder_date" class="form-control form-control-sm" required>
                    </div>
                    <button class="btn btn-info btn-sm w-100 fw-bold">Simpan</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card card-dark p-3">
                <h5>Daftar Reminder</h5>
                <?php if (empty($rows)): ?>
                    <div class="mt-3 text-muted">Belum ada reminder.</div>
                <?php else: ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-dark table-striped align-middle">
                            <thead>
                            <tr>
                                <th>Judul</th>
                                <th>Tanggal</th>
                                <th>Status</th>
                                <th></th>
                            </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['title']); ?></td>
                                    <td><?php echo htmlspecialchars($r['reminder_date']); ?></td>
                                    <td>
                                        <?php if ($r['status'] === 'done'): ?>
                                            <span class="badge bg-success">Done</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning text-dark">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-end">
                                        <?php if ($r['status'] === 'pending'): ?>
                                            <a href="?done=<?php echo $r['id']; ?>" class="btn btn-sm btn-outline-success">Selesai</a>
                                        <?php endif; ?>
                                        <a href="?delete=<?php echo $r['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Hapus reminder ini?')">Hapus</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
