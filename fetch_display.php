<?php
include('config/db.php');

$department = filter_input(INPUT_GET, 'department', FILTER_SANITIZE_STRING);

$sql = "
  SELECT
    q.ticket_no,
    q.status,
    q.appointment_time,
    p.full_name,
    p.department
  FROM queues q
  JOIN patients p ON q.patient_id = p.patient_id
  WHERE DATE(q.queue_time) = CURDATE()
";

if ($department) {
    $sql .= " AND p.department = ?";
}

$sql .= " ORDER BY q.position_in_queue ASC, q.queue_id ASC";

$stmt = $conn->prepare($sql);

if ($department) {
    $stmt->bind_param("s", $department);
}

$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $formattedTime = $row['appointment_time'] && $row['appointment_time'] !== '00:00:00'
            ? date("h:i A", strtotime($row['appointment_time']))
            : "—";

        $ticket = htmlspecialchars($row['ticket_no']);
        $full_name = htmlspecialchars($row['full_name']);
        $department = htmlspecialchars($row['department']);
        $status = htmlspecialchars($row['status']);

        $statusClass = 'unknown';
        switch (strtolower($status)) {
            case 'waiting':
                $statusClass = 'waiting';
                break;
            case 'serving':
                $statusClass = 'serving';
                break;
            case 'served':
                $statusClass = 'served';
                break;
            case 'missed':
                $statusClass = 'missed';
                break;
            case 'skipped':
                $statusClass = 'skipped';
                break;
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
    echo "<tr><td colspan='5' class='text-center'>No patients in queue for the selected department.</td></tr>";
}
?>
