<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

// Database connection (adjust credentials)
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// Handle Add Mapping
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['feed_source'], $_POST['alert_category'])) {
    $feed_source   = $conn->real_escape_string($_POST['feed_source']);
    $alert_category = $conn->real_escape_string($_POST['alert_category']);
    $conn->query("INSERT INTO trigger_mappings (feed_source, alert_category) VALUES ('$feed_source','$alert_category')");
    header("Location: trigger_mapping_engine.php"); // updated file name
    exit;
}

// Handle Delete Mapping (AJAX)
if (isset($_GET['action']) && $_GET['action'] === "delete" && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM trigger_mappings WHERE id=$id");
    echo json_encode(["message" => "Mapping deleted successfully."]);
    exit;
}

// Fetch Mappings
$mappings = $conn->query("SELECT * FROM trigger_mappings ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Trigger Mapping Engine</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

    <h1 class="text-2xl font-bold text-gray-800 mb-6">Trigger Mapping Engine</h1>

    <!-- Add New Mapping -->
    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
      <input type="text" name="feed_source" placeholder="Feed Source (e.g. PAGASA - Rainfall)"
             required class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
      <input type="text" name="alert_category" placeholder="Alert Category (e.g. Weather Alert)"
             required class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500">
      <button type="submit" 
              class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
        Add Mapping
      </button>
    </form>

    <!-- Mapping List -->
    <div class="overflow-x-auto">
      <table class="w-full border border-gray-200 rounded-lg">
        <thead class="bg-gray-100">
          <tr>
            <th class="px-4 py-2 text-left">Feed Source</th>
            <th class="px-4 py-2 text-left">Alert Category</th>
            <th class="px-4 py-2 text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($mappings->num_rows > 0): ?>
            <?php while($row = $mappings->fetch_assoc()): ?>
              <tr class="border-t hover:bg-gray-50">
                <td class="px-4 py-2"><?= htmlspecialchars($row['feed_source']); ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($row['alert_category']); ?></td>
                <td class="px-4 py-2 text-center">
                  <button onclick="deleteMapping(<?= $row['id']; ?>)" 
                          class="bg-red-600 text-white px-3 py-1 rounded-lg hover:bg-red-700 text-sm">
                    Delete
                  </button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="3" class="px-4 py-3 text-center text-gray-500">No mappings defined yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    function deleteMapping(id) {
      if (!confirm("Are you sure you want to delete this mapping?")) return;
      fetch(`trigger_mapping_engine.php?action=delete&id=${id}`) // updated file name
        .then(res => res.json())
        .then(data => {
          alert(data.message);
          location.reload();
        });
    }
  </script>
</body>
</html>
