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
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

// ==================== ROLE CHECK (Citizen only) ====================
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../../auth/login.php");
    exit();
}

// ✅ Get logged-in citizen ID
$citizen_id = $_SESSION['user_id'] ?? 0;
if ($citizen_id <= 0) {
    die("Invalid user session. Please log in again.");
}

// ==================== HANDLE PROFILE UPDATE ====================
$message = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $address = trim($_POST['address']);

    $stmt = $conn->prepare("
        UPDATE users 
        SET full_name = ?, email = ?, phone = ?, address = ? 
        WHERE id = ?
    ");
    $stmt->bind_param("ssssi", $full_name, $email, $phone, $address, $citizen_id);

    if ($stmt->execute()) {
        $message = "Profile updated successfully.";
    } else {
        $message = "Failed to update profile.";
    }
    $stmt->close();
}

// ==================== FETCH PROFILE DATA ====================
$user = [];
$stmt = $conn->prepare("
    SELECT username, full_name, email, phone, address, created_at, updated_at
    FROM users 
    WHERE id = ?
");
$stmt->bind_param("i", $citizen_id);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows > 0) {
    $user = $result->fetch_assoc();
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Citizen Profile Manager</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen">
<div class="flex min-h-screen">

    <!-- Sidebar -->
    <div class="w-64 bg-gray-900 text-white">
        <?php include '../../sidebar.php'; ?>
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 ml-8 p-10 grid grid-cols-1 lg:grid-cols-2 gap-8">

        <!-- Left Column: Editable Form -->
        <div>
            <h1 class="text-2xl font-bold mb-6">My Profile</h1>

            <!-- Flash Message -->
            <?php if (!empty($message)): ?>
                <div class="mb-4 p-3 rounded-lg <?= str_contains($message, 'successfully') ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' ?>">
                    <?= htmlspecialchars($message) ?>
                </div>
            <?php endif; ?>

            <!-- Profile Form -->
            <div class="bg-white rounded-2xl shadow p-6">
                <form method="POST" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium">Username</label>
                        <input type="text" value="<?= htmlspecialchars($user['username'] ?? '') ?>" 
                               disabled
                               class="w-full rounded-lg border-gray-300 bg-gray-100 p-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Full Name</label>
                        <input type="text" name="full_name" value="<?= htmlspecialchars($user['full_name'] ?? '') ?>" 
                               required
                               class="w-full rounded-lg border-gray-300 p-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Email</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email'] ?? '') ?>" 
                               required
                               class="w-full rounded-lg border-gray-300 p-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Phone</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" 
                               class="w-full rounded-lg border-gray-300 p-2">
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Address</label>
                        <input type="text" name="address" value="<?= htmlspecialchars($user['address'] ?? '') ?>" 
                               class="w-full rounded-lg border-gray-300 p-2">
                    </div>

                    <button type="submit" name="update_profile" 
                            class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700">
                        Update Profile
                    </button>
                </form>
            </div>
        </div>

        <!-- Right Column: Saved Info (Profile Summary) -->
        <div>
            <h2 class="text-xl font-semibold mb-4">Saved Profile Information</h2>
            <div class="bg-white rounded-2xl shadow p-6">
                <table class="w-full border border-gray-200 rounded-lg overflow-hidden text-sm">
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-600 w-1/3">Username</td>
                        <td class="px-4 py-2"><?= htmlspecialchars($user['username'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium text-gray-600">Full Name</td>
                        <td class="px-4 py-2"><?= htmlspecialchars($user['full_name'] ?? '—') ?></td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-600">Email</td>
                        <td class="px-4 py-2"><?= htmlspecialchars($user['email'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium text-gray-600">Phone</td>
                        <td class="px-4 py-2"><?= htmlspecialchars($user['phone'] ?? '—') ?></td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-600">Address</td>
                        <td class="px-4 py-2"><?= htmlspecialchars($user['address'] ?? '—') ?></td>
                    </tr>
                    <tr>
                        <td class="px-4 py-2 font-medium text-gray-600">Created At</td>
                        <td class="px-4 py-2"><?= !empty($user['created_at']) ? date("M d, Y g:i A", strtotime($user['created_at'])) : '—' ?></td>
                    </tr>
                    <tr class="bg-gray-50">
                        <td class="px-4 py-2 font-medium text-gray-600">Last Updated</td>
                        <td class="px-4 py-2"><?= !empty($user['updated_at']) ? date("M d, Y g:i A", strtotime($user['updated_at'])) : '—' ?></td>
                    </tr>
                </table>
            </div>
        </div>

    </div>
</div>
</body>
</html>
