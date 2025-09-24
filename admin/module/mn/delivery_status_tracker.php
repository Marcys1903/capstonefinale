<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// ==================== Count Messages by Type ====================
$cAlerts   = $conn->query("SELECT COUNT(*) AS c FROM alerts")->fetch_assoc()['c'] ?? 0;          // Citizen alerts
$pAlerts   = $conn->query("SELECT COUNT(*) AS c FROM public_alerts")->fetch_assoc()['c'] ?? 0;   // Admin/Staff alerts
$sMessages = $conn->query("SELECT COUNT(*) AS c FROM scheduled_messages")->fetch_assoc()['c'] ?? 0; // Scheduled broadcasts

$totalMessages = $cAlerts + $pAlerts + $sMessages;

// Fetch detailed logs (last 50)
$logs = $conn->query("SELECT * FROM delivery_logs ORDER BY logged_at DESC LIMIT 50");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delivery Status Tracker - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Delivery Status Tracker</h1>
    <p class="text-gray-600 mb-6">Monitor citizen reports, admin alerts, scheduled messages, and delivery performance</p>

    <!-- Messages by Type -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-gray-500">Citizen Alerts</h3>
        <p class="text-2xl font-bold text-gray-800"><?= $cAlerts ?></p>
      </div>
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-blue-600">Admin/Staff Alerts</h3>
        <p class="text-2xl font-bold"><?= $pAlerts ?></p>
      </div>
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-purple-600">Scheduled Messages</h3>
        <p class="text-2xl font-bold"><?= $sMessages ?></p>
      </div>
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-gray-700">Total Messages</h3>
        <p class="text-2xl font-bold"><?= $totalMessages ?></p>
      </div>
    </div>

  
   

  <script>
    const ctx = document.getElementById('deliveryChart').getContext('2d');
    new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: ['Delivered', 'Failed', 'Pending'],
        datasets: [{
          data: [<?= $delivered ?>, <?= $failed ?>, <?= $pending ?>],
          backgroundColor: ['#22c55e', '#ef4444', '#eab308']
        }]
      },
      options: {
        responsive: true,
        plugins: {
          legend: { position: 'bottom' }
        }
      }
    });
  </script>
</body>
</html>
