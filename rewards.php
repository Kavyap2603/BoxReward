
<?php
require_once "config/database.php";
require_once "includes/auth_check.php";

$customer_id = (int)$_SESSION["customer_id"];

$stmt = $conn->prepare(
    "SELECT full_name, points_balance, status
     FROM customers
     WHERE id = ?"
);
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$customer = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$customer || $customer["status"] !== "active") {
    session_destroy();
    header("Location: login.php");
    exit();
}

$rewards = $conn->query(
    "SELECT *
     FROM rewards
     WHERE status = 'active'
     AND stock > 0
     ORDER BY points_required ASC"
);

if (!isset($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rewards Catalogue | BoxReward</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-container">

    <div class="dashboard-header">
        <div>
            <h1>🎁 Rewards Catalogue</h1>
            <p>Exchange your points for exciting rewards!</p>
        </div>

        <a href="dashboard.php" class="btn-secondary">
            Back to Dashboard
        </a>
    </div>

    <div class="points-display">
        <h2>Your Available Points</h2>

        <div class="points-number">
            <?= (int)$customer["points_balance"] ?>
        </div>

        <p>Use your points to claim rewards.</p>
    </div>

    <div class="rewards-grid">

        <?php if ($rewards->num_rows > 0): ?>

            <?php while ($reward = $rewards->fetch_assoc()): ?>

                <div class="reward-card">

                    <div class="reward-icon">🎁</div>

                    <h2>
                        <?= htmlspecialchars($reward["reward_name"]) ?>
                    </h2>

                    <p class="reward-description">
                        <?= htmlspecialchars($reward["description"] ?? "") ?>
                    </p>

                    <div class="reward-points">
                        <?= (int)$reward["points_required"] ?> Points
                    </div>

                    <p class="reward-stock">
                        Available stock:
                        <?= (int)$reward["stock"] ?>
                    </p>

                    <?php if (
                        $customer["points_balance"] >=
                        $reward["points_required"]
                    ): ?>

                        <form action="claim_reward.php" method="POST">

                            <input
                                type="hidden"
                                name="reward_id"
                                value="<?= (int)$reward["id"] ?>"
                            >

                            <input
                                type="hidden"
                                name="csrf_token"
                                value="<?= htmlspecialchars($_SESSION["csrf_token"]) ?>"
                            >

                            <button type="submit" class="btn-primary">
                                Claim Reward
                            </button>

                        </form>

                    <?php else: ?>

                        <button class="btn-secondary" disabled>
                            Not Enough Points
                        </button>

                        <p class="reward-needed">
                            You need
                            <?= (int)$reward["points_required"] -
                                (int)$customer["points_balance"] ?>
                            more points.
                        </p>

                    <?php endif; ?>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="auth-card">
                <h2>No rewards available</h2>
                <p>Please check back later.</p>
            </div>

        <?php endif; ?>

    </div>

</div>

</body>
</html>
