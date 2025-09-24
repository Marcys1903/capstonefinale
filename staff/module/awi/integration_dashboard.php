<?php
session_start();

// Restrict to Staff role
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

// Fetch Feeds
$feeds = $conn->query("SELECT * FROM feeds ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Integration Dashboard - Staff</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

    <h1 class="text-2xl font-bold text-gray-800 mb-6"> Feed Status & Alerts</h1>

    <!-- Feed Status Table -->
    <div class="overflow-x-auto">
      <table class="w-full border border-gray-200 rounded-lg">
        <thead class="bg-gray-100">
          <tr>
            <th class="px-4 py-2 text-left">Feed URL</th>
            <th class="px-4 py-2 text-left">Status</th>
            <th class="px-4 py-2 text-left">Last Updated</th>
            <th class="px-4 py-2 text-center">Health</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($feeds->num_rows > 0): ?>
            <?php while($row = $feeds->fetch_assoc()): ?>
              <?php
                // Health color logic
                $healthClass = "bg-green-500";
                if ($row['status'] === "Inactive") $healthClass = "bg-yellow-500";
                if ($row['status'] === "Error") $healthClass = "bg-red-600";
              ?>
              <tr class="border-t hover:bg-gray-50">
                <td class="px-4 py-2"><?= htmlspecialchars($row['feed_url']); ?></td>
                <td class="px-4 py-2"><?= htmlspecialchars($row['status']); ?></td>
                <td class="px-4 py-2"><?= $row['last_updated']; ?></td>
                <td class="px-4 py-2 text-center">
                  <span class="inline-block w-4 h-4 rounded-full <?= $healthClass; ?>"></span>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="px-4 py-3 text-center text-gray-500">No feeds available.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
