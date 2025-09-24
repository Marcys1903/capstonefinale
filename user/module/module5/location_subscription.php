<?php
session_start();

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

// ✅ Only logged in citizens
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// ✅ Barangay options (static list, DB can be used instead if needed)
$barangays = ["Batasan","Payatas","Commonwealth","Holy Spirit","Bagong Silangan"];

// ✅ Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $barangay = $_POST['barangay'] ?? null;
    $sms = isset($_POST['sms_alerts']) ? 1 : 0;
    $email = isset($_POST['email_alerts']) ? 1 : 0;

    if ($barangay) {
        // Check if subscription exists
        $check = $conn->prepare("SELECT id FROM subscriptions WHERE user_id=? AND barangay=?");
        $check->bind_param("is", $user_id, $barangay);
        $check->execute();
        $result = $check->get_result();

        if ($result->num_rows > 0) {
            // Update existing
            $stmt = $conn->prepare("UPDATE subscriptions 
                SET sms_alerts=?, email_alerts=?, updated_at=NOW() 
                WHERE user_id=? AND barangay=?");
            $stmt->bind_param("iiis", $sms, $email, $user_id, $barangay);
        } else {
            // Insert new
            $stmt = $conn->prepare("INSERT INTO subscriptions (user_id, barangay, sms_alerts, email_alerts, updated_at) 
                VALUES (?, ?, ?, ?, NOW())");
            $stmt->bind_param("isii", $user_id, $barangay, $sms, $email);
        }

        if ($stmt->execute()) {
            $message = "Subscriptions updated for <b>" . htmlspecialchars($barangay) . "</b>";
        } else {
            $message = "Failed to update subscription: " . $conn->error;
        }
    }
}

// ✅ Load current subscriptions for this user
$stmt = $conn->prepare("SELECT barangay, sms_alerts, email_alerts, updated_at 
                        FROM subscriptions WHERE user_id=? ORDER BY updated_at DESC");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$subs = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Location-Based Subscription</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-10 ml-8">
    <h1 class="text-2xl font-bold text-gray-800 mb-6">Location-Based Subscriptions</h1>

    <!-- Flash Message -->
    <?php if ($message): ?>
      <div class="mb-4 p-3 rounded-lg text-center 
        <?= str_contains($message, 'updated') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= $message ?>
      </div>
    <?php endif; ?>

    <!-- Subscription Form -->
    <div class="bg-white shadow rounded-xl p-6 mb-8">
      <form method="POST" class="space-y-6">
        <!-- Barangay -->
        <div>
          <label for="barangay" class="block text-sm font-medium text-gray-700">Choose Barangay:</label>
          <select name="barangay" id="barangay" required
                  class="w-full border-gray-300 rounded-lg p-2 focus:ring-2 focus:ring-blue-500">
            <option value="">-- Select Barangay --</option>
            <?php foreach ($barangays as $b): ?>
              <option value="<?= $b ?>"><?= $b ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Alert Options -->
        <div class="flex items-center space-x-3">
          <input type="checkbox" id="sms_alerts" name="sms_alerts" value="1"
                 class="w-5 h-5 text-blue-600 rounded focus:ring-2 focus:ring-blue-400">
          <label for="sms_alerts" class="text-gray-700 font-medium">Receive SMS Alerts</label>
        </div>
        <div class="flex items-center space-x-3">
          <input type="checkbox" id="email_alerts" name="email_alerts" value="1"
                 class="w-5 h-5 text-blue-600 rounded focus:ring-2 focus:ring-blue-400">
          <label for="email_alerts" class="text-gray-700 font-medium">Receive Email Alerts</label>
        </div>

        <button type="submit"
          class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition">
          Save Subscription
        </button>
      </form>
    </div>

    <!-- Current Subscriptions -->
    <h2 class="text-xl font-semibold text-gray-800 mb-4">Your Current Subscriptions</h2>
    <div class="bg-white shadow rounded-xl p-6">
      <table class="w-full border-collapse border border-gray-300 text-sm">
        <thead>
          <tr class="bg-gray-200">
            <th class="border border-gray-300 p-2 text-left">Barangay</th>
            <th class="border border-gray-300 p-2 text-center">SMS Alerts</th>
            <th class="border border-gray-300 p-2 text-center">Email Alerts</th>
            <th class="border border-gray-300 p-2 text-center">Last Updated</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($subs): ?>
            <?php foreach ($subs as $row): ?>
              <tr>
                <td class="border border-gray-300 p-2"><?= htmlspecialchars($row['barangay']) ?></td>
                <td class="border border-gray-300 p-2 text-center"><?= $row['sms_alerts'] ? "Yes" : "No" ?></td>
                <td class="border border-gray-300 p-2 text-center"><?= $row['email_alerts'] ? "Yes" : "No" ?></td>
                <td class="border border-gray-300 p-2 text-center"><?= date("M d, Y g:i A", strtotime($row['updated_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php else: ?>
            <tr>
              <td colspan="4" class="text-center p-4 text-gray-500">No subscriptions yet.</td>
            </tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
</body>
</html>
