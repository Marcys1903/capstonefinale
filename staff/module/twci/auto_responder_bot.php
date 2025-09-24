<?php
// bot_monitor_console.php
session_start();

// ✅ DB Connection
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

$staff_id = $_SESSION['user_id'];
$message = "";

// ✅ Handle Manual Intervention (override bot response)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['override_response'])) {
    $chat_id = intval($_POST['chat_id']);
    $manual_reply = trim($_POST['manual_reply']);

    if ($chat_id > 0 && !empty($manual_reply)) {
        $stmt = $conn->prepare("
            INSERT INTO live_chat_overrides (chat_id, staff_id, override_message, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->bind_param("iis", $chat_id, $staff_id, $manual_reply);
        if ($stmt->execute()) {
            $message = "Manual response sent successfully.";
        } else {
            $message = "Failed to send manual response.";
        }
        $stmt->close();
    }
}

// ✅ Fetch recent bot responses
$botResponses = [];
$sql = "
    SELECT 
        m.id AS chat_id,
        u.full_name AS citizen,
        m.message AS citizen_message,
        b.response AS bot_reply,
        m.created_at
    FROM live_chat_messages m
    JOIN users u ON m.citizen_id = u.id
    LEFT JOIN bot_logic b ON m.matched_logic_id = b.id
    ORDER BY m.created_at DESC
    LIMIT 50
";
$result = $conn->query($sql);
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $botResponses[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Bot Monitor - Staff Console</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 ml-8 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold mb-6">Bot Response Monitor</h1>

    <!-- Flash Message -->
    <?php if (!empty($message)): ?>
      <div class="mb-4 p-3 rounded-lg <?= str_contains($message, 'successfully') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Bot Responses Table -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h2 class="text-lg font-semibold mb-4">Recent Bot Responses</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-3 border-b">Citizen</th>
            <th class="p-3 border-b">Citizen Message</th>
            <th class="p-3 border-b">Bot Reply</th>
            <th class="p-3 border-b">Time</th>
            <th class="p-3 border-b">Intervene</th>
          </tr>
        </thead>
        <tbody>
          <?php if (count($botResponses) > 0): ?>
            <?php foreach ($botResponses as $resp): ?>
              <tr class="hover:bg-gray-50">
                <td class="p-3 border-b"><?= htmlspecialchars($resp['citizen']) ?></td>
                <td class="p-3 border-b"><?= htmlspecialchars($resp['citizen_message']) ?></td>
                <td class="p-3 border-b"><?= htmlspecialchars($resp['bot_reply'] ?? 'Fallback used') ?></td>
                <td class="p-3 border-b text-sm text-gray-500"><?= $resp['created_at'] ?></td>
                <td class="p-3 border-b">
                  <form method="POST" class="flex space-x-2">
                    <input type="hidden" name="chat_id" value="<?= $resp['chat_id'] ?>">
                    <input type="text" name="manual_reply" required
                           placeholder="Type manual response..."
                           class="flex-1 rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-1">
                    <button type="submit" name="override_response"
                            class="bg-blue-600 text-white px-3 py-1 rounded-lg hover:bg-blue-700">
                      Send
                    </button>
                  </form>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="5" class="p-3 text-center text-gray-500">No bot responses recorded yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
