
<?php
require_once "config/database.php";
require_once "includes/auth_check.php";

$customer_id = (int)$_SESSION["customer_id"];

$message = "";
$error = "";
$redemption_code = "";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: rewards.php");
    exit();
}

// Verify CSRF token
if (
    !isset($_POST["csrf_token"]) ||
    !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
) {
    die("Invalid request. Please return to the rewards page.");
}

$reward_id = (int)($_POST["reward_id"] ?? 0);

if ($reward_id <= 0) {
    die("Invalid reward selected.");
}

try {

    $conn->begin_transaction();

    // Lock customer record
    $customer_stmt = $conn->prepare(
        "SELECT points_balance, status
         FROM customers
         WHERE id = ?
         FOR UPDATE"
    );

    $customer_stmt->bind_param("i", $customer_id);
    $customer_stmt->execute();

    $customer = $customer_stmt->get_result()->fetch_assoc();
    $customer_stmt->close();

    if (!$customer || $customer["status"] !== "active") {
        throw new Exception("Your account is not active.");
    }

    // Lock reward record
    $reward_stmt = $conn->prepare(
        "SELECT reward_name, points_required, stock, status
         FROM rewards
         WHERE id = ?
         FOR UPDATE"
    );

    $reward_stmt->bind_param("i", $reward_id);
    $reward_stmt->execute();

    $reward = $reward_stmt->get_result()->fetch_assoc();
    $reward_stmt->close();

    if (!$reward || $reward["status"] !== "active") {
        throw new Exception("This reward is unavailable.");
    }

    if ($reward["stock"] <= 0) {
        throw new Exception("This reward is out of stock.");
    }

    if ($customer["points_balance"] < $reward["points_required"]) {
        throw new Exception("You do not have enough points.");
    }

    $points_used = (int)$reward["points_required"];

    // Deduct customer points
    $update_customer = $conn->prepare(
        "UPDATE customers
         SET points_balance = points_balance - ?
         WHERE id = ? AND points_balance >= ?"
    );

    $update_customer->bind_param(
        "iii",
        $points_used,
        $customer_id,
        $points_used
    );

    $update_customer->execute();

    if ($update_customer->affected_rows !== 1) {
        throw new Exception("Points deduction failed.");
    }

    $update_customer->close();

    // Decrease reward stock
    $update_reward = $conn->prepare(
        "UPDATE rewards
         SET stock = stock - 1
         WHERE id = ? AND stock > 0"
    );

    $update_reward->bind_param("i", $reward_id);
    $update_reward->execute();

    if ($update_reward->affected_rows !== 1) {
        throw new Exception("Reward stock update failed.");
    }

    $update_reward->close();

    // Create unique confirmation code
    $redemption_code = "RW-" . strtoupper(bin2hex(random_bytes(5)));

    // Save redemption request
    $redemption_stmt = $conn->prepare(
        "INSERT INTO redemptions
        (customer_id, reward_id, points_used, redemption_code, status)
        VALUES (?, ?, ?, ?, 'pending')"
    );

    $redemption_stmt->bind_param(
        "iiis",
        $customer_id,
        $reward_id,
        $points_used,
        $redemption_code
    );

    $redemption_stmt->execute();
    $redemption_stmt->close();

    // Save points transaction
    $transaction_stmt = $conn->prepare(
        "INSERT INTO point_transactions
        (customer_id, points, transaction_type, description)
        VALUES (?, ?, 'redeemed', ?)"
    );

    $negative_points = -$points_used;

    $description = "Reward claimed: " . $reward["reward_name"];

    $transaction_stmt->bind_param(
        "iis",
        $customer_id,
        $negative_points,
        $description
    );

    $transaction_stmt->execute();
    $transaction_stmt->close();

    // Commit all changes
    $conn->commit();

    $message = "Reward claimed successfully!";

} catch (Exception $e) {

    $conn->rollback();

    error_log("Reward claim error: " . $e->getMessage());

    $error = $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reward Claim | BoxReward</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-container">

    <div class="auth-card claim-result-card">

        <?php if ($message): ?>

            <div class="success-message">
                <?= htmlspecialchars($message) ?>
            </div>

            <div class="claim-icon">🎉</div>

            <h1>Reward Claimed!</h1>

            <p>Your reward request has been submitted successfully.</p>

            <div class="redemption-code-box">

                <p>Your Redemption Confirmation Code</p>

                <h2>
                    <?= htmlspecialchars($redemption_code) ?>
                </h2>

            </div>

            <p>
                Keep this confirmation code for your records.
                Your request is currently pending approval.
            </p>

        <?php else: ?>

            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>

            <h2>Unable to Claim Reward</h2>

        <?php endif; ?>

        <div class="claim-buttons">

            <a href="rewards.php" class="btn-primary">
                Back to Rewards
            </a>

            <a href="dashboard.php" class="btn-secondary">
                Dashboard
            </a>

        </div>

    </div>

</div>

</body>
</html>
