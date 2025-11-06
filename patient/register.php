<?php include('../config/db.php'); ?>
<!DOCTYPE html>
<html>
<head>
  <title>Patient Registration - DQMS</title>
   <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="container mt-5">
  <h2 class="text-center mb-4">Hospital Visit Registration</h2>

  <?php
  if (isset($_POST['submit'])) {
      $name  = trim($_POST['full_name']);
      $phone = trim($_POST['phone']);
      $fayda = trim($_POST['fayda_id']);
      $dept  = $_POST['department'];
      $chosenDate = $_POST['appointment_date']; // new date selector

      // ✅ Fayda ID photo upload
      $photo = $_FILES['id_image']['name'];
      $target = "../uploads/" . basename($photo);
      if (!empty($photo)) move_uploaded_file($_FILES['id_image']['tmp_name'], $target);
      else $photo = NULL;

      // ✅ Generate Smart Patient ID
      $patient_uid = 'PT-' . strtoupper(substr(md5(uniqid()), 0, 6));

      // ✅ Insert new patient
      $conn->query("INSERT INTO patients (patient_uid, full_name, phone, fayda_id, department, id_image)
                    VALUES ('$patient_uid', '$name', '$phone', '$fayda', '$dept', '$photo')");
      $patient_id = $conn->insert_id;

      // ✅ Count existing patients for chosen date + dept
      $countRes = $conn->query("
          SELECT COUNT(*) AS total 
          FROM queues q 
          JOIN patients p ON q.patient_id = p.patient_id 
          WHERE p.department = '$dept' AND q.queue_date = '$chosenDate'
      ");
      $countRow = $countRes->fetch_assoc();
      $totalQueued = $countRow ? $countRow['total'] : 0;

      // ✅ Work hours & slot settings
      $startTime = strtotime("08:30:00");
      $endTime   = strtotime("17:30:00");
      $slotMinutes = 10;
      $slotsPerDay = floor(($endTime - $startTime) / 60 / $slotMinutes); // ~54 slots

      // ✅ Determine if overflow (next day)
      $dayOffset = floor($totalQueued / $slotsPerDay);
      $slotIndex = $totalQueued % $slotsPerDay;

      // ✅ Appointment date
      $appointmentDate = date("Y-m-d", strtotime("+$dayOffset day", strtotime($chosenDate)));

      // ✅ Skip weekends
      $dayOfWeek = date("N", strtotime($appointmentDate));
      if ($dayOfWeek >= 6) {
          $daysToMonday = 8 - $dayOfWeek;
          $appointmentDate = date("Y-m-d", strtotime("+$daysToMonday day", strtotime($appointmentDate)));
      }

      // ✅ Appointment time logic fix
      $appointmentTimestamp = strtotime("+".($slotIndex * $slotMinutes)." minutes", $startTime);
      $appointmentTime = date("H:i:s", $appointmentTimestamp);

      // ✅ Edge case fix: if after hours registration, shift to next workday 8:30AM
      $currentTime = strtotime(date("H:i:s"));
      if ($currentTime > strtotime("17:30:00")) {
          $appointmentDate = date("Y-m-d", strtotime("+1 day"));
          $appointmentTime = "08:30:00";
      }

      // ✅ Generate ticket
      $ticket = strtoupper(substr($dept, 0, 2)) . rand(100, 999);

      // ✅ Insert queue record
      $conn->query("INSERT INTO queues (patient_id, ticket_no, position_in_queue, appointment_time, queue_date)
                    VALUES ('$patient_id', '$ticket', '".($totalQueued + 1)."', '$appointmentTime', '$appointmentDate')");

      // ✅ Redirect
      header("Location: confirm.php?ticket=$ticket");
      exit();
  }
  ?>

  <form method="post" enctype="multipart/form-data" class="card p-4 shadow-sm">
      <div class="mb-3">
          <label>Full Name</label>
          <input type="text" name="full_name" class="form-control" required>
      </div>
      <div class="mb-3">
          <label>Phone Number</label>
          <input type="text" name="phone" class="form-control" required>
      </div>
      <div class="mb-3">
          <label>Fayda ID</label>
          <input type="text" name="fayda_id" class="form-control">
      </div>
      <div class="mb-3">
          <label>Department</label>
          <select name="department" class="form-control" required>
              <option>General</option>
              <option>Cardiology</option>
              <option>Gynecology</option>
              <option>Pediatrics</option>
              <option>Dental</option>
          </select>
      </div>
      <div class="mb-3">
          <label>Select Preferred Date</label>
          <input type="date" name="appointment_date" class="form-control" 
                 min="<?php echo date('Y-m-d'); ?>" required>
      </div>
      <div class="mb-3">
          <label>Upload Fayda ID Photo (optional)</label>
          <input type="file" name="id_image" class="form-control">
      </div>
      <button type="submit" name="submit" class="btn btn-primary w-100">Register</button>
  </form>
</div>
</body>
</html>
