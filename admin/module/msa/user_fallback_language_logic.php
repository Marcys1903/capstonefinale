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

// Handle Add/Update Fallback Rule
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['primary_lang'], $_POST['fallback_lang'])) {
    $primary = trim($_POST['primary_lang']);
    $fallback = trim($_POST['fallback_lang']);

    if ($primary !== "" && $fallback !== "" && $primary !== $fallback) {
        // Check if rule exists
        $check = $conn->prepare("SELECT id FROM fallback_rules WHERE primary_lang=?");
        $check->bind_param("s", $primary);
        $check->execute();
        $result = $check->get_result();
        $check->close();

        if ($result->num_rows > 0) {
            // Update existing rule
            $stmt = $conn->prepare("UPDATE fallback_rules SET fallback_lang=? WHERE primary_lang=?");
            $stmt->bind_param("ss", $fallback, $primary);
        } else {
            // Insert new rule
            $stmt = $conn->prepare("INSERT INTO fallback_rules (primary_lang, fallback_lang) VALUES (?, ?)");
            $stmt->bind_param("ss", $primary, $fallback);
        }
        $stmt->execute();
        $stmt->close();
    }

    header("Location: user_fallback_language_logic.php?updated=1");
    exit();
}

// Handle Delete Rule
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM fallback_rules WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: user_fallback_language_logic.php?deleted=1");
    exit();
}

// Fetch Existing Fallback Rules
$rules = $conn->query("SELECT * FROM fallback_rules ORDER BY id ASC");

// Supported Languages
$languages = ["English", "Filipino", "Japanese", "Spanish", "French", "German"];
?>


<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Fallback Language Logic</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold mb-6">User Fallback Language Logic</h1>
      <p class="text-gray-600 mb-6">Configure fallback behavior if a preferred language is unavailable.</p>

      <!-- Add / Update Fallback Rule -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Add or Update Fallback Rule</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">
          <div>
            <label class="block text-sm font-medium mb-1">Primary Language</label>
            <select name="primary_lang" class="border rounded p-2 w-full" required>
              <option value="">Select</option>
              <?php foreach ($languages as $lang): ?>
                <option value="<?= htmlspecialchars($lang) ?>"><?= htmlspecialchars($lang) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div>
            <label class="block text-sm font-medium mb-1">Fallback Language</label>
            <select name="fallback_lang" class="border rounded p-2 w-full" required>
              <option value="">Select</option>
              <?php foreach ($languages as $lang): ?>
                <option value="<?= htmlspecialchars($lang) ?>"><?= htmlspecialchars($lang) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="flex items-end">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg w-full">
              Save Rule
            </button>
          </div>
        </form>
      </div>

      <!-- Existing Rules -->
      <h2 class="text-lg font-semibold mb-4">Existing Fallback Rules</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">Primary Language</th>
              <th class="border border-gray-300 px-4 py-2">Fallback Language</th>
              <th class="border border-gray-300 px-4 py-2">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rules->num_rows > 0): ?>
              <?php while ($row = $rules->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['primary_lang']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['fallback_lang']) ?></td>
                  <td class="border border-gray-300 px-4 py-2 text-center">
                    <a href="?delete=<?= $row['id'] ?>" 
                       onclick="return confirm('Are you sure you want to delete this rule?')" 
                       class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">
                      Delete
                    </a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="3" class="border px-4 py-2 text-center text-gray-500">No fallback rules defined.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</body>
</html>
