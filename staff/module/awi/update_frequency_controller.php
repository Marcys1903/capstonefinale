<?php
session_start();

// ✅ Restrict to Staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../../auth/login.php");
    exit();
}

// Database connection (adjust credentials)
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // change if needed
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// ✅ Handle Add Interval (Staff adjusting polling rate)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['interval_name'], $_POST['interval_value'])) {
    $interval_name  = $conn->real_escape_string($_POST['interval_name']);
    $interval_value = intval($_POST['interval_value']); // value in minutes
    $conn->query("INSERT INTO update_intervals (interval_name, interval_value) 
                  VALUES ('$interval_name', '$interval_value')");
    header("Location: polling_rate.php");
    exit;
}

// ✅ Handle Delete Interval (AJAX)
if (isset($_GET['action']) && $_GET['action'] === "delete" && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $conn->query("DELETE FROM update_intervals WHERE id=$id");
    echo json_encode(["message" => "Polling interval deleted successfully."]);
    exit;
}

// ✅ Fetch Intervals
$intervals = $conn->query("SELECT * FROM update_intervals ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Polling Rate Adjustment (Staff)</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

    <h1 class="text-2xl font-bold text-gray-800 mb-6"> Polling Rate Adjustment (Staff)</h1>
    <p class="text-gray-600 mb-4">Staff can adjust how often the system checks for new updates.</p>

    <!-- Add New Interval -->
    <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
      <input type="text" name="interval_name" placeholder="Interval Name (e.g. Every 10 Minutes)" required
             class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">

      <input type="number" name="interval_value" placeholder="Minutes (e.g. 10)" required min="1"
             class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500">

      <button type="submit" 
              class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
        Save Interval
      </button>
    </form>

    <!-- Interval List -->
    <div class="overflow-x-auto">
      <table class="w-full border border-gray-200 rounded-lg">
        <thead class="bg-gray-100">
          <tr>
            <th class="px-4 py-2 text-left">Interval Name</th>
            <th class="px-4 py-2 text-left">Value (Minutes)</th>
            <th class="px-4 py-2 text-center">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($intervals->num_rows > 0): ?>
            <?php while($row = $intervals->fetch_assoc()): ?>
              <tr class="border-t hover:bg-gray-50">
                <td class="px-4 py-2"><?= htmlspecialchars($row['interval_name']); ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($row['interval_value']); ?> min</td>
                <td class="px-4 py-2 text-center">
                  <button onclick="deleteInterval(<?= $row['id']; ?>)" 
                          class="bg-red-600 text-white px-3 py-1 rounded-lg hover:bg-red-700 text-sm">
                    Delete
                  </button>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="3" class="px-4 py-3 text-center text-gray-500">No polling intervals defined yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
    function deleteInterval(id) {
      if (!confirm("Are you sure you want to delete this interval?")) return;
      fetch(`polling_rate.php?action=delete&id=${id}`)
        .then(res => res.json())
        .then(data => {
          alert(data.message);
          location.reload();
        });
    }
  </script>
</body>
</html>
