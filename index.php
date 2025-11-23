<?php
session_start();

// Jika sudah login, langsung arahkan ke dashboard sesuai role
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard.php");
        exit;
    } else {
        header("Location: dashboard.php");
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FinGoal - Landing</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap 5 CDN -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <style>
        body {
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at bottom, #3b3bff 0, #070b24 45%, #050618 100%);
            color: #ffffff;
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
        }
        .landing-card {
            text-align: center;
        }
        .landing-logo {
            width: 160px;
            height: auto;
            margin-bottom: 24px;
        }
        .btn-start {
            background-color: #20e0ff;
            border: none;
            color: #001120;
            font-weight: 700;
            padding: 12px 40px;
            border-radius: 999px;
            font-size: 1.1rem;
            box-shadow: 0 8px 18px rgba(0, 0, 0, 0.45);
        }
        .btn-start:hover {
            background-color: #17c7e3;
            color: #001120;
        }
        .tagline {
            font-size: 0.95rem;
            margin-bottom: 24px;
            color: #d7e2ff;
        }
        .brand-text {
            font-size: 2.5rem;
            font-weight: 700;
            letter-spacing: 0.04em;
        }
        .brand-text span {
            color: #20e0ff;
        }
    </style>
</head>
<body>

<div class="landing-card container">
    <div class="row justify-content-center">
        <div class="col-md-8 col-lg-6">
            <!-- Logo -->
            <img src="assets/fingoal.png" alt="FinGoal Logo" class="landing-logo">

            <!-- Brand -->
            <div class="brand-text mb-2">
                Fin<span>Goal</span>
            </div>
            <p class="tagline">
                Let’s start your finance plan to reach your goals.
            </p>

            <!-- Start Button -->
            <a href="login.php" class="btn btn-start">
                start now
            </a>
        </div>
    </div>
</div>

</body>
</html>
