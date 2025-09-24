<?php
session_start();

// ==================== Restrict to Citizen Role ====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../../../auth/login.php");
    exit();
}

// ==================== DB Connection ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

$userId = $_SESSION['user_id'];  
$message = "";

// ==================== Handle Citizen Report Submit ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['status'])) {
    $status = strtolower(trim($_POST['status'])); // normalize status
    $remarks = trim($_POST['remarks'] ?? "");

    $stmt = $conn->prepare("
        INSERT INTO citizen_reports (user_id, status, remarks, created_at)
        VALUES (?, ?, ?, NOW())
    ");
    $stmt->bind_param("iss", $userId, $status, $remarks);

    if ($stmt->execute()) {
        $message = "Your status has been reported successfully.";
    } else {
        $message = "Failed to submit report: " . $conn->error;
    }
    $stmt->close();
}

// ==================== Fetch Citizen's Own Reports ====================
$reports = [];
$res = $conn->prepare("
    SELECT id, status, remarks, created_at
    FROM citizen_reports
    WHERE user_id = ?
    ORDER BY created_at DESC
    LIMIT 20
");
$res->bind_param("i", $userId);
$res->execute();
$result = $res->get_result();
while ($row = $result->fetch_assoc()) {
    $reports[] = $row;
}
$res->close();

// ==================== Fetch Latest Alerts ====================
$publicAlerts = $conn->query("
    SELECT alert_title, alert_message, priority_level, issued_at
    FROM public_alerts
    ORDER BY issued_at DESC
    LIMIT 5
");

$citizenAlerts = $conn->query("
    SELECT alert_type, message_en, created_at
    FROM alerts
    ORDER BY created_at DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>My Status Reports</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex font-sans">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content Area (Two Columns) -->
  <div class="flex-1 ml-8 p-10 grid grid-cols-1 lg:grid-cols-3 gap-8">
    
    <!-- Left: Reports -->
    <div class="lg:col-span-2">
      <!-- Header -->
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-800">My Status Reports</h1>
        <p class="text-sm text-gray-600">Submit your current condition to LGU during emergencies.</p>
      </div>

      <!-- Flash message -->
      <?php if ($message): ?>
        <div class="mb-6 p-4 rounded-lg <?= str_contains($message,'successfully') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <!-- Report Form -->
      <div class="bg-white shadow rounded-xl border border-gray-200 p-6 mb-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Report Your Status</h2>
        <form method="POST" class="space-y-4">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <button type="submit" name="status" value="safe"
              class="px-6 py-4 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg">
              I Am Safe
            </button>
            <button type="submit" name="status" value="need_help"
              class="px-6 py-4 bg-red-600 hover:bg-red-700 text-white font-semibold rounded-lg">
              Need Help
            </button>
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-2">Remarks (optional)</label>
            <textarea name="remarks" rows="3" class="w-full border rounded-lg p-3 text-sm focus:ring-2 focus:ring-blue-500"></textarea>
          </div>
        </form>
      </div>

      <!-- My Past Reports -->
      <div class="bg-white shadow rounded-xl border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">My Recent Reports</h2>
        <?php if (count($reports) > 0): ?>
          <ul class="space-y-3">
            <?php foreach ($reports as $r): ?>
              <?php $status = strtolower(trim($r['status'])); ?>
              <li class="p-4 rounded-lg border bg-gray-50">
                <p class="text-sm text-gray-500">Reported At: <?= date("M d, Y g:i A", strtotime($r['created_at'])) ?></p>
                
                <?php if ($status === 'safe'): ?>
                  <span class="inline-block mt-1 px-3 py-1 text-sm rounded bg-green-100 text-green-700 font-medium">
                    I am Safe
                  </span>
                <?php elseif ($status === 'need_help'): ?>
                  <span class="inline-block mt-1 px-3 py-1 text-sm rounded bg-red-100 text-red-700 font-medium">
                    I need Help
                  </span>
                <?php else: ?>
                  <span class="inline-block mt-1 px-3 py-1 text-sm rounded bg-gray-100 text-gray-600 font-medium">
                    <?= htmlspecialchars(ucfirst($r['status'])) ?>
                  </span>
                <?php endif; ?>

                <?php if (!empty($r['remarks'])): ?>
                  <p class="text-sm text-gray-700 mt-2">Remarks: <?= htmlspecialchars($r['remarks']) ?></p>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="text-sm text-gray-500">You have not submitted any reports yet.</p>
        <?php endif; ?>
      </div>
    </div>

    <!-- Right: Alerts -->
    <div class="space-y-6">
      <!-- Public Alerts -->
      <div class="bg-white shadow rounded-xl border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Latest LGU Alerts</h2>
        <?php if ($publicAlerts && $publicAlerts->num_rows > 0): ?>
          <ul class="space-y-3">
            <?php while($a = $publicAlerts->fetch_assoc()): ?>
              <li class="p-3 rounded-lg border bg-gray-50">
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($a['alert_title']) ?></p>
                <p class="text-sm text-gray-600"><?= htmlspecialchars($a['alert_message']) ?></p>
                <span class="inline-block mt-1 px-2 py-1 text-xs rounded 
                  <?= $a['priority_level']=='high' ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700' ?>">
                  <?= ucfirst($a['priority_level']) ?> Priority
                </span>
                <p class="text-xs text-gray-500">Issued: <?= date("M d, Y g:i A", strtotime($a['issued_at'])) ?></p>
              </li>
            <?php endwhile; ?>
          </ul>
        <?php else: ?>
          <p class="text-sm text-gray-500">No LGU alerts available.</p>
        <?php endif; ?>
      </div>

      <!-- Citizen Alerts -->
      <div class="bg-white shadow rounded-xl border border-gray-200 p-6">
        <h2 class="text-lg font-semibold text-gray-800 mb-4">Community Alerts</h2>
        <?php if ($citizenAlerts && $citizenAlerts->num_rows > 0): ?>
          <ul class="space-y-3">
            <?php while($c = $citizenAlerts->fetch_assoc()): ?>
              <li class="p-3 rounded-lg border bg-gray-50">
                <p class="font-semibold text-gray-800"><?= htmlspecialchars($c['alert_type']) ?></p>
                <p class="text-sm text-gray-600"><?= htmlspecialchars($c['message_en']) ?></p>
                <p class="text-xs text-gray-500">Reported: <?= date("M d, Y g:i A", strtotime($c['created_at'])) ?></p>
              </li>
            <?php endwhile; ?>
          </ul>
        <?php else: ?>
          <p class="text-sm text-gray-500">No community alerts available.</p>
        <?php endif; ?>
      </div>
    </div>

  </div>
</div>
</body>
</html>
