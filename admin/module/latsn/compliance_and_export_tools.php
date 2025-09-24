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

// ==================== FETCH COMPLIANCE LOGS ====================
$query = "SELECT id, category, message, created_at 
          FROM notification_history 
          ORDER BY created_at DESC LIMIT 200";
$result = $conn->query($query);

$logs = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $logs[] = $row;
    }
}

// ==================== EXPORT TO CSV ====================
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="compliance_report.csv"');
    $output = fopen("php://output", "w");

    // Column headers
    fputcsv($output, ["ID", "Category", "Message", "Timestamp"]);

    // Rows
    foreach ($logs as $log) {
        fputcsv($output, $log);
    }

    fclose($output);
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Compliance & Export Tools</title>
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
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Compliance & Export Tools</h1>

    <!-- Controls -->
    <div class="mb-4 flex justify-between items-center">
      <input 
        type="text" id="searchInput" onkeyup="filterLogs()" 
        placeholder="Search records..." 
        class="px-4 py-2 w-1/3 border rounded-lg focus:ring focus:ring-blue-400"
      >
      <div class="space-x-2">
        <a href="?export=csv" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded-lg shadow">
          Export CSV
        </a>
        <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow">
          Print Report
        </button>
      </div>
    </div>

    <!-- Logs Table -->
    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
      <table id="logsTable" class="w-full text-left border-collapse">
        <thead class="bg-gray-800 text-white">
          <tr>
            <th class="p-3">ID</th>
            <th class="p-3">Category</th>
            <th class="p-3">Message</th>
            <th class="p-3">Timestamp</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($logs)) : ?>
            <?php foreach ($logs as $log) : ?>
              <tr class="border-b hover:bg-gray-50">
                <td class="p-3"><?= htmlspecialchars($log['id']) ?></td>
                <td class="p-3"><?= htmlspecialchars($log['category']) ?></td>
                <td class="p-3"><?= htmlspecialchars($log['message']) ?></td>
                <td class="p-3 text-sm text-gray-600"><?= htmlspecialchars($log['created_at']) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else : ?>
            <tr>
              <td colspan="4" class="p-4 text-center text-gray-500">No compliance records found.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
