<?php
session_start();

// Only allow admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Database connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; 
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("DB Connection failed: " . $conn->connect_error);
}

// Handle Add Translation Service
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['addService'])) {
    $serviceName    = trim($_POST['serviceName']);
    $apiEndpoint    = trim($_POST['apiEndpoint']);
    $supportedLangs = trim($_POST['supportedLangs']);

    if (!empty($serviceName) && !empty($apiEndpoint) && !empty($supportedLangs)) {
        $stmt = $conn->prepare("INSERT INTO translation_services (service_name, api_endpoint, supported_langs) VALUES (?, ?, ?)");
        if (!$stmt) {
            die("SQL Prepare failed: " . $conn->error);
        }
        $stmt->bind_param("sss", $serviceName, $apiEndpoint, $supportedLangs);

        if ($stmt->execute()) {
            header("Location: language_translation_engine.php?success=1");
            exit();
        } else {
            die("Insert failed: " . $stmt->error);
        }
    } else {
        echo "<p style='color:red;'>All fields are required.</p>";
    }
}

// Fetch Services
$services = $conn->query("SELECT * FROM translation_services ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Language Translation Engine</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold mb-6">Language Translation Engine</h1>

      <!-- Add Service Form -->
      <form method="POST" class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Add Translation Service</h2>
        
        <div class="mb-4">
          <label class="block text-gray-700">Service Name</label>
          <input type="text" name="serviceName" required class="w-full border p-2 rounded">
        </div>

        <div class="mb-4">
          <label class="block text-gray-700">API Endpoint</label>
          <input type="url" name="apiEndpoint" required class="w-full border p-2 rounded">
        </div>

        <div class="mb-4">
          <label class="block text-gray-700">Supported Languages (comma-separated)</label>
          <input type="text" name="supportedLangs" placeholder="en, es, fr, zh" required class="w-full border p-2 rounded">
        </div>

        <button type="submit" name="addService" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">
          Add Service
        </button>
      </form>

      <!-- Existing Services -->
      <h2 class="text-lg font-semibold mb-4">Available Translation Services</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">ID</th>
              <th class="border border-gray-300 px-4 py-2">Service Name</th>
              <th class="border border-gray-300 px-4 py-2">API Endpoint</th>
              <th class="border border-gray-300 px-4 py-2">Supported Languages</th>
              <th class="border border-gray-300 px-4 py-2">Created At</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($services && $services->num_rows > 0): ?>
              <?php while ($row = $services->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2"><?= $row['id'] ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['service_name']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['api_endpoint']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['supported_langs']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= $row['created_at'] ?></td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr><td colspan="5" class="text-center text-gray-500 py-4">No services yet.</td></tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</body>
</html>
