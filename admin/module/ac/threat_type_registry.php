<?php
session_start();

// Restrict to admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // adjust if different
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
        $description = trim($_POST['description']);
        $stmt = $conn->prepare("INSERT INTO threat_types (name, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $name, $description);
        $stmt->execute();
        exit(json_encode(["success" => true]));
    }

    if ($action === 'edit') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $stmt = $conn->prepare("UPDATE threat_types SET name=?, description=? WHERE id=?");
        $stmt->bind_param("ssi", $name, $description, $id);
        $stmt->execute();
        exit(json_encode(["success" => true]));
    }

    if ($action === 'delete') {
        $id = intval($_POST['id']);
        $stmt = $conn->prepare("DELETE FROM threat_types WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        exit(json_encode(["success" => true]));
    }
}

// Fetch current threat categories
$threats = $conn->query("SELECT * FROM threat_types ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Threat Type Registry - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Threat Type Registry</h1>
    <p class="text-gray-600 mb-8">Manage the master list of alert categories used in the Emergency Communication System.</p>

    <!-- Add Form -->
    <div class="bg-white p-6 rounded-lg shadow mb-8">
      <h2 class="text-xl font-semibold mb-4">Add New Threat Type</h2>
      <form id="addForm" class="space-y-4">
        <div>
          <label class="block text-sm font-medium text-gray-700">Name</label>
          <input type="text" name="name" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500">
        </div>
        <div>
          <label class="block text-sm font-medium text-gray-700">Description</label>
          <textarea name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:ring-blue-500 focus:border-blue-500"></textarea>
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Add Threat</button>
      </form>
    </div>

    <!-- Threats Table -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-xl font-semibold mb-4">Threat Categories</h2>
      <table class="min-w-full divide-y divide-gray-200">
        <thead>
          <tr class="bg-gray-50">
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Name</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Description</th>
            <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200" id="threatTable">
          <?php while ($row = $threats->fetch_assoc()): ?>
            <tr data-id="<?= $row['id'] ?>">
              <td class="px-6 py-4 text-sm font-medium text-gray-900"><?= htmlspecialchars($row['name']) ?></td>
              <td class="px-6 py-4 text-sm text-gray-600"><?= htmlspecialchars($row['description']) ?></td>
              <td class="px-6 py-4 text-sm text-right space-x-2">
                <button onclick="editThreat(<?= $row['id'] ?>, '<?= htmlspecialchars($row['name']) ?>', '<?= htmlspecialchars($row['description']) ?>')" class="text-blue-600 hover:text-blue-800">Edit</button>
                <button onclick="deleteThreat(<?= $row['id'] ?>)" class="text-red-600 hover:text-red-800">Delete</button>
              </td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <script>
  // Add threat
  document.getElementById('addForm').addEventListener('submit', function(e) {
      e.preventDefault();
      const formData = new FormData(this);
      formData.append('action', 'add');
      fetch('', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => location.reload());
  });

  // Edit threat (prompt-based for now)
  function editThreat(id, name, description) {
      const newName = prompt("Edit Threat Name:", name);
      if (!newName) return;
      const newDesc = prompt("Edit Description:", description);
      const formData = new FormData();
      formData.append('action', 'edit');
      formData.append('id', id);
      formData.append('name', newName);
      formData.append('description', newDesc);
      fetch('', { method: 'POST', body: formData })
        .then(res => res.json())
        .then(data => location.reload());
  }

  // Delete threat
  function deleteThreat(id) {
      if (!confirm("Are you sure you want to delete this threat type?")) return;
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
