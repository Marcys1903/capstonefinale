<?php
// auto_responder_bot.php
session_start();

// DB connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // change if needed
$port = 3306;
$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Block access if not admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Handle Add Bot Logic (with fallback)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_logic'])) {
    $keyword  = trim($_POST['keyword']);
    $response = trim($_POST['response']);
    $fallback = trim($_POST['fallback_response']); // new

    if (!empty($keyword) && !empty($response)) {
        $stmt = $conn->prepare("INSERT INTO bot_logic (keyword, response) VALUES (?, ?)");
        $stmt->bind_param("ss", $keyword, $response);
        $stmt->execute();
        $stmt->close();
    }

    if (!empty($fallback)) {
        $stmt = $conn->prepare("
            INSERT INTO bot_settings (id, fallback_response) 
            VALUES (1, ?) 
            ON DUPLICATE KEY UPDATE fallback_response = VALUES(fallback_response)
        ");
        $stmt->bind_param("s", $fallback);
        $stmt->execute();
        $stmt->close();
    }
}

// Handle Delete Bot Logic
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_logic'])) {
    $id = intval($_POST['delete_logic']);
    $stmt = $conn->prepare("DELETE FROM bot_logic WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// Fetch Bot Logic
$logics = [];
$result = $conn->query("SELECT id, keyword, response FROM bot_logic ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $logics[] = $row;
    }
}

// Fetch Fallback Response
$fallback_response = "Sorry, I did not understand that.";
$res = $conn->query("SELECT fallback_response FROM bot_settings WHERE id = 1 LIMIT 1");
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $fallback_response = $row['fallback_response'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Auto-Responder Bot</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="p-6">

   <!-- Sidebar Container -->
    <div class="fixed left-0 top-0 h-full w-64 z-10">
      <?php include '../../sidebar.php'; ?>
    </div>

    <!-- Main Content Container -->
    <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold mb-6">Auto-Responder Bot</h1>
    
    <!-- Configure Bot Logic -->
    <div class="bg-white rounded-2xl shadow p-6 mb-8">
      <h2 class="text-lg font-semibold mb-4">Add Bot Logic</h2>
      <form method="POST" class="space-y-4">
        <div>
          <label class="block text-sm font-medium mb-1">Keyword</label>
          <input type="text" name="keyword" required
                 placeholder="e.g. hello"
                 class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Bot Response</label>
          <textarea name="response" required rows="2"
                 placeholder="e.g. Hi there! How can I help you?"
                 class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2"></textarea>
        </div>
        <div>
          <label class="block text-sm font-medium mb-1">Fallback Response (optional)</label>
          <textarea name="fallback_response" rows="2"
                 placeholder="e.g. Sorry, I didn’t understand that."
                 class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2"><?= htmlspecialchars($fallback_response) ?></textarea>
        </div>
        <button type="submit" name="add_logic"
                class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
          Save Logic
        </button>
      </form>
    </div>

    <!-- Existing Bot Logic -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h2 class="text-lg font-semibold mb-4">Defined Bot Rules</h2>
      <table class="w-full border-collapse">
  <thead>
    <tr class="bg-gray-100 text-left">
      <th class="p-3 border-b">ID</th>
      <th class="p-3 border-b">Keyword</th>
      <th class="p-3 border-b">Response</th>
      <th class="p-3 border-b">Fallback Response</th>
    </tr>
  </thead>
  <tbody>
    <?php if (count($logics) > 0): ?>
      <?php foreach ($logics as $logic): ?>
        <tr class="hover:bg-gray-50">
          <td class="p-3 border-b"><?= htmlspecialchars($logic['id']) ?></td>
          <td class="p-3 border-b"><?= htmlspecialchars($logic['keyword']) ?></td>
          <td class="p-3 border-b"><?= htmlspecialchars($logic['response']) ?></td>
          <td class="p-3 border-b"><?= htmlspecialchars($fallback_response) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr>
        <td colspan="4" class="p-3 text-center text-gray-500">No bot logic defined yet.</td>
      </tr>
    <?php endif; ?>
  </tbody>
</table>

    </div>
  </div>
</body>
</html>
