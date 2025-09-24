<?php
// feedback_analyzer.php
session_start();

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ==================== ACCESS CONTROL ====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// ==================== ADD METRIC ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_metric'])) {
    $metric_name = trim($_POST['metric_name']);
    $description = trim($_POST['description']);

    if (!empty($metric_name)) {
        $stmt = $conn->prepare("INSERT INTO feedback_metrics (metric_name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $metric_name, $description);
        $stmt->execute();
        $stmt->close();
    }
}

// ==================== DELETE METRIC ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_metric'])) {
    $id = intval($_POST['delete_metric']);
    $stmt = $conn->prepare("DELETE FROM feedback_metrics WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// ==================== FETCH METRICS ====================
$metrics = [];
$result = $conn->query("SELECT id, metric_name, description FROM feedback_metrics ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $metrics[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Feedback Analyzer</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="p-6">
    <!-- Sidebar -->
    <div class="fixed left-0 top-0 h-full w-64 z-10 bg-white shadow">
      <?php include '../../sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="ml-80 flex-1 p-10 overflow-y-auto">
      <h1 class="text-2xl font-bold mb-6">Feedback Analyzer</h1>

      <!-- Add Metric Form -->
      <div class="bg-white rounded-2xl shadow p-6 mb-8">
        <h2 class="text-lg font-semibold mb-4">Add New Feedback Metric</h2>
        <form method="POST" class="space-y-4">
          <div>
            <label class="block text-sm font-medium mb-1">Metric Name</label>
            <input type="text" name="metric_name" required
                   placeholder="e.g. Customer Satisfaction"
                   class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Description (optional)</label>
            <textarea name="description" rows="2"
                   placeholder="Short explanation of this metric"
                   class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2"></textarea>
          </div>
          <button type="submit" name="add_metric"
                  class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            Save Metric
          </button>
        </form>
      </div>

      <!-- Metrics List -->
      <div class="bg-white rounded-2xl shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Defined Metrics</h2>
        <table class="w-full border-collapse">
          <thead>
            <tr class="bg-gray-100 text-left">
              <th class="p-3 border-b">ID</th>
              <th class="p-3 border-b">Metric Name</th>
              <th class="p-3 border-b">Description</th>
              <th class="p-3 border-b">Manage</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($metrics) > 0): ?>
              <?php foreach ($metrics as $m): ?>
                <tr class="hover:bg-gray-50">
                  <td class="p-3 border-b"><?= htmlspecialchars($m['id']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($m['metric_name']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($m['description']) ?></td>
                  <td class="p-3 border-b">
                    <form method="POST" onsubmit="return confirm('Delete this metric?');">
                      <input type="hidden" name="delete_metric" value="<?= $m['id'] ?>">
                      <button type="submit" class="text-red-600 hover:underline">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="p-3 text-center text-gray-500">No metrics defined yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
