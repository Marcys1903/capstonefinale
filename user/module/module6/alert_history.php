<?php
// alert_history.php
session_start();

// ==================== DB CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ==================== CITIZEN SESSION CHECK ====================
$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id || $_SESSION['role'] !== 'citizen') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit;
}

// ==================== FETCH UNIFIED ALERT HISTORY ====================
$history = [];

// 1. Citizen + Broadcast Alerts (from `alerts`)
$sql = "
    SELECT alert_id AS id, 
           'Alert' AS record_type,
           alert_type AS type, 
           message_en AS message,
           CASE WHEN user_id IS NULL THEN 'Broadcast (All Citizens)' ELSE 'Personal (You)' END AS recipient,
           created_at AS time,
           'Citizen/Community' AS source,
           NULL AS priority
    FROM alerts
    WHERE user_id IS NULL OR user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $history[] = $row;
$stmt->close();

// 2. LGU Broadcast Alerts (from `public_alerts`)
$sql = "
    SELECT id AS id,
           'Alert' AS record_type,
           alert_title AS type,
           alert_message AS message,
           'Broadcast (LGU)' AS recipient,
           issued_at AS time,
           'LGU' AS source,
           priority_level AS priority
    FROM public_alerts
";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) $history[] = $row;
}

// 3. Citizen’s Own Reports (from `citizen_reports`)
$sql = "
    SELECT id AS id,
           'Report' AS record_type,
           status AS type,
           remarks AS message,
           'Submitted by You' AS recipient,
           created_at AS time,
           'Citizen' AS source,
           NULL AS priority
    FROM citizen_reports
    WHERE user_id = ?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) $history[] = $row;
$stmt->close();

// ==================== SORT ALL BY TIME DESC ====================
usort($history, function($a, $b) {
    return strtotime($b['time']) - strtotime($a['time']);
});
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Alert & Message History</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">
  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white min-h-screen">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-8 ml-16">
    <div class="w-full bg-white rounded-2xl shadow-lg p-8">
      <h1 class="text-2xl font-bold text-gray-800 mb-6 text-center">My Alerts, Messages & Reports</h1>

      <?php if (count($history) > 0): ?>
        <div class="overflow-x-auto">
          <table class="w-full border border-gray-200 rounded-lg overflow-hidden text-sm">
            <thead class="bg-gray-100 text-gray-700">
              <tr>
                <th class="px-4 py-3 text-left">Source</th>
                <th class="px-4 py-3 text-left">Type</th>
                <th class="px-4 py-3 text-left">Message</th>
                <th class="px-4 py-3 text-left">Recipient</th>
                <th class="px-4 py-3 text-left">Priority</th>
                <th class="px-4 py-3 text-left">Time</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200">
              <?php foreach ($history as $h): ?>
                <tr class="hover:bg-gray-50">
                  <td class="px-4 py-3 font-medium text-gray-800"><?= htmlspecialchars($h['source']) ?></td>
                  <td class="px-4 py-3 text-gray-700"><?= htmlspecialchars(ucfirst($h['type'])) ?></td>
                  <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($h['message'] ?: '-') ?></td>
                  <td class="px-4 py-3 text-gray-600"><?= htmlspecialchars($h['recipient']) ?></td>
                  <td class="px-4 py-3 text-gray-600">
                    <?= $h['priority'] !== null ? htmlspecialchars($h['priority']) : '-' ?>
                  </td>
                  <td class="px-4 py-3 text-gray-500">
                    <?= date("M d, Y g:i A", strtotime($h['time'])) ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php else: ?>
        <p class="text-center text-gray-500">No alerts or reports recorded yet.</p>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>
