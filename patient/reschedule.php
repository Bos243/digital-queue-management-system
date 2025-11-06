<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../service_login.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: my_appointments.php");
    exit();
}

$queue_id = (int)$_GET['id'];
$patient_id = $_SESSION['user_id'];

// Fetch the appointment details to get the doctor_id
$stmt = $conn->prepare("SELECT doctor_id FROM queues WHERE queue_id = ? AND patient_id = ?");
$stmt->bind_param("ii", $queue_id, $patient_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    // Appointment not found or doesn't belong to the user
    header("Location: my_appointments.php");
    exit();
}
$appointment = $result->fetch_assoc();
$doctor_id = $appointment['doctor_id'];


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];
    $appointment_datetime = $appointment_date . ' ' . $appointment_time;

    $stmt = $conn->prepare("UPDATE queues SET appointment_time = ? WHERE queue_id = ? AND patient_id = ?");
    $stmt->bind_param("sii", $appointment_datetime, $queue_id, $patient_id);
    $stmt->execute();
    header("Location: my_appointments.php");
    exit();
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Reschedule Appointment - DQMS</title>
    <link rel="stylesheet" href="../styles/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container">
    <h1>Reschedule Appointment</h1>
    <div class="card">
        <form method="post">
            <input type="hidden" name="queue_id" value="<?php echo $queue_id; ?>">
            <div id="availability_slots"></div>
            <button type="submit" class="btn">Reschedule</button>
        </form>
    </div>
</div>
<script>
    $(document).ready(function () {
        // Immediately fetch availability for the doctor associated with the appointment
        $.get('fetch_availability.php', {doctor_id: <?php echo $doctor_id; ?>}, function (data) {
            $('#availability_slots').html(data);
        });
    });
</script>
</body>
</html>
