<?php
session_start();

// Restrict to Admin role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}

// Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ecsdatabase";
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// Access Policy Options
$policies = ["Standard", "Verified", "Restricted"];

// Handle Add Citizen (manual or from register.php)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === "add") {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = password_hash($_POST['password'], PASSWORD_BCRYPT);
    $access_policy = trim($_POST['access_policy']);
    $role = "citizen";
    $status = "active";

    $check = $conn->prepare("SELECT id FROM users WHERE username=? OR email=?");
    $check->bind_param("ss", $username, $email);
    $check->execute();
    $result = $check->get_result();

    if ($result->num_rows === 0) {
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role, status, access_policy, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("ssssss", $username, $email, $password, $role, $status, $access_policy);
        $stmt->execute();
        $stmt->close();
        header("Location: user_registration_n_profile_manager.php?success=1");
    } else {
        header("Location: user_registration_n_profile_manager.php?duplicate=1");
    }
    $check->close();
    exit();
}

// Handle Update Policy
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action']) && $_POST['action'] === "update_policy") {
    $id = intval($_POST['id']);
    $new_policy = trim($_POST['access_policy']);

    $stmt = $conn->prepare("UPDATE users SET access_policy=? WHERE id=? AND role='citizen'");
    $stmt->bind_param("si", $new_policy, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: user_registration_n_profile_manager.php?policy_updated=1");
    exit();
}

// Handle Delete Citizen
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM users WHERE id=? AND role='citizen'");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: user_registration_n_profile_manager.php?deleted=1");
    exit();
}

// Fetch Citizens
$citizens = $conn->query("SELECT id, username, email, access_policy FROM users WHERE role='citizen' ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>User Registration & Profile Manager</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">
      <h1 class="text-2xl font-bold mb-6">User Registration & Profile Manager</h1>
      <p class="text-gray-600 mb-6">Manage citizen accounts and access policies.</p>

      <!-- Add Citizen Form -->
      <div class="mb-8 bg-gray-50 p-4 rounded-lg shadow">
        <h2 class="text-lg font-semibold mb-4">Register New Citizen</h2>
        <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
          <input type="hidden" name="action" value="add">
          <input type="text" name="username" placeholder="Username" required class="border rounded p-2">
          <input type="email" name="email" placeholder="Email" required class="border rounded p-2">
          <input type="password" name="password" placeholder="Password" required class="border rounded p-2">
          <select name="access_policy" required class="border rounded p-2">
            <option value="">Select Policy</option>
            <?php foreach ($policies as $policy): ?>
              <option value="<?= $policy ?>"><?= $policy ?></option>
            <?php endforeach; ?>
          </select>
          <div class="md:col-span-4">
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
              Register Citizen
            </button>
          </div>
        </form>
      </div>

      <!-- Citizens List -->
      <h2 class="text-lg font-semibold mb-4">Registered Citizens</h2>
      <div class="overflow-x-auto">
        <table class="w-full border-collapse border border-gray-300">
          <thead class="bg-gray-200">
            <tr>
              <th class="border border-gray-300 px-4 py-2">Username</th>
              <th class="border border-gray-300 px-4 py-2">Email</th>
              <th class="border border-gray-300 px-4 py-2">Access Policy</th>
              <th class="border border-gray-300 px-4 py-2 text-center">Actions</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($citizens->num_rows > 0): ?>
              <?php while ($row = $citizens->fetch_assoc()): ?>
                <tr class="hover:bg-gray-100">
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['username']) ?></td>
                  <td class="border border-gray-300 px-4 py-2"><?= htmlspecialchars($row['email']) ?></td>
                  <td class="border border-gray-300 px-4 py-2">
                    <form method="POST" class="flex items-center gap-2">
                      <input type="hidden" name="action" value="update_policy">
                      <input type="hidden" name="id" value="<?= $row['id'] ?>">
                      <select name="access_policy" class="border rounded p-1">
                        <?php foreach ($policies as $policy): ?>
                          <option value="<?= $policy ?>" <?= $row['access_policy'] === $policy ? 'selected' : '' ?>>
                            <?= $policy ?>
                          </option>
                        <?php endforeach; ?>
                      </select>
                      <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-3 py-1 rounded">
                        Update
                      </button>
                    </form>
                  </td>
                  <td class="border border-gray-300 px-4 py-2 text-center">
                    <a href="?delete=<?= $row['id'] ?>" onclick="return confirm('Are you sure you want to delete this citizen?')" class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded">Delete</a>
                  </td>
                </tr>
              <?php endwhile; ?>
            <?php else: ?>
              <tr>
                <td colspan="4" class="border px-4 py-2 text-center text-gray-500">No citizens registered yet.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</body>
</html>
