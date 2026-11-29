<?php

require_once "includes/admin_check.php";
require_once "config/database.php";

// Total customers
$total_customers = $conn->query(
    "SELECT COUNT(*) AS total FROM customers"
)->fetch_assoc()["total"];

// Total product codes
$total_codes = $conn->query(
    "SELECT COUNT(*) AS total FROM product_codes"
)->fetch_assoc()["total"];

// Unused codes
$unused_codes = $conn->query(
    "SELECT COUNT(*) AS total
     FROM product_codes
     WHERE status = 'unused'"
)->fetch_assoc()["total"];

// Redeemed codes
$redeemed_codes = $conn->query(
    "SELECT COUNT(*) AS total
     FROM product_codes
     WHERE status = 'redeemed'"
)->fetch_assoc()["total"];

// Total points distributed
$total_points = $conn->query(
    "SELECT COALESCE(SUM(points), 0) AS total
     FROM point_transactions
     WHERE transaction_type = 'earned'"
)->fetch_assoc()["total"];

// Total rewards
$total_rewards = $conn->query(
    "SELECT COUNT(*) AS total
     FROM rewards
     WHERE status = 'active'"
)->fetch_assoc()["total"];

// Recent failed code attempts
$failed_attempts = $conn->query(
    "SELECT COUNT(*) AS total
     FROM code_attempts
     WHERE attempt_status IN ('invalid', 'already_redeemed')
       AND attempted_at >= DATE_SUB(NOW(), INTERVAL 24 HOUR)"
)->fetch_assoc()["total"];

// Recent customers
$recent_customers = $conn->query(
    "SELECT full_name, email, points_balance, created_at
     FROM customers
     ORDER BY id DESC
     LIMIT 5"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Dashboard | BoxReward</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="dashboard-container">

    <header class="dashboard-header">

        <div class="logo">
            👑 BoxReward Admin
        </div>

        <div class="user-info">

            <span>
                <?= htmlspecialchars($_SESSION["admin_name"]) ?>
            </span>

            <a href="admin_logout.php" class="logout-btn">
                Logout
            </a>

        </div>

    </header>

    <main class="dashboard-content">

        <section class="welcome-section">

            <h1>Factory Owner Dashboard</h1>

            <p>
                Monitor your customers, product codes,
                reward points and system activity.
            </p>

        </section>

        <section class="admin-stats-grid">

            <div class="stat-card">

                <div class="stat-icon">👥</div>

                <h3>Total Customers</h3>

                <div class="stat-value">
                    <?= number_format($total_customers) ?>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">📦</div>

                <h3>Total Product Codes</h3>

                <div class="stat-value">
                    <?= number_format($total_codes) ?>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">🟢</div>

                <h3>Unused Codes</h3>

                <div class="stat-value">
                    <?= number_format($unused_codes) ?>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">✅</div>

                <h3>Redeemed Codes</h3>

                <div class="stat-value">
                    <?= number_format($redeemed_codes) ?>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">⭐</div>

                <h3>Points Distributed</h3>

                <div class="stat-value">
                    <?= number_format($total_points) ?>
                </div>

            </div>

            <div class="stat-card">

                <div class="stat-icon">🎁</div>

                <h3>Active Rewards</h3>

                <div class="stat-value">
                    <?= number_format($total_rewards) ?>
                </div>

            </div>

            <div class="stat-card fraud-card">

                <div class="stat-icon">⚠️</div>

                <h3>Failed Attempts (24h)</h3>

                <div class="stat-value">
                    <?= number_format($failed_attempts) ?>
                </div>

            </div>

        </section>

        <section class="admin-section">

            <h2>Recent Customers</h2>

            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Points</th>
                            <th>Registered</th>
                        </tr>

                    </thead>

                    <tbody>

                    <?php if ($recent_customers->num_rows > 0): ?>

                        <?php while ($row = $recent_customers->fetch_assoc()): ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars($row["full_name"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["email"]) ?>
                                </td>

                                <td>
                                    <?= number_format($row["points_balance"]) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["created_at"]) ?>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="4">
                                No customers registered yet.
                            </td>
                        </tr>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="admin-actions">

            <h2>Management</h2>

            <div class="action-grid">
                                    

                <div class="action-card">

                    <h2>📦 Product Codes</h2>

                    <p>
                        Generate unique codes for factory products
                        and monitor their redemption status.
                    </p>

                   <a  href="generate_codes.php" class="btn-primary">
                🎁 Generate Product Codes
                </a>
                <a href="admin_dashboard.php" class="btn-secondary">
                    Dashboard
                </a>

                </div>

                <div class="action-card">

                    <h2>👥 Customers</h2>

                    <p>
                        View customer accounts and monitor
                        their points and activity.
                    </p>

                    <button class="btn-primary" disabled>
                        Coming Soon
                    </button>

                </div>

                <div class="action-card">

                    <h2>🎁 Rewards</h2>

                    <p>
                        Manage reward catalogue and
                        point requirements.
                    </p>

                    <button class="btn-primary" disabled>
                        Coming Soon
                    </button>

                </div>

                <div class="action-card">

                    <h2>🛡️ Fraud Monitoring</h2>

                    <p>
                        Monitor invalid codes and repeated
                        redemption attempts.
                    </p>

                    <button class="btn-primary" disabled>
                        Coming Soon
                    </button>

                </div>

            </div>

        </section>

    </main>

</div>

</body>
</html>