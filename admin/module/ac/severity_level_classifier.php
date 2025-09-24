<?php
session_start();

// Restrict access to admin only
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // adjust if needed
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// ==================== CRUD ACTIONS ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $name = trim($_POST['name']);
        $min = intval($_POST['threshold_min']);
        $max = intval($_POST['threshold_max']);
        $desc = trim($_POST['description']);
        $stmt = $conn->prepare("INSERT INTO severity_levels (name, threshold_min, threshold_max, description) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("siis", $name, $min, $max, $desc);
        $stmt->execute();
        exit(json_encode(["success" => true]));
    }

    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $min = intval($_POST['threshold_min']);
        $max = intval($_POST['threshold_max']);
        $desc = trim($_POST['description']);
        $stmt = $conn->prepare("UPDATE severity_levels SET name=?, threshold_min=?, threshold_max=?, description=? WHERE id=?");
        $stmt->bind_param("siisi", $name, $min, $max, $desc, $id);
        $stmt->execute();
        exit(json_encode(["success" => true]));
    }

    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM severity_levels WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        exit(json_encode(["success" => true]));
    }
}

// Fetch severity levels
$levels = $conn->query("SELECT * FROM severity_levels ORDER BY threshold_min ASC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Severity Level Classifier - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Severity Level Classifier</h1>
    <p class="text-gray-600 mb-8">Define rules and thresholds to classify alert severity levels.</p>

    <!-- Add Rule Form -->
    <div class="bg-white p-6 rounded-lg shadow mb-8">
      <h2 class="text-xl font-semibold mb-4">Add New Severity Rule</h2>
      <form id="addForm" class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Level Name</label>
          <input type="text" name="name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Threshold Min</label>
          <input type="number" name="threshold_min" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Threshold Max</label>
          <input type="number" name="threshold_max" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div class="md:col-span-2">
          <label class="block text-sm font-medium text-gray-700">Description</label>
          <textarea name="description" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
        </div>
        <div class="md:col-span-2">
          <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Add Rule</button>
        </div>
      </form>
    </div>

    <!-- Severity Levels Table -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-xl font-semibold mb-4">Severity Rules</h2>
      <table class="min-w-full divide-y divide-gray-200">
        <thead>
          <tr class="bg-gray-50">
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Level</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Threshold Range</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200" id="levelsTable">
          <?php while ($row = $levels->fetch_assoc()): ?>
            <tr data-id="<?= $row['id'] ?>">
              <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($row['name']) ?></td>
              <td class="px-6 py-4 text-sm text-gray-600"><?= $row['threshold_min'] ?> - <?= $row['threshold_max'] ?></td>
              <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($row['description']) ?></td>
              <td class="px-6 py-4 text-sm text-right space-x-2">
                <button onclick="editLevel(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>', <?= $row['threshold_min'] ?>, <?= $row['threshold_max'] ?>, '<?= htmlspecialchars($row['description']) ?>')" class="text-blue-600 hover:text-blue-800">Edit</button>
                <button onclick="deleteLevel(<?= $row['id'] ?>)" class="text-red-600 hover:text-red-800">Delete</button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
  // Add severity rule
  document.getElementById('addForm').addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action', 'add');
      fetch('', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => location.reload());
  });

  // Edit severity rule
  function editLevel(id, name, min, max, desc) {
      const newName = prompt("Edit Level Name:", name);
      if (!newName) return;
      const newMin = prompt("Edit Threshold Min:", min);
      const newMax = prompt("Edit Threshold Max:", max);
      const newDesc = prompt("Edit Description:", desc);
      const formData = new FormData();
      formData.append('action', 'edit');
      formData.append('id', id);
      formData.append('name', newName);
      formData.append('threshold_min', newMin);
      formData.append('threshold_max', newMax);
      formData.append('description', newDesc);
      fetch('', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => location.reload());
  }

  // Delete severity rule
  function deleteLevel(id) {
      if (!confirm("Are you sure you want to delete this severity level?")) return;
      const formData = new FormData();
      formData.append('action', 'delete');
      formData.append('id', id);
      fetch('', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => location.reload());
  }
  </script>
</body>
</html>
