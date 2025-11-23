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

// Tambah goal baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_goal'])) {
    $title         = trim($_POST['title'] ?? '');
    $target_amount = (float)($_POST['target_amount'] ?? 0);
    $deadline      = $_POST['deadline'] ?? null;
    $priority      = $_POST['priority'] ?? 'medium';

    if ($title === '' || $target_amount <= 0) {
        $error = "Judul dan target nominal wajib diisi.";
    } else {
        $sql = "INSERT INTO goals (user_id, title, target_amount, current_amount, deadline, priority) 
                VALUES (?, ?, ?, 0, ?, ?)";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "isdss", $user_id, $title, $target_amount, $deadline, $priority);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Goal baru berhasil ditambahkan.";
            } else {
                $error = "Gagal menyimpan goal.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Hapus goal
if (isset($_GET['delete'])) {
    $goal_id = (int) $_GET['delete'];
    $sql = "DELETE FROM goals WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $goal_id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = "Goal berhasil dihapus.";
    }
}

// Ambil semua goals user
$goals = [];
$sql = "SELECT * FROM goals WHERE user_id = ? ORDER BY created_at DESC";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $goals[] = $row;
    }
    mysqli_stmt_close($stmt);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Goal Plan - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Template: Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: #050821;
            color: #fff;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .top-nav { background:#6f5bff; color:#fff; padding:10px 28px; display:flex; justify-content:space-between; align-items:center; }
        .top-nav .brand { font-weight:700; letter-spacing:.08em; }
        .top-nav .brand span { color:#20e0ff; }
        .top-nav .menu a { color:#e3deff; margin-right:24px; text-decoration:none; font-weight:500; }
        .top-nav .menu a.active { color:#fff; border-bottom:2px solid #20e0ff; padding-bottom:4px; }
        .user-badge { width:36px; height:36px; border-radius:50%; background:rgba(0,0,0,.25); display:flex; align-items:center; justify-content:center; }

        .main-wrapper { padding:22px 28px 40px; }
        .card-dark { background:#0a0f2d; border-radius:18px; color:#fff; border:none; }
        .card-goal { background:#151935; border-radius:16px; padding:14px; }
        .badge-priority { text-transform:uppercase; font-size:.7rem; }
    </style>
</head>
<body>

<header class="top-nav">
    <div class="brand">Fin<span>Goal</span></div>
    <nav class="menu d-none d-md-block">
        <a href="dashboard.php">Dashboard</a>
        <a href="target.php" class="active">Plan</a>
        <a href="cashflow.php">Cashflow</a>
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
            <!-- Form tambah goal - layout form Bootstrap 5 -->
            <div class="card card-dark p-3">
                <h5 class="mb-3">Tambah Goal Baru</h5>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="post">
                    <input type="hidden" name="add_goal" value="1">
                    <div class="mb-2">
                        <label class="form-label">Judul Goal</label>
                        <input type="text" name="title" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label";">Target Nominal (Rp)</label>
                        <input type="number" name="target_amount" min="1" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Deadline</label>
                        <input type="date" name="deadline" class="form-control form-control-sm">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Prioritas</label>
                        <select name="priority" class="form-select form-select-sm">
                            <option value="low">Low</option>
                            <option value="medium" selected>Medium</option>
                            <option value="high">High</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-sm btn-info w-100 fw-bold">Simpan Goal</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <!-- Daftar goals - card & progress bar pakai template Bootstrap/W3Schools -->
            <div class="card card-dark p-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="mb-0">Daftar Goal</h5>
                    <small class="text-muted">Total: <?php echo count($goals); ?> goal</small>
                </div>

                <?php if (empty($goals)): ?>
                    <div class="text-muted">Belum ada goal. Tambahkan goal pertama Anda di sisi kiri.</div>
                <?php else: ?>
                    <div class="row g-3">
                        <?php foreach ($goals as $g): 
                            $target  = (float)$g['target_amount'];
                            $current = (float)$g['current_amount'];
                            $progress = $target > 0 ? min(100, round(($current / $target) * 100)) : 0;
                        ?>
                        <div class="col-md-6">
                            <div class="card-goal h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong><?php echo htmlspecialchars($g['title']); ?></strong>
                                    <span class="badge bg-secondary badge-priority">
                                        <?php echo strtoupper($g['priority']); ?>
                                    </span>
                                </div>
                                <small class="text-muted">Target: Rp <?php echo number_format($target,0,',','.'); ?></small><br>
                                <small class="text-muted">Terkumpul: Rp <?php echo number_format($current,0,',','.'); ?></small>

                                <!-- Bootstrap progress bar (template Bootstrap) -->
                                <div class="progress mt-2" style="height:8px;">
                                    <div class="progress-bar bg-info" role="progressbar"
                                         style="width: <?php echo $progress; ?>%;"
                                         aria-valuenow="<?php echo $progress; ?>" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                                <small class="d-block mt-1 text-muted"><?php echo $progress; ?>% complete</small>

                                <small class="d-block mt-1 text-muted">
                                    Deadline: <?php echo $g['deadline'] ? htmlspecialchars($g['deadline']) : '-'; ?>
                                </small>

                                <div class="mt-2 text-end">
                                    <a href="?delete=<?php echo $g['id']; ?>" 
                                       class="btn btn-sm btn-outline-danger"
                                       onclick="return confirm('Hapus goal ini?')">Hapus</a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
