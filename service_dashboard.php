<?php
include('config/db.php');
session_start();
if (!isset($_SESSION['service_user'])) {
    header("Location: service_login.php");
    exit();
}

$dept = $_SESSION['department'];
$user = $_SESSION['service_user'];

// handle serve/miss
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $action = $_GET['action'];

if ($action === 'serve' || $action === 'miss') {
    $status = $action === 'serve' ? 'Served' : 'Missed';

    // Fetch patient details
    $res = $conn->query("
        SELECT q.queue_id, q.patient_id, q.ticket_no, q.queue_time,
               p.full_name, p.fayda_id, p.department
        FROM queues q
        JOIN patients p ON q.patient_id = p.patient_id
        WHERE q.queue_id = $id
    ");

    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $served_by = isset($_SESSION['service_user']) ? $_SESSION['service_user'] : 'Admin';
        $time_in = $row['queue_time'];
        $time_out = date('Y-m-d H:i:s');

        // Move to records table
        $stmt = $conn->prepare("
            INSERT INTO queue_records (patient_id, full_name, fayda_id, department, ticket_no, served_by, status, time_in, time_out)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param(
            "issssssss",
            $row['patient_id'],
            $row['full_name'],
            $row['fayda_id'],
            $row['department'],
            $row['ticket_no'],
            $served_by,
            $status,
            $time_in,
            $time_out
        );
        $stmt->execute();

        // Remove from live queue
        $conn->query("DELETE FROM queues WHERE queue_id = $id");

        // Reorder queue positions
        $dept = $row['department'];
        $result = $conn->query("
            SELECT q.queue_id
            FROM queues q
            JOIN patients p ON q.patient_id = p.patient_id
            WHERE p.department = '$dept'
            ORDER BY q.queue_time ASC
        ");
        $pos = 1;
        while ($r = $result->fetch_assoc()) {
            $conn->query("UPDATE queues SET position_in_queue = $pos WHERE queue_id = {$r['queue_id']}");
            $pos++;
        }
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
  <h2><?php echo ucfirst($dept); ?> Department Queue</h2>

  <div style="text-align:center;margin:10px 0;">
      <input type="text" id="searchInput" placeholder="Search by ticket or name"
             style="padding:8px;width:60%;border-radius:6px;border:1px solid #ccc;">
  </div>

  <table id="queueTable">
    <thead>
      <tr><th>Ticket</th><th>Patient</th><th>Status</th><th>Appointment</th><th>Served By</th><th>Action</th></tr>
    </thead>
    <tbody id="queueData">
      <tr><td colspan="6">Loading...</td></tr>
    </tbody>
  </table>
</div>

<script>
function loadQueue(search='') {
  $.get('service_fetch.php', { search: search }, function(data){
      $('#queueData').html(data);
  });
}

// first load
loadQueue();
// refresh every 10 s
setInterval(function(){
  loadQueue($('#searchInput').val());
},10000);

// real-time search
$('#searchInput').on('keyup', function(){
  const val = $(this).val();
  loadQueue(val);
});

// serve/miss buttons
$(document).on('click','.action-btn',function(e){
  e.preventDefault();
  const url = $(this).attr('href');
  $.get(url,function(){ loadQueue($('#searchInput').val()); });
});
</script>

</body>
</html>
