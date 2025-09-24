<?php
// response_categorization_engine.php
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

// ✅ Role Check (Admin only)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// ✅ Flash message variable
$message = "";

// ✅ Handle Add Tag
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_tag'])) {
    $tag_name = trim($_POST['tag_name']);
    $automation = trim($_POST['automation']);

    if (!empty($tag_name) && !empty($automation)) {
        $stmt = $conn->prepare("INSERT INTO response_tags (tag_name, automation) VALUES (?, ?)");
        $stmt->bind_param("ss", $tag_name, $automation);
        if ($stmt->execute()) {
            $message = "✅ New tag added successfully.";
        } else {
            $message = "❌ Failed to add tag.";
        }
        $stmt->close();
    }
}

// ✅ Handle Delete Tag
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_tag'])) {
    $id = intval($_POST['delete_tag']);
    $stmt = $conn->prepare("DELETE FROM response_tags WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "🗑️ Tag deleted successfully.";
    } else {
        $message = "❌ Failed to delete tag.";
    }
    $stmt->close();
}

// ✅ Fetch Existing Tags
$tags = [];
$result = $conn->query("SELECT id, tag_name, automation FROM response_tags ORDER BY id DESC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $tags[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Response Categorization Engine</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="p-6">
    <div class="flex min-h-screen">
      <!-- Sidebar -->
      <div class="w-64 bg-gray-900 text-white">
        <?php include '../../sidebar.php'; ?>
      </div>

      <!-- Main Content -->
      <div class="flex-1 ml-8 p-10 overflow-y-auto">
        <h1 class="text-2xl font-bold mb-6">Response Categorization Engine</h1>

        <!-- Flash Message -->
        <?php if (!empty($message)): ?>
          <div class="mb-4 p-3 rounded-lg 
                      <?= str_contains($message, 'successfully') 
                            ? 'bg-green-100 text-green-700' 
                            : 'bg-red-100 text-red-700' ?>">
            <?= htmlspecialchars($message) ?>
          </div>
        <?php endif; ?>

        <!-- Add New Tag -->
        <div class="bg-white rounded-2xl shadow p-6 mb-8">
          <h2 class="text-lg font-semibold mb-4">Define Response Tag & Automation</h2>
          <form method="POST" class="space-y-4">
            <div>
              <label class="block text-sm font-medium mb-1">Tag Name</label>
              <input type="text" name="tag_name" required
                     placeholder="e.g. Urgent, Spam, Info"
                     class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
            </div>
            <div>
              <label class="block text-sm font-medium mb-1">Automation Rule</label>
              <select name="automation" required
                      class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
                <option value="">-- Select Rule --</option>
                <option value="Send Auto-Reply">Send Auto-Reply</option>
                <option value="Escalate to Admin">Escalate to Admin</option>
                <option value="Forward to Staff">Forward to Staff</option>
                <option value="Mark as Low Priority">Mark as Low Priority</option>
              </select>
            </div>
            <button type="submit" name="add_tag"
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
              Save Tag
            </button>
          </form>
        </div>

        <!-- Existing Tags -->
        <div class="bg-white rounded-2xl shadow p-6">
          <h2 class="text-lg font-semibold mb-4">Defined Tags & Rules</h2>
          <table class="w-full border-collapse">
            <thead>
              <tr class="bg-gray-100 text-left">
                <th class="p-3 border-b">ID</th>
                <th class="p-3 border-b">Tag Name</th>
                <th class="p-3 border-b">Automation Rule</th>
                <th class="p-3 border-b">Manage</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($tags) > 0): ?>
                <?php foreach ($tags as $tag): ?>
                  <tr class="hover:bg-gray-50">
                    <td class="p-3 border-b"><?= htmlspecialchars($tag['id']) ?></td>
                    <td class="p-3 border-b"><?= htmlspecialchars($tag['tag_name']) ?></td>
                    <td class="p-3 border-b"><?= htmlspecialchars($tag['automation']) ?></td>
                    <td class="p-3 border-b">
                      <form method="POST" onsubmit="return confirm('Delete this tag?');">
                        <input type="hidden" name="delete_tag" value="<?= $tag['id'] ?>">
                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="4" class="p-3 text-center text-gray-500">No tags defined yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>

</html>
