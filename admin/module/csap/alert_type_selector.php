<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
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

// Handle Add Category
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['category_name'], $_POST['description'])) {
    $category_name = trim($_POST['category_name']);
    $description   = trim($_POST['description']);

    $stmt = $conn->prepare("INSERT INTO alert_categories (category_name, description) VALUES (?, ?)");
    $stmt->bind_param("ss", $category_name, $description);
    $stmt->execute();
    $stmt->close();

    header("Location: alert_type_selector.php?success=1");
    exit();
}

// Handle Delete Category
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM alert_categories WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: alert_type_selector.php?deleted=1");
    exit();
}

// Fetch Categories
$categories = $conn->query("SELECT * FROM alert_categories ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Alert Type Selector</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Alert Type Selector</h1>
      <p class="text-gray-600 mb-6">Define and manage available alert categories for the system.</p>

      <!-- Success/Error Alerts -->
      <?php if (isset($_GET['success'])): ?>
        <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">Category added successfully.</div>
      <?php elseif (isset($_GET['deleted'])): ?>
        <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">Category deleted successfully.</div>
      <?php endif; ?>

      <!-- Add Alert Category Form -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Add New Alert Category</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <input type="text" name="category_name" placeholder="Category Name (e.g. Earthquake)" required class="border rounded p-2">
          <input type="text" name="description" placeholder="Description (e.g. Seismic-related alerts)" required class="border rounded p-2">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
            Add Category
          </button>
        </form>
      </div>

      <!-- Categories List -->
      <h2 class="text-lg font-semibold mb-4">Available Alert Categories</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">Category</th>
              <th class="border border-gray-300 px-4 py-2">Description</th>
              <th class="border border-gray-300 px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($categories->num_rows > 0): ?>
              <?php while ($row = $categories->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['category_name']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['description']) ?></td>
                  <td class="border border-gray-300 px-4 py-2 text-center">
                    <a href="?delete=<?= $row['id'] ?>" 
                       onclick="return confirm('Are you sure you want to delete this category?')" 
                       class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">
                       Delete
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="border px-4 py-2 text-center text-gray-500">No alert categories defined yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
