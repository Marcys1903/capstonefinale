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

// ✅ Fetch only messages sent by citizens to this staff
$query = "
    SELECT 
        m.id,
        m.message,
        m.created_at,
        c.full_name AS citizen_name,
        s.full_name AS staff_name
    FROM live_chat_messages m
    LEFT JOIN users s ON m.staff_id = s.id
    LEFT JOIN users c ON m.citizen_id = c.id
    WHERE m.staff_id = ? AND m.sender = 'citizen'
    ORDER BY m.created_at DESC
";

$stmt = $conn->prepare($query);
$stmt->bind_param("i", $staff_id);
$stmt->execute();
$result = $stmt->get_result();

$responses = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $responses[] = $row;
    }
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Citizen Response Analysis</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    function filterResponses() {
      const input = document.getElementById("searchInput").value.toLowerCase();
      const rows = document.querySelectorAll("#responseTable tbody tr");
      rows.forEach(row => {
        row.style.display = row.textContent.toLowerCase().includes(input) ? "" : "none";
      });
    }
  </script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Citizen Response Analysis</h1>
    <p class="text-gray-600 mb-6">
      Review and analyze messages received from citizens.
    </p>

    <!-- Search & Print -->
    <div class="mb-4 flex justify-between items-center">
      <input 
        type="text" id="searchInput" onkeyup="filterResponses()"
        placeholder="Search responses..." 
        class="px-4 py-2 w-1/3 border rounded-lg focus:ring focus:ring-blue-400"
      >
      <button onclick="window.print()" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg shadow">
        Print Responses
      </button>
    </div>

    <!-- Responses Table -->
    <div class="bg-white shadow-lg rounded-lg overflow-hidden">
      <table id="responseTable" class="w-full text-left border-collapse">
        <thead class="bg-gray-800 text-white">
          <tr>
            <th class="p-3">Citizen</th>
            <th class="p-3">Message</th>
            <th class="p-3">Received At</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!empty($responses)) : ?>
            <?php foreach ($responses as $res) : ?>
              <tr class="border-b hover:bg-gray-50">
                <td class="p-3"><?php echo htmlspecialchars($res['citizen_name']); ?></td>
                <td class="p-3"><?php echo htmlspecialchars($res['message']); ?></td>
                <td class="p-3 text-sm text-gray-600"><?php echo htmlspecialchars($res['created_at']); ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else : ?>
            <tr>
              <td colspan="3" class="p-4 text-center text-gray-500">No citizen responses available.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
