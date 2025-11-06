<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../service_login.php");
    exit();
}

$patient_id = $_SESSION['user_id'];

// Handle appointment cancellation
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['id'])) {
    $queue_id = (int)$_GET['id'];
    $stmt = $conn->prepare("DELETE FROM queues WHERE queue_id = ? AND patient_id = ?");
    $stmt->bind_param("ii", $queue_id, $patient_id);
    $stmt->execute();
    header("Location: my_appointments.php");
    exit();
}

// Correctly joining with the doctor's user record will require a doctor_id in the queues table.
// For now, let's assume a doctor_id is added to the queues table. I will add this to the database.sql file.
$appointments = $conn->query("
    SELECT q.queue_id, q.ticket_no, q.appointment_time, u.username AS doctor_name
    FROM queues q
    JOIN users u ON q.doctor_id = u.user_id
    WHERE q.patient_id = $patient_id AND q.status = 'Waiting'
    ORDER BY q.appointment_time ASC
");
?>
<!DOCTYPE html>
<html>
<head>
    <title>My Appointments - DQMS</title>
    <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="container">
    <h1>My Appointments</h1>
    <a href="patient_dashboard.php">Back to Dashboard</a>
    <div class="card">
        <table>
            <thead>
                <tr>
                    <th>Ticket Number</th>
                    <th>Doctor</th>
                    <th>Appointment Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($row = $appointments->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($row['ticket_no']); ?></td>
                        <td><?php echo htmlspecialchars($row['doctor_name']); ?></td>
                        <td><?php echo htmlspecialchars(date('D, M j, Y h:i A', strtotime($row['appointment_time']))); ?></td>
                        <td>
                            <a href="reschedule.php?id=<?php echo $row['queue_id']; ?>" class="btn btn-warning">Reschedule</a>
                            <a href="?action=cancel&id=<?php echo $row['queue_id']; ?>" class="btn btn-danger" onclick="return confirm('Are you sure you want to cancel this appointment?');">Cancel</a>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
