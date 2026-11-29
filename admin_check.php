<?php

require_once __DIR__ . "/functions.php";

if (!isset($_SESSION["admin_id"])) {
    redirect("admin_login.php");
}

?>