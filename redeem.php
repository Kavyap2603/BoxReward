
<?php
require_once "config/database.php";
require_once "includes/auth_check.php";

$message = "";
$error = "";

$customer_id = (int)$_SESSION["customer_id"];

// Fetch current customer details
$stmt = $conn->prepare(
    "SELECT points_balance, status FROM customers WHERE id = ?"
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

// Handle code redemption
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $entered_code = strtoupper(trim($_POST["reward_code"] ?? ""));

    if ($entered_code === "") {

        $error = "Please enter a reward code.";

    } elseif (!preg_match('/^(BOX-[0-9]{4}-[A-Z]{2}|BR-[A-F0-9]{4}-[A-F0-9]{4}-[A-F0-9]{4})$/', $entered_code)) {
        $error = "Invalid code format. Please check your code.";

    } else {

        $code_hash = hash("sha256", $entered_code);

        try {

            $conn->begin_transaction();

            // Lock customer row
            $customer_stmt = $conn->prepare(
                "SELECT points_balance, status
                 FROM customers
                 WHERE id = ?
                 FOR UPDATE"
            );

            $customer_stmt->bind_param("i", $customer_id);
            $customer_stmt->execute();

            $locked_customer = $customer_stmt->get_result()->fetch_assoc();
            $customer_stmt->close();

            if (!$locked_customer || $locked_customer["status"] !== "active") {

                $conn->rollback();
                $error = "Your account is not active.";

            } else {

                // Rate limit: maximum 10 failed attempts in 15 minutes
                $limit_stmt = $conn->prepare(
                    "SELECT COUNT(*) AS total
                     FROM code_attempts
                     WHERE customer_id = ?
                     AND attempt_status IN ('invalid', 'already_redeemed')
                     AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)"
                );

                $limit_stmt->bind_param("i", $customer_id);
                $limit_stmt->execute();

                $attempt_count = (int)$limit_stmt->get_result()
                    ->fetch_assoc()["total"];

                $limit_stmt->close();

                if ($attempt_count >= 10) {

                    $conn->rollback();

                    $error = "Too many unsuccessful attempts. Please try again after 15 minutes.";

                } else {

                    // Lock product code
                    $code_stmt = $conn->prepare(
                        "SELECT id, points_value, product_name, status
                         FROM product_codes
                         WHERE code_hash = ?
                         FOR UPDATE"
                    );

                    $code_stmt->bind_param("s", $code_hash);
                    $code_stmt->execute();

                    $product_code = $code_stmt->get_result()->fetch_assoc();
                    $code_stmt->close();

                    if (!$product_code) {

                        // Record invalid code attempt
                        $attempt_stmt = $conn->prepare(
                            "INSERT INTO code_attempts
                            (customer_id, attempted_code_hash, attempt_status, ip_address)
                            VALUES (?, ?, 'invalid', ?)"
                        );

                        $ip_address = $_SERVER["REMOTE_ADDR"] ?? null;

                        $attempt_stmt->bind_param(
                            "iss",
                            $customer_id,
                            $code_hash,
                            $ip_address
                        );

                        $attempt_stmt->execute();
                        $attempt_stmt->close();

                        $conn->commit();

                        $error = "This reward code is invalid.";

                    } elseif ($product_code["status"] !== "unused") {

                        // Record reused or disabled code
                        $attempt_stmt = $conn->prepare(
                            "INSERT INTO code_attempts
                            (customer_id, attempted_code_hash, attempt_status, ip_address)
                            VALUES (?, ?, 'already_redeemed', ?)"
                        );

                        $ip_address = $_SERVER["REMOTE_ADDR"] ?? null;

                        $attempt_stmt->bind_param(
                            "iss",
                            $customer_id,
                            $code_hash,
                            $ip_address
                        );

                        $attempt_stmt->execute();
                        $attempt_stmt->close();

                        $conn->commit();

                        $error = "This reward code has already been used or is unavailable.";

                    } else {

                        $points = (int)$product_code["points_value"];
                        $product_code_id = (int)$product_code["id"];
                        $new_balance = (int)$locked_customer["points_balance"] + $points;

                        // Mark code as redeemed
                        $update_code = $conn->prepare(
                            "UPDATE product_codes
                             SET status = 'redeemed',
                                 redeemed_by = ?,
                                 redeemed_at = NOW()
                             WHERE id = ? AND status = 'unused'"
                        );

                        $update_code->bind_param(
                            "ii",
                            $customer_id,
                            $product_code_id
                        );

                        $update_code->execute();

                        if ($update_code->affected_rows !== 1) {
                            throw new Exception("Code redemption conflict.");
                        }

                        $update_code->close();

                        // Update customer points
                        $update_customer = $conn->prepare(
                            "UPDATE customers
                             SET points_balance = points_balance + ?
                             WHERE id = ? AND status = 'active'"
                        );

                        $update_customer->bind_param(
                            "ii",
                            $points,
                            $customer_id
                        );

                        $update_customer->execute();

                        if ($update_customer->affected_rows !== 1) {
                            throw new Exception("Customer balance update failed.");
                        }

                        $update_customer->close();

                        // Record points transaction
                        $transaction_stmt = $conn->prepare(
                            "INSERT INTO point_transactions
                            (customer_id, points, transaction_type,
                             description, product_code_id)
                            VALUES (?, ?, 'earned', ?, ?)"
                        );

                        $description = "Reward points from " .
                            $product_code["product_name"];

                        $transaction_stmt->bind_param(
                            "iisi",
                            $customer_id,
                            $points,
                            $description,
                            $product_code_id
                        );

                        $transaction_stmt->execute();
                        $transaction_stmt->close();

                        // Record successful attempt
                        $attempt_stmt = $conn->prepare(
                            "INSERT INTO code_attempts
                            (customer_id, attempted_code_hash, attempt_status, ip_address)
                            VALUES (?, ?, 'successful', ?)"
                        );

                        $ip_address = $_SERVER["REMOTE_ADDR"] ?? null;

                        $attempt_stmt->bind_param(
                            "iss",
                            $customer_id,
                            $code_hash,
                            $ip_address
                        );

                        $attempt_stmt->execute();
                        $attempt_stmt->close();

                        // Commit all changes together
                        $conn->commit();

                        $message = "Congratulations! " . $points .
                            " points have been added to your account.";

                        // Refresh points balance
                        $customer["points_balance"] = $new_balance;
                    }
                }
            }

        } catch (Exception $e) {

            $conn->rollback();

            error_log("Redemption error: " . $e->getMessage());

            $error = "Something went wrong while redeeming your code. Please try again.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redeem Reward Code | BoxReward</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>

<body>

<div class="dashboard-container">

    <div class="dashboard-header">

        <div>
            <h1>Redeem Reward Code 🎁</h1>
            <p>Enter the unique code printed inside your product box.</p>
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

        <p>Points available in your account</p>

    </div>

    <div class="auth-card redeem-card">

        <?php if ($message): ?>

            <div class="success-message">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>

        <?php if ($error): ?>

            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <div class="form-group">

                <label for="reward_code">Product Reward Code</label>

                <input
                    type="text"
                    id="reward_code"
                    name="reward_code"
                    placeholder="BR-XXXX-XXXX-XXXX"
                    maxlength="18"
                    autocomplete="off"
                    required
                >

                <small>
                    Enter the code printed inside your product packaging.
                </small>

            </div>

            <button type="submit" class="btn-primary">
                Redeem My Code
            </button>

        </form>

    </div>

</div>

</body>
</html>
