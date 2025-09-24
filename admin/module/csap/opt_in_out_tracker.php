<?php
session_start();

// ✅ Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// ✅ Database connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; 
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ✅ Fetch consent logs safely
$sql = "
    SELECT 
        o.id, 
        u.full_name, 
        u.email, 
        o.status, 
        o.changed_at
    FROM optin_logs o
    INNER JOIN users u ON o.user_id = u.id
    ORDER BY o.changed_at DESC
";
$logs = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Opt-In/Opt-Out Tracker</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Opt-In / Opt-Out Tracker</h1>
      <p class="text-gray-600 mb-6">
        Monitor citizen consent changes for notifications. Useful for compliance and auditing.
      </p>

      <!-- Logs Table -->
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-300 rounded-lg">
          <thead class="bg-gray-200">
            <tr>
              <th class="border px-4 py-2 text-left">Citizen</th>
              <th class="border px-4 py-2 text-left">Email</th>
              <th class="border px-4 py-2 text-center">Status</th>
              <th class="border px-4 py-2 text-center">Changed At</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($logs && $logs->num_rows > 0): ?>
              <?php while ($row = $logs->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['full_name']) ?></td>
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['email']) ?></td>
                  <td class="border px-4 py-2 text-center">
                    <?php if ($row['status'] === 'opt_in'): ?>
                      <span class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-sm">Opted In</span>
                    <?php else: ?>
                      <span class="bg-red-100 text-red-800 px-3 py-1 rounded-full text-sm">Opted Out</span>
                    <?php endif; ?>
                  </td>
                  <td class="border px-4 py-2 text-center text-gray-600">
                    <?= date("M d, Y h:i A", strtotime($row['changed_at'])) ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="px-4 py-4 text-center text-gray-500">
                  No consent changes logged yet.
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
