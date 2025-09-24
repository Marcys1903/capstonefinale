<?php
session_start();

// Restrict to Staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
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

// ==================== Fetch Metrics ====================
$total = $success = $failed = $pending = 0;

$result = $conn->query("SELECT status, COUNT(*) as count FROM delivery_logs GROUP BY status");
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $status = strtolower($row['status']);
        switch ($status) {
            case 'success':
            case 'delivered': // normalize "delivered" as success
                $success += $row['count'];
                break;
            case 'failed':
                $failed += $row['count'];
                break;
            case 'pending':
                $pending += $row['count'];
                break;
            default:
                // Unknown statuses count toward total but not specific metrics
                break;
        }
        $total += $row['count'];
    }
}
$successRate = $total > 0 ? round(($success / $total) * 100, 2) : 0;

// ==================== Fetch Detailed Logs ====================
$query = "
    SELECT id, notification_id, recipient, channel, status, logged_at
    FROM delivery_logs
    ORDER BY logged_at DESC
    LIMIT 50
";
$logs = $conn->query($query);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Delivery Status Tracker - Staff</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Delivery Status Tracker</h1>
    <p class="text-gray-600 mb-6">Monitor the success of deliveries in real-time</p>

    <!-- Metrics Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-gray-500">Total Messages</h3>
        <p class="text-2xl font-bold text-gray-800"><?= $total ?></p>
      </div>
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-green-600">Successful</h3>
        <p class="text-2xl font-bold"><?= $success ?></p>
      </div>
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-red-600">Failed</h3>
        <p class="text-2xl font-bold"><?= $failed ?></p>
      </div>
      <div class="bg-white shadow rounded-lg p-4 text-center">
        <h3 class="text-yellow-600">Pending</h3>
        <p class="text-2xl font-bold"><?= $pending ?></p>
      </div>
    </div>

    <!-- Success Rate -->
    <div class="bg-white shadow rounded-lg p-6 mb-8">
      <h2 class="text-lg font-semibold mb-4">Success Rate</h2>
      <div class="flex items-center">
        <div class="w-1/2">
          <canvas id="deliveryChart"></canvas>
        </div>
        <div class="w-1/2 text-center">
          <p class="text-4xl font-bold text-blue-600"><?= $successRate ?>%</p>
          <p class="text-gray-600">Successful Deliveries</p>
        </div>
      </div>
    </div>

    <!-- Logs Table -->
    <div class="bg-white shadow rounded-lg p-6">
      <h2 class="text-lg font-semibold mb-4">Recent Delivery Logs</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-2 border">Log ID</th>
            <th class="p-2 border">Notification ID</th>
            <th class="p-2 border">Channel</th>
            <th class="p-2 border">Recipient</th>
            <th class="p-2 border">Status</th>
            <th class="p-2 border">Logged At</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($logs && $logs->num_rows > 0): ?>
            <?php while ($row = $logs->fetch_assoc()): ?>
              <tr>
                <td class="p-2 border"><?= htmlspecialchars($row['id']) ?></td>
                <td class="p-2 border"><?= htmlspecialchars($row['notification_id']) ?></td>
                <td class="p-2 border"><?= htmlspecialchars($row['channel']) ?></td>
                <td class="p-2 border"><?= htmlspecialchars($row['recipient']) ?></td>
                <td class="p-2 border">
                  <?php if (in_array(strtolower($row['status']), ['success', 'delivered'])): ?>
                    <span class="text-green-600 font-semibold">Success</span>
                  <?php elseif (strtolower($row['status']) === 'failed'): ?>
                    <span class="text-red-600 font-semibold">Failed</span>
                  <?php else: ?>
                    <span class="text-yellow-600 font-semibold">Pending</span>
                  <?php endif; ?>
                </td>
                <td class="p-2 border"><?= htmlspecialchars($row['logged_at']) ?></td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="6" class="p-2 border text-center text-gray-500">No logs available.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    const ctx = document.getElementById('deliveryChart').getContext('2d');
    new Chart(ctx, {
      type: 'doughnut',
      data: {
        labels: ['Success', 'Failed', 'Pending'],
        datasets: [{
          data: [<?= $success ?>, <?= $failed ?>, <?= $pending ?>],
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
