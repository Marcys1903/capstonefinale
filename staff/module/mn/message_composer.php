<?php
session_start();
// Redirect if the user is not a staff
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: /auth/login.php");
    exit();
}

// ==================== DATABASE CONNECTION ====================
$host = "127.0.0.1";   
$user = "root";        
$pass = "";            
$dbname = "ecsdatabase"; // change if needed
$port = 3306;          

$conn = new mysqli($host, $user, $pass, $dbname, $port);
if ($conn->connect_error) {
    die(json_encode(["success" => false, "message" => "DB Connection failed: " . $conn->connect_error]));
}

// Fetch templates
$templates = $conn->query("SELECT id, template_title, message_text, created_at 
                           FROM scheduled_messages 
                           ORDER BY created_at DESC");

// Fetch schedules
$schedules = $conn->query("SELECT id, template_title, send_time, recurrence, enabled 
                           FROM scheduled_messages 
                           ORDER BY send_time DESC");
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Draft & Schedule Alerts - Staff</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <header class="mb-6">
      <h1 class="text-2xl font-semibold">Draft & Schedule Alerts</h1>
      <p class="text-sm text-gray-600">Staff can draft alerts, save templates, and set scheduling rules</p>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

      <!-- Composer -->
      <section class="lg:col-span-2 bg-white p-6 rounded-2xl shadow">
        <h2 class="text-lg font-medium mb-4">Compose Alert / Template</h2>
        <form method="POST" action="message_composer.php" class="space-y-4">
          <div>
            <label class="block text-sm font-medium text-gray-700">Template Title</label>
            <input type="text" name="template_title" required class="w-full border rounded p-2 mt-1">
          </div>
          <div>
            <label class="block text-sm font-medium text-gray-700">Message Content</label>
            <textarea name="message_text" rows="4" required class="w-full border rounded p-2 mt-1"></textarea>
          </div>
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded">
            Save Template
          </button>
        </form>
      </section>

      <!-- Templates & Scheduler -->
      <aside class="space-y-6">

        <!-- Saved Templates -->
        <div class="bg-white p-6 rounded-2xl shadow">
          <h3 class="text-md font-medium mb-3">Saved Templates</h3>
          <?php if ($templates && $templates->num_rows > 0): ?>
            <ul class="space-y-2">
              <?php while ($tpl = $templates->fetch_assoc()): ?>
                <li class="p-3 border rounded hover:bg-gray-50">
                  <p class="font-semibold text-gray-800"><?= htmlspecialchars($tpl['template_title']) ?></p>
                  <p class="text-sm text-gray-600 truncate"><?= htmlspecialchars($tpl['message_text']) ?></p>
                  <p class="text-xs text-gray-400"><?= $tpl['created_at'] ?></p>
                </li>
              <?php endwhile; ?>
            </ul>
          <?php else: ?>
            <p class="text-sm text-gray-500">No templates saved yet.</p>
          <?php endif; ?>
        </div>

        <!-- Schedule Creation -->
        <div class="bg-white p-6 rounded-2xl shadow">
          <h3 class="text-md font-medium mb-3">Schedule an Alert</h3>
          <form method="POST" action="message_composer.php" class="space-y-3">
            <div>
              <label class="block text-sm font-medium text-gray-700">Template</label>
              <select name="template_id" required class="w-full border rounded p-2 mt-1">
                <?php
                  $tpls = $conn->query("SELECT id, template_title FROM scheduled_messages");
                  if ($tpls && $tpls->num_rows > 0):
                    while ($t = $tpls->fetch_assoc()):
                ?>
                  <option value="<?= $t['id'] ?>"><?= htmlspecialchars($t['template_title']) ?></option>
                <?php endwhile; endif; ?>
              </select>
            </div>

            <!-- Send Time Inputs -->
            <div id="sendTimeWrapper">
              <label class="block text-sm font-medium text-gray-700">Send Time</label>
              <input type="datetime-local" name="send_time" id="send_time_full" class="w-full border rounded p-2 mt-1">
              <input type="time" name="send_time_daily" id="send_time_daily" class="hidden w-full border rounded p-2 mt-1">
              <div id="weeklyWrapper" class="hidden mt-2">
                <select name="send_day_weekly" class="w-full border rounded p-2 mt-1">
                  <option value="monday">Monday</option>
                  <option value="tuesday">Tuesday</option>
                  <option value="wednesday">Wednesday</option>
                  <option value="thursday">Thursday</option>
                  <option value="friday">Friday</option>
                  <option value="saturday">Saturday</option>
                  <option value="sunday">Sunday</option>
                </select>
                <input type="time" name="send_time_weekly" class="w-full border rounded p-2 mt-2">
              </div>
            </div>

            <!-- Recurrence -->
            <div>
              <label class="block text-sm font-medium text-gray-700">Recurrence</label>
              <select name="recurrence" id="recurrence" class="w-full border rounded p-2 mt-1">
                <option value="none">None</option>
                <option value="daily">Daily</option>
                <option value="weekly">Weekly</option>
              </select>
            </div>

            <div class="flex items-center">
              <input type="checkbox" name="enabled" id="enabled" class="mr-2">
              <label for="enabled" class="text-sm text-gray-700">Enabled</label>
            </div>
            <button type="submit" class="bg-green-600 hover:bg-green-700 text-white px-4 py-2 rounded">
              Save Schedule
            </button>
          </form>
        </div>

        <!-- Existing Schedules -->
        <div class="bg-white p-6 rounded-2xl shadow">
          <h3 class="text-md font-medium mb-3">Scheduled Alerts</h3>
          <?php if ($schedules && $schedules->num_rows > 0): ?>
            <table class="w-full border-collapse text-sm">
              <thead>
                <tr class="bg-gray-100">
                  <th class="border p-2">Template</th>
                  <th class="border p-2">Send Time</th>
                  <th class="border p-2">Recurrence</th>
                  <th class="border p-2">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php while ($sch = $schedules->fetch_assoc()): ?>
                  <tr>
                    <td class="border p-2"><?= htmlspecialchars($sch['template_title']) ?></td>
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
      </aside>

    </div>
  </div>

<script>
  const recurrence = document.getElementById("recurrence");
  const fullInput = document.getElementById("send_time_full");
  const dailyInput = document.getElementById("send_time_daily");
  const weeklyWrapper = document.getElementById("weeklyWrapper");

  function toggleInputs() {
    if (recurrence.value === "daily") {
      fullInput.classList.add("hidden"); fullInput.disabled = true;
      weeklyWrapper.classList.add("hidden");
      dailyInput.classList.remove("hidden"); dailyInput.disabled = false;
    } else if (recurrence.value === "weekly") {
      fullInput.classList.add("hidden"); fullInput.disabled = true;
      dailyInput.classList.add("hidden"); dailyInput.disabled = true;
      weeklyWrapper.classList.remove("hidden");
    } else {
      fullInput.classList.remove("hidden"); fullInput.disabled = false;
      dailyInput.classList.add("hidden"); dailyInput.disabled = true;
      weeklyWrapper.classList.add("hidden");
    }
  }

  recurrence.addEventListener("change", toggleInputs);
  toggleInputs(); // Run on load
</script>

</body>
</html>
