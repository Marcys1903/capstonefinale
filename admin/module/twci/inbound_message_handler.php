<?php
// inbound_message_handler.php
session_start();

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

// ==================== ADMIN ACCESS CONTROL ====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// ==================== HANDLE ADD RULE ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_rule'])) {
    $keyword = trim($_POST['keyword']);
    $action = trim($_POST['action']);

    if ($keyword !== "" && $action !== "") {
        $stmt = $conn->prepare("INSERT INTO inbound_rules (keyword, action) VALUES (?, ?)");
        $stmt->bind_param("ss", $keyword, $action);
        $stmt->execute();
        $stmt->close();
    }
}

// ==================== HANDLE DELETE RULE ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_rule'])) {
    $id = intval($_POST['delete_rule']);
    $stmt = $conn->prepare("DELETE FROM inbound_rules WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
}

// ==================== FETCH EXISTING RULES ====================
$rules = [];
$result = $conn->query("SELECT id, keyword, action, created_at FROM inbound_rules ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $rules[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Inbound Message Handler</title>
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
      <h1 class="text-2xl font-bold mb-6">Inbound Message Handler</h1>

      <!-- Add Rule Form -->
      <div class="bg-white rounded-lg shadow p-6 mb-8">
        <h2 class="text-lg font-semibold mb-4">Add New Rule</h2>
        <form method="POST" class="space-y-4">
          <div>
            <label class="block text-sm font-medium mb-1">Keyword</label>
            <input type="text" name="keyword" required
                   class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
          </div>
          <div>
            <label class="block text-sm font-medium mb-1">Action</label>
            <select name="action" required
                    class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
              <option value="">-- Select Action --</option>
              <option value="Forward to Admin">Forward to Admin</option>
              <option value="Auto-Reply">Auto-Reply</option>
              <option value="Mark as Spam">Mark as Spam</option>
              <option value="Store Only">Store Only</option>
            </select>
          </div>
          <button type="submit" name="add_rule"
                  class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
            Save Rule
          </button>
        </form>
      </div>

      <!-- Existing Rules -->
      <div class="bg-white rounded-lg shadow p-6">
        <h2 class="text-lg font-semibold mb-4">Existing Rules</h2>
        <table class="w-full border-collapse">
          <thead>
            <tr class="bg-gray-100 text-left">
              <th class="p-3 border-b">ID</th>
              <th class="p-3 border-b">Keyword</th>
              <th class="p-3 border-b">Action</th>
              <th class="p-3 border-b">Created</th>
              <th class="p-3 border-b">Manage</th>
            </tr>
          </thead>
          <tbody>
            <?php if (count($rules) > 0): ?>
              <?php foreach ($rules as $rule): ?>
                <tr class="hover:bg-gray-50">
                  <td class="p-3 border-b"><?= htmlspecialchars($rule['id']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($rule['keyword']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($rule['action']) ?></td>
                  <td class="p-3 border-b"><?= htmlspecialchars($rule['created_at']) ?></td>
                  <td class="p-3 border-b">
                    <form method="POST" onsubmit="return confirm('Delete this rule?');">
                      <input type="hidden" name="delete_rule" value="<?= $rule['id'] ?>">
                      <button type="submit" class="text-red-600 hover:underline">Delete</button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="p-3 text-center text-gray-500">No rules defined yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
