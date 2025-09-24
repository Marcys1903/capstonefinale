<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// Database Connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // adjust if needed
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle Toggle Channel
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['channel_id']) && isset($_POST['status'])) {
    $channel_id = intval($_POST['channel_id']);
    $status = intval($_POST['status']);

    $stmt = $conn->prepare("UPDATE notification_channels SET is_enabled = ? WHERE id = ?");
    $stmt->bind_param("ii", $status, $channel_id);
    $stmt->execute();
    $stmt->close();

    header("Location: notification_channel_preferences.php?updated=1");
    exit();
}

// Handle Add Channel
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['new_channel'])) {
    $new_channel = $conn->real_escape_string($_POST['new_channel']);

    $stmt = $conn->prepare("INSERT INTO notification_channels (channel_name, is_enabled) VALUES (?, 1)");
    $stmt->bind_param("s", $new_channel);
    $stmt->execute();
    $stmt->close();

    header("Location: notification_channel_preferences.php?added=1");
    exit();
}

// Fetch Channels
$channels = $conn->query("SELECT * FROM notification_channels ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Notification Channel Preferences</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Notification Channel Preferences</h1>
      <p class="text-gray-600 mb-6">Enable or disable available communication channels for notifications.</p>

      <!-- Add New Channel -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Add New Channel</h2>
        <form method="POST" class="flex gap-4">
          <input type="text" name="new_channel" placeholder="Channel Name (e.g., Telegram)" required class="border rounded p-2 flex-1">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
            Add Channel
          </button>
        </form>
      </div>

      <!-- Channels List -->
      <h2 class="text-lg font-semibold mb-4">Available Channels</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border px-4 py-2">Channel</th>
              <th class="border px-4 py-2 text-center">Status</th>
              <th class="border px-4 py-2 text-center">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($channels->num_rows > 0): ?>
              <?php while ($row = $channels->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['channel_name']) ?></td>
                  <td class="border px-4 py-2 text-center">
                    <?= $row['is_enabled'] ? "Enabled" : "Disabled" ?>
                  </td>
                  <td class="border px-4 py-2 text-center">
                    <form method="POST" class="inline">
                      <input type="hidden" name="channel_id" value="<?= $row['id'] ?>">
                      <input type="hidden" name="status" value="<?= $row['is_enabled'] ? 0 : 1 ?>">
                      <button type="submit" class="px-3 py-1 rounded <?= $row['is_enabled'] ? 'bg-red-600 hover:bg-red-700' : 'bg-green-600 hover:bg-green-700' ?> text-white">
                        <?= $row['is_enabled'] ? "Disable" : "Enable" ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="border px-4 py-2 text-center text-gray-500">No channels defined yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
