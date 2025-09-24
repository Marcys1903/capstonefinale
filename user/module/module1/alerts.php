<?php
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

session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen') {
    header("Location: login.php");
    exit;
}

// ==================== FETCH ALERTS (Admin Only) ====================
// Adjust the datetime column name if it's different (e.g. created_at)
$sql = "
    SELECT id, alert_title, alert_message, priority_level, issued_at
    FROM public_alerts
    ORDER BY issued_at DESC
";
$result = $conn->query($sql);

$alerts = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alerts[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Emergency Alerts</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; background: #f8fafc; }
    .alert-card { transition: all 0.2s ease; }
    .alert-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); }
    .priority-high { border-left: 5px solid #dc2626; }   /* red */
    .priority-medium { border-left: 5px solid #f59e0b; } /* yellow */
    .priority-low { border-left: 5px solid #3b82f6; }    /* blue */
  </style>
</head>
<body class="antialiased min-h-screen">
  <div class="min-h-screen flex">
    <?php include '../../sidebar.php'; ?>

    <div class="flex-1 lg:ml-80 ml-0">
      <!-- Header -->
      <div class="bg-white border-b border-slate-200 px-6 py-4 lg:px-8">
        <div class="flex items-center justify-between">
          <h1 class="text-2xl font-bold text-slate-800">Emergency Alerts</h1>
        </div>
      </div>

      <!-- Alerts List -->
      <div class="p-6 lg:p-8">
        <?php if (!empty($alerts)): ?>
          <div class="space-y-4">
            <?php foreach ($alerts as $alert): ?>
              <div class="alert-card bg-white rounded-xl border border-slate-200 p-5 
                          <?php 
                            if ($alert['priority_level'] == 1) echo 'priority-high';
                            elseif ($alert['priority_level'] == 2) echo 'priority-medium';
                            else echo 'priority-low';
                          ?>">
                <div class="flex justify-between items-start">
                  <div>
                    <h2 class="text-lg font-semibold text-slate-800">
                      <?= htmlspecialchars($alert['alert_title']) ?>
                    </h2>
                    <p class="text-sm text-slate-600 mt-1">
                      <?= nl2br(htmlspecialchars($alert['alert_message'])) ?>
                    </p>
                    <p class="text-xs text-slate-400 mt-2">Source: Admin</p>
                  </div>
                  <span class="text-xs text-slate-500 ml-4">
                    <?= date("M d, Y • g:i A", strtotime($alert['issued_at'])) ?>
                  </span>
                </div>
                <div class="mt-3">
                  <?php if ($alert['priority_level'] == 1): ?>
                    <span class="text-xs font-medium bg-red-100 text-red-700 px-2 py-1 rounded">High Priority</span>
                  <?php elseif ($alert['priority_level'] == 2): ?>
                    <span class="text-xs font-medium bg-yellow-100 text-yellow-700 px-2 py-1 rounded">Medium Priority</span>
                  <?php else: ?>
                    <span class="text-xs font-medium bg-blue-100 text-blue-700 px-2 py-1 rounded">Low Priority</span>
                  <?php endif; ?>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-center py-20">
            <p class="text-slate-500 text-lg">No alerts available at the moment.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
