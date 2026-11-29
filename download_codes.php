
<?php
require_once "includes/functions.php";

if (!isset($_SESSION["admin_id"])) {
    redirect("admin_login.php");
}

$codes = $_SESSION["generated_codes"] ?? [];

if (empty($codes)) {
    die("No generated codes available. Please generate codes first.");
}

// Prevent caching of sensitive code exports.
header("Cache-Control: no-store, no-cache, must-revalidate");
header("Pragma: no-cache");

header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=BoxReward_Codes.csv");

$output = fopen("php://output", "w");

fputcsv($output, [
    "Reward Code",
    "Product Name",
    "Points",
    "Batch Number"
]);

foreach ($codes as $item) {
    fputcsv($output, [
        $item["code"],
        $item["product"],
        $item["points"],
        $item["batch"]
    ]);
}

fclose($output);

// Remove plaintext codes from the session after downloading.
unset($_SESSION["generated_codes"]);

exit();
?>
