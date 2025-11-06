<?php
include('../config/db.php');
date_default_timezone_set('Africa/Addis_Ababa');

$message = "";
$ticket = "";

if (isset($_POST['check_status'])) {
    $ticket = trim($_POST['ticket_no']);
}

if (isset($_POST['leave_queue'])) {
    $ticket = $_POST['ticket_no'];
    // Delete only if still waiting
    $conn->query("DELETE FROM queues WHERE ticket_no='$ticket' AND status='Waiting'");
    $message = "<div class='alert alert-success'>✅ You have been removed from the queue successfully. You can re-register anytime.</div>";
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Check Queue Status – DQMS</title>
  <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="status-box">
  <h2>Check Your Queue Status</h2>

  <form method="post" style="text-align:center;margin-bottom:20px;">
    <input type="text" name="ticket_no" value="<?php echo htmlspecialchars($ticket); ?>" placeholder="Enter Ticket Number" required
           style="padding:8px;border-radius:6px;width:60%;border:1px solid #ccc;">
    <button type="submit" name="check_status" class="btn btn-primary">Check Status</button>
  </form>

  <?php
  if ($message) echo $message;

  if ($ticket) {
      $res = $conn->query("SELECT q.ticket_no,q.status,q.queue_time,q.appointment_time,q.position_in_queue,
                                  p.full_name,p.department
                           FROM queues q
                           JOIN patients p ON q.patient_id=p.patient_id
                           WHERE q.ticket_no='$ticket'");

      if ($res && $res->num_rows > 0) {
          $row = $res->fetch_assoc();
          $formattedAppTime = date("h:i A", strtotime($row['appointment_time']));
          $formattedQueueTime = date("h:i A", strtotime($row['queue_time']));
          echo "
          <table>
              <tr><th>Ticket Number</th><td>{$row['ticket_no']}</td></tr>
              <tr><th>Name</th><td>{$row['full_name']}</td></tr>
              <tr><th>Department</th><td>{$row['department']}</td></tr>
              <tr><th>Status</th><td>{$row['status']}</td></tr>
              <tr><th>Position in Queue</th><td>{$row['position_in_queue']}</td></tr>
              <tr><th>Check-in Time</th><td>{$formattedQueueTime}</td></tr>
              <tr><th>Appointment Time</th><td>{$formattedAppTime}</td></tr>
          </table>";

          // show Leave Queue button only if Waiting
          if ($row['status'] === 'Waiting') {
              echo "
              <form method='post' onsubmit=\"return confirm('Are you sure you want to leave the queue?');\">
                  <input type='hidden' name='ticket_no' value='{$row['ticket_no']}'>
                  <button type='submit' name='leave_queue' class='btn btn-danger' style='margin-top:15px;'>Leave Queue</button>
              </form>
              ";
          } else {
              echo "<div class='alert alert-warning' style='margin-top:15px;'>⚠️ You can no longer leave the queue because your status is <b>{$row['status']}</b>.</div>";
          }
      } else {
          echo "<div class='alert alert-warning'>Ticket not found.</div>";
      }
  }
  ?>
</div>
</body>
</html>
