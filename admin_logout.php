<?php

require_once "includes/functions.php";

unset(
    $_SESSION["admin_id"],
    $_SESSION["admin_name"],
    $_SESSION["admin_email"]
);

session_regenerate_id(true);

redirect("admin_login.php");

?>