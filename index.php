<?php

require_once "includes/functions.php";

if (isLoggedIn()) {
    redirect("dashboard.php");
}

redirect("login.php");

?>