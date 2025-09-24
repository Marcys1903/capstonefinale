<?php
session_start();

// ✅ Only allow Staff
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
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
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle staff triggering follow-up alert
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['rule_id'])) {
    $rule_id = intval($_POST['rule_id']);
    $staff = $_SESSION['username'] ?? "Staff";

    // Log triggered follow-up in DB
    $stmt = $conn->prepare("INSERT INTO triggered_followups (rule_id, triggered_by, triggered_at) VALUES (?, ?, NOW())");
    $stmt->bind_param("is", $rule_id, $staff);
    $stmt->execute();
    $stmt->close();

    $msg = "Follow-up alert triggered successfully!";
}

// Fetch existing escalation rules
$result = $conn->query("SELECT * FROM escalation_rules ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Trigger Follow-up Alerts - Staff</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans antialiased">

<!-- Sidebar -->
<?php include '../../sidebar.php'; ?>

<!-- Main content -->
<div class="flex-1 ml-80 p-10 overflow-y-auto">
  <h1 class="text-3xl font-bold text-gray-800 mb-6">🔔 Trigger Follow-up Alerts</h1>
  <p class="mb-6 text-gray-600">Select a rule to trigger its next action as a follow-up alert.</p>

  <?php if (!empty($msg)): ?>
    <div class="mb-4 p-3 bg-green-100 text-green-800 rounded">
      <?= htmlspecialchars($msg) ?>
    </div>
  <?php endif; ?>

  <!-- Existing Escalation Rules -->
  <div class="bg-white rounded-xl shadow-md p-6">
    <h2 class="text-xl font-semibold mb-4 text-gray-700">📜 Escalation Rules</h2>
    <table class="min-w-full border border-gray-300 rounded-md overflow-hidden">
      <thead class="bg-gray-200">
        <tr>
          <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Level</th>
          <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Trigger</th>
          <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Next Action</th>
          <th class="px-4 py-2 text-center text-sm font-medium text-gray-700">Action</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-gray-200">
        <?php if ($result->num_rows > 0): ?>
          <?php while($row = $result->fetch_assoc()): ?>
            <tr>
              <td class="px-4 py-2 text-gray-800"><?= htmlspecialchars($row['level']); ?></td>
              <td class="px-4 py-2 text-gray-600"><?= htmlspecialchars($row['trigger_condition']); ?></td>
              <td class="px-4 py-2 text-gray-600"><?= htmlspecialchars($row['next_action']); ?></td>
              <td class="px-4 py-2 text-center">
                <form method="POST">
                  <input type="hidden" name="rule_id" value="<?= $row['id'] ?>">
                  <button type="submit" 
                    class="bg-blue-600 text-white px-3 py-1 rounded text-xs hover:bg-blue-700 transition">
                    Trigger
                  </button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        <?php else: ?>
          <tr><td colspan="4" class="text-center py-4 text-gray-500">No escalation rules available.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
</body>
</html>
