<?php
session_start();

// Staff-only guard
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../auth/login.php");
    exit();
}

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

// Fetch only approved templates
$res = $conn->query("SELECT * FROM custom_alert_templates WHERE status='approved' ORDER BY created_at DESC");
$templates = [];
while ($r = $res->fetch_assoc()) $templates[] = $r;
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Predefined Messages - Staff</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold mb-4">Predefined Messages</h1>
    <p class="text-gray-600 mb-6">Select from standardized, approved alert templates for dispatch.</p>

    <!-- Templates List -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-lg font-semibold mb-4">Available Templates</h2>
      <table class="min-w-full text-sm">
        <thead class="bg-gray-100">
          <tr>
            <th class="px-4 py-2 text-left">Title</th>
            <th class="px-4 py-2 text-left">Message</th>
            <th class="px-4 py-2">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($templates as $t): ?>
          <tr class="border-t">
            <td class="px-4 py-2 font-medium"><?= htmlspecialchars($t['title']) ?></td>
            <td class="px-4 py-2 text-gray-700"><?= nl2br(htmlspecialchars($t['body'])) ?></td>
            <td class="px-4 py-2">
              <form method="post" action="../mn/message_composer.php">
                <input type="hidden" name="template_id" value="<?= $t['id'] ?>">
                <button class="bg-blue-600 text-white px-3 py-1 rounded text-xs">Use Template</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($templates)): ?>
          <tr><td colspan="3" class="text-center py-4 text-gray-500">No approved templates available</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
