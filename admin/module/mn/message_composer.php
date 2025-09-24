<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../../auth/login.php");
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
    die("DB Connection failed: " . $conn->connect_error);
}

// ==================== HANDLE FORMS ====================

// Save Template
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_template'])) {
    $template_title = trim($_POST['template_title'] ?? '');
    $message_text   = trim($_POST['message_text'] ?? '');

    if (!empty($template_title) && !empty($message_text)) {
        $stmt = $conn->prepare("
            INSERT INTO scheduled_messages (template_title, message_text, created_at) 
            VALUES (?, ?, NOW())
        ");
        $stmt->bind_param("ss", $template_title, $message_text);
        $stmt->execute();
        header("Location: message_composer.php?success=1");
        exit();
    }
}

// Save Schedule
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['save_schedule'])) {
    $template_id = !empty($_POST['template_id']) ? intval($_POST['template_id']) : null;
    $custom_message = trim($_POST['custom_message'] ?? '');
    $send_time   = $_POST['send_time'];
    $recurrence  = $_POST['recurrence'] ?? 'none';
    $enabled     = isset($_POST['enabled']) ? 1 : 0;

    // If template is selected, fetch its message
    $final_message = $custom_message;
    if ($template_id) {
        $tpl = $conn->prepare("SELECT message_text FROM scheduled_messages WHERE id = ?");
        $tpl->bind_param("i", $template_id);
        $tpl->execute();
        $tpl->bind_result($tpl_msg);
        if ($tpl->fetch()) {
            $final_message = $tpl_msg;
        }
        $tpl->close();
    }

    $stmt = $conn->prepare("
        INSERT INTO scheduled_messages (message_text, send_time, recurrence, enabled, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->bind_param("sssi", $final_message, $send_time, $recurrence, $enabled);
    $stmt->execute();

    header("Location: message_composer.php?schedule_saved=1");
    exit();
}

// Disseminate Real-Time Alert (with location)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['send_realtime'])) {
    $alert_title   = trim($_POST['alert_title'] ?? 'Urgent Alert');
    $alert_message = trim($_POST['alert_message'] ?? '');
    $priority      = intval($_POST['priority_level'] ?? 3);
    $location_id   = intval($_POST['location_id'] ?? 0);

    if (!empty($alert_message) && $location_id > 0) {
        $stmt = $conn->prepare("
            INSERT INTO public_alerts (alert_title, alert_message, priority_level, issued_at, location_id)
            VALUES (?, ?, ?, NOW(), ?)
        ");
        $stmt->bind_param("ssii", $alert_title, $alert_message, $priority, $location_id);
        $stmt->execute();

        header("Location: message_composer.php?alert_sent=1");
        exit();
    } else {
        die("⚠️ Alert message and location are required.");
    }
}

// ==================== FETCH DATA ====================
$templates = $conn->query("
    SELECT id, template_title, message_text, created_at 
    FROM scheduled_messages 
    WHERE template_title IS NOT NULL
    ORDER BY created_at DESC
");

$schedules = $conn->query("
    SELECT id, message_text, send_time, recurrence, enabled 
    FROM scheduled_messages 
    WHERE send_time IS NOT NULL
    ORDER BY send_time DESC
");

$locations = $conn->query("
    SELECT id, location_name FROM locations ORDER BY location_name ASC
");
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Message Composer & Scheduler - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <header class="mb-6">
      <h1 class="text-2xl font-semibold">Message Composer & Scheduler</h1>
      <p class="text-sm text-gray-600">Create templates, schedule alerts, or disseminate real-time info</p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

      <!-- Composer & Scheduler -->
      <section class="lg:col-span-2 bg-white p-6 rounded-2xl shadow space-y-8">

        <!-- Create Template -->
        <div>
          <h2 class="text-lg font-medium mb-4">Create Template</h2>
          <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="save_template" value="1">
            <div>
              <label class="block text-sm font-medium">Template Title</label>
              <input type="text" name="template_title" required class="w-full border rounded p-2 mt-1">
            </div>
            <div>
              <label class="block text-sm font-medium">Message Content</label>
              <textarea name="message_text" rows="4" required class="w-full border rounded p-2 mt-1"></textarea>
            </div>
            <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
              Save Template
            </button>
          </form>
        </div>

        <!-- Schedule a Message -->
        <div>
          <h2 class="text-lg font-medium mb-4">Schedule a Message</h2>
          <form method="POST" action="" class="space-y-4">
            <input type="hidden" name="save_schedule" value="1">

            <div>
              <label class="block text-sm font-medium">Choose Template (optional)</label>
              <select name="template_id" class="w-full border rounded p-2 mt-1">
                <option value="">-- None --</option>
                <?php if ($templates && $templates->num_rows > 0): 
                  mysqli_data_seek($templates, 0);
                  while ($t = $templates->fetch_assoc()): ?>
                  <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['template_title']) ?></option>
                <?php endwhile; endif; ?>
              </select>
            </div>

            <div>
              <label class="block text-sm font-medium">Or Enter Custom Message</label>
              <textarea name="custom_message" rows="3" class="w-full border rounded p-2 mt-1"></textarea>
            </div>

            <div>
              <label class="block text-sm font-medium">Send Time</label>
              <input type="datetime-local" name="send_time" required class="w-full border rounded p-2 mt-1">
            </div>

            <div>
              <label class="block text-sm font-medium">Recurrence</label>
              <select name="recurrence" class="w-full border rounded p-2 mt-1">
                <option value="none">None</option>
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
              </select>
            </div>

            <div class="flex items-center">
              <input type="checkbox" name="enabled" id="enabled" class="mr-2">
              <label for="enabled" class="text-sm">Enabled</label>
            </div>

            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
              Save Schedule
            </button>
          </form>
        </div>

        <!-- Scheduled Messages -->
        <div>
          <h2 class="text-lg font-medium mb-4">Scheduled Messages</h2>
          <?php if ($schedules && $schedules->num_rows > 0): ?>
            <table class="w-full border-collapse text-sm">
              <thead>
                <tr class="bg-gray-100">
                  <th class="border p-2">Message</th>
                  <th class="border p-2">Send Time</th>
                  <th class="border p-2">Recurrence</th>
                  <th class="border p-2">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($sch = $schedules->fetch_assoc()): ?>
                  <tr>
                    <td class="border p-2"><?= htmlspecialchars($sch['message_text'] ?? '[From Template]') ?></td>
                    <td class="border p-2"><?= $sch['send_time'] ?></td>
                    <td class="border p-2"><?= ucfirst($sch['recurrence']) ?></td>
                    <td class="border p-2">
                      <?php if ($sch['enabled']): ?>
                        <span class="text-green-600 font-semibold">Active</span>
                      <?php else: ?>
                        <span class="text-red-600 font-semibold">Disabled</span>
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php else: ?>
            <p class="text-sm text-gray-500">No schedules created yet.</p>
          <?php endif; ?>
        </div>
      </section>

      <!-- Sidebar -->
      <aside class="space-y-6">
        <!-- Real-Time Dissemination -->
        <div class="bg-white p-6 rounded-2xl shadow">
          <h3 class="text-md font-medium mb-3">Disseminate Real-Time Alert</h3>
          <form method="POST" action="" class="space-y-3">
            <input type="hidden" name="send_realtime" value="1">
            <div>
              <label class="block text-sm font-medium">Alert Title</label>
              <input type="text" name="alert_title" placeholder="Urgent Alert" class="w-full border rounded p-2 mt-1">
            </div>
            <div>
              <label class="block text-sm font-medium">Message</label>
              <textarea name="alert_message" rows="3" required class="w-full border rounded p-2 mt-1"></textarea>
            </div>
            <div>
              <label class="block text-sm font-medium">Priority</label>
              <select name="priority_level" class="w-full border rounded p-2 mt-1">
                <option value="1">High</option>
                <option value="2">Medium</option>
                <option value="3" selected>Low</option>
              </select>
            </div>
            <div>
              <label class="block text-sm font-medium">Location</label>
              <select name="location_id" class="w-full border rounded p-2 mt-1" required>
                <option value="">-- Select Location --</option>
                <?php if ($locations && $locations->num_rows > 0): 
                  while ($loc = $locations->fetch_assoc()): ?>
                  <option value="<?= $loc['id'] ?>"><?= htmlspecialchars($loc['location_name']) ?></option>
                <?php endwhile; endif; ?>
              </select>
            </div>
            <button type="submit" class="bg-red-600 hover:bg-red-700 text-white px-4 py-2 rounded">
              Send Now
            </button>
          </form>
        </div>

        <!-- Saved Templates -->
        <div class="bg-white p-6 rounded-2xl shadow">
          <h3 class="text-md font-medium mb-3">Saved Templates</h3>
          <?php if ($templates && $templates->num_rows > 0): ?>
            <ul class="space-y-2">
              <?php mysqli_data_seek($templates, 0); while ($tpl = $templates->fetch_assoc()): ?>
                <li class="p-3 border rounded hover:bg-gray-50">
                  <p class="font-semibold"><?= htmlspecialchars($tpl['template_title']) ?></p>
                  <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($tpl['message_text']) ?></p>
                </li>
              <?php endwhile; ?>
            </ul>
          <?php else: ?>
            <p class="text-sm text-gray-500">No templates saved yet.</p>
          <?php endif; ?>
        </div>
      </aside>
    </div>
  </div>
</body>
</html>
