<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../service_login.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Patient Dashboard - DQMS</title>
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="container">
    <h1>Welcome, Patient!</h1>
    <p>This is your personal dashboard. From here you can manage your appointments and view your queue status.</p>
    <div class="card">
        <a href="book_appointment.php" class="btn">Book a New Appointment</a>
        <a href="my_appointments.php" class="btn">View My Appointments</a>
        <a href="status.php" class="btn">Check Queue Status</a>
        <a href="../service_logout.php" class="btn btn-danger">Logout</a>
    </div>
</div>
</body>
</html>
