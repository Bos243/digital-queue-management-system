<?php
session_start();
session_destroy();
header("Location: service_login.php");
exit();
?>
