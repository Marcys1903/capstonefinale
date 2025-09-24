<?php
// fallback_language.php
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

// Role check (citizen only)
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'citizen') {
    header("Location: ../auth/login.php");
    exit();
}

$citizen_id = (int) $_SESSION['user_id'];

// Get citizen’s preferred language
$stmt = $conn->prepare("SELECT language_pref FROM users WHERE id = ?");
$stmt->bind_param("i", $citizen_id);
$stmt->execute();
$res = $stmt->get_result();
$user = $res->fetch_assoc();
$stmt->close();

$preferredLang = strtolower($user['language_pref'] ?? 'english'); // default to English
$langMap = [
    "english" => "message_en",
    "filipino" => "message_fil",
    "cebuano" => "message_ceb",
    "spanish" => "message_es",
    "chinese" => "message_cn",
    "japanese" => "message_jp",
    "korean" => "message_kr"
];

// Default fallback
$defaultLangCol = "message_en";
$langColumn = $langMap[$preferredLang] ?? $defaultLangCol;

// Fetch latest alerts
$alerts = [];
$result = $conn->query("SELECT alert_type, $langColumn, $defaultLangCol, created_at FROM alerts ORDER BY created_at DESC LIMIT 10");

if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        // Preferred language first
        $message = $row[$langColumn] ?? null;

        // Fallback to English if empty
        if (!$message || trim($message) === "") {
            $message = $row[$defaultLangCol] ?? "[No translation available]";
        }

        $alerts[] = [
            "type" => $row["alert_type"],
            "message" => $message,
            "time" => $row["created_at"]
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Alerts with Fallback</title>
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
    <h1 class="text-2xl font-bold mb-6">Alerts (Your Language with Fallback)</h1>

    <?php if (count($alerts) > 0): ?>
      <div class="space-y-4">
        <?php foreach ($alerts as $alert): ?>
          <div class="bg-white shadow rounded-xl p-5">
            <h2 class="font-semibold text-lg text-red-600"><?= htmlspecialchars($alert['type']) ?></h2>
            <p class="mt-2 text-gray-700"><?= htmlspecialchars($alert['message']) ?></p>
            <span class="block mt-2 text-sm text-gray-400">Issued: <?= date("M d, Y g:i A", strtotime($alert['time'])) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php else: ?>
      <p class="text-gray-500">No alerts available.</p>
    <?php endif; ?>
  </div>
</div>
</body>
</html>
