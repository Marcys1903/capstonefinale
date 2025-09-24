<?php
session_start();

// Restrict to Staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; 
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

$staff_id = $_SESSION['user_id'];

// ✅ Fetch All Messages Sent & Received by this staff
$sqlMessages = "
    SELECT 
        m.id,
        m.message,
        m.sender,
        m.created_at,
        s.full_name AS staff_name,
        c.full_name AS citizen_name
    FROM live_chat_messages m
    LEFT JOIN users s ON m.staff_id = s.id
    LEFT JOIN users c ON m.citizen_id = c.id
    WHERE m.staff_id = ?
    ORDER BY m.created_at DESC
";
$stmt = $conn->prepare($sqlMessages);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$allLogs = $stmt->get_result();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Staff Messages</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto space-y-10">

    <!-- All Messages -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Messages (Sent & Received)</h1>
      <div class="overflow-x-auto">
        <table class="w-full border border-gray-300 rounded-lg">
          <thead class="bg-gray-200">
            <tr>
              <th class="border px-4 py-2">Sender</th>
              <th class="border px-4 py-2">Recipient</th>
              <th class="border px-4 py-2">Message</th>
              <th class="border px-4 py-2">Date & Time</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($allLogs->num_rows > 0): ?>
              <?php while ($msg = $allLogs->fetch_assoc()): ?>
                <tr class="hover:bg-gray-50">
                  <td class="border px-4 py-2 text-center">
                    <?= htmlspecialchars($msg['sender'] === 'staff' ? 'You ('.$msg['staff_name'].')' : $msg['citizen_name']) ?>
                  </td>
                  <td class="border px-4 py-2 text-center">
                    <?= htmlspecialchars($msg['sender'] === 'staff' ? $msg['citizen_name'] : 'You ('.$msg['staff_name'].')') ?>
                  </td>
                  <td class="border px-4 py-2"><?= htmlspecialchars($msg['message']) ?></td>
                  <td class="border px-4 py-2 text-center text-gray-600">
                    <?= date("M d, Y h:i A", strtotime($msg['created_at'])) ?>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="4" class="text-center py-4 text-gray-500">No messages found.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </div>
</body>
</html>
