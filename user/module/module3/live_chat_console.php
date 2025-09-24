<?php
// live_chat_console_citizen.php
session_start();

// --------------------
// DB Connection
// --------------------
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// --------------------
// Role check (citizen only)
// --------------------
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../auth/login.php");
    exit();
}

// --------------------
// Get citizen ID from session
// --------------------
$citizen_id = $_SESSION['user_id'] ?? $_SESSION['id'] ?? ($_SESSION['user']['id'] ?? null);

if (!$citizen_id) {
    header("Location: ../auth/login.php");
    exit();
}

$message = "";

// --------------------
// Handle POST (Citizen -> Staff)
// --------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $staff_id = isset($_POST['staff_id']) ? intval($_POST['staff_id']) : 0;
    $chat_msg = isset($_POST['chat_message']) ? trim($_POST['chat_message']) : '';

    if ($staff_id > 0 && $chat_msg !== '') {
        $stmt = $conn->prepare("
            INSERT INTO live_chat_messages (staff_id, citizen_id, message, sender, created_at)
            VALUES (?, ?, ?, 'citizen', NOW())
        ");
        if ($stmt) {
            $stmt->bind_param("iis", $staff_id, $citizen_id, $chat_msg);
            if ($stmt->execute()) {
                $message = " Your message has been sent.";
            } else {
                $message = " Unable to send message. Please try again.";
            }
            $stmt->close();
        }
    } else {
        $message = " Please select a staff member and type your message.";
    }
}

// --------------------
// Fetch staff list
// --------------------
$staffs = [];
$resStaff = $conn->query("SELECT id, full_name FROM users WHERE role = 'staff' ORDER BY full_name ASC");
if ($resStaff && $resStaff->num_rows > 0) {
    while ($r = $resStaff->fetch_assoc()) {
        $staffs[] = $r;
    }
}

// --------------------
// Fetch chat history
// --------------------
$chatHistory = [];
$selectedStaff = isset($_GET['staff_id']) ? intval($_GET['staff_id']) : 0;

if ($selectedStaff > 0) {
    $stmt = $conn->prepare("
        SELECT m.message, m.sender, m.created_at,
               COALESCE(s.full_name, c.full_name) AS full_name
        FROM live_chat_messages m
        LEFT JOIN users s ON m.staff_id = s.id
        LEFT JOIN users c ON m.citizen_id = c.id
        WHERE m.staff_id = ? AND m.citizen_id = ?
        ORDER BY m.created_at ASC
    ");
    if ($stmt) {
        $stmt->bind_param("ii", $selectedStaff, $citizen_id);
        $stmt->execute();
        $resultChat = $stmt->get_result();
        while ($row = $resultChat->fetch_assoc()) {
            $chatHistory[] = $row;
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <title>Emergency Assistance Chat</title>
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    .chat-scroll { max-height: 400px; overflow-y: auto; }
  </style>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main -->
  <div class="flex-1 ml-8 p-10">
    <h1 class="text-3xl font-bold text-gray-800 mb-2">Emergency Assistance Chat</h1>
    <p class="text-gray-600 mb-6">This service connects you directly with official staff during emergencies. Please use responsibly.</p>

    <!-- Flash message -->
    <?php if ($message !== ""): ?>
      <div class="mb-4 p-3 rounded-lg <?= (strpos($message, '✅') !== false) ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Select staff -->
    <div class="bg-white rounded-2xl shadow p-6 mb-6">
      <form method="GET">
        <label class="block text-sm font-medium mb-2">Select an Available Staff Member</label>
        <select name="staff_id" onchange="this.form.submit()"
                class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
          <option value="">-- Choose Staff --</option>
          <?php foreach ($staffs as $s): ?>
            <option value="<?= (int)$s['id'] ?>" <?= ($selectedStaff == $s['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($s['full_name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    </div>

    <!-- Chat window -->
    <?php if ($selectedStaff > 0): ?>
      <div id="chatBox" class="bg-white rounded-2xl shadow p-6 mb-6 chat-scroll">
        <?php if (count($chatHistory) > 0): ?>
          <?php foreach ($chatHistory as $chat): ?>
            <?php $isCitizen = ($chat['sender'] === 'citizen'); ?>
            <div class="mb-3 <?= $isCitizen ? 'text-right' : 'text-left' ?>">
              <span class="block text-xs text-gray-500 mb-1">
                <?= htmlspecialchars($chat['full_name'] ?: ($isCitizen ? 'You' : 'Staff')) ?> • <?= htmlspecialchars($chat['created_at']) ?>
              </span>
              <span class="inline-block px-4 py-2 rounded-lg <?= $isCitizen ? 'bg-blue-600 text-white' : 'bg-gray-200 text-gray-800' ?>">
                <?= nl2br(htmlspecialchars($chat['message'])) ?>
              </span>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <p class="text-gray-500 italic">No messages yet. Describe your emergency situation below.</p>
        <?php endif; ?>
      </div>

      <!-- Send message -->
      <div class="bg-white rounded-2xl shadow p-6">
        <form method="POST" class="flex space-x-3">
          <input type="hidden" name="staff_id" value="<?= (int)$selectedStaff ?>">
          <input type="text" name="chat_message" required
                 placeholder="Describe your emergency situation..."
                 class="flex-1 rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2" maxlength="1000">
          <button type="submit" name="send_message"
                  class="bg-red-600 text-white px-5 py-2 rounded-lg hover:bg-red-700 font-semibold">
            Send
          </button>
        </form>
      </div>

      <script>
        (function(){
          const chat = document.getElementById('chatBox');
          if (chat) { chat.scrollTop = chat.scrollHeight; }
        })();
      </script>
    <?php else: ?>
      <div class="bg-white rounded-2xl shadow p-6">
        <p class="text-gray-600">Please choose a staff member from the dropdown above to begin reporting your emergency.</p>
      </div>
    <?php endif; ?>

  </div>
</div>
</body>
</html>
