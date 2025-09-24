<?php
session_start();

// ==================== Restrict to Admin role ====================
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

// ==================== Handle Add Rule ====================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['alert_type'])) {
    $alertType     = trim($_POST['alert_type']);
    $alertDetails  = !empty($_POST['alert_details']) ? trim($_POST['alert_details']) : null;
    $priorityLevel = (int)$_POST['priority_level'];
    $enabled       = 1; // default enabled

    $stmt = $conn->prepare("
        INSERT INTO priority_rules (alert_type, alert_details, priority_level, enabled) 
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("ssii", $alertType, $alertDetails, $priorityLevel, $enabled);
    $stmt->execute();
    $stmt->close();

    // ✅ Fixed redirect to correct filename
    header("Location: /CAPSTONEFINAL/admin/module/mn/priority_queue_manager.php?success=1");
    exit();
}

// ==================== Handle Toggle Action ====================
if (isset($_GET['toggle_id'])) {
    $id = (int)$_GET['toggle_id'];
    $conn->query("UPDATE priority_rules SET enabled = NOT enabled WHERE id = $id");

    // ✅ Fixed redirect to correct filename
    header("Location: /CAPSTONEFINAL/admin/module/mn/priority_queue_manager.php");
    exit();
}

// ==================== Fetch Priority Rules ====================
$rules = $conn->query("SELECT * FROM priority_rules ORDER BY priority_level ASC");
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Priority Queue Manager - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Priority Queue Manager</h1>
    <p class="text-gray-600 mb-6">Define priority rules for alert types with additional details (e.g., Typhoon level, Flood severity)</p>

    <!-- Add Priority Rule -->
    <div class="bg-white shadow rounded-lg p-6 mb-8">
      <h2 class="text-lg font-semibold mb-4">Add Priority Rule</h2>
      <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
        <div>
          <label class="block text-gray-700 text-sm mb-2">Alert Type</label>
          <input type="text" name="alert_type" required class="w-full border rounded p-2" placeholder="e.g., Typhoon, Flood, Earthquake">
        </div>
        <div>
          <label class="block text-gray-700 text-sm mb-2">Alert Details</label>
          <input type="text" name="alert_details" class="w-full border rounded p-2" placeholder="e.g., Signal #4, Severe Flooding">
        </div>
        <div>
          <label class="block text-gray-700 text-sm mb-2">Priority Level</label>
          <select name="priority_level" required class="w-full border rounded p-2">
            <option value="1">1 - Critical</option>
            <option value="2">2 - High</option>
            <option value="3">3 - Medium</option>
            <option value="4">4 - Low</option>
            <option value="5">5 - Informational</option>
          </select>
        </div>
        <div class="md:col-span-3">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">Save Rule</button>
        </div>
      </form>
    </div>

    <!-- Existing Rules -->
    <div class="bg-white shadow rounded-lg p-6">
      <h2 class="text-lg font-semibold mb-4">Configured Priority Rules</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-2 border">ID</th>
            <th class="p-2 border">Alert Type</th>
            <th class="p-2 border">Details</th>
            <th class="p-2 border">Priority Level</th>
            <th class="p-2 border">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rules && $rules->num_rows > 0): ?>
            <?php while ($row = $rules->fetch_assoc()): ?>
              <tr>
                <td class="p-2 border"><?= $row['id'] ?></td>
                <td class="p-2 border"><?= htmlspecialchars($row['alert_type']) ?></td>
                <td class="p-2 border text-gray-700"><?= htmlspecialchars($row['alert_details'] ?? '-') ?></td>
                <td class="p-2 border">
                  <?php
                    $priorityColors = [
                      1 => "bg-red-600 text-white",
                      2 => "bg-orange-500 text-white",
                      3 => "bg-yellow-400 text-gray-800",
                      4 => "bg-green-400 text-gray-800",
                      5 => "bg-gray-400 text-white"
                    ];
                    $labels = [
                      1 => "Critical",
                      2 => "High",
                      3 => "Medium",
                      4 => "Low",
                      5 => "Informational"
                    ];
                  ?>
                  <span class="px-3 py-1 rounded-full text-sm font-semibold <?= $priorityColors[$row['priority_level']] ?>">
                    <?= $labels[$row['priority_level']] ?>
                  </span>
                </td>
                <td class="p-2 border">
                  <?php if ($row['enabled']): ?>
                    <a href="?toggle_id=<?= $row['id'] ?>" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded">Disable</a>
                  <?php else: ?>
                    <a href="?toggle_id=<?= $row['id'] ?>" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Enable</a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" class="p-2 border text-center text-gray-500">No priority rules configured.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
