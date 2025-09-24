<?php
// language_preference.php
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

// Role Check (Citizen only)
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../auth/login.php");
    exit();
}

$user_id = (int) $_SESSION['user_id'];
$message = "";

// Fetch Current Language
$current_language = "English"; // default
$stmt = $conn->prepare("SELECT language_pref FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$stmt->bind_result($lang);
if ($stmt->fetch() && $lang) {
    $current_language = $lang;
}
$stmt->close();

// Handle Language Update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['language'])) {
    $language = trim($_POST['language']);
    if (!empty($language)) {
        // Log old and new language
        $stmt = $conn->prepare("INSERT INTO language_history (user_id, old_language, new_language) VALUES (?, ?, ?)");
        $stmt->bind_param("iss", $user_id, $current_language, $language);
        $stmt->execute();
        $stmt->close();

        // Update in users table
        $stmt = $conn->prepare("UPDATE users SET language_pref = ? WHERE id = ?");
        $stmt->bind_param("si", $language, $user_id);
        if ($stmt->execute()) {
            $message = "Language updated successfully.";
            $current_language = $language; // update in session
        } else {
            $message = "Failed to update language.";
        }
        $stmt->close();
    }
}

// Language Options
$languages = [
    "English",
    "Filipino",
    "Cebuano",
    "Spanish",
    "Chinese",
    "Japanese",
    "Korean"
];

// Fetch History
$history = [];
$stmt = $conn->prepare("SELECT old_language, new_language, changed_at FROM language_history WHERE user_id = ? ORDER BY changed_at DESC LIMIT 10");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $history[] = $row;
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Language Preference</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

  <!-- Sidebar -->
  <div class="w-64 bg-gray-900 text-white">
    <?php include '../../sidebar.php'; ?>
  </div>

  <!-- Main Content -->
  <div class="flex-1 ml-8 p-10">
    <h1 class="text-2xl font-bold mb-6">Language Preference Manager</h1>

    <!-- Flash Message -->
    <?php if (!empty($message)): ?>
      <div class="mb-4 p-3 rounded-lg <?= str_contains($message, 'successfully') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
        <?= htmlspecialchars($message) ?>
      </div>
    <?php endif; ?>

    <!-- Settings Panel -->
    <div class="bg-white rounded-2xl shadow p-6 mb-6">
      <form method="POST" class="space-y-6">
        <!-- Language Dropdown -->
        <div>
          <label for="language" class="block text-sm font-medium text-gray-700 mb-2">Select Language</label>
          <select id="language" name="language"
                  class="w-full rounded-lg border-gray-300 focus:ring-2 focus:ring-blue-500 p-2">
            <?php foreach ($languages as $lang): ?>
              <option value="<?= htmlspecialchars($lang) ?>" <?= $current_language === $lang ? 'selected' : '' ?>>
                <?= htmlspecialchars($lang) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <!-- Save Button -->
        <div class="flex justify-end">
          <button type="submit"
                  class="bg-blue-600 text-white px-5 py-2 rounded-lg hover:bg-blue-700">
            Save Preference
          </button>
        </div>
      </form>
    </div>

    <!-- Current Settings -->
    <div class="bg-white rounded-2xl shadow p-6 mb-6">
      <h2 class="text-lg font-semibold text-gray-700 mb-4">Your Current Settings</h2>
      <table class="w-full border border-gray-200 rounded-lg overflow-hidden text-sm">
        <tr class="bg-gray-50">
          <td class="px-4 py-2 font-medium text-gray-600 w-1/3">Current Language</td>
          <td class="px-4 py-2"><?= htmlspecialchars($current_language) ?></td>
        </tr>
        <tr>
          <td class="px-4 py-2 font-medium text-gray-600">User ID</td>
          <td class="px-4 py-2"><?= htmlspecialchars($user_id) ?></td>
        </tr>
      </table>
    </div>

    <!-- Preference History -->
    <div class="bg-white rounded-2xl shadow p-6">
      <h2 class="text-lg font-semibold text-gray-700 mb-4">Preference History</h2>
      <?php if (!empty($history)): ?>
        <ul class="divide-y divide-gray-200">
          <?php foreach ($history as $h): ?>
            <li class="py-3">
              <p class="text-sm text-gray-800">
                Changed from <span class="font-medium"><?= htmlspecialchars($h['old_language'] ?? 'None') ?></span> 
                to <span class="font-medium"><?= htmlspecialchars($h['new_language']) ?></span>
              </p>
              <p class="text-xs text-gray-500">at <?= date("M d, Y g:i A", strtotime($h['changed_at'])) ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php else: ?>
        <p class="text-sm text-gray-500">No history available.</p>
      <?php endif; ?>
    </div>
  </div>
</div>
</body>
</html>
