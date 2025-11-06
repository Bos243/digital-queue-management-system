<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'patient') {
    header("Location: ../service_login.php");
    exit();
}

$patient_id = $_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $doctor_id = $_POST['doctor'];
    $appointment_date = $_POST['appointment_date'];
    $appointment_time = $_POST['appointment_time'];

    // combine date and time for a datetime value
    $appointment_datetime = $appointment_date . ' ' . $appointment_time;

    // get department from doctor's profile (assuming service_givers have a department in the users table)
    $stmt = $conn->prepare("SELECT department FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $doctor = $result->fetch_assoc();
    $department = $doctor['department'];

    // generate a unique ticket
    include('../includes/functions.php');
    $ticket = generate_unique_ticket($conn, $department);

    $stmt = $conn->prepare("INSERT INTO queues (patient_id, ticket_no, appointment_time, queue_time, position_in_queue) VALUES (?, ?, ?, NOW(), 1)");
    $stmt->bind_param("is", $patient_id, $ticket, $appointment_datetime);
    $stmt->execute();
    header("Location: my_appointments.php");
    exit();
}

// Fetch doctors and their availability
$doctors = $conn->query("SELECT user_id, username FROM users WHERE role = 'service_giver'");
?>
<!DOCTYPE html>
<html>
<head>
    <title>Book Appointment - DQMS</title>
    <link rel="stylesheet" href="../styles/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container">
    <h1>Book an Appointment</h1>
    <a href="patient_dashboard.php">Back to Dashboard</a>
    <div class="card">
        <form method="post">
            <label>Select Doctor:</label>
            <select name="doctor" id="doctor_select" class="form-control" required>
                <option value="">-- Select a Doctor --</option>
                <?php while ($row = $doctors->fetch_assoc()): ?>
                    <option value="<?php echo $row['user_id']; ?>"><?php echo htmlspecialchars($row['username']); ?></option>
                <?php endwhile; ?>
            </select>
            <div id="availability_slots"></div>
            <button type="submit" class="btn" disabled>Book Appointment</button>
        </form>
    </div>
</div>
<script>
    $(document).ready(function () {
        $('#doctor_select').change(function () {
            let doctor_id = $(this).val();
            if (doctor_id) {
                $.get('fetch_availability.php', {doctor_id: doctor_id}, function (data) {
                    $('#availability_slots').html(data);
                    $('button[type="submit"]').prop('disabled', false);
                });
            } else {
                $('#availability_slots').html('');
                $('button[type="submit"]').prop('disabled', true);
            }
        });
    });
</script>
</body>
</html>
