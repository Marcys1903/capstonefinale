<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// Database Connection
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // adjust if needed
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle Add Rule
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['zone_name'], $_POST['latitude'], $_POST['longitude'], $_POST['radius'])) {
    $zone_name  = trim($_POST['zone_name']);
    $latitude   = floatval($_POST['latitude']);
    $longitude  = floatval($_POST['longitude']);
    $radius     = floatval($_POST['radius']);

    $stmt = $conn->prepare("INSERT INTO geo_fencing_rules (zone_name, latitude, longitude, radius_km) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sddi", $zone_name, $latitude, $longitude, $radius);
    $stmt->execute();
    $stmt->close();

    header("Location: location_based_subscription.php?success=1");
    exit();
}

// Handle Delete Rule
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM geo_fencing_rules WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: location_based_subscription.php?deleted=1");
    exit();
}

// Fetch Rules
$rules = $conn->query("SELECT * FROM geo_fencing_rules ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Location-Based Subscription</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">Location-Based Subscription</h1>
      <p class="text-gray-600 mb-6">Define geo-fencing rules for targeted alerts based on location.</p>

      <!-- Add Geo-Fence Rule Form -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Add Geo-Fence Rule</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <input type="text" name="zone_name" placeholder="Zone Name (e.g. Manila CBD)" required class="border rounded p-2">
          <input type="number" step="any" name="latitude" placeholder="Latitude" required class="border rounded p-2">
          <input type="number" step="any" name="longitude" placeholder="Longitude" required class="border rounded p-2">
          <input type="number" step="any" name="radius" placeholder="Radius (km)" required class="border rounded p-2">
          <div class="md:col-span-4">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
              Add Rule
            </button>
          </div>
        </form>
      </div>

      <!-- Rules List -->
      <h2 class="text-lg font-semibold mb-4">Geo-Fencing Rules</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border px-4 py-2">Zone</th>
              <th class="border px-4 py-2">Latitude</th>
              <th class="border px-4 py-2">Longitude</th>
              <th class="border px-4 py-2">Radius (km)</th>
              <th class="border px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($rules && $rules->num_rows > 0): ?>
              <?php while ($row = $rules->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['zone_name']) ?></td>
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['latitude']) ?></td>
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['longitude']) ?></td>
                  <td class="border px-4 py-2"><?= htmlspecialchars($row['radius_km']) ?></td>
                  <td class="border px-4 py-2 text-center">
                    <a href="?delete=<?= $row['id'] ?>" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Delete</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="border px-4 py-2 text-center text-gray-500">No geo-fencing rules defined yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
