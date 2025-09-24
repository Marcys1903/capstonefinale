<?php
session_start();

// ✅ Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// ✅ Database Connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // adjust if needed
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// ✅ Handle Enable/Disable Action
if (isset($_GET['toggle'])) {
    $id = (int) $_GET['toggle'];

    // Flip enabled column
    $conn->query("UPDATE channel_routing 
                  SET enabled = CASE WHEN enabled = 1 THEN 0 ELSE 1 END 
                  WHERE id = $id");

    header("Location: channel_dispatcher.php");
    exit();
}

// ✅ Handle Add New Rule
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $channel  = trim($_POST['channel'] ?? '');
    $priority = (int)($_POST['priority'] ?? 1);
    $fallback = trim($_POST['fallback'] ?? '');
    $enabled  = isset($_POST['enabled']) ? 1 : 0;

    if (!empty($channel)) {
        $stmt = $conn->prepare("INSERT INTO channel_routing (channel, priority_level, fallback_channel, enabled) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("sisi", $channel, $priority, $fallback, $enabled);
            $stmt->execute();
            $stmt->close();
        }
    }
    header("Location: channel_dispatcher.php");
    exit();
}

// ✅ Fetch Rules
$sql = "SELECT id, channel, priority_level, fallback_channel, enabled 
        FROM channel_routing 
        ORDER BY priority_level ASC";
$routingRules = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Channel Dispatcher - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Channel Dispatcher</h1>
    <p class="text-gray-600 mb-6">Configure routing logic for SMS, Email, and PA Systems</p>

    <!-- ✅ Add Rule Form -->
    <div class="bg-white shadow rounded-lg p-6 mb-8">
      <h2 class="text-lg font-semibold mb-4">Add Routing Rule</h2>
      <form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        
        <div>
          <label class="block text-sm font-medium mb-1">Channel</label>
          <select name="channel" class="w-full border rounded-lg p-2" required>
            <option value="SMS">SMS</option>
            <option value="Email">Email</option>
            <option value="PA">PA System</option>
          </select>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Priority Level</label>
          <input type="number" name="priority" min="1" max="5" value="1" class="w-full border rounded-lg p-2" required>
        </div>

        <div>
          <label class="block text-sm font-medium mb-1">Fallback Channel</label>
          <select name="fallback" class="w-full border rounded-lg p-2">
            <option value="">None</option>
            <option value="SMS">SMS</option>
            <option value="Email">Email</option>
            <option value="PA">PA System</option>
          </select>
        </div>

        <div class="md:col-span-2">
          <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            Save Rule
          </button>
        </div>
      </form>
    </div>

    <!-- ✅ Saved Rules -->
    <div class="bg-white shadow rounded-lg p-6">
      <h2 class="text-lg font-semibold mb-4">Saved Routing Rules</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-2 border">Channel</th>
            <th class="p-2 border">Priority</th>
            <th class="p-2 border">Fallback</th>
            <th class="p-2 border">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($routingRules && $routingRules->num_rows > 0): ?>
            <?php while ($row = $routingRules->fetch_assoc()): ?>
              <tr>
                <td class="p-2 border"><?= htmlspecialchars($row['channel']) ?></td>
                <td class="p-2 border"><?= (int)$row['priority_level'] ?></td>
                <td class="p-2 border"><?= $row['fallback_channel'] ?: 'None' ?></td>
                <td class="p-2 border">
                  <a href="?toggle=<?= $row['id'] ?>" 
                     class="px-3 py-1 rounded-lg text-white 
                     <?= $row['enabled'] ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' ?>">
                    <?= $row['enabled'] ? 'Disable' : 'Enable' ?>
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="p-2 border text-center text-gray-500">No routing rules defined.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
