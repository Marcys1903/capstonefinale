<?php
session_start();

// ✅ Only allow admin access
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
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
    die("Database Connection Failed: " . $conn->connect_error);
}

// ==================== Barangays List ====================
$barangays = [
    "Bagbag", "Capri", "Fairview", "Gulod", "Greater Lagro",
    "Batasan", "Bagong Silangan", "Payatas", "Commonwealth", "Holy Spirit"
];

// ==================== Handle Selection ====================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['selected_barangays'])) {
        $_SESSION['selected_regions'] = $_POST['selected_barangays'];
    } elseif (isset($_POST['remove_barangay'])) {
        $toRemove = $_POST['remove_barangay'];
        if (!empty($_SESSION['selected_regions'])) {
            $_SESSION['selected_regions'] = array_diff($_SESSION['selected_regions'], [$toRemove]);
        }
    } elseif (isset($_POST['clear_all'])) {
        unset($_SESSION['selected_regions']);
    }
}

// Get currently selected barangays
$selectedBarangays = $_SESSION['selected_regions'] ?? [];

// ==================== Coordinates ====================
$barangayCoords = [
    "Bagbag"          => [14.7105, 121.0440],
    "Capri"           => [14.6998, 121.0723],
    "Fairview"        => [14.7382, 121.0583],
    "Gulod"           => [14.7170, 121.0860],
    "Greater Lagro"   => [14.7300, 121.0920],
    "Batasan"         => [14.6761, 121.0963],
    "Bagong Silangan" => [14.7083, 121.1262],
    "Payatas"         => [14.7060, 121.1048],
    "Commonwealth"    => [14.6833, 121.0833],
    "Holy Spirit"     => [14.6930, 121.0925]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Barangay Targeting - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    #map { height: 400px; width: 100%; border-radius: 0.5rem; }
  </style>
  <link rel="stylesheet" href="https://unpkg.com/leaflet/dist/leaflet.css"/>
  <script src="https://unpkg.com/leaflet/dist/leaflet.js"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-3xl font-bold text-gray-800 mb-6">Barangay Targeting (Admin)</h1>
    <p class="text-gray-600 mb-6">Select barangays to mark on the map. You can also remove them after confirmation.</p>

    <!-- Map -->
    <div class="bg-white p-6 rounded-lg shadow mb-8">
      <h2 class="text-xl font-semibold mb-4">Barangay Map</h2>
      <div id="map"></div>
    </div>

    <!-- Barangay Selection -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-xl font-semibold mb-4">Available Barangays</h2>
      <form method="POST">
        <table class="w-full border-collapse border border-gray-300 mb-4">
          <thead class="bg-gray-100">
            <tr>
              <th class="border px-4 py-2 text-left">Select</th>
              <th class="border px-4 py-2 text-left">Barangay</th>
              <th class="border px-4 py-2 text-left">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($barangays as $b): ?>
              <tr>
                <td class="border px-4 py-2">
                  <input type="checkbox" name="selected_barangays[]" value="<?= $b; ?>" 
                    <?= in_array($b, $selectedBarangays) ? "checked" : ""; ?>>
                </td>
                <td class="border px-4 py-2"><?= $b; ?></td>
                <td class="border px-4 py-2">
                  <?php if (in_array($b, $selectedBarangays)): ?>
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="remove_barangay" value="<?= $b; ?>">
                      <button type="submit" class="bg-red-600 text-white px-3 py-1 rounded hover:bg-red-700">
                        Remove
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-gray-400">Not Selected</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div class="flex space-x-2">
          <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded hover:bg-blue-700">
            Confirm Selection
          </button>
          <button type="submit" name="clear_all" value="1" class="bg-gray-600 text-white px-4 py-2 rounded hover:bg-gray-700">
            Clear All
          </button>
        </div>
      </form>
    </div>
  </div>

  <script>
    var map = L.map('map').setView([14.6760, 121.0437], 12); // QC center

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap'
    }).addTo(map);

    // Add markers for selected barangays
    var barangayCoords = <?php echo json_encode($barangayCoords); ?>;
    var selectedBarangays = <?php echo json_encode($selectedBarangays); ?>;

    selectedBarangays.forEach(function(b) {
      if (barangayCoords[b]) {
        L.marker(barangayCoords[b]).addTo(map).bindPopup("<b>" + b + "</b>");
      }
    });
  </script>
</body>
</html>
