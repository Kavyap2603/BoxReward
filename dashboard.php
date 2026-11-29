<?php

require_once "includes/auth_check.php";
require_once "config/database.php";

$customer_id = $_SESSION["customer_id"];

$stmt = $conn->prepare(
    "SELECT full_name, points_balance, email
     FROM customers
     WHERE id = ?"
);

$stmt->bind_param("i", $customer_id);
$stmt->execute();

$result = $stmt->get_result();
$customer = $result->fetch_assoc();

if (!$customer) {
    session_destroy();
    header("Location: login.php");
    exit();
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard | BoxReward</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="dashboard-container">

    <header class="dashboard-header">

        <div class="logo">🎁 BoxReward</div>

        <div class="user-info">

            <span>
                Hello,
                <?= htmlspecialchars($customer["full_name"]) ?>
            </span>

            <a href="logout.php" class="logout-btn">
                Logout
            </a>

        </div>

    </header>

    <main class="dashboard-content">

        <div class="welcome-section">

            <h1>Welcome to your rewards dashboard!</h1>

            <p>
                Collect points from your products and unlock exciting rewards.
            </p>

        </div>

        <div class="stats-grid">

            <div class="stat-card points-card">

                <div class="stat-icon">⭐</div>

                <h3>Available Points</h3>

                <div class="stat-value">
                    <?= number_format($customer["points_balance"]) ?>
                </div>

                <p>Your current reward balance</p>

            </div>

            <div class="stat-card">

                <div class="stat-icon">👤</div>

                <h3>Account</h3>

                <div class="stat-value account-value">
                    Active
                </div>

                <p>
                    <?= htmlspecialchars($customer["email"]) ?>
                </p>

            </div>

        </div>

        <div class="action-grid">

            <div class="action-card">

                <h2>🎁 Redeem Product Code</h2>

                <p>
                    Have a product code inside your box?
                    Redeem it to earn reward points.
                </p>

                
                <div class="dashboard-actions">

    <a href="redeem.php" class="btn-primary">
        🎁 Redeem Product Code
    </a>

    <a href="points_history.php" class="btn-secondary">
        📜 Points History
    </a>

</div>
            </div>
            <div class="action-card">

    <h2>🏆 Explore Rewards</h2>

    <p>
        Discover available vouchers and gifts
        you can unlock with your points.
    </p>

    <a href="rewards.php" class="btn-primary action-btn">
        🛍️ Explore Rewards
    </a>

</div>
           

        </div>

    </main>

</div>

</body>
</html>