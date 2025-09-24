<?php
session_start();

// ✅ Only allow Admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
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

// ==================== Handle Add Rule ====================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $level = trim($_POST['level']);
    $trigger = trim($_POST['trigger']);
    $next_action = trim($_POST['next_action']);
    $enabled = 1; // default active

    $stmt = $conn->prepare("
        INSERT INTO escalation_rules (level, trigger_condition, next_action, enabled, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("sssi", $level, $trigger, $next_action, $enabled);
    $stmt->execute();
    $stmt->close();

    header("Location: escalation_logic.php?success=1");
    exit();
}

// ==================== Handle Toggle Enable/Disable ====================
if (isset($_GET['toggle_id'])) {
    $id = (int) $_GET['toggle_id'];
    $conn->query("UPDATE escalation_rules SET enabled = NOT enabled WHERE id = $id");
    header("Location: escalation_logic.php");
    exit();
}

// ==================== Fetch Existing Rules ====================
$result = $conn->query("SELECT * FROM escalation_rules ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Escalation Logic - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 font-sans antialiased">

    <!-- Sidebar -->
    <?php include '../../sidebar.php'; ?>

    <!-- Main content -->
    <div class="flex-1 ml-80 p-10 overflow-y-auto">
        <h1 class="text-3xl font-bold text-gray-800 mb-6">Escalation Logic</h1>
        <p class="mb-6 text-gray-600">Configure escalation levels, triggers, and actions for alert handling.</p>

        <!-- Add New Escalation Rule -->
        <div class="bg-white rounded-lg shadow p-6 mb-10">
            <h2 class="text-xl font-semibold mb-4 text-gray-700">Add Escalation Rule</h2>
            <form method="POST" class="space-y-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Escalation Level</label>
                    <input type="text" name="level" required
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Trigger Condition</label>
                    <input type="text" name="trigger" required
                           placeholder="Example: No response within 10 minutes"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-600 focus:border-blue-600">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700">Next Action</label>
                    <input type="text" name="next_action" required
                           placeholder="Example: Notify City Officials"
                           class="mt-1 block w-full px-3 py-2 border border-gray-300 rounded-md shadow-sm focus:ring-blue-600 focus:border-blue-600">
                </div>

                <button type="submit"
                        class="w-full bg-blue-600 text-white py-2 rounded-md shadow-md hover:bg-blue-700 transition">
                    Save Rule
                </button>
            </form>
        </div>

        <!-- Existing Escalation Rules -->
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-xl font-semibold mb-4 text-gray-700">Existing Escalation Rules</h2>
            <table class="min-w-full border border-gray-300 rounded-md overflow-hidden">
                <thead class="bg-gray-200">
                    <tr>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Level</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Trigger Condition</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Next Action</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Status</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Created</th>
                        <th class="px-4 py-2 text-left text-sm font-medium text-gray-700">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td class="px-4 py-2 text-gray-800"><?php echo htmlspecialchars($row['level']); ?></td>
                                <td class="px-4 py-2 text-gray-600"><?php echo htmlspecialchars($row['trigger_condition']); ?></td>
                                <td class="px-4 py-2 text-gray-600"><?php echo htmlspecialchars($row['next_action']); ?></td>
                                <td class="px-4 py-2 text-sm">
                                    <?php echo $row['enabled'] ? 
                                        '<span class="text-green-600 font-medium">Enabled</span>' : 
                                        '<span class="text-red-600 font-medium">Disabled</span>'; ?>
                                </td>
                                <td class="px-4 py-2 text-gray-500 text-sm"><?php echo $row['created_at']; ?></td>
                                <td class="px-4 py-2">
                                    <a href="?toggle_id=<?php echo $row['id']; ?>" 
                                       class="text-blue-600 hover:underline">
                                        <?php echo $row['enabled'] ? 'Disable' : 'Enable'; ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="text-center py-4 text-gray-500">No escalation rules defined.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>
