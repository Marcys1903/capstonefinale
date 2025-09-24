<?php
session_start();

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("❌ Database Connection Failed: " . $conn->connect_error);
}

// ==================== ROLE CHECK (Citizen only) ====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../../auth/login.php");
    exit();
}

$citizen_id = $_SESSION['user_id'] ?? 0;
if ($citizen_id <= 0) {
    die("Invalid user session.");
}

$message = "";

// ==================== HANDLE FORM SUBMIT ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['categories'])) {
    $selected = $_POST['categories']; // array of category IDs

    // Clear old preferences
    $conn->query("DELETE FROM citizen_alert_preferences WHERE citizen_id = " . intval($citizen_id));

    // Insert new preferences
    $stmt = $conn->prepare("INSERT INTO citizen_alert_preferences (citizen_id, category_id) VALUES (?, ?)");
    foreach ($selected as $catId) {
        $stmt->bind_param("ii", $citizen_id, $catId);
        $stmt->execute();
    }
    $stmt->close();

    $message = "✅ Alert preferences updated successfully.";
}

// ==================== FETCH ALL CATEGORIES ====================
$categories = [];
$res = $conn->query("SELECT id, category_name, description, severity_level FROM alert_categories ORDER BY category_name ASC");
while ($row = $res->fetch_assoc()) {
    $categories[] = $row;
}

// ==================== FETCH CITIZEN'S SELECTED CATEGORIES ====================
$selectedCategories = [];
$res2 = $conn->query("SELECT category_id FROM citizen_alert_preferences WHERE citizen_id = " . intval($citizen_id));
while ($row = $res2->fetch_assoc()) {
    $selectedCategories[] = $row['category_id'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Alert Type Selector</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 ml-8 p-10">
    <h1 class="text-2xl font-bold mb-6"> Choose Alert Categories</h1>

    <!-- Flash Message -->
    <?php if (!empty($message)): ?>
      <div class="mb-4 p-3 rounded-lg <?= str_contains($message, '') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Category Form -->
    <div class="bg-white rounded-2xl shadow p-6 max-w-3xl">
      <form method="POST" class="space-y-4">
        <p class="text-sm text-gray-600 mb-4">Select the types of alerts you want to receive:</p>
        
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <?php foreach ($categories as $cat): ?>
            <label class="flex items-start space-x-3 border p-4 rounded-lg hover:bg-gray-50">
              <input type="checkbox" name="categories[]" value="<?= $cat['id'] ?>"
                     <?= in_array($cat['id'], $selectedCategories) ? 'checked' : '' ?>
                     class="mt-1 w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
              
              <div>
                <span class="block font-semibold text-gray-800"><?= htmlspecialchars($cat['category_name']) ?></span>
                <span class="block text-sm text-gray-600"><?= htmlspecialchars($cat['description']) ?></span>
                <span class="inline-block mt-1 px-2 py-1 text-xs rounded-full
                  <?php
                    switch ($cat['severity_level']) {
                      case 'low': echo 'bg-green-100 text-green-800'; break;
                      case 'medium': echo 'bg-yellow-100 text-yellow-800'; break;
                      case 'high': echo 'bg-orange-100 text-orange-800'; break;
                      case 'critical': echo 'bg-red-100 text-red-800'; break;
                    }
                  ?>">
                  <?= ucfirst($cat['severity_level']) ?>
                </span>
              </div>
            </label>
          <?php endforeach; ?>
        </div>

        <button type="submit"
                class="mt-6 bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
          Save Preferences
        </button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
