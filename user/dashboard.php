<?php
session_start();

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

// ==================== AUTH CHECK ====================
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit;
}

$user_id  = $_SESSION['user_id'];
$username = $_SESSION['username'] ?? 'Citizen';

// ==================== DASHBOARD QUERIES ====================

// My Reports
$myReports = 0;
$stmt = $conn->prepare("SELECT COUNT(*) FROM citizen_reports WHERE user_id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($myReports);
$stmt->fetch();
$stmt->close();

// My Alerts
$myAlerts = 0;
$stmt = $conn->prepare("SELECT COUNT(*) FROM alerts WHERE user_id = ? OR user_id IS NULL");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($myAlerts);
$stmt->fetch();
$stmt->close();

// Pending Reports
$pendingResponses = 0;
$stmt = $conn->prepare("SELECT COUNT(*) FROM citizen_reports WHERE user_id = ? AND status = 'need_help'");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($pendingResponses);
$stmt->fetch();
$stmt->close();

// Risk Level
$currentRiskLevel = "Low";
$riskColor = "green";
$result = $conn->query("SELECT priority_level FROM public_alerts ORDER BY issued_at DESC LIMIT 1");
if ($result && $result->num_rows > 0) {
    $priority = (int)$result->fetch_assoc()['priority_level'];
    if ($priority <= 2) { $currentRiskLevel = "High"; $riskColor = "red"; }
    elseif ($priority <= 4) { $currentRiskLevel = "Medium"; $riskColor = "yellow"; }
}

// Recent Alerts (latest 5)
$recentAlerts = [];
$sql = "SELECT alert_title, alert_message, priority_level, issued_at 
        FROM public_alerts ORDER BY issued_at DESC LIMIT 5";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) $recentAlerts[] = $row;
}

// All Alerts (for modal)
$allAlerts = [];
$sql = "SELECT alert_title, alert_message, priority_level, issued_at 
        FROM public_alerts ORDER BY issued_at DESC";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) $allAlerts[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Citizen Emergency Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="min-h-screen flex">
  <!-- Sidebar -->
  <?php if (file_exists('sidebar.php')) include 'sidebar.php'; ?>

  <div class="flex-1 p-4 lg:ml-72 ml-0">
    <!-- Header -->
    <div class="bg-white border-b border-slate-200 px-6 py-4 lg:px-8 flex justify-between">
      <div>
        <h1 class="text-2xl font-bold">Welcome back, <?= htmlspecialchars($username) ?>!</h1>
        <p class="text-slate-500 text-sm mt-1">Stay informed and prepared for any emergency</p>
      </div>
      <div class="flex items-center space-x-4">
        <span class="px-3 py-1 rounded-lg text-sm font-medium 
          <?= $riskColor === 'red' ? 'bg-red-100 text-red-700' : ($riskColor === 'yellow' ? 'bg-yellow-100 text-yellow-700' : 'bg-green-100 text-green-700') ?>">
          Risk: <?= $currentRiskLevel ?>
        </span>
        <div class="text-sm text-slate-500" id="current-time"></div>
      </div>
    </div>

    <div class="p-6 lg:p-8">
      <!-- Stats -->
      <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
        <div class="stat-card bg-white rounded-xl shadow p-6">
          <h3 class="font-semibold text-slate-700">My Reports</h3>
          <p class="text-3xl font-bold"><?= $myReports ?></p>
        </div>
        <div class="stat-card bg-white rounded-xl shadow p-6">
          <h3 class="font-semibold text-slate-700">My Alerts</h3>
          <p class="text-3xl font-bold"><?= $myAlerts ?></p>
        </div>
        <div class="stat-card bg-white rounded-xl shadow p-6">
          <h3 class="font-semibold text-slate-700">Pending Responses</h3>
          <p class="text-3xl font-bold"><?= $pendingResponses ?></p>
        </div>
      </div>

      <!-- Alerts Section -->
      <div class="bg-white rounded-xl shadow p-6">
        <div class="flex items-center justify-between mb-6">
          <h2 class="text-xl font-semibold text-slate-800">Latest Alerts</h2>
          <!-- MODAL TRIGGER -->
          <button onclick="document.getElementById('alertsModal').classList.remove('hidden')" 
                  class="text-red-600 hover:text-red-700 text-sm font-medium">View All</button>
        </div>

        <div class="space-y-4">
          <?php if (!empty($recentAlerts)): ?>
            <?php foreach ($recentAlerts as $alert): ?>
              <div class="p-4 border rounded-lg">
                <p class="font-medium text-slate-800"><?= htmlspecialchars($alert['alert_title']) ?></p>
                <p class="text-sm text-slate-600"><?= htmlspecialchars(substr($alert['alert_message'],0,100)) ?>...</p>
                <p class="text-xs text-slate-400"><?= date("M d, Y • g:i A", strtotime($alert['issued_at'])) ?></p>
              </div>
            <?php endforeach; ?>
          <?php else: ?>
            <p class="text-sm text-slate-500">No alerts available.</p>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>

  <!-- MODAL -->
  <div id="alertsModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
    <div class="bg-white rounded-xl shadow-lg w-11/12 lg:w-3/4 max-h-[90vh] overflow-y-auto p-6">
      <div class="flex justify-between items-center mb-4">
        <h2 class="text-xl font-bold text-slate-800">All Alerts</h2>
        <button onclick="document.getElementById('alertsModal').classList.add('hidden')" 
                class="text-slate-500 hover:text-slate-700">Close</button>
      </div>
      <table class="w-full border border-slate-200 text-sm">
        <thead class="bg-slate-100">
          <tr>
            <th class="px-3 py-2 text-left">Title</th>
            <th class="px-3 py-2 text-left">Message</th>
            <th class="px-3 py-2 text-left">Priority</th>
            <th class="px-3 py-2 text-left">Date</th>
          </tr>
        </thead>
        <tbody class="divide-y">
          <?php foreach ($allAlerts as $alert): ?>
            <tr>
              <td class="px-3 py-2"><?= htmlspecialchars($alert['alert_title']) ?></td>
              <td class="px-3 py-2"><?= htmlspecialchars($alert['alert_message']) ?></td>
              <td class="px-3 py-2">
                <?php
                  $priority = (int)$alert['priority_level'];
                  if ($priority <= 2) echo "<span class='text-red-600 font-medium'>Critical</span>";
                  elseif ($priority <= 4) echo "<span class='text-yellow-600 font-medium'>High</span>";
                  else echo "<span class='text-blue-600 font-medium'>Info</span>";
                ?>
              </td>
              <td class="px-3 py-2 text-slate-600"><?= date("M d, Y • g:i A", strtotime($alert['issued_at'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    function updateTime() {
      document.getElementById("current-time").textContent =
        new Date().toLocaleString('en-US', { dateStyle: 'medium', timeStyle: 'short' });
    }
    setInterval(updateTime, 1000);
    updateTime();
  </script>
</body>
</html>
