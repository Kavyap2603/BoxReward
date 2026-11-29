<?php

require_once "config/database.php";
require_once "includes/admin_check.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$message = "";
$error = "";
$generatedCodes = [];

$product_name = "";
$points_value = 10;
$batch_number = "";
$quantity = 10;

// Clear previous codes when a new generation request starts
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    unset($_SESSION["generated_codes"]);

    $product_name = trim($_POST["product_name"] ?? "");
    $points_value = (int)($_POST["points_value"] ?? 0);
    $batch_number = trim($_POST["batch_number"] ?? "");
    $quantity = (int)($_POST["quantity"] ?? 0);

    if ($product_name === "") {

        $error = "Please enter the product name.";

    } elseif ($points_value < 1 || $points_value > 10000) {

        $error = "Points must be between 1 and 10000.";

    } elseif ($quantity < 1 || $quantity > 500) {

        $error = "Quantity must be between 1 and 500.";

    } else {

        try {

            $conn->begin_transaction();

            // Insert statement
            $insertStmt = $conn->prepare(
                "INSERT INTO product_codes
                (code_hash, points_value, product_name, batch_number)
                VALUES (?, ?, ?, ?)"
            );

            // Duplicate checking statement
            $checkStmt = $conn->prepare(
                "SELECT id FROM product_codes
                WHERE code_hash = ?
                LIMIT 1"
            );

            for ($i = 0; $i < $quantity; $i++) {

                $code = "";
                $code_hash = "";

                // Generate a unique reward code
                do {

                    $part1 = strtoupper(bin2hex(random_bytes(2)));
                    $part2 = strtoupper(bin2hex(random_bytes(2)));
                    $part3 = strtoupper(bin2hex(random_bytes(2)));

                    $code = "BR-$part1-$part2-$part3";

                    // Hash exactly the code that will be shown to admin
                    $code_hash = hash("sha256", $code);

                    $checkStmt->bind_param("s", $code_hash);

                    $checkStmt->execute();

                    $checkResult = $checkStmt->get_result();

                    $exists = ($checkResult->num_rows > 0);

                } while ($exists);

                // Save hash in database
                $insertStmt->bind_param(
                    "siss",
                    $code_hash,
                    $points_value,
                    $product_name,
                    $batch_number
                );

                $insertStmt->execute();

                // Store original code for CSV download
                $generatedCodes[] = [
                    "code" => $code,
                    "product" => $product_name,
                    "points" => $points_value,
                    "batch" => $batch_number
                ];
            }

            $insertStmt->close();
            $checkStmt->close();

            // Commit all generated codes
            $conn->commit();

            // Save plaintext codes temporarily for CSV download
            $_SESSION["generated_codes"] = $generatedCodes;

            $message = count($generatedCodes) .
                " reward codes generated and saved successfully!";

        } catch (Throwable $e) {

            // Undo failed generation
            if ($conn->connect_errno === 0) {
                try {
                    $conn->rollback();
                } catch (Throwable $rollbackError) {
                    error_log($rollbackError->getMessage());
                }
            }

            $generatedCodes = [];

            unset($_SESSION["generated_codes"]);

            $error = "Code generation failed. Please try again.";

            // Save actual error in XAMPP PHP error log
            error_log("BoxReward Code Generator Error: " . $e->getMessage());
        }
    }
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Generate Product Codes | BoxReward</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="dashboard-container">

    <div class="dashboard-header">

        <div>

            <h1>Generate Product Codes</h1>

            <p>Create secure, unique reward codes for product packaging.</p>

        </div>

        <a href="admin_dashboard.php" class="btn-secondary">
            Back to Dashboard
        </a>

    </div>


    <div class="auth-card code-generator-card">

        <?php if ($message !== ""): ?>

            <div class="success-message">
                <?= htmlspecialchars($message) ?>
            </div>

        <?php endif; ?>


        <?php if ($error !== ""): ?>

            <div class="error-message">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>


        <form method="POST">

            <div class="form-group">

                <label for="product_name">Product Name</label>

                <input
                    type="text"
                    id="product_name"
                    name="product_name"
                    placeholder="Example: Premium Biscuit Box"
                    maxlength="150"
                    value="<?= htmlspecialchars($product_name) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="points_value">Points Per Code</label>

                <input
                    type="number"
                    id="points_value"
                    name="points_value"
                    min="1"
                    max="10000"
                    value="<?= htmlspecialchars((string)$points_value) ?>"
                    required
                >

            </div>


            <div class="form-group">

                <label for="batch_number">Batch Number</label>

                <input
                    type="text"
                    id="batch_number"
                    name="batch_number"
                    placeholder="Example: BOX-2026-001"
                    maxlength="50"
                    value="<?= htmlspecialchars($batch_number) ?>"
                >

            </div>


            <div class="form-group">

                <label for="quantity">Number of Codes</label>

                <input
                    type="number"
                    id="quantity"
                    name="quantity"
                    min="1"
                    max="500"
                    value="<?= htmlspecialchars((string)$quantity) ?>"
                    required
                >

                <small>Maximum 500 codes per batch.</small>

            </div>


            <button type="submit" class="btn-primary">
                Generate Codes
            </button>

        </form>

    </div>


    <?php if (!empty($generatedCodes)): ?>

        <div class="admin-section">

            <h2>Generated Codes</h2>

            <p>
                Codes are stored securely as hashes.
                Download the CSV to save the original codes.
            </p>


            <a href="download_codes.php" class="btn-primary">
                Download CSV File
            </a>


            <div class="table-wrapper" style="margin-top:20px;">

                <table>

                    <thead>

                        <tr>
                            <th>Reward Code</th>
                            <th>Product</th>
                            <th>Points</th>
                            <th>Batch</th>
                        </tr>

                    </thead>


                    <tbody>

                        <?php foreach ($generatedCodes as $item): ?>

                            <tr>

                                <td>

                                    <strong>
                                        <?= htmlspecialchars($item["code"]) ?>
                                    </strong>

                                </td>

                                <td>
                                    <?= htmlspecialchars($item["product"]) ?>
                                </td>

                                <td>
                                    <?= (int)$item["points"] ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item["batch"]) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    </tbody>

                </table>

            </div>

        </div>

    <?php endif; ?>

</div>

</body>

</html>