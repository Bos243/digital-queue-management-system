<?php
include('../config/db.php');

header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=queue_records_" . date("Y-m-d") . ".xls");

$where = "1=1";
if (!empty($_GET['department'])) $where .= " AND department='{$_GET['department']}'";
if (!empty($_GET['served_by'])) $where .= " AND served_by='{$_GET['served_by']}'";
if (!empty($_GET['date'])) $where .= " AND DATE(time_out)='{$_GET['date']}'";

$result = $conn->query("SELECT * FROM queue_records WHERE $where ORDER BY time_out DESC");

echo "Ticket\tPatient\tFayda ID\tDept\tServed By\tStatus\tTime In\tTime Out\n";
while ($row = $result->fetch_assoc()) {
    echo "{$row['ticket_no']}\t{$row['full_name']}\t{$row['fayda_id']}\t{$row['department']}\t{$row['served_by']}\t{$row['status']}\t{$row['time_in']}\t{$row['time_out']}\n";
}
?>
