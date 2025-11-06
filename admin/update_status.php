<?php
include('../config/db.php');
$id = $_GET['id'];
$status = $_GET['status'];

$conn->query("UPDATE queues SET status='$status' WHERE queue_id=$id");
header("Location: dashboard.php");
?>
