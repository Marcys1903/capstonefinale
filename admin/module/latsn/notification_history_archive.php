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


// ✅ Fetch Notification History
$notifications = $conn->query("
    SELECT n.id, n.message, n.channel, n.status, n.sent_at, a.full_name AS sent_by
    FROM notifications n
    LEFT JOIN admins a ON n.admin_id = a.id
    ORDER BY n.sent_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Notification History Archive</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6"> Notification History Archive</h1>
      <p class="text-gray-600 mb-6">
        Review all previously sent alerts across different channels.
      </p>

      <!-- Notifications Table -->
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-300 rounded-lg">
          <thead class="bg-gray-200">
            <tr>
              <th class="border px-4 py-2">Message</th>
              <th class="border px-4 py-2 text-center">Channel</th>
              <th class="border px-4 py-2 text-center">Status</th>
              <th class="border px-4 py-2 text-center">Sent By</th>
              <th class="border px-4 py-2 text-center">Sent At</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($notifications->num_rows > 0): ?>
              <?php while ($row = $notifications->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                  <td class="border px-4 py-2 text-gray-800">
                    <?= htmlspecialchars($row['message']) ?>
                  </td>
                  <td class="border px-4 py-2 text-center">
                    <?= htmlspecialchars($row['channel']) ?>
                  </td>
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
                    <?= $row['sent_by'] ? htmlspecialchars($row['sent_by']) : "System" ?>
                  </td>
                  <td class="border px-4 py-2 text-center text-gray-600">
                    <?= date("M d, Y h:i A", strtotime($row['sent_at'])) ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="px-4 py-4 text-center text-gray-500">
                  No notifications sent yet.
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
