<?php
include('config/db.php');

// --- Fetch live queue data (today only)
$query = "
  SELECT 
    q.ticket_no, 
    q.status, 
    q.appointment_time, 
    p.full_name, 
    p.department
  FROM queues q
  JOIN patients p ON q.patient_id = p.patient_id
  WHERE DATE(q.queue_date) = CURDATE()
  ORDER BY q.position_in_queue ASC, q.queue_id ASC
";

$result = $conn->query($query);

// Start HTML output
ob_start();

if (!$result) {
    echo "<tr><td colspan='5' style='color:red;'>⚠ SQL ERROR: " . htmlspecialchars($conn->error) . "</td></tr>";
} elseif ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $formattedTime = $row['appointment_time'] && $row['appointment_time'] !== '00:00:00'
            ? date("h:i A", strtotime($row['appointment_time']))
            : "—";

        $ticket     = htmlspecialchars($row['ticket_no']);
        $full_name  = htmlspecialchars($row['full_name']);
        $department = htmlspecialchars($row['department']);
        $status     = htmlspecialchars($row['status']);

        // Determine badge style
        $statusClass = 'unknown';
        switch (strtolower($status)) {
            case 'waiting': $statusClass = 'waiting'; break;
            case 'serving': $statusClass = 'serving'; break;
            case 'served':  $statusClass = 'served'; break;
            case 'missed':  $statusClass = 'missed'; break;
        }

        $rowClass = (strtolower($status) === 'serving') ? 'pulse-row' : '';

        echo "<tr class='{$rowClass}'>
                <td>{$ticket}</td>
                <td>{$full_name}</td>
                <td>{$department}</td>
                <td><span class='badge badge-{$statusClass}'>" . ucfirst($status) . "</span></td>
                <td>{$formattedTime}</td>
              </tr>";
    }
} else {
    echo "<tr><td colspan='5' class='text-center'>No patients in queue today.</td></tr>";
}

echo ob_get_clean();
?>
