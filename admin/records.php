<?php
include('../config/db.php');
session_start();

// Optional access protection
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit();
}

// Filters
$where = "1=1";
if (!empty($_GET['department'])) {
    $dept = $conn->real_escape_string($_GET['department']);
    $where .= " AND department='$dept'";
}
if (!empty($_GET['served_by'])) {
    $by = $conn->real_escape_string($_GET['served_by']);
    $where .= " AND served_by='$by'";
}
if (!empty($_GET['date'])) {
    $date = $conn->real_escape_string($_GET['date']);
    $where .= " AND DATE(time_out)='$date'";
}

// Fetch data
$result = $conn->query("
    SELECT * FROM queue_records
    WHERE $where
    ORDER BY time_out DESC
");
?>
<!DOCTYPE html>
<html>
<head>
  <title>Queue History - Admin</title>
   <link rel="stylesheet" href="../styles/style.css">
</head>
<body>
<div class="container">
  <h1>Patient History / Records</h1>

  <form method="get" class="row mb-2" style="gap:10px;">
      <select name="department" class="input">
          <option value="">All Departments</option>
          <option value="General">General</option>
          <option value="Cardiology">Cardiology</option>
          <option value="Gynecology">Gynecology</option>
          <option value="Pediatrics">Pediatrics</option>
          <option value="Dental">Dental</option>
      </select>
      <input type="text" name="served_by" placeholder="Served By" class="input" value="<?php echo htmlspecialchars($_GET['served_by'] ?? ''); ?>">
      <input type="date" name="date" class="input" value="<?php echo htmlspecialchars($_GET['date'] ?? ''); ?>">
      <button type="submit" class="btn">Filter</button>
      <a href="export_records.php?<?php echo http_build_query($_GET); ?>" class="btn btn-secondary">Export Excel</a>
      <a href="export_records_pdf.php?<?php echo http_build_query($_GET); ?>" class="btn btn-secondary">Export PDF</a>
  </form>

  <table class="dashboard-table">
      <thead>
          <tr>
              <th>Ticket</th>
              <th>Patient</th>
              <th>Fayda ID</th>
              <th>Dept</th>
              <th>Served By</th>
              <th>Status</th>
              <th>Time In</th>
              <th>Time Out</th>
          </tr>
      </thead>
      <tbody>
      <?php
      if ($result->num_rows > 0) {
          while ($row = $result->fetch_assoc()) {
              echo "<tr>
                      <td>{$row['ticket_no']}</td>
                      <td>{$row['full_name']}</td>
                      <td>{$row['fayda_id']}</td>
                      <td>{$row['department']}</td>
                      <td>{$row['served_by']}</td>
                      <td>{$row['status']}</td>
                      <td>" . date("M d, h:i A", strtotime($row['time_in'])) . "</td>
                      <td>" . date("M d, h:i A", strtotime($row['time_out'])) . "</td>
                    </tr>";
          }
      } else {
          echo "<tr><td colspan='8' class='text-center'>No records found.</td></tr>";
      }
      ?>
      </tbody>
  </table>
</div>
</body>
</html>
