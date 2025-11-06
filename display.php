<?php
include('config/db.php');
?>
<!DOCTYPE html>
<html>
<head>
    <title>Hospital Queue Display - DQMS</title>
    <link rel="stylesheet" href="styles/style.css">
    <meta charset="utf-8">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<h1 class="text-center">🏥 Live Queue Display</h1>

<div class="department-filter">
    <label for="department">Filter by Department:</label>
    <select id="department" name="department">
        <option value="">All Departments</option>
        <option value="General">General</option>
        <option value="Cardiology">Cardiology</option>
        <option value="Gynecology">Gynecology</option>
        <option value="Pediatrics">Pediatrics</option>
        <option value="Dental">Dental</option>
    </select>
</div>

<div class="ticker-wrap">
    <div class="ticker">
        <!-- Upcoming patients will be loaded here by AJAX -->
    </div>
</div>

<div class="queue-container">
    <table id="queueTable" class="queue-display">
        <thead>
        <tr>
            <th>Ticket</th>
            <th>Patient</th>
            <th>Department</th>
            <th>Status</th>
            <th>Appointment</th>
        </tr>
        </thead>
        <tbody id="queueBody">
        <!-- Skeleton loader rows -->
        <tr class="skeleton-row">
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
        </tr>
        <tr class="skeleton-row">
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
        </tr>
        <tr class="skeleton-row">
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
            <td><div class="skeleton" style="height: 20px;"></div></td>
        </tr>
        </tbody>
    </table>
</div>

<div class="footer text-center small">Auto-refreshing every 10 seconds — DQMS</div>

<script>
    function loadQueueData() {
        let department = $('#department').val();
        // Keep skeleton loader visible during AJAX request
        $.ajax({
            url: 'fetch_display.php',
            method: 'GET',
            data: {department: department},
            success: function (data) {
                if (!data || data.trim() === "") {
                    $('#queueBody').html("<tr><td colspan='5' style='color:red;'>⚠ No data received from server.</td></tr>");
                } else {
                    $('#queueBody').html(data);
                }
            },
            error: function (xhr, status, error) {
                $('#queueBody').html("<tr><td colspan='5' style='color:red;'>❌ AJAX Error: " + error + "</td></tr>");
            }
        });
    }

    function loadTickerData() {
        $.ajax({
            url: 'fetch_ticker.php',
            method: 'GET',
            success: function (data) {
                $('.ticker').html(data);
            }
        });
    }

    $(document).ready(function () {
        loadQueueData();
        loadTickerData();
        setInterval(loadQueueData, 10000);
        setInterval(loadTickerData, 10000);

        $('#department').change(function () {
            // Show skeleton loader on department change
            $('#queueBody').html(`
                <tr class="skeleton-row">
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                </tr>
                <tr class="skeleton-row">
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                    <td><div class="skeleton" style="height: 20px;"></div></td>
                </tr>
            `);
            loadQueueData();
        });
    });
</script>

</body>
</html>
