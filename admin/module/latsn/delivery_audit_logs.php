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

// ==================== FETCH DELIVERY LOGS ====================
$sql = "
    SELECT l.id, l.notification_id, l.recipient, l.channel, l.status, l.response_time, l.logged_at,
           n.message
    FROM delivery_logs l
    LEFT JOIN notifications n ON l.notification_id = n.id
    ORDER BY l.logged_at DESC
";
$auditLogs = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Delivery Audit Logs</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Delivery Audit Logs</h1>
      <p class="text-gray-600 mb-6">
        Review detailed logs of message delivery attempts across all channels.
      </p>

      <!-- Delivery Logs Table -->
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-300 rounded-lg">
          <thead class="bg-gray-200">
            <tr>
              <th class="border px-4 py-2">Message</th>
              <th class="border px-4 py-2">Recipient</th>
              <th class="border px-4 py-2 text-center">Channel</th>
              <th class="border px-4 py-2 text-center">Status</th>
              <th class="border px-4 py-2 text-center">Response Time</th>
              <th class="border px-4 py-2 text-center">Logged At</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($auditLogs && $auditLogs->num_rows > 0): ?>
              <?php while ($row = $auditLogs->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                  <td class="border px-4 py-2 text-gray-800">
                    <?= htmlspecialchars(substr($row['message'], 0, 50)) ?><?= strlen($row['message']) > 50 ? '...' : '' ?>
                  </td>
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['recipient']) ?></td>
                  <td class="border px-4 py-2 text-center"><?= htmlspecialchars($row['channel']) ?></td>
                  <td class="border px-4 py-2 text-center">
                    <?php if ($row['status'] === 'delivered'): ?>
                      <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">Delivered</span>
                    <?php elseif ($row['status'] === 'failed'): ?>
                      <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">Failed</span>
                    <?php else: ?>
                      <span class="bg-yellow-100 text-yellow-800 px-3 py-1 rounded-full text-sm">Pending</span>
                    <?php endif; ?>
                  </td>
                  <td class="border px-4 py-2 text-center">
                    <?= $row['response_time'] ? htmlspecialchars($row['response_time']) . " ms" : "N/A" ?>
                  </td>
                  <td class="border px-4 py-2 text-center text-gray-600">
                    <?= date("M d, Y h:i A", strtotime($row['logged_at'])) ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="px-4 py-4 text-center text-gray-500">
                  No delivery logs recorded yet.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
