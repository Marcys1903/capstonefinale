<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
    exit();
}

// Database connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// Handle Add Rule
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['rule_name'], $_POST['rule_type'], $_POST['rule_value'])) {
    $rule_name  = $conn->real_escape_string($_POST['rule_name']);
    $rule_type  = $conn->real_escape_string($_POST['rule_type']);
    $rule_value = $conn->real_escape_string($_POST['rule_value']);

    $stmt = $conn->prepare("INSERT INTO validation_rules (rule_name, rule_type, rule_value) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $rule_name, $rule_type, $rule_value);
    $stmt->execute();
    $stmt->close();

    header("Location: data_validation_n_filtering.php"); 
    exit;
}

// Handle Delete Rule (AJAX)
if (isset($_GET['action']) && $_GET['action'] === "delete" && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    $stmt = $conn->prepare("DELETE FROM validation_rules WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    echo json_encode(["message" => "Validation rule deleted successfully."]);
    exit;
}

// Fetch Rules
$rules = $conn->query("SELECT * FROM validation_rules ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Data Validation & Filtering</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold text-gray-800 mb-6">Data Validation & Filtering</h1>

      <!-- Add New Rule -->
      <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <input type="text" name="rule_name" placeholder="Rule Name (e.g. Rainfall Threshold)" required
               class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-blue-500">

        <select name="rule_type" required
                class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-green-500">
          <option value="">Select Rule Type</option>
          <option value="Threshold">Threshold</option>
          <option value="Keyword">Keyword</option>
          <option value="Regex">Regex</option>
          <option value="Range">Range</option>
        </select>

        <input type="text" name="rule_value" placeholder="Rule Value (e.g. >100mm)" required
               class="border rounded-lg px-3 py-2 focus:ring-2 focus:ring-purple-500">

        <button type="submit" 
                class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
          Add Rule
        </button>
      </form>

      <!-- Rules List -->
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-200 rounded-lg">
          <thead class="bg-gray-100">
            <tr>
              <th class="px-4 py-2 text-left">Rule Name</th>
              <th class="px-4 py-2 text-left">Type</th>
              <th class="px-4 py-2 text-left">Value</th>
              <th class="px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rules && $rules->num_rows > 0): ?>
              <?php while($row = $rules->fetch_assoc()): ?>
                <tr class="border-t hover:bg-gray-50">
                  <td class="px-4 py-2"><?= htmlspecialchars($row['rule_name']); ?></td>
                  <td class="px-4 py-2"><?= htmlspecialchars($row['rule_type']); ?></td>
                  <td class="px-4 py-2"><?= htmlspecialchars($row['rule_value']); ?></td>
                  <td class="px-4 py-2 text-center">
                    <button onclick="deleteRule(<?= $row['id']; ?>)" 
                            class="bg-red-600 text-white px-3 py-1 rounded-lg hover:bg-red-700 text-sm">
                      Delete
                    </button>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="px-4 py-3 text-center text-gray-500">No validation rules set yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <script>
    function deleteRule(id) {
      if (!confirm("Are you sure you want to delete this rule?")) return;
      fetch(`data_validation_n_filtering.php?action=delete&id=${id}`)
        .then(res => res.json())
        .then(data => {
          alert(data.message);
          location.reload();
        });
    }
  </script>
</body>
</html>
