<?php
include('config/db.php');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'service_giver') {
    header("Location: service_login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$department = $_SESSION['department'];
$username = $_SESSION['username'];

// handle serve/miss
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

    if ($action === 'serve' || $action === 'miss') {
        $status = $action === 'serve' ? 'Served' : 'Missed';

        $stmt = $conn->prepare("SELECT q.patient_id, q.ticket_no, q.queue_time, p.full_name, p.fayda_id, p.department FROM queues q JOIN patients p ON q.patient_id = p.patient_id WHERE q.queue_id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $time_in = $row['queue_time'];
            $time_out = date('Y-m-d H:i:s');

            $stmt = $conn->prepare("INSERT INTO queue_records (patient_id, full_name, fayda_id, department, ticket_no, served_by, status, time_in, time_out) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $row['patient_id'], $row['full_name'], $row['fayda_id'], $row['department'], $row['ticket_no'], $username, $status, $time_in, $time_out);
            $stmt->execute();

            $stmt = $conn->prepare("DELETE FROM queues WHERE queue_id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
        }
        header("Location: " . basename($_SERVER['PHP_SELF']));
        exit();
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Service Dashboard - DQMS</title>
    <link rel="stylesheet" href="styles/style.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>
<div class="container">
    <a href="service_logout.php" class="logout">Logout</a>
    <h2><?php echo htmlspecialchars(ucfirst($department)); ?> Department Queue</h2>
    <a href="service_availability.php" class="btn">Manage Availability</a>
    <div style="text-align:center;margin:10px 0;">
        <input type="text" id="searchInput" placeholder="Search by ticket or name"
               style="padding:8px;width:60%;border-radius:6px;border:1px solid #ccc;">
    </div>
    <table id="queueTable">
        <thead>
        <tr>
            <th>Ticket</th>
            <th>Patient</th>
            <th>Status</th>
            <th>Appointment</th>
            <th>Action</th>
        </tr>
        </thead>
        <tbody id="queueData">
        <tr>
            <td colspan="5">Loading...</td>
        </tr>
        </tbody>
    </table>
</div>
<script>
    function loadQueue(search = '') {
        $.get('service_fetch.php', {search: search}, function (data) {
            $('#queueData').html(data);
        });
    }
    $(document).ready(function () {
        loadQueue();
        setInterval(function () {
            loadQueue($('#searchInput').val());
        }, 10000);
        $('#searchInput').on('keyup', function () {
            loadQueue($(this).val());
        });
    });
</script>
</body>
</html>
