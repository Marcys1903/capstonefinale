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

// ==================== Handle New Rule Submission ====================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_rule'])) {
    $primary = $_POST['primary_channel'];
    $backup = $_POST['backup_channel'];
    $enabled = isset($_POST['enabled']) ? 1 : 0;

    $stmt = $conn->prepare("INSERT INTO failover_rules (primary_channel, backup_channel, enabled) VALUES (?, ?, ?)");
    $stmt->bind_param("ssi", $primary, $backup, $enabled);
    $stmt->execute();
    $stmt->close();

    header("Location: redundancy_failover_engine.php");
    exit();
}

// ==================== Handle Toggle Enable/Disable ====================
if (isset($_GET['toggle']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $toggle = ($_GET['toggle'] === 'enable') ? 1 : 0;

    $stmt = $conn->prepare("UPDATE failover_rules SET enabled = ? WHERE id = ?");
    $stmt->bind_param("ii", $toggle, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: redundancy_failover_engine.php");
    exit();
}

// ==================== Fetch Existing Rules ====================
$rules = $conn->query("SELECT * FROM failover_rules ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Redundancy & Failover Engine - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar (keep as is) -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Redundancy & Failover Engine</h1>
    <p class="text-gray-600 mb-6">Configure backup channels and failover protocols to ensure message reliability</p>

    <!-- Add Failover Rule -->
    <div class="bg-white shadow rounded-lg p-6 mb-8">
      <h2 class="text-lg font-semibold mb-4">Add Failover Rule</h2>
      <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-center">
        <div>
          <label class="block text-gray-700 text-sm mb-2">Primary Channel</label>
          <select name="primary_channel" class="w-full border rounded p-2">
            <option value="SMS">SMS</option>
            <option value="Email">Email</option>
            <option value="PA">PA System</option>
          </select>
        </div>
        <div>
          <label class="block text-gray-700 text-sm mb-2">Backup Channel</label>
          <select name="backup_channel" class="w-full border rounded p-2">
            <option value="SMS">SMS</option>
            <option value="Email">Email</option>
            <option value="PA">PA System</option>
          </select>
        </div>
        <div class="md:col-span-3">
          <button type="submit" name="add_rule" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
            Save Rule
          </button>
        </div>
      </form>
    </div>

    <!-- Existing Rules -->
    <div class="bg-white shadow rounded-lg p-6">
      <h2 class="text-lg font-semibold mb-4">Configured Failover Rules</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-2 border">ID</th>
            <th class="p-2 border">Primary Channel</th>
            <th class="p-2 border">Backup Channel</th>
            <th class="p-2 border">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($rules && $rules->num_rows > 0): ?>
            <?php while ($row = $rules->fetch_assoc()): ?>
              <tr>
                <td class="p-2 border"><?= $row['id'] ?></td>
                <td class="p-2 border"><?= htmlspecialchars($row['primary_channel']) ?></td>
                <td class="p-2 border"><?= htmlspecialchars($row['backup_channel']) ?></td>
                <td class="p-2 border">
                  <?php if ($row['enabled']): ?>
                    <a href="?toggle=disable&id=<?= $row['id'] ?>" 
                       class="bg-red-500 hover:bg-red-600 text-white px-3 py-1 rounded">
                       Disable
                    </a>
                  <?php else: ?>
                    <a href="?toggle=enable&id=<?= $row['id'] ?>" 
                       class="bg-green-500 hover:bg-green-600 text-white px-3 py-1 rounded">
                       Enable
                    </a>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="p-2 border text-center text-gray-500">No failover rules configured.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
