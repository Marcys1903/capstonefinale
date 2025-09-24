<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

// Database connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// Handle Health Check (AJAX)
if (isset($_GET['action']) && $_GET['action'] === "check" && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $status = "Active";

    // Simulate random health check
    $rand = rand(1, 10);
    if ($rand > 8) {
        $status = "Error";
    } elseif ($rand > 6) {
        $status = "Inactive";
    }

    $stmt = $conn->prepare("UPDATE feeds SET status = ?, last_updated = NOW() WHERE id = ?");
    $stmt->bind_param("si", $status, $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(["id" => $id, "status" => $status, "last_updated" => date("Y-m-d H:i:s")]);
    exit;
}

// Handle Fetch All Feeds (AJAX refresh)
if (isset($_GET['action']) && $_GET['action'] === "fetch") {
    $result = $conn->query("SELECT * FROM feeds ORDER BY id DESC");
    $feeds = [];
    while ($row = $result->fetch_assoc()) {
        $feeds[] = $row;
    }
    echo json_encode($feeds);
    exit;
}

// Initial fetch for page load
$feeds = $conn->query("SELECT * FROM feeds ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Integration Dashboard</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold text-gray-800 mb-6">Integration Dashboard</h1>

      <!-- Feed Health Table -->
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-200 rounded-lg" id="feeds-table">
          <thead class="bg-gray-100">
            <tr>
              <th class="px-4 py-2 text-left">Feed URL</th>
              <th class="px-4 py-2 text-left">Status</th>
              <th class="px-4 py-2 text-left">Last Updated</th>
              <th class="px-4 py-2 text-center">Health</th>
            </tr>
          </thead>
          <tbody id="feeds-body">
            <?php if ($feeds && $feeds->num_rows > 0): ?>
              <?php while($row = $feeds->fetch_assoc()): ?>
                <?php
                  $healthClass = "bg-green-500";
                  if ($row['status'] === "Inactive") $healthClass = "bg-yellow-500";
                  if ($row['status'] === "Error") $healthClass = "bg-red-600";
                ?>
                <tr class="border-t hover:bg-gray-50" data-id="<?= $row['id']; ?>">
                  <td class="px-4 py-2"><?= htmlspecialchars($row['feed_url']); ?></td>
                  <td class="px-4 py-2 status"><?= htmlspecialchars($row['status']); ?></td>
                  <td class="px-4 py-2 last-updated"><?= htmlspecialchars($row['last_updated']); ?></td>
                  <td class="px-4 py-2 text-center">
                    <span class="inline-block w-4 h-4 rounded-full health <?= $healthClass; ?>"></span>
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
  </div>

  <script>
    // Function to refresh feeds from server
    function refreshFeeds() {
      fetch("integration_dashboard.php?action=fetch")
        .then(res => res.json())
        .then(feeds => {
          const tbody = document.getElementById("feeds-body");
          tbody.innerHTML = ""; // clear table

          feeds.forEach(feed => {
            let healthClass = "bg-green-500";
            if (feed.status === "Inactive") healthClass = "bg-yellow-500";
            if (feed.status === "Error") healthClass = "bg-red-600";

            tbody.innerHTML += `
              <tr class="border-t hover:bg-gray-50" data-id="${feed.id}">
                <td class="px-4 py-2">${feed.feed_url}</td>
                <td class="px-4 py-2 status">${feed.status}</td>
                <td class="px-4 py-2 last-updated">${feed.last_updated}</td>
                <td class="px-4 py-2 text-center">
                  <span class="inline-block w-4 h-4 rounded-full health ${healthClass}"></span>
                </td>
              </tr>`;
          });
        });
    }

    // Function to auto-check feeds on backend
    function autoCheckFeeds() {
      document.querySelectorAll("#feeds-body tr").forEach(row => {
        const id = row.getAttribute("data-id");
        fetch(`integration_dashboard.php?action=check&id=${id}`)
          .then(res => res.json())
          .then(() => refreshFeeds()); // update table after each check
      });
    }

    // Run every 30 seconds
    setInterval(autoCheckFeeds, 30000);

    // Initial refresh after load
    refreshFeeds();
  </script>
</body>
</html>
