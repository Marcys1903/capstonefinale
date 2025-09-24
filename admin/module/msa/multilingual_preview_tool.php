<?php
session_start();

// Only allow admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle Add Preview Access
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['staff_id'], $_POST['language'])) {
    $staff_id = intval($_POST['staff_id']);
    $language = trim($_POST['language']);

    if ($staff_id > 0 && $language !== "") {
        // Check for duplicates
        $check = $conn->prepare("SELECT id FROM multilingual_preview WHERE staff_id=? AND language=?");
        $check->bind_param("is", $staff_id, $language);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows === 0) {
            // Insert only if not already granted
            $stmt = $conn->prepare("INSERT INTO multilingual_preview (staff_id, language) VALUES (?, ?)");
            $stmt->bind_param("is", $staff_id, $language);
            $stmt->execute();
            $stmt->close();
            header("Location: multilingual_preview_tool.php?success=1");
        } else {
            header("Location: multilingual_preview_tool.php?duplicate=1");
        }
        $check->close();
    }
    exit();
}

// Handle Delete Access
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM multilingual_preview WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: multilingual_preview_tool.php?deleted=1");
    exit();
}

// Fetch Staff Users
$staffList = $conn->query("SELECT id, username FROM users WHERE role='staff'");

// Fetch Preview Access Records
$previewAccess = $conn->query("
    SELECT mp.id, u.username, mp.language, mp.granted_at
    FROM multilingual_preview mp
    JOIN users u ON mp.staff_id = u.id
    ORDER BY mp.id DESC
");

// Supported Languages
$languages = ["English", "Filipino", "Japanese", "Spanish", "French", "German"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Multilingual Preview Tool</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold mb-6">Multilingual Preview Tool</h1>
      <p class="text-gray-600 mb-6">Enable staff to preview the system in different languages.</p>

      <!-- Grant Preview Access -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Grant Staff Preview Access</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="block text-sm font-medium mb-1">Select Staff</label>
            <select name="staff_id" class="border rounded p-2 w-full" required>
              <option value="">-- Select Staff --</option>
              <?php while ($staff = $staffList->fetch_assoc()): ?>
                <option value="<?= $staff['id'] ?>"><?= htmlspecialchars($staff['username']) ?></option>
              <?php endwhile; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium mb-1">Language</label>
            <select name="language" class="border rounded p-2 w-full" required>
              <option value="">-- Select Language --</option>
              <?php foreach ($languages as $lang): ?>
                <option value="<?= $lang ?>"><?= $lang ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex items-end">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg w-full">
              Grant Access
            </button>
          </div>
        </form>
      </div>

      <!-- Existing Preview Access -->
      <h2 class="text-lg font-semibold mb-4">Staff Preview Access</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">Staff Username</th>
              <th class="border border-gray-300 px-4 py-2">Language</th>
              <th class="border border-gray-300 px-4 py-2">Granted At</th>
              <th class="border border-gray-300 px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($previewAccess->num_rows > 0): ?>
              <?php while ($row = $previewAccess->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['username']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['language']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['granted_at']) ?></td>
                  <td class="border border-gray-300 px-4 py-2 text-center">
                    <a href="?delete=<?= $row['id'] ?>"
                       onclick="return confirm('Are you sure you want to remove this access?')"
                       class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">
                       Delete
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="border px-4 py-2 text-center text-gray-500">No staff preview access granted yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</body>
</html>
