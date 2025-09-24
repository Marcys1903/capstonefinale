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

// ✅ Only allow citizens
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

$user_id = $_SESSION['user_id'];
$message = "";

// ✅ Handle Opt-In/Opt-Out Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $consent_status = $_POST['consent_status'] ?? 'opt_in';

    // Check if record exists
    $check = $conn->prepare("SELECT id FROM subscriptions WHERE user_id=?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // Update
        $stmt = $conn->prepare("UPDATE subscriptions 
                                SET consent_status=?, updated_at=NOW() 
                                WHERE user_id=?");
        $stmt->bind_param("si", $consent_status, $user_id);
    } else {
        // Insert new
        $stmt = $conn->prepare("INSERT INTO subscriptions (user_id, consent_status, updated_at) 
                                VALUES (?, ?, NOW())");
        $stmt->bind_param("is", $user_id, $consent_status);
    }

    if ($stmt->execute()) {
        $message = "Your consent status has been updated.";

        // ✅ Log change in history
        $history = $conn->prepare("INSERT INTO consent_history (user_id, consent_status) VALUES (?, ?)");
        $history->bind_param("is", $user_id, $consent_status);
        $history->execute();
        $history->close();
    } else {
        $message = "Failed to update consent.";
    }
}

// ✅ Load Current Consent
$stmt = $conn->prepare("SELECT consent_status, updated_at FROM subscriptions WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$prefs = $stmt->get_result()->fetch_assoc();

$current_consent = $prefs['consent_status'] ?? 'opt_in';
$last_updated    = $prefs['updated_at'] ?? null;

// ✅ Load Consent History
$history_stmt = $conn->prepare("SELECT consent_status, changed_at 
                                FROM consent_history 
                                WHERE user_id=? 
                                ORDER BY changed_at DESC 
                                LIMIT 10");
$history_stmt->bind_param("i", $user_id);
$history_stmt->execute();
$history_result = $history_stmt->get_result();
$history = $history_result->fetch_all(MYSQLI_ASSOC);
$history_stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Opt-In / Opt-Out Tracker</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-6 ml-12  space-y-8">

    <!-- Page Title -->
    <h1 class="text-2xl font-bold text-gray-800">Manage Consent & Subscriptions</h1>
    <p class="text-sm text-gray-600">Control whether you want to receive emergency alerts and notifications.</p>

    <!-- Flash Message -->
    <?php if (!empty($message)): ?>
      <div class="mb-4 p-3 rounded-lg text-center 
        <?= str_contains($message, 'updated') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Consent Form -->
    <div class="bg-white rounded-2xl shadow p-6">
      <form method="POST" class="space-y-6">

        <div class="flex items-center space-x-3">
          <input type="radio" id="opt_in" name="consent_status" value="opt_in"
                 <?= $current_consent === 'opt_in' ? 'checked' : '' ?>
                 class="w-5 h-5 text-green-600 focus:ring-2 focus:ring-green-400">
          <label for="opt_in" class="text-gray-700 font-medium">Opt-In to Alerts & Notifications</label>
        </div>

        <div class="flex items-center space-x-3">
          <input type="radio" id="opt_out" name="consent_status" value="opt_out"
                 <?= $current_consent === 'opt_out' ? 'checked' : '' ?>
                 class="w-5 h-5 text-red-600 focus:ring-2 focus:ring-red-400">
          <label for="opt_out" class="text-gray-700 font-medium">Opt-Out (Stop Receiving Alerts)</label>
        </div>

        <button type="submit"
          class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition">
          Save Consent
        </button>
      </form>
    </div>

    <!-- Current Consent Summary -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-3">Current Consent Status</h2>
      <table class="w-full border border-gray-200 text-sm rounded-lg overflow-hidden">
        <tr class="bg-gray-50">
          <td class="px-4 py-2 font-medium text-gray-600">Status</td>
          <td class="px-4 py-2"><?= ucfirst($current_consent) ?></td>
        </tr>
        <tr>
          <td class="px-4 py-2 font-medium text-gray-600">Last Updated</td>
          <td class="px-4 py-2"><?= $last_updated ? date("M d, Y g:i A", strtotime($last_updated)) : "Never" ?></td>
        </tr>
      </table>
    </div>

    <!-- Consent History -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h2 class="text-lg font-semibold text-gray-800 mb-3">Consent Change History</h2>
      <?php if ($history): ?>
        <table class="w-full border border-gray-200 text-sm rounded-lg overflow-hidden">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-3 py-2 text-left">Consent Status</th>
              <th class="px-3 py-2 text-left">Changed At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td class="px-3 py-2"><?= ucfirst($h['consent_status']) ?></td>
                <td class="px-3 py-2 text-gray-500"><?= date("M d, Y g:i A", strtotime($h['changed_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php else: ?>
        <p class="text-gray-500 text-sm">No history available.</p>
      <?php endif; ?>
    </div>

  </div>
</div>
</body>
</html>
