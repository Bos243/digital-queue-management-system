<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'service_giver') {
    header("Location: service_login.php");
    exit();
}

$doctor_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $available_date = $_POST['available_date'];
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];

    $stmt = $conn->prepare("INSERT INTO doctor_availability (doctor_id, available_date, start_time, end_time) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $doctor_id, $available_date, $start_time, $end_time);
    $stmt->execute();
}

$availabilities = $conn->query("SELECT * FROM doctor_availability WHERE doctor_id = $doctor_id ORDER BY available_date DESC");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Manage Availability - DQMS</title>
    <link rel="stylesheet" href="styles/style.css">
</head>
<body>
<div class="container">
    <h1>Manage Your Availability</h1>
    <a href="service_dashboard.php">Back to Dashboard</a>
    <div class="card">
        <form method="post">
            <label>Date:</label>
            <input type="date" name="available_date" required>
            <label>Start Time:</label>
            <input type="time" name="start_time" required>
            <label>End Time:</label>
            <input type="time" name="end_time" required>
            <button type="submit" class="btn">Set Availability</button>
        </form>
    </div>
    <div class="card">
        <h2>Your Current Availability</h2>
        <table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Start Time</th>
                    <th>End Time</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $availabilities->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['available_date']); ?></td>
                        <td><?php echo htmlspecialchars($row['start_time']); ?></td>
                        <td><?php echo htmlspecialchars($row['end_time']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
