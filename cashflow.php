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

// Tambah transaksi cashflow
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_cashflow'])) {
    $tanggal = $_POST['tanggal'] ?? '';
    $nominal = (float)($_POST['nominal'] ?? 0);
    $jenis   = $_POST['jenis'] ?? '';
    $kategori= trim($_POST['kategori'] ?? '');

    if ($tanggal === '' || $nominal <= 0 || $jenis === '') {
        $error = "Tanggal, nominal, dan jenis wajib diisi.";
    } else {
        $sql = "INSERT INTO cashflow (user_id, tanggal, nominal, jenis, kategori) 
                VALUES (?, ?, ?, ?, ?)";
        if ($stmt = mysqli_prepare($conn, $sql)) {
            mysqli_stmt_bind_param($stmt, "isdss", $user_id, $tanggal, $nominal, $jenis, $kategori);
            if (mysqli_stmt_execute($stmt)) {
                $success = "Data cashflow berhasil ditambahkan.";
            } else {
                $error = "Gagal menyimpan data cashflow.";
            }
            mysqli_stmt_close($stmt);
        }
    }
}

// Hapus transaksi
if (isset($_GET['delete'])) {
    $id = (int) $_GET['delete'];
    $sql = "DELETE FROM cashflow WHERE id = ? AND user_id = ?";
    if ($stmt = mysqli_prepare($conn, $sql)) {
        mysqli_stmt_bind_param($stmt, "ii", $id, $user_id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        $success = "Data cashflow berhasil dihapus.";
    }
}

// Ambil data cashflow user
$rows = [];
$sql = "SELECT * FROM cashflow WHERE user_id = ? ORDER BY tanggal DESC, id DESC";
if ($stmt = mysqli_prepare($conn, $sql)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $rows[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Hitung summary bulan ini (untuk "grafik")
$income = 0;
$outcome = 0;
foreach ($rows as $r) {
    if (date('Y-m', strtotime($r['tanggal'])) === date('Y-m')) {
        if ($r['jenis'] === 'income') {
            $income += $r['nominal'];
        } else {
            $outcome += $r['nominal'];
        }
    }
}
$total = $income + $outcome;
$income_pct  = $total > 0 ? round($income / $total * 100) : 0;
$outcome_pct = $total > 0 ? round($outcome / $total * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Cashflow - FinGoal</title>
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
        <a href="cashflow.php" class="active">Cashflow</a>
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
        <!-- Form input cashflow -->
        <div class="col-lg-4">
            <div class="card card-dark p-3">
                <h5>Input Cashflow</h5>
                <small class="text-muted">Template form Bootstrap sederhana.</small>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2 mt-2"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div class="alert alert-success py-2 mt-2"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form method="post" class="mt-2">
                    <input type="hidden" name="add_cashflow" value="1">
                    <div class="mb-2">
                        <label class="form-label">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Nominal (Rp)</label>
                        <input type="number" name="nominal" class="form-control form-control-sm" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Jenis</label>
                        <select name="jenis" class="form-select form-select-sm" required>
                            <option value="">-- pilih --</option>
                            <option value="income">Income</option>
                            <option value="outcome">Outcome</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kategori (opsional)</label>
                        <input type="text" name="kategori" class="form-control form-control-sm" placeholder="gaji, makan, hiburan...">
                    </div>
                    <button class="btn btn-info btn-sm w-100 fw-bold">Simpan</button>
                </form>
            </div>

            <!-- "Grafik" persentase income vs outcome pakai progress bar Bootstrap -->
            <div class="card card-dark p-3 mt-3">
                <h6 class="mb-2">Ringkasan Bulan Ini</h6>
                <small class="text-muted">Template progress bar dari Bootstrap / W3Schools style.</small>
                <div class="mt-2">
                    <div class="d-flex justify-content-between">
                        <span>Income</span>
                        <span><?php echo $income_pct; ?>%</span>
                    </div>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar bg-success" style="width: <?php echo $income_pct; ?>%;"></div>
                    </div>
                </div>
                <div class="mt-3">
                    <div class="d-flex justify-content-between">
                        <span>Outcome</span>
                        <span><?php echo $outcome_pct; ?>%</span>
                    </div>
                    <div class="progress" style="height:8px;">
                        <div class="progress-bar bg-danger" style="width: <?php echo $outcome_pct; ?>%;"></div>
                    </div>
                </div>
                <div class="mt-3">
                    <small class="text-muted">
                        Income: Rp <?php echo number_format($income,0,',','.'); ?> <br>
                        Outcome: Rp <?php echo number_format($outcome,0,',','.'); ?>
                    </small>
                </div>
            </div>
        </div>

        <!-- Tabel cashflow -->
        <div class="col-lg-8">
            <div class="card card-dark p-3">
                <h5>Riwayat Cashflow</h5>
                <small class="text-muted">Tabel sederhana Bootstrap.</small>

                <?php if (empty($rows)): ?>
                    <div class="mt-3 text-muted">Belum ada data cashflow.</div>
                <?php else: ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-dark table-striped align-middle">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Jenis</th>
                                    <th>Kategori</th>
                                    <th>Nominal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($rows as $r): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($r['tanggal']); ?></td>
                                    <td>
                                        <?php if ($r['jenis'] === 'income'): ?>
                                            <span class="badge bg-success">IN</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">OUT</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($r['kategori']); ?></td>
                                    <td>Rp <?php echo number_format($r['nominal'],0,',','.'); ?></td>
                                    <td class="text-end">
                                        <a href="?delete=<?php echo $r['id']; ?>" 
                                           class="btn btn-sm btn-outline-danger"
                                           onclick="return confirm('Hapus data ini?')">Hapus</a>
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
