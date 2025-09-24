<?php
// inbound_message_handler_staff.php
session_start();

// DB connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;
$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// ✅ Block access if not staff
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit();
}

// ✅ Fetch inbound messages (citizen replies)
// Mapping from delivery_logs
$messages = [];
$result = $conn->query("
    SELECT id, recipient AS sender, channel AS message, logged_at AS received_at, status
    FROM delivery_logs
    ORDER BY logged_at DESC
");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $messages[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Inbound Replies (Staff)</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="p-6">
    <!-- Sidebar -->
    <div class="fixed left-0 top-0 h-full w-64 z-10 bg-white shadow">
      <?php include '../../sidebar.php'; ?>
    </div>

    <!-- Main Content -->
    <div class="flex-1 ml-80 p-10 overflow-y-auto">
      <h1 class="text-2xl font-bold mb-6">Inbound Replies</h1>

      <!-- Incoming Replies Table -->
      <div class="bg-white rounded-2xl shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Citizen Replies</h2>
        <table class="w-full border-collapse">
          <thead>
            <tr class="bg-gray-100 text-left">
              <th class="p-3 border-b">ID</th>
              <th class="p-3 border-b">Sender</th>
              <th class="p-3 border-b">Message</th>
              <th class="p-3 border-b">Received At</th>
              <th class="p-3 border-b">Status</th>
              <th class="p-3 border-b">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($messages) > 0): ?>
              <?php foreach ($messages as $msg): ?>
                <tr class="hover:bg-gray-50">
                  <td class="p-3 border-b"><?= htmlspecialchars($msg['id']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($msg['sender']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($msg['message']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($msg['received_at']) ?></td>
                  <td class="p-3 border-b">
                    <?php if (strtolower($msg['status']) === 'success' || strtolower($msg['status']) === 'delivered'): ?>
                      <span class="text-green-600 font-semibold">Success</span>
                    <?php elseif (strtolower($msg['status']) === 'failed'): ?>
                      <span class="text-red-600 font-semibold">Failed</span>
                    <?php else: ?>
                      <span class="text-yellow-600 font-semibold">Pending</span>
                    <?php endif; ?>
                  </td>
                  <td class="p-3 border-b">
                    <button class="text-blue-600 hover:underline" onclick="alert('Reply feature coming soon!')">Reply</button>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="6" class="p-3 text-center text-gray-500">No replies received yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
