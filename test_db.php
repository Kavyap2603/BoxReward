<?php

require_once "config/database.php";

echo "<h1>BoxReward Database Test</h1>";

echo "<p style='color:green;'>
Database connected successfully!
</p>";

echo "<p>Database Name: boxreward</p>";

$result = $conn->query("SHOW TABLES");

echo "<h3>Database Tables:</h3>";

while ($row = $result->fetch_row()) {
    echo $row[0] . "<br>";
}

$conn->close();

?>