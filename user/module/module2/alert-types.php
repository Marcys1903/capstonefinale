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

// ==================== FETCH ALERT TYPES ====================
$sql = "SELECT id, category_name, description, severity_level, created_at 
        FROM alert_categories 
        ORDER BY created_at DESC";
$result = $conn->query($sql);

$alertTypes = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $alertTypes[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Alert Types</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; background: #f8fafc; }
    .type-card { transition: all 0.2s ease; }
    .type-card:hover { transform: translateY(-2px); box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04); }
  </style>
</head>
<body class="antialiased min-h-screen">
  <div class="min-h-screen flex">
     <?php include '../../sidebar.php'; ?>

    <div class="flex-1 lg:ml-80 ml-0">
      <!-- Header -->
      <div class="bg-white border-b border-slate-200 px-6 py-4 lg:px-8">
        <div class="flex items-center justify-between">
          <h1 class="text-2xl font-bold text-slate-800">Alert Types</h1>
        </div>
      </div>

      <!-- Alert Types Grid -->
      <div class="p-6 lg:p-8">
        <?php if (!empty($alertTypes)): ?>
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($alertTypes as $type): ?>
              <div class="type-card bg-white rounded-xl border border-slate-200 p-6">
                <h2 class="text-lg font-semibold text-slate-800">
                  <?= htmlspecialchars($type['category_name']) ?>
                </h2>
                <p class="text-sm text-slate-600 mt-2">
                  <?= nl2br(htmlspecialchars($type['description'])) ?>
                </p>
                <div class="mt-3 flex items-center justify-between">
                  <!-- Severity Badge -->
                  <?php
                  $sev = strtolower($type['severity_level']);
                  $sevColor = match($sev) {
                      'low' => 'bg-green-100 text-green-700',
                      'medium' => 'bg-yellow-100 text-yellow-700',
                      'high' => 'bg-orange-100 text-orange-700',
                      'critical' => 'bg-red-100 text-red-700',
                      default => 'bg-gray-100 text-gray-700'
                  };
                  ?>
                  <span class="px-3 py-1 rounded-full text-xs font-medium <?= $sevColor ?>">
                    <?= ucfirst($sev) ?>
                  </span>

                  <!-- Created At -->
                  <span class="text-xs text-slate-400">
                    <?= date("M d, Y", strtotime($type['created_at'])) ?>
                  </span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="text-center py-20">
            <p class="text-slate-500 text-lg">No alert types available at the moment.</p>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
</body>
</html>
