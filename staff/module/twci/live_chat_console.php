<?php
// live_chat_console_staff.php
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

// ✅ Role Check (Staff only)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit();
}

$staff_id = $_SESSION['user_id'];
$message = "";

// ✅ Handle Send Message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $citizen_id = intval($_POST['citizen_id']);
    $chat_msg = trim($_POST['chat_message']);

    if ($citizen_id > 0 && !empty($chat_msg)) {
        $stmt = $conn->prepare("
            INSERT INTO live_chat_messages (staff_id, citizen_id, message, sender, created_at) 
            VALUES (?, ?, ?, 'staff', NOW())
        ");
        $stmt->bind_param("iis", $staff_id, $citizen_id, $chat_msg);
        if ($stmt->execute()) {
            $message = "Message sent to citizen.";
        } else {
            $message = "Failed to send message.";
        }
        $stmt->close();
    }
}

// ✅ Fetch Citizens (from `users` table)
$citizens = [];
$resCitizens = $conn->query("SELECT id, full_name FROM users WHERE role = 'citizen'");
if ($resCitizens && $resCitizens->num_rows > 0) {
    while ($row = $resCitizens->fetch_assoc()) {
        $citizens[] = $row;
    }
}

// ✅ Fetch Chat History (for selected citizen)
$chatHistory = [];
$selectedCitizen = isset($_GET['citizen_id']) ? intval($_GET['citizen_id']) : 0;

if ($selectedCitizen > 0) {
    $stmt = $conn->prepare("
        SELECT m.message, m.sender, m.created_at,
               CASE WHEN m.sender = 'staff' 
                    THEN (SELECT full_name FROM users WHERE id = m.staff_id) 
                    ELSE (SELECT full_name FROM users WHERE id = m.citizen_id) 
               END as full_name
        FROM live_chat_messages m
        WHERE (m.staff_id = ? AND m.citizen_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->bind_param("ii", $staff_id, $selectedCitizen);
    $stmt->execute();
    $resultChat = $stmt->get_result();
    while ($row = $resultChat->fetch_assoc()) {
        $chatHistory[] = $row;
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Live Chat - Staff Console</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">
  
  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Chat Area -->
  <div class="flex-1 ml-8 p-10">
    <h1 class="text-2xl font-bold mb-6">Live Chat with Citizens</h1>

    <!-- Flash Message -->
    <?php if (!empty($message)): ?>
      <div class="mb-4 p-3 rounded-lg <?= str_contains($message, 'sent') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Select Citizen -->
    <div class="bg-white rounded-2xl shadow p-6 mb-6">
      <form method="GET">
        <label class="block text-sm font-medium mb-2">Select Citizen</label>
        <select name="citizen_id" onchange="this.form.submit()"
                class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
          <option value="">-- Choose Citizen --</option>
          <?php foreach ($citizens as $c): ?>
            <option value="<?= $c['id'] ?>" <?= $selectedCitizen == $c['id'] ? 'selected' : '' ?>>
              <?= htmlspecialchars($c['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <!-- Chat Window -->
    <?php if ($selectedCitizen > 0): ?>
      <div class="bg-white rounded-2xl shadow p-6 mb-6 h-96 overflow-y-auto">
        <?php if (count($chatHistory) > 0): ?>
          <?php foreach ($chatHistory as $chat): ?>
            <div class="mb-3 <?= $chat['sender'] === 'staff' ? 'text-right' : 'text-left' ?>">
              <span class="block text-xs text-gray-500">
                <?= htmlspecialchars($chat['full_name']) ?> • <?= $chat['created_at'] ?>
              </span>
              <span class="inline-block px-3 py-2 rounded-lg 
                           <?= $chat['sender'] === 'staff' ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800' ?>">
                <?= htmlspecialchars($chat['message']) ?>
              </span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-gray-500">No messages yet.</p>
        <?php endif; ?>
      </div>

      <!-- Send Message -->
      <div class="bg-white rounded-2xl shadow p-6">
        <form method="POST" class="flex space-x-3">
          <input type="hidden" name="citizen_id" value="<?= $selectedCitizen ?>">
          <input type="text" name="chat_message" required
                 placeholder="Type your message..."
                 class="flex-1 rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
          <button type="submit" name="send_message"
                  class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            Send
          </button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
