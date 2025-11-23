<?php
// dashboard.php
session_start();
require_once "koneksi.php";

// Cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id   = $_SESSION['user_id'];
$user_name = $_SESSION['name'] ?? 'User';

/* ===============================
   Ambil data summary dari DB
   =============================== */

// Summary goals
$summary = [
    'total_goals'   => 0,
    'total_target'  => 0,
    'total_current' => 0
];

$sqlSummaryGoals = "
    SELECT 
        COUNT(*) AS total_goals,
        IFNULL(SUM(target_amount),0) AS total_target,
        IFNULL(SUM(current_amount),0) AS total_current
    FROM goals
    WHERE user_id = ?
";
if ($stmt = mysqli_prepare($conn, $sqlSummaryGoals)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $summary['total_goals']   = (int)$row['total_goals'];
        $summary['total_target']  = (float)$row['total_target'];
        $summary['total_current'] = (float)$row['total_current'];
    }
    mysqli_stmt_close($stmt);
}

// Goals detail (max 4)
$goals = [];
$sqlGoals = "
    SELECT id, title, target_amount, current_amount, deadline
    FROM goals
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 4
";
if ($stmt = mysqli_prepare($conn, $sqlGoals)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $goals[] = $row;
    }
    mysqli_stmt_close($stmt);
}

// Cashflow bulan ini
$income_this_month  = 0;
$outcome_this_month = 0;

$sqlIncome = "
    SELECT IFNULL(SUM(nominal),0) AS total_income
    FROM cashflow
    WHERE user_id = ? 
      AND jenis = 'income'
      AND MONTH(tanggal) = MONTH(CURDATE())
      AND YEAR(tanggal) = YEAR(CURDATE())
";
if ($stmt = mysqli_prepare($conn, $sqlIncome)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $income_this_month = (float)$row['total_income'];
    }
    mysqli_stmt_close($stmt);
}

$sqlOutcome = "
    SELECT IFNULL(SUM(nominal),0) AS total_outcome
    FROM cashflow
    WHERE user_id = ? 
      AND jenis = 'outcome'
      AND MONTH(tanggal) = MONTH(CURDATE())
      AND YEAR(tanggal) = YEAR(CURDATE())
";
if ($stmt = mysqli_prepare($conn, $sqlOutcome)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $outcome_this_month = (float)$row['total_outcome'];
    }
    mysqli_stmt_close($stmt);
}

if ($stmt = mysqli_prepare($conn, $sqlOutcome)) {
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($res)) {
        $outcome_this_month = (float)$row['total_outcome'];
    }
    mysqli_stmt_close($stmt);
}
// Hitung persentase untuk chart sederhana (Bootstrap progress bar)
$maxCash = max($income_this_month, $outcome_this_month, 1); // supaya tidak bagi 0

$income_pct_dashboard  = $maxCash > 0 ? round($income_this_month  / $maxCash * 100) : 0;
$outcome_pct_dashboard = $maxCash > 0 ? round($outcome_this_month / $maxCash * 100) : 0;


?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - FinGoal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        :root {
            --bg-main: #050821;
            --bg-panel: #0a0f2d;
            --bg-card: #151935;
            --accent: #20e0ff;
            --accent-soft: #6f5bff;
            --text-soft: #9aa0d7;
        }

        body {
            margin: 0;
            min-height: 100vh;
            background: var(--bg-main);
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            color: #ffffff;
        }

        /* Top nav */
        .top-nav {
            background: var(--accent-soft);
            color: #fff;
            padding: 10px 28px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 8px 24px rgba(0,0,0,.45);
        }

        .top-nav .brand {
            font-weight: 700;
            font-size: 1.2rem;
            letter-spacing: .08em;
        }

        .top-nav .brand span {
            color: var(--accent);
        }

        .top-nav .menu a {
            color: #e3deff;
            margin-right: 24px;
            text-decoration: none;
            font-weight: 500;
            font-size: .95rem;
            position: relative;
        }

        .top-nav .menu a.active::after {
            content: "";
            position: absolute;
            left: 0;
            bottom: -6px;
            width: 100%;
            height: 2px;
            border-radius: 999px;
            background: var(--accent);
        }

        .top-nav .menu a:hover {
            color: #ffffff;
        }

        .user-badge {
            width: 40px;
            height: 40px;
            border-radius: 999px;
            background: rgba(0,0,0,.25);
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            cursor: pointer;
            border: 1px solid rgba(255,255,255,.2);
        }

        .main-wrapper {
            padding: 22px 28px 40px;
        }

        /* Banner */
        .banner {
            background: var(--accent);
            color: #001120;
            border-radius: 20px;
            padding: 18px 24px;
            margin-bottom: 24px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            overflow: hidden;
            position: relative;
        }

        .banner::after {
            content: "";
            position: absolute;
            right: -40px;
            top: -40px;
            width: 140px;
            height: 140px;
            border-radius: 50%;
            background: rgba(0,0,0,.08);
        }

        .banner-title {
            font-size: 1.4rem;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: .06em;
        }

        .banner-subtitle {
            font-size: .9rem;
            margin-top: 4px;
        }

        .banner-chip {
            background: rgba(0,0,0,.16);
            padding: 6px 14px;
            border-radius: 999px;
            font-size: .78rem;
            font-weight: 500;
        }

        /* Panels */
        .panel {
            background: var(--bg-panel);
            border-radius: 18px;
            padding: 18px 20px 22px;
            box-shadow: 0 18px 45px rgba(0,0,0,.6);
        }

        .panel-title {
            font-size: 1rem;
            font-weight: 700;
            margin-bottom: 12px;
        }

        /* Quick stats cards */
        .stat-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 14px 16px;
            display: flex;
            flex-direction: column;
            gap: 4px;
        }

        .stat-label {
            font-size: .75rem;
            text-transform: uppercase;
            letter-spacing: .08em;
            color: var(--text-soft);
        }

        .stat-value {
            font-size: 1.1rem;
            font-weight: 700;
        }

        .stat-sub {
            font-size: .8rem;
            color: var(--text-soft);
        }

        /* Goals */
        .goal-card {
            background: var(--bg-card);
            border-radius: 16px;
            padding: 14px 14px 16px;
            color: #f1f3ff;
            min-width: 200px;
        }

        .goal-card.empty {
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-soft);
            cursor: pointer;
            border: 1px dashed rgba(255,255,255,.15);
        }

        .goal-progress-bar {
            height: 8px;
            border-radius: 999px;
            background: #22274b;
            overflow: hidden;
            margin-top: 6px;
        }

        .goal-progress-inner {
            height: 100%;
            background: linear-gradient(90deg, #6f5bff, #20e0ff);
        }

        .goal-meta {
            font-size: .78rem;
            margin-top: 6px;
            line-height: 1.5;
            color: var(--text-soft);
        }

        .link-plain {
            text-decoration: none;
            color: inherit;
        }

        .link-plain:hover .goal-card.empty {
            background: #191f46;
        }

        /* Chart placeholder */
        .chart-placeholder {
            background: var(--bg-card);
            border-radius: 16px;
            height: 240px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-soft);
            font-size: .9rem;
            border: 1px dashed rgba(255,255,255,.08);
        }

        @media (max-width: 768px) {
            .top-nav {
                padding: 10px 16px;
            }
            .main-wrapper {
                padding: 16px;
            }
            .banner {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
        .floating-qna {
    position: fixed;
    left: 32px;
    bottom: 32px;
    z-index: 999;
}

    .floating-qna img {
        width: 62px;
        height: 62px;
        cursor: pointer;
        border-radius: 16px;
        background: rgba(255,255,255,0.1);
        padding: 10px;
        backdrop-filter: blur(6px);
        box-shadow: 0 8px 24px rgba(0,0,0,0.55);
        transition: 0.2s ease;
    }

    .floating-qna img:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 32px rgba(0,0,0,0.65);
    }

    </style>
</head>
<body>

<header class="top-nav">
    <div class="brand">
        Fin<span>Goal</span>
    </div>

    <nav class="menu d-none d-md-block">
        <a href="dashboard.php" class="active">Dashboard</a>
        <a href="target.php">Plan</a>
        <a href="cashflow.php">Cashflow</a>
    </nav>

    <div class="d-flex align-items-center gap-2">
        <span class="d-none d-md-inline" style="font-size:.9rem;">
            <?php echo htmlspecialchars($user_name); ?>
        </span>

        <!-- Dropdown avatar -->
        <div class="dropdown">
            <a href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" style="text-decoration:none;">
                <div class="user-badge">
                    <?php echo strtoupper(htmlspecialchars(substr($user_name, 0, 1))); ?>
                </div>
            </a>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><a class="dropdown-item" href="settings.php">Settings</a></li>
                <li><a class="dropdown-item" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </div>
</header>

<main class="main-wrapper">
    <!-- Banner -->
    <section class="banner">
        <div>
            <div class="banner-title">
                HELLO, <?php echo strtoupper(htmlspecialchars($user_name)); ?>!
            </div>
            <div class="banner-subtitle">
                Let's start your finance plan to reach your goals.
            </div>
        </div>
        <div class="banner-chip">
            Today is <?php echo date('d M Y'); ?>
        </div>
    </section>

    <div class="row g-3">
        <!-- Quick summary -->
        <div class="col-lg-4">
            <div class="panel mb-3 mb-lg-0">
                <div class="panel-title">Quick summary</div>
                <div class="row g-2">
                    <div class="col-12">
                        <div class="stat-card">
                            <div class="stat-label">Active goals</div>
                            <div class="stat-value">
                                <?php echo $summary['total_goals']; ?>
                            </div>
                            <div class="stat-sub">
                                total goals you are tracking
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-label">Saved</div>
                            <div class="stat-value">
                                Rp <?php echo number_format($summary['total_current'], 0, ',', '.'); ?>
                            </div>
                            <div class="stat-sub">
                                accumulated amount
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-label">Target</div>
                            <div class="stat-value">
                                Rp <?php echo number_format($summary['total_target'], 0, ',', '.'); ?>
                            </div>
                            <div class="stat-sub">
                                total goal target
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-label">Income (this month)</div>
                            <div class="stat-value">
                                Rp <?php echo number_format($income_this_month, 0, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="stat-card">
                            <div class="stat-label">Outcome (this month)</div>
                            <div class="stat-value">
                                Rp <?php echo number_format($outcome_this_month, 0, ',', '.'); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Goals & chart -->
        <div class="col-lg-8">
            <div class="panel mb-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div class="panel-title mb-0">Goal plan</div>
                    <a href="target.php" class="text-decoration-none" style="font-size:.85rem; color:var(--accent);">
                        Manage all goals →
                    </a>
                    <a href="target_pay.php?goal_id=<?php echo $g['id']; ?>" 
                    class="btn btn-sm btn-info mt-2">Add Payment</a>

                </div>

                <div class="d-flex flex-wrap gap-3">
                    <!-- Add new -->
                    <a href="target.php" class="link-plain">
                        <div class="goal-card empty">
                            <div class="text-center">
                                <div style="font-size:2rem; line-height:1;">+</div>
                                <div style="font-size:.85rem; margin-top:4px;">add new goal</div>
                            </div>
                        </div>
                    </a>

                    <!-- Goals from DB -->
                    <?php if (!empty($goals)): ?>
                        <?php foreach ($goals as $g): ?>
                            <?php
                            $target  = (float)$g['target_amount'];
                            $current = (float)$g['current_amount'];
                            $progress = $target > 0 ? min(100, round(($current / $target) * 100)) : 0;
                            ?>
                            <div class="goal-card">
                                <div style="font-size:.75rem; text-transform:uppercase; color:var(--text-soft);">
                                    Goal
                                </div>
                                <div style="font-weight:700; font-size:1rem;">
                                    <?php echo htmlspecialchars($g['title']); ?>
                                </div>

                                <div class="goal-progress-bar">
                                    <div class="goal-progress-inner" style="width: <?php echo $progress; ?>%;"></div>
                                </div>
                                <div style="font-size:.8rem; margin-top:4px;">
                                    <?php echo $progress; ?>% complete
                                </div>

                                <div class="goal-meta">
                                    Target : Rp <?php echo number_format($target, 0, ',', '.'); ?><br>
                                    Now&nbsp;&nbsp; : Rp <?php echo number_format($current, 0, ',', '.'); ?><br>
                                    Date&nbsp;&nbsp; : <?php echo $g['deadline'] ? htmlspecialchars($g['deadline']) : '-'; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="text-muted align-self-center" style="font-size:.9rem;">
                            Belum ada goal. Tambahkan goal pertama Anda.
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="chart-placeholder">
            <div class="w-100">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span style="font-size:.9rem;">Income (this month)</span>
                    <span style="font-size:.9rem;">
                        Rp <?php echo number_format($income_this_month, 0, ',', '.'); ?>
                    </span>
                </div>
                <!-- Progress bar Bootstrap: template ala W3Schools -->
                <div class="progress mb-3" style="height:10px;">
                    <div class="progress-bar" role="progressbar"
                        style="width: <?php echo $income_pct_dashboard; ?>%; background:#20e0ff;"
                        aria-valuenow="<?php echo $income_pct_dashboard; ?>" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span style="font-size:.9rem;">Outcome (this month)</span>
                    <span style="font-size:.9rem;">
                        Rp <?php echo number_format($outcome_this_month, 0, ',', '.'); ?>
                    </span>
                </div>
                <div class="progress" style="height:10px;">
                    <div class="progress-bar" role="progressbar"
                        style="width: <?php echo $outcome_pct_dashboard; ?>%;background:#6f5bff;"
                        aria-valuenow="<?php echo $outcome_pct_dashboard; ?>" aria-valuemin="0" aria-valuemax="100">
                    </div>
                </div>

                <small class="d-block mt-3" style="color:var(--text-soft); font-size:.8rem;">
                    Grafik ini menggunakan <strong>Bootstrap progress bar (template gaya W3Schools)</strong>
                    untuk menampilkan perbandingan income vs outcome bulan ini.
                </small>
            </div>
        </div>

        </div>
    </div>
</main>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<<div class="floating-qna">
    <a href="complains/complain_list.php">
        <img src="assets/qna.png" alt="Q&A">
    </a>
</div>

</body>
</html>
