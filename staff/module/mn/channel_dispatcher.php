<?php
session_start();

// Restrict to Staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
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
    die("<b>Database Connection Failed</b>: " . $conn->connect_error);
}

/**
 * Simulate sending through a channel
 * Replace these with actual integrations (SMS gateway, SMTP, Web push)
 */
function sendViaChannel($channel, $messageText, $recipient = "ALL") {
    switch (strtolower($channel)) {
        case "sms":
            return "SMS sent to $recipient";
        case "email":
            return "Email sent to $recipient";
        case "web portal":
            return "Web portal alert published";
        default:
            return "Unknown channel";
    }
}

// ==================== DISPATCH ACTION ====================
if (isset($_POST['dispatch_id'])) {
    $messageId = (int) $_POST['dispatch_id'];

    $msgQuery = $conn->prepare("SELECT * FROM scheduled_messages WHERE id = ?");
    $msgQuery->bind_param("i", $messageId);
    $msgQuery->execute();
    $message = $msgQuery->get_result()->fetch_assoc();
    $msgQuery->close();

    if ($message && $message['enabled']) {
        $rules = $conn->query("SELECT * FROM channel_routing WHERE enabled = 1 ORDER BY priority_level ASC");

        while ($rule = $rules->fetch_assoc()) {
            $status = sendViaChannel($rule['channel'], $message['message_text']);
            $log = $conn->prepare("INSERT INTO dispatch_log (message_id, channel, dispatched_at, status) VALUES (?, ?, NOW(), ?)");
            $log->bind_param("iss", $messageId, $rule['channel'], $status);
            $log->execute();
            $log->close();
        }

        $_SESSION['success'] = "Message '{$message['template_title']}' dispatched successfully.";
    } else {
        $_SESSION['error'] = "Message not found or disabled.";
    }

    header("Location: channel_dispatcher.php");
    exit();
}

// ==================== AUTO DISPATCH SCHEDULED ====================
// Find due messages (enabled and send_time <= NOW())
$dueMessages = $conn->query("
    SELECT * FROM scheduled_messages
    WHERE enabled = 1 AND send_time <= NOW()
    ORDER BY send_time ASC
");

while ($msg = $dueMessages->fetch_assoc()) {
    $rules = $conn->query("SELECT * FROM channel_routing WHERE enabled = 1 ORDER BY priority_level ASC");

    while ($rule = $rules->fetch_assoc()) {
        $status = sendViaChannel($rule['channel'], $msg['message_text']);
        $log = $conn->prepare("INSERT INTO dispatch_log (message_id, channel, dispatched_at, status) VALUES (?, ?, NOW(), ?)");
        $log->bind_param("iss", $msg['id'], $rule['channel'], $status);
        $log->execute();
        $log->close();
    }

    // ✅ Handle recurrence
    if ($msg['recurrence'] === "daily") {
        $conn->query("UPDATE scheduled_messages SET send_time = DATE_ADD(send_time, INTERVAL 1 DAY) WHERE id = {$msg['id']}");
    } elseif ($msg['recurrence'] === "weekly") {
        $conn->query("UPDATE scheduled_messages SET send_time = DATE_ADD(send_time, INTERVAL 1 WEEK) WHERE id = {$msg['id']}");
    } else {
        // Disable one-time messages after sending
        $conn->query("UPDATE scheduled_messages SET enabled = 0 WHERE id = {$msg['id']}");
    }
}

// ==================== FETCH DATA FOR VIEW ====================
$routingRules = $conn->query("SELECT * FROM channel_routing ORDER BY priority_level ASC");
$scheduledMessages = $conn->query("SELECT id, template_title, send_time, recurrence, enabled FROM scheduled_messages ORDER BY send_time DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Channel Dispatcher - Staff</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold text-gray-800 mb-4">Channel Dispatcher</h1>
    <p class="text-gray-600 mb-6">Dispatch scheduled alerts automatically or manually.</p>

    <!-- ✅ Messages -->
    <?php if (isset($_SESSION['success'])): ?>
      <div class="bg-green-100 text-green-800 px-4 py-2 rounded mb-4">
        <?= $_SESSION['success']; unset($_SESSION['success']); ?>
      </div>
    <?php endif; ?>
    <?php if (isset($_SESSION['error'])): ?>
      <div class="bg-red-100 text-red-800 px-4 py-2 rounded mb-4">
        <?= $_SESSION['error']; unset($_SESSION['error']); ?>
      </div>
    <?php endif; ?>

    <!-- Routing Rules -->
    <div class="bg-white shadow rounded-lg p-6 mb-8">
      <h2 class="text-lg font-semibold mb-4">Channel Routing Rules</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-2 border">Channel</th>
            <th class="p-2 border">Priority</th>
            <th class="p-2 border">Fallback</th>
            <th class="p-2 border">Status</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($routingRules->num_rows > 0): ?>
            <?php while ($row = $routingRules->fetch_assoc()): ?>
              <tr>
                <td class="p-2 border"><?= htmlspecialchars($row['channel']) ?></td>
                <td class="p-2 border"><?= (int)$row['priority_level'] ?></td>
                <td class="p-2 border"><?= $row['fallback_channel'] ?: 'None' ?></td>
                <td class="p-2 border">
                  <?= $row['enabled'] ? '<span class="text-green-600 font-semibold">Enabled</span>' : '<span class="text-red-600 font-semibold">Disabled</span>' ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="4" class="p-2 border text-center text-gray-500">No rules defined.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Scheduled Messages -->
    <div class="bg-white shadow rounded-lg p-6">
      <h2 class="text-lg font-semibold mb-4">Scheduled Messages</h2>
      <table class="w-full border-collapse">
        <thead>
          <tr class="bg-gray-100 text-left">
            <th class="p-2 border">Title</th>
            <th class="p-2 border">Send Time</th>
            <th class="p-2 border">Recurrence</th>
            <th class="p-2 border">Status</th>
            <th class="p-2 border">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php if ($scheduledMessages->num_rows > 0): ?>
            <?php while ($msg = $scheduledMessages->fetch_assoc()): ?>
              <tr>
                <td class="p-2 border"><?= htmlspecialchars($msg['template_title']) ?></td>
                <td class="p-2 border"><?= htmlspecialchars($msg['send_time']) ?></td>
                <td class="p-2 border"><?= htmlspecialchars($msg['recurrence']) ?></td>
                <td class="p-2 border">
                  <?= $msg['enabled'] ? '<span class="text-green-600 font-semibold">Enabled</span>' : '<span class="text-red-600 font-semibold">Disabled</span>' ?>
                </td>
                <td class="p-2 border">
                  <?php if ($msg['enabled']): ?>
                    <form method="POST">
                      <input type="hidden" name="dispatch_id" value="<?= $msg['id'] ?>">
                      <button type="submit" class="bg-blue-600 text-white px-3 py-1 rounded hover:bg-blue-700">
                        Dispatch Now
                      </button>
                    </form>
                  <?php else: ?>
                    <span class="text-gray-400">Disabled</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endwhile; ?>
          <?php else: ?>
            <tr><td colspan="5" class="p-2 border text-center text-gray-500">No scheduled messages found.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</body>
</html>
