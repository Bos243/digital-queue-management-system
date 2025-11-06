<?php
include('../config/db.php');

if (isset($_GET['doctor_id'])) {
    $doctor_id = (int)$_GET['doctor_id'];

    $stmt = $conn->prepare("SELECT * FROM doctor_availability WHERE doctor_id = ? AND available_date >= CURDATE() ORDER BY available_date, start_time");
    $stmt->bind_param("i", $doctor_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        echo '<label>Select Date:</label>';
        echo '<select name="appointment_date" id="date_select" class="form-control" required>';
        echo '<option value="">-- Select a Date --</option>';
        while ($row = $result->fetch_assoc()) {
            echo '<option value="' . $row['available_date'] . '" data-start="' . $row['start_time'] . '" data-end="' . $row['end_time'] . '">' . date("D, M j, Y", strtotime($row['available_date'])) . '</option>';
        }
        echo '</select>';
        echo '<div id="time_slots"></div>';
    } else {
        echo '<p>No availability found for this doctor.</p>';
    }
}
?>
<script>
    $(document).ready(function () {
        $('#date_select').change(function () {
            let selected_option = $(this).find(':selected');
            let start_time = selected_option.data('start');
            let end_time = selected_option.data('end');

            if (start_time && end_time) {
                // simple time slot generation for now, can be improved
                let slots_html = '<label>Select Time:</label><select name="appointment_time" class="form-control" required>';
                let current = new Date('1970-01-01T' + start_time);
                let end = new Date('1970-01-01T' + end_time);

                while(current < end) {
                    slots_html += '<option value="' + current.toTimeString().substring(0,5) + '">' + current.toTimeString().substring(0,5) + '</option>';
                    current.setMinutes(current.getMinutes() + 30); // 30 minute slots
                }
                slots_html += '</select>';
                $('#time_slots').html(slots_html);
            } else {
                $('#time_slots').html('');
            }
        });
    });
</script>
