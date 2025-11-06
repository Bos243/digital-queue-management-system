<?php
include('../config/db.php');

if (!isset($_GET['ticket'])) {
    header("Location: register.php");
    exit();
}

$ticket = $_GET['ticket'];
$res = $conn->query("
    SELECT q.ticket_no, q.appointment_time, q.position_in_queue, q.queue_date,
           p.full_name, p.department
    FROM queues q
    JOIN patients p ON q.patient_id = p.patient_id
    WHERE q.ticket_no = '$ticket'
");

if ($res->num_rows == 0) {
    die("<div class='alert alert-danger'>Invalid ticket number.</div>");
}

$row = $res->fetch_assoc();

// Format date & time clearly
$formattedDate = date("l, F j, Y", strtotime($row['queue_date']));
$formattedTime = date("g:i A", strtotime($row['appointment_time']));

// Compute friendly message
$today = date("Y-m-d");
$tomorrow = date("Y-m-d", strtotime("+1 day"));
$appointmentDate = $row['queue_date'];

if ($appointmentDate == $today) {
    $message = "Your appointment is <b>today</b> at <b>$formattedTime</b>.";
} elseif ($appointmentDate == $tomorrow) {
    $message = "Your appointment is <b>tomorrow</b> at <b>$formattedTime</b>.";
} else {
    $message = "Your appointment is on <b>$formattedDate</b> at <b>$formattedTime</b>.";
}

// Handle late-night or midnight bug gracefully
$currentTime = date("H:i:s");
if (strtotime($currentTime) > strtotime("17:30:00") && $appointmentDate == $today) {
    $nextDay = date("l, F j, Y", strtotime("+1 day"));
    $message = "Since you registered after hours, your appointment is scheduled for <b>tomorrow at 8:30 AM</b>.";
    $formattedDate = $nextDay;
    $formattedTime = "8:30 AM";
}
?>
<!DOCTYPE html>
<html>
<head>
  <title>Registration Confirmation - DQMS</title>
  <link rel="stylesheet" href="../style.css">
  <style>
    body { background:#f5f5f5; font-family:Arial, sans-serif; }
    .confirm-box {
      background:#fff;
      max-width:600px;
      margin:80px auto;
      padding:30px;
      text-align:center;
      border-radius:12px;
      box-shadow:0 0 15px rgba(0,0,0,0.2);
    }
    .checkmark {
      font-size:70px;
      color:green;
      margin-bottom:10px;
      animation: pop 0.4s ease-out;
    }
    @keyframes pop { from {transform:scale(0.5);} to {transform:scale(1);} }
    .confirm-box h2 {
      margin-top:0;
      color:#333;
    }
    .confirm-details {
      text-align:left;
      margin-top:20px;
      line-height:1.8;
      color:#444;
    }
    .btn {
      margin-top:25px;
      padding:10px 25px;
      border:none;
      border-radius:6px;
      background:#007bff;
      color:#fff;
      cursor:pointer;
      font-size:16px;
      text-decoration:none;
    }
    .btn:hover { background:#0056b3; }
    .note { margin-top:15px; color:#555; font-style:italic; }
  </style>
</head>
<body>
  <div class="confirm-box">
      <div class="checkmark">✅</div>
      <h2>Registration Successful!</h2>
      <p>Thank you, <strong><?php echo htmlspecialchars($row['full_name']); ?></strong>.</p>

      <div class="confirm-details">
          <p><b>Department:</b> <?php echo htmlspecialchars($row['department']); ?></p>
          <p><b>Ticket Number:</b> <?php echo htmlspecialchars($row['ticket_no']); ?></p>
          <p><b>Queue Position:</b> <?php echo $row['position_in_queue']; ?></p>
          <p><b>Appointment Date:</b> <?php echo $formattedDate; ?></p>
          <p><b>Appointment Time:</b> <?php echo $formattedTime; ?></p>
      </div>

      <div class="note"><?php echo $message; ?></div>

      <a href="register.php" class="btn">Register Another Patient</a>
  </div>
</body>
</html>
