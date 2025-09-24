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

// ==================== FETCH ACTION LOGS ====================
$query = "
    SELECT 
        l.id,
        u.full_name AS user_name,
        l.role,
        l.action,
        l.details,
        l.created_at
    FROM admin_action_logs l
    LEFT JOIN users u ON l.user_id = u.id
    ORDER BY l.created_at DESC
";
$result = $conn->query($query);

$logs = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Admin Action Tracker</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    function filterLogs() {
      const input = document.getElementById("searchInput").value.toLowerCase();
      const rows = document.querySelectorAll("#logsTable tbody tr");
      rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(input) ? "" : "none";
      });
    }
  </script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Admin Action Tracker</h1>

    <!-- Search -->
    <div class="mb-4 flex justify-between items-center">
      <input 
        type="text" id="searchInput" onkeyup="filterLogs()"
        placeholder="Search actions..." 
        class="px-4 py-2 w-1/3 border rounded-lg focus:ring focus:ring-blue-400"
      >
      <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow">
        Print Logs
      </button>
    </div>

    <!-- Logs Table -->
    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
      <table id="logsTable" class="w-full text-left border-collapse">
        <thead class="bg-gray-800 text-white">
          <tr>
            <th class="p-3">User</th>
            <th class="p-3">Role</th>
            <th class="p-3">Action</th>
            <th class="p-3">Details</th>
            <th class="p-3">Timestamp</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($logs)) : ?>
            <?php foreach ($logs as $log) : ?>
              <tr class="border-b hover:bg-gray-50">
                <td class="p-3"><?php echo htmlspecialchars($log['user_name'] ?? 'Unknown'); ?></td>
                <td class="p-3"><?php echo htmlspecialchars(ucfirst($log['role'])); ?></td>
                <td class="p-3"><?php echo htmlspecialchars($log['action']); ?></td>
                <td class="p-3"><?php echo htmlspecialchars($log['details']); ?></td>
                <td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars($log['created_at']); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else : ?>
            <tr>
              <td colspan="5" class="p-4 text-center text-gray-500">No actions recorded.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
