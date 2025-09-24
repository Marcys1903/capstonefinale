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
    die("Database Connection Failed: " . $conn->connect_error);
}

// Handle Update Default Policy (also override all users)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['default_language'])) {
    $default_language = $_POST['default_language'];

    // Update the policy
    $stmt = $conn->prepare("UPDATE language_policies SET default_language=? WHERE id=1");
    $stmt->bind_param("s", $default_language);
    $stmt->execute();
    $stmt->close();

    // Override all users with new default
    $stmt = $conn->prepare("UPDATE users SET language_pref=?");
    $stmt->bind_param("s", $default_language);
    $stmt->execute();
    $stmt->close();

    header("Location: user_language_preference_manager.php?updated=1");
    exit();
}

// Handle Update User Preference
if (isset($_POST['user_id'], $_POST['user_language'])) {
    $user_id = intval($_POST['user_id']);
    $user_language = $_POST['user_language'];
    $stmt = $conn->prepare("UPDATE users SET language_pref=? WHERE id=?");
    $stmt->bind_param("si", $user_language, $user_id);
    $stmt->execute();
    $stmt->close();
    header("Location: user_language_preference_manager.php?user_updated=1");
    exit();
}

// Fetch Default Language Policy
$policy = $conn->query("SELECT default_language FROM language_policies WHERE id=1")->fetch_assoc();

// Fetch Users and Preferences
$users = $conn->query("SELECT id, username, language_pref FROM users ORDER BY id ASC");
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Language Preference Manager</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold mb-6">User Language Preference Manager</h1>

      <!-- Default Language Policy -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Set Default Language Policy</h2>
        <form method="POST" class="flex items-center gap-4">
          <select name="default_language" class="border rounded p-2">
            <option value="English" <?= ($policy['default_language'] === 'English') ? 'selected' : '' ?>>English</option>
            <option value="Filipino" <?= ($policy['default_language'] === 'Filipino') ? 'selected' : '' ?>>Filipino</option>
            <option value="Japanese" <?= ($policy['default_language'] === 'Japanese') ? 'selected' : '' ?>>Japanese</option>
            <option value="Spanish" <?= ($policy['default_language'] === 'Spanish') ? 'selected' : '' ?>>Spanish</option>
          </select>
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg">Update Policy</button>
        </form>
      </div>

      <!-- User Preferences -->
      <h2 class="text-lg font-semibold mb-4">Manage User Language Preferences</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">User ID</th>
              <th class="border border-gray-300 px-4 py-2">Username</th>
              <th class="border border-gray-300 px-4 py-2">Language Preference</th>
              <th class="border border-gray-300 px-4 py-2">Action</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($row = $users->fetch_assoc()): ?>
              <tr class="hover:bg-gray-100">
                <td class="border border-gray-300 px-4 py-2"><?= $row['id'] ?></td>
                <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['username']) ?></td>
                <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['language_pref'] ?? $policy['default_language']) ?></td>
                <td class="border border-gray-300 px-4 py-2">
                  <form method="POST" class="flex items-center gap-2">
                    <input type="hidden" name="user_id" value="<?= $row['id'] ?>">
                    <select name="user_language" class="border rounded p-1">
                      <option value="English" <?= ($row['language_pref'] === 'English') ? 'selected' : '' ?>>English</option>
                      <option value="Filipino" <?= ($row['language_pref'] === 'Filipino') ? 'selected' : '' ?>>Filipino</option>
                      <option value="Japanese" <?= ($row['language_pref'] === 'Japanese') ? 'selected' : '' ?>>Japanese</option>
                      <option value="Spanish" <?= ($row['language_pref'] === 'Spanish') ? 'selected' : '' ?>>Spanish</option>
                    </select>
                    <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded">Save</button>
                  </form>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>

    </div>
  </div>
</body>
</html>
