<?php
session_start();

// Only allow admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    die("Database connection failed: " . $conn->connect_error);
}

// Handle Add Template
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addTemplate'])) {
    $region = trim($_POST['region']);
    $phrase = trim($_POST['phrase']);
    $status = "Pending";

    if (!empty($region) && !empty($phrase)) {
        $stmt = $conn->prepare("INSERT INTO localization_templates (region, phrase, status) VALUES (?, ?, ?)");
        if (!$stmt) {
            die("SQL prepare failed: " . $conn->error);
        }
        $stmt->bind_param("sss", $region, $phrase, $status);
        if (!$stmt->execute()) {
            die("Insert failed: " . $stmt->error);
        }
        $stmt->close();

        header("Location: localization_templates.php?success=1");
        exit();
    } else {
        echo "<p style='color:red;'>Both region and phrase are required.</p>";
    }
}

// Handle Approve
if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $stmt = $conn->prepare("UPDATE localization_templates SET status='Approved' WHERE id=?");
    if (!$stmt) {
        die("SQL prepare failed: " . $conn->error);
    }
    $stmt->bind_param("i", $id);
    if (!$stmt->execute()) {
        die("Update failed: " . $stmt->error);
    }
    $stmt->close();

    header("Location: localization_templates.php?approved=1");
    exit();
}

// Fetch Templates
$templates = $conn->query("SELECT * FROM localization_templates ORDER BY id DESC");
if (!$templates) {
    die("Query failed: " . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Localization Templates</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold mb-6">Localization Templates</h1>

      <!-- Add Template Form -->
      <form method="POST" class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Add Region-Specific Phrase</h2>
        
        <div class="mb-4">
          <label class="block text-gray-700">Region</label>
          <input type="text" name="region" required class="w-full border p-2 rounded" placeholder="e.g. Philippines, Japan, EU">
        </div>

        <div class="mb-4">
          <label class="block text-gray-700">Phrase</label>
          <textarea name="phrase" required class="w-full border p-2 rounded" placeholder="Enter localized phrasing..."></textarea>
        </div>

        <button type="submit" name="addTemplate" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
          Add Template
        </button>
      </form>

      <!-- Existing Templates -->
      <h2 class="text-lg font-semibold mb-4">Pending / Approved Templates</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">ID</th>
              <th class="border border-gray-300 px-4 py-2">Region</th>
              <th class="border border-gray-300 px-4 py-2">Phrase</th>
              <th class="border border-gray-300 px-4 py-2">Status</th>
              <th class="border border-gray-300 px-4 py-2">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($templates->num_rows > 0): ?>
              <?php while ($row = $templates->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2"><?= $row['id'] ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['region']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['phrase']) ?></td>
                  <td class="border border-gray-300 px-4 py-2">
                    <span class="px-2 py-1 rounded text-sm 
                      <?= $row['status'] === 'Approved' ? 'bg-green-200 text-green-800' : 'bg-yellow-200 text-yellow-800' ?>">
                      <?= $row['status'] ?>
                    </span>
                  </td>
                  <td class="border border-gray-300 px-4 py-2">
                    <?php if ($row['status'] !== 'Approved'): ?>
                      <a href="?approve=<?= $row['id'] ?>" 
                         class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded text-sm">
                        Approve
                      </a>
                    <?php else: ?>
                      <span class="text-gray-500 text-sm">Already Approved</span>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-center text-gray-500 py-4">No templates yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</body>
</html>
