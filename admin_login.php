<?php

require_once "config/database.php";
require_once "includes/functions.php";

if (isset($_SESSION["admin_id"])) {
    redirect("admin_dashboard.php");
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if (empty($email) || empty($password)) {

        $error = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT id, full_name, email, password
             FROM admins
             WHERE email = ?"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($result->num_rows === 1) {

            $admin = $result->fetch_assoc();

            if (password_verify($password, $admin["password"])) {

                session_regenerate_id(true);

                $_SESSION["admin_id"] = $admin["id"];
                $_SESSION["admin_name"] = $admin["full_name"];
                $_SESSION["admin_email"] = $admin["email"];

                redirect("admin_dashboard.php");

            } else {

                $error = "Incorrect email or password.";

            }

        } else {

            $error = "Incorrect email or password.";
        }

        $stmt->close();
    }
}

?>

<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Admin Login | BoxReward</title>

    <link rel="stylesheet" href="assets/css/style.css">

</head>

<body>

<div class="auth-container">

    <div class="auth-card">

        <div class="logo">👑 BoxReward Admin</div>

        <h1>Admin Login</h1>

        <p class="subtitle">
            Factory owner control panel
        </p>

        <?php if ($error): ?>

            <div class="alert error">
                <?= htmlspecialchars($error) ?>
            </div>

        <?php endif; ?>

        <form method="POST">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Admin email"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Admin password"
                required
            >

            <button type="submit" class="btn-primary">
                Admin Login
            </button>

        </form>

        <p class="auth-link">
            <a href="login.php">Customer Login</a>
        </p>

    </div>

</div>

</body>
</html>