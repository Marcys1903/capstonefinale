<?php
// live_chat_console.php
session_start();

// DB Connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$port = 3306;
$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Role Check (Admin only)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../auth/login.php");
    exit();
}

// Initialize message
$message = "";

// Fetch Staff List
$staffList = [];
$resultStaff = $conn->query("SELECT id, full_name FROM users WHERE role = 'staff'");
if ($resultStaff && $resultStaff->num_rows > 0) {
    while ($row = $resultStaff->fetch_assoc()) {
        $staffList[] = $row;
    }
}

// Handle Add Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_staff'])) {
    $staff_id = intval($_POST['staff_id']);
    $escalation = trim($_POST['escalation']);

    if ($staff_id > 0 && !empty($escalation)) {
        $stmt = $conn->prepare("INSERT INTO live_chat_assignments (staff_id, escalation) VALUES (?, ?)");
        $stmt->bind_param("is", $staff_id, $escalation);
        if ($stmt->execute()) {
            $message = "Staff successfully assigned.";
        } else {
            $message = "Failed to assign staff.";
        }
        $stmt->close();
    }
}

// Handle Delete Assignment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_assignment'])) {
    $id = intval($_POST['delete_assignment']);
    $stmt = $conn->prepare("DELETE FROM live_chat_assignments WHERE id = ?");
    $stmt->bind_param("i", $id);
    if ($stmt->execute()) {
        $message = "Assignment removed.";
    } else {
        $message = "Failed to remove assignment.";
    }
    $stmt->close();
}

// Fetch Assignments
$assignments = [];
$sql = "
    SELECT a.id, u.full_name, a.escalation
    FROM live_chat_assignments a
    JOIN users u ON a.staff_id = u.id
    ORDER BY a.id DESC
";
$resultAssign = $conn->query($sql);
if ($resultAssign && $resultAssign->num_rows > 0) {
    while ($row = $resultAssign->fetch_assoc()) {
        $assignments[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Live Chat Console</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
  <div class="p-6">
    <div class="flex min-h-screen">
      <!-- Sidebar -->
      <div class="w-64 bg-gray-900 text-white">
        <?php include '../../sidebar.php'; ?>
      </div>

      <!-- Main Content -->
      <div class="flex-1 ml-8 p-10 overflow-y-auto">
        <h1 class="text-2xl font-bold mb-6">Live Chat Console</h1>

        <!-- Flash Message -->
        <?php if (!empty($message)): ?>
          <div class="mb-4 p-3 rounded-lg 
                      <?= str_contains($message, 'successfully') || str_contains($message, 'removed') 
                            ? 'bg-green-100 text-green-700' 
                            : 'bg-red-100 text-red-700' ?>">
            <?= htmlspecialchars($message) ?>
          </div>
        <?php endif; ?>

        <!-- Add Assignment Form -->
        <div class="bg-white rounded-2xl shadow p-6 mb-6">
          <h2 class="text-lg font-semibold mb-4">Assign Staff and Escalation</h2>
          <form method="POST" class="space-y-4">
            <div>
              <label class="block text-sm font-medium mb-1">Select Staff</label>
              <select name="staff_id" required
                      class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
                <option value="">-- Choose Staff --</option>
                <?php foreach ($staffList as $staff): ?>
                  <option value="<?= $staff['id'] ?>"><?= htmlspecialchars($staff['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium mb-1">Escalation Protocol</label>
              <select name="escalation" required
                      class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
                <option value="">-- Select Escalation --</option>
                <option value="Escalate to Admin">Escalate to Admin</option>
                <option value="Escalate to Senior Staff">Escalate to Senior Staff</option>
                <option value="Escalate to Another Team">Escalate to Another Team</option>
              </select>
            </div>
            <button type="submit" name="assign_staff"
                    class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
              Save Assignment
            </button>
          </form>
        </div>

        <!-- Assignments Table -->
        <div class="bg-white rounded-2xl shadow p-6">
          <h2 class="text-lg font-semibold mb-4">Staff Assignments</h2>
          <table class="w-full border-collapse">
            <thead>
              <tr class="bg-gray-100 text-left">
                <th class="p-3 border-b">ID</th>
                <th class="p-3 border-b">Staff Name</th>
                <th class="p-3 border-b">Escalation Protocol</th>
                <th class="p-3 border-b">Manage</th>
              </tr>
            </thead>
            <tbody>
              <?php if (count($assignments) > 0): ?>
                <?php foreach ($assignments as $a): ?>
                  <tr class="hover:bg-gray-50">
                    <td class="p-3 border-b"><?= htmlspecialchars($a['id']) ?></td>
                    <td class="p-3 border-b"><?= htmlspecialchars($a['full_name']) ?></td>
                    <td class="p-3 border-b"><?= htmlspecialchars($a['escalation']) ?></td>
                    <td class="p-3 border-b">
                      <form method="POST" onsubmit="return confirm('Remove this assignment?');">
                        <input type="hidden" name="delete_assignment" value="<?= $a['id'] ?>">
                        <button type="submit" class="text-red-600 hover:underline">Delete</button>
                      </form>
                    </td>
                  </tr>
                <?php endforeach; ?>
              <?php else: ?>
                <tr>
                  <td colspan="4" class="p-3 text-center text-gray-500">No staff assigned yet.</td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</body>
</html>
