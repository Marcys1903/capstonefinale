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

// ✅ Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sms_alerts   = ($_POST['sms_alerts']   ?? "0") === "1" ? 1 : 0;
    $email_alerts = ($_POST['email_alerts'] ?? "0") === "1" ? 1 : 0;
    $web_portal   = ($_POST['web_portal']   ?? "0") === "1" ? 1 : 0;

    // Check if subscription record exists
    $check = $conn->prepare("SELECT id FROM subscriptions WHERE user_id=?");
    $check->bind_param("i", $user_id);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows > 0) {
        // Update existing record
        $stmt = $conn->prepare("UPDATE subscriptions 
                                SET sms_alerts=?, email_alerts=?, app_push=?, updated_at=NOW() 
                                WHERE user_id=?");
        $stmt->bind_param("iiii", $sms_alerts, $email_alerts, $web_portal, $user_id);
    } else {
        // Insert new record
        $stmt = $conn->prepare("INSERT INTO subscriptions (user_id, sms_alerts, email_alerts, app_push, updated_at) 
                                VALUES (?, ?, ?, ?, NOW())");
        $stmt->bind_param("iiii", $user_id, $sms_alerts, $email_alerts, $web_portal);
    }

    if ($stmt->execute()) {
        $message = "Preferences saved successfully!";

        // ✅ Log into history
        $history = $conn->prepare("INSERT INTO subscription_history (user_id, sms_alerts, email_alerts, web_portal) 
                                   VALUES (?, ?, ?, ?)");
        $history->bind_param("iiii", $user_id, $sms_alerts, $email_alerts, $web_portal);
        $history->execute();
        $history->close();

    } else {
        $message = "Failed to save preferences: " . $conn->error;
    }
    $stmt->close();
}

// ✅ Load current preferences
$stmt = $conn->prepare("SELECT sms_alerts, email_alerts, app_push, updated_at 
                        FROM subscriptions WHERE user_id=? LIMIT 1");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$prefs = $stmt->get_result()->fetch_assoc();

$current_sms   = $prefs['sms_alerts']   ?? 0;
$current_email = $prefs['email_alerts'] ?? 0;
$current_web   = $prefs['app_push']     ?? 0; // renamed to Web Portal Alerts
$last_updated  = $prefs['updated_at']   ?? null;

$stmt->close();

// ✅ Load history
$history_stmt = $conn->prepare("SELECT sms_alerts, email_alerts, web_portal, changed_at 
                                FROM subscription_history 
                                WHERE user_id=? ORDER BY changed_at DESC LIMIT 10");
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
  <title>Notification Channel Preferences</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 p-10 grid grid-cols-1 lg:grid-cols-2 gap-8 ml-8">

    <!-- Left: Preferences Form -->
    <div class="bg-white shadow-lg rounded-2xl p-8">
      <h1 class="text-2xl font-bold text-gray-800 mb-6">Notification Channel Preferences</h1>

      <!-- Flash Message -->
      <?php if (!empty($message)): ?>
        <div class="mb-4 p-3 rounded-lg text-center 
          <?= str_contains($message, 'successfully') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
          <?= htmlspecialchars($message) ?>
        </div>
      <?php endif; ?>

      <form method="POST" class="space-y-6">

        <!-- SMS Alerts -->
        <div>
          <label for="sms_alerts" class="block text-gray-700 font-medium mb-2">SMS Alerts</label>
          <select id="sms_alerts" name="sms_alerts" 
                  class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-green-500 p-2">
            <option value="1" <?= $current_sms ? 'selected' : '' ?>>Enable</option>
            <option value="0" <?= !$current_sms ? 'selected' : '' ?>>Disable</option>
          </select>
        </div>

        <!-- Email Alerts -->
        <div>
          <label for="email_alerts" class="block text-gray-700 font-medium mb-2">Email Alerts</label>
          <select id="email_alerts" name="email_alerts" 
                  class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
            <option value="1" <?= $current_email ? 'selected' : '' ?>>Enable</option>
            <option value="0" <?= !$current_email ? 'selected' : '' ?>>Disable</option>
          </select>
        </div>

        <!-- Web Portal Alerts -->
        <div>
          <label for="web_portal" class="block text-gray-700 font-medium mb-2">Web Portal Alerts</label>
          <select id="web_portal" name="web_portal" 
                  class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-purple-500 p-2">
            <option value="1" <?= $current_web ? 'selected' : '' ?>>Enable</option>
            <option value="0" <?= !$current_web ? 'selected' : '' ?>>Disable</option>
          </select>
        </div>

        <button type="submit"
          class="w-full bg-blue-600 hover:bg-blue-700 text-white font-semibold py-3 rounded-lg transition">
          Save Preferences
        </button>
      </form>
    </div>

    <!-- Right: Current Preferences Summary -->
    <div class="bg-white shadow-lg rounded-2xl p-8">
      <h2 class="text-xl font-semibold text-gray-800 mb-4">Your Current Settings</h2>
      <table class="w-full border border-gray-200 text-sm rounded-lg overflow-hidden">
        <tr class="bg-gray-50">
          <td class="px-4 py-2 font-medium text-gray-600">SMS Alerts</td>
          <td class="px-4 py-2"><?= $current_sms ? "Enabled" : "Disabled" ?></td>
        </tr>
        <tr>
          <td class="px-4 py-2 font-medium text-gray-600">Email Alerts</td>
          <td class="px-4 py-2"><?= $current_email ? "Enabled" : "Disabled" ?></td>
        </tr>
        <tr class="bg-gray-50">
          <td class="px-4 py-2 font-medium text-gray-600">Web Portal Alerts</td>
          <td class="px-4 py-2"><?= $current_web ? "Enabled" : "Disabled" ?></td>
        </tr>
        <tr>
          <td class="px-4 py-2 font-medium text-gray-600">Last Updated</td>
          <td class="px-4 py-2"><?= $last_updated ? date("M d, Y g:i A", strtotime($last_updated)) : "Never" ?></td>
        </tr>
      </table>

      <!-- History Section -->
      <h3 class="text-lg font-semibold text-gray-800 mt-6 mb-3">Change History</h3>
      <?php if ($history): ?>
        <table class="w-full border border-gray-200 text-sm rounded-lg overflow-hidden">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-3 py-2 text-left">SMS</th>
              <th class="px-3 py-2 text-left">Email</th>
              <th class="px-3 py-2 text-left">Web Portal</th>
              <th class="px-3 py-2 text-left">Changed At</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($history as $h): ?>
              <tr>
                <td class="px-3 py-2"><?= $h['sms_alerts'] ? "Enabled" : "Disabled" ?></td>
                <td class="px-3 py-2"><?= $h['email_alerts'] ? "Enabled" : "Disabled" ?></td>
                <td class="px-3 py-2"><?= $h['web_portal'] ? "Enabled" : "Disabled" ?></td>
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
