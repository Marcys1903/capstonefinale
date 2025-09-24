<?php
session_start();

// Restrict to Staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// ✅ Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; 
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ✅ Handle Delete Preference (if delegated)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM citizen_alert_preferences WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: citizen_preferences.php?deleted=1");
    exit();
}

// ✅ Fetch Citizen Preferences with joined category info
$sql = "
    SELECT cap.id, 
           u.full_name, 
           u.username,
           ac.category_name, 
           ac.description
    FROM citizen_alert_preferences cap
    JOIN users u ON cap.citizen_id = u.id
    JOIN alert_categories ac ON cap.category_id = ac.id
    ORDER BY cap.id DESC
";
$prefs = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Citizen Preferences</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Citizen Preferences</h1>
      <p class="text-gray-600 mb-6">View and manage citizen alert category preferences (if delegated).</p>

      <!-- Preferences List -->
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">Citizen Name</th>
              <th class="border border-gray-300 px-4 py-2">Username</th>
              <th class="border border-gray-300 px-4 py-2">Preferred Category</th>
              <th class="border border-gray-300 px-4 py-2">Description</th>
              <th class="border border-gray-300 px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($prefs && $prefs->num_rows > 0): ?>
              <?php while ($row = $prefs->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2">
                    <?= htmlspecialchars($row['full_name'] ?? 'N/A') ?>
                  </td>
                  <td class="border border-gray-300 px-4 py-2">
                    <?= htmlspecialchars($row['username']) ?>
                  </td>
                  <td class="border border-gray-300 px-4 py-2">
                    <?= htmlspecialchars($row['category_name']) ?>
                  </td>
                  <td class="border border-gray-300 px-4 py-2">
                    <?= htmlspecialchars($row['description']) ?>
                  </td>
                  <td class="border border-gray-300 px-4 py-2 text-center">
                    <a href="?delete=<?= $row['id'] ?>" 
                       class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded text-sm"
                       onclick="return confirm('Are you sure you want to remove this preference?');">
                      Remove
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="border px-4 py-2 text-center text-gray-500">
                  No citizen preferences found.
                </td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
