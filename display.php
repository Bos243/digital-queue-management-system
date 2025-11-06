<?php
include('config/db.php');
?>
<!DOCTYPE html>
<html>
<head>
  <title>Hospital Queue Display - DQMS</title>
  <link rel="stylesheet" href="styles/style.css">
  <meta charset="utf-8">
  <meta http-equiv="refresh" content="120"> <!-- fallback -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

  <h1 class="text-center">🏥 Live Queue Display</h1>

  <div class="queue-container">
    <div id="loading" class="center" style="display:none; flex-direction:column;">
        <div class="loading-spinner"></div>
        <p class="loading-text">Loading live queue...</p>
    </div>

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
        <tr><td colspan="5" class="text-center">Loading queue data...</td></tr>
      </tbody>
    </table>
  </div>

  <div class="footer text-center small">Auto-refreshing every 10 seconds — DQMS</div>

<script>
function loadQueueData() {
  $("#queueBody").html(`
    <tr>
      <td colspan="5" class="center">
        <div class="loading-spinner"></div>
        <p class="loading-text">Loading live queue...</p>
      </td>
    </tr>
  `);

  $.ajax({
    url: 'fetch_display.php',
    method: 'GET',
    success: function(data) {
      // Check if PHP error or empty
      if (!data || data.trim() === "") {
        $('#queueBody').html("<tr><td colspan='5' style='color:red;'>⚠ No data received from server.</td></tr>");
      } else {
        $('#queueBody').hide().html(data).fadeIn(400);
      }
    },
    error: function(xhr, status, error) {
      $('#queueBody').html("<tr><td colspan='5' style='color:red;'>❌ AJAX Error: " + error + "</td></tr>");
    }
  });
}

// initial load
loadQueueData();

// auto refresh every 10 seconds
setInterval(loadQueueData, 10000);
</script>


</body>
</html>
