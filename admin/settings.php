<?php
// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";
$user = "root";
$pass = "";
$dbname = "massnotification";
$port = 3306;

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// For demo, assume logged-in user ID = 1
$userId = 1;

// Fetch profile info
$userQuery = $conn->prepare("SELECT username, email, email_notifications, sms_notifications FROM users WHERE id = ?");
$userQuery->bind_param("i", $userId);
$userQuery->execute();
$userResult = $userQuery->get_result()->fetch_assoc();

// Defaults if nothing found
$username = $userResult['username'] ?? "Unknown";
$email = $userResult['email'] ?? "user@example.com";
$emailNotifications = $userResult['email_notifications'] ?? 0;
$smsNotifications = $userResult['sms_notifications'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Account Settings</title>
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <style>
    body { font-family: 'Inter', sans-serif; background-color: #f3f4f6; }
  </style>
</head>
<body class="antialiased">
  <div class="min-h-screen flex">

    <!-- Sidebar -->
    <?php include 'sidebar.php'; ?>

    <!-- Main Content -->
    <main class="flex-1 p-8 overflow-y-auto">
      <h1 class="text-3xl font-bold text-gray-800 mb-6">Account Settings</h1>

      <!-- Status Message -->
      <div id="statusMessage" class="hidden p-4 mb-6 text-sm rounded-lg" role="alert"></div>

      <div class="space-y-8">

        <!-- Profile Info -->
        <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition">
          <h2 class="text-xl font-semibold text-gray-700 mb-4">Profile Information</h2>
          <form id="profileForm" class="space-y-4">
            <input type="hidden" name="id" value="<?= $userId ?>">
            <div>
              <label for="username" class="block text-sm font-medium text-gray-700">Username</label>
              <input type="text" id="username" name="username" value="<?= htmlspecialchars($username) ?>"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2">
            </div>
            <div>
              <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
              <input type="email" id="email" name="email" value="<?= htmlspecialchars($email) ?>"
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2">
            </div>
            <div class="text-right">
              <button type="submit"
                class="px-4 py-2 rounded-md text-white bg-indigo-600 hover:bg-indigo-700 transition">Save Changes</button>
            </div>
          </form>
        </div>

        <!-- Password -->
        <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition">
          <h2 class="text-xl font-semibold text-gray-700 mb-4">Change Password</h2>
          <form id="passwordForm" class="space-y-4">
            <input type="hidden" name="id" value="<?= $userId ?>">
            <div>
              <label for="currentPassword" class="block text-sm font-medium text-gray-700">Current Password</label>
              <input type="password" id="currentPassword" name="currentPassword" required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2">
            </div>
            <div>
              <label for="newPassword" class="block text-sm font-medium text-gray-700">New Password</label>
              <input type="password" id="newPassword" name="newPassword" required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2">
            </div>
            <div>
              <label for="confirmPassword" class="block text-sm font-medium text-gray-700">Confirm Password</label>
              <input type="password" id="confirmPassword" name="confirmPassword" required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm p-2">
            </div>
            <div class="text-right">
              <button type="submit"
                class="px-4 py-2 rounded-md text-white bg-indigo-600 hover:bg-indigo-700 transition">Update Password</button>
            </div>
          </form>
        </div>

        <!-- Notifications -->
        <div class="bg-white p-6 rounded-lg shadow-md hover:shadow-lg transition">
          <h2 class="text-xl font-semibold text-gray-700 mb-4">Notification Preferences</h2>
          <form id="notificationsForm" class="space-y-4">
            <input type="hidden" name="id" value="<?= $userId ?>">
            <div class="flex items-center">
              <input type="checkbox" id="emailNotifications" name="emailNotifications" <?= $emailNotifications ? 'checked' : '' ?>
                class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
              <label for="emailNotifications" class="ml-2 block text-sm text-gray-700">Email Notifications</label>
            </div>
            <div class="flex items-center">
              <input type="checkbox" id="smsNotifications" name="smsNotifications" <?= $smsNotifications ? 'checked' : '' ?>
                class="h-4 w-4 text-indigo-600 border-gray-300 rounded focus:ring-indigo-500">
              <label for="smsNotifications" class="ml-2 block text-sm text-gray-700">SMS Notifications</label>
            </div>
            <div class="text-right">
              <button type="submit"
                class="px-4 py-2 rounded-md text-white bg-indigo-600 hover:bg-indigo-700 transition">Save Preferences</button>
            </div>
          </form>
        </div>

      </div>
    </main>
  </div>

  <script>
    const statusMessage = document.getElementById('statusMessage');

    function showStatus(message, isSuccess) {
      statusMessage.textContent = message;
      statusMessage.classList.remove('hidden', 'bg-red-200', 'text-red-800', 'bg-green-200', 'text-green-800');
      if (isSuccess) {
        statusMessage.classList.add('bg-green-200', 'text-green-800');
      } else {
        statusMessage.classList.add('bg-red-200', 'text-red-800');
      }
      statusMessage.classList.remove('hidden');
    }

    async function handleFormSubmit(event, action) {
      event.preventDefault();

      const form = event.target;
      const formData = new FormData(form);
      const data = { action };

      for (const [key, value] of formData.entries()) {
        data[key] = value;
      }

      if (action === 'update_notifications') {
        data.emailNotifications = form.querySelector('#emailNotifications').checked;
        data.smsNotifications = form.querySelector('#smsNotifications').checked;
      }

      try {
        const response = await fetch('unified_handler.php', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(data),
        });

        const result = await response.json();
        showStatus(result.message, result.success);
      } catch (error) {
        console.error('Submission failed:', error);
        showStatus('Failed to connect to the server. Please try again.', false);
      }
    }

    document.getElementById('profileForm').addEventListener('submit', (e) => handleFormSubmit(e, 'update_profile'));
    document.getElementById('passwordForm').addEventListener('submit', (e) => handleFormSubmit(e, 'change_password'));
    document.getElementById('notificationsForm').addEventListener('submit', (e) => handleFormSubmit(e, 'update_notifications'));
  </script>
</body>
</html>
