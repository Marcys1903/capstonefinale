<?php
// response_categorization_engine.php (Staff version)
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
  <title>Response Categorization - Staff</title>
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
        <h1 class="text-2xl font-bold mb-6">Response Categorization</h1>

        <!-- Existing Tags -->
        <div class="bg-white rounded-2xl shadow p-6">
          <h2 class="text-lg font-semibold mb-4">Current Tags & Sorting Rules</h2>
          <table class="w-full border-collapse">
            <thead>
              <tr class="bg-gray-100 text-left">
                <th class="p-3 border-b">ID</th>
                <th class="p-3 border-b">Tag Name</th>
                <th class="p-3 border-b">Automation Rule</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($tags) > 0): ?>
                <?php foreach ($tags as $tag): ?>
                  <tr class="hover:bg-gray-50">
                    <td class="p-3 border-b"><?= htmlspecialchars($tag['id']) ?></td>
                    <td class="p-3 border-b"><?= htmlspecialchars($tag['tag_name']) ?></td>
                    <td class="p-3 border-b"><?= htmlspecialchars($tag['automation']) ?></td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="3" class="p-3 text-center text-gray-500">No tags defined yet.</td>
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
