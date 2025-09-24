<?php
session_start();

// ==================== ACCESS CONTROL ====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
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
    die("Database Connection Failed: " . $conn->connect_error);
}

// ==================== AJAX ACTIONS ====================
if (isset($_GET['action']) && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    if ($_GET['action'] === "refresh") {
        $stmt = $conn->prepare("UPDATE feeds SET status='Active', last_updated=NOW() WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        echo json_encode(["message" => "Feed refreshed successfully."]);
        exit;
    }

    if ($_GET['action'] === "parse") {
        $stmt = $conn->prepare("SELECT feed_url FROM feeds WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->bind_result($feed_url);
        $stmt->fetch();
        $stmt->close();

        echo json_encode(["message" => "Parsed data from " . $feed_url]);
        exit;
    }

    if ($_GET['action'] === "delete") {
        $stmt = $conn->prepare("DELETE FROM feeds WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();

        echo json_encode(["message" => "Feed deleted successfully."]);
        exit;
    }
}

// ==================== ADD NEW FEED ====================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['feed_url'])) {
    $feed_url = trim($_POST['feed_url']);
    if (!empty($feed_url)) {
        $stmt = $conn->prepare("INSERT INTO feeds (feed_url, status, last_updated) VALUES (?, 'Inactive', NOW())");
        $stmt->bind_param("s", $feed_url);
        $stmt->execute();
        $stmt->close();
    }
    header("Location: feed_listener_n_parser.php");
    exit;
}

// ==================== FETCH FEEDS ====================
$feeds = [];
$result = $conn->query("SELECT id, feed_url, status, last_updated FROM feeds ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $feeds[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Feed Listener & Parser</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold text-gray-800 mb-6">Feed Listener & Parser</h1>

      <!-- Add New Feed -->
      <form method="POST" action="feed_listener_n_parser.php" class="flex gap-2 mb-6">
        <input type="url" name="feed_url" placeholder="Enter Feed URL" required
               class="flex-grow border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">
        <button type="submit" 
                class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
          Add Feed
        </button>
      </form>

      <!-- Feed List -->
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-200 rounded-lg">
          <thead class="bg-gray-100">
            <tr>
              <th class="px-4 py-2 text-left">Feed URL</th>
              <th class="px-4 py-2 text-left">Status</th>
              <th class="px-4 py-2 text-left">Last Updated</th>
              <th class="px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($feeds) > 0): ?>
              <?php foreach ($feeds as $row): ?>
                <tr class="border-t hover:bg-gray-50">
                  <td class="px-4 py-2"><?= htmlspecialchars($row['feed_url']); ?></td>
                  <td class="px-4 py-2">
                    <span class="px-2 py-1 text-sm rounded-lg 
                        <?= $row['status'] === 'Active' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
                      <?= htmlspecialchars($row['status']); ?>
                    </span>
                  </td>
                  <td class="px-4 py-2"><?= htmlspecialchars($row['last_updated']); ?></td>
                  <td class="px-4 py-2 text-center flex gap-2 justify-center">
                    <button onclick="feedAction(<?= $row['id']; ?>,'refresh')" 
                            class="bg-yellow-500 text-white px-3 py-1 rounded-lg hover:bg-yellow-600 text-sm">
                      Refresh
                    </button>
                    <button onclick="feedAction(<?= $row['id']; ?>,'parse')" 
                            class="bg-green-600 text-white px-3 py-1 rounded-lg hover:bg-green-700 text-sm">
                      Parse
                    </button>
                    <button onclick="if(confirm('Are you sure you want to delete this feed?')) feedAction(<?= $row['id']; ?>,'delete')" 
                            class="bg-red-600 text-white px-3 py-1 rounded-lg hover:bg-red-700 text-sm">
                      Delete
                    </button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="px-4 py-3 text-center text-gray-500">No feeds added yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    function feedAction(id, action) {
      fetch(`feed_listener_n_parser.php?action=${action}&id=${id}`)
        .then(res => res.json())
        .then(data => {
          alert(data.message);
          if (action === "refresh" || action === "delete") location.reload();
        });
    }
  </script>
</body>
</html>
