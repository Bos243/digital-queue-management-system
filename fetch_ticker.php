<?php
include('config/db.php');

$sql = "SELECT p.full_name, q.ticket_no FROM queues q JOIN patients p ON q.patient_id = p.patient_id WHERE q.status = 'Waiting' ORDER BY q.position_in_queue ASC, q.queue_id ASC LIMIT 5";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        echo "<div class='ticker__item'>Upcoming: " . htmlspecialchars($row['full_name']) . " (" . htmlspecialchars($row['ticket_no']) . ")</div>";
    }
} else {
    echo "<div class='ticker__item'>No upcoming patients.</div>";
}
?>
