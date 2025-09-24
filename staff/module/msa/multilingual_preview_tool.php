<?php
session_start();

// Restrict to Staff role
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: ../login.php");
    exit();
}

// ✅ Database Connection
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "ecsdatabase"; // adjust if needed
$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Database Connection Failed: " . $conn->connect_error);
}

// ✅ Supported Languages
$languages = ["English", "Filipino", "Japanese", "Spanish", "French", "German"];

// ✅ Handle Translation Preview
$translatedMessage = null;
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['language'])) {
    $language = $_POST['language'];

    // Dummy sample alert for preview (you can replace this with actual translation logic)
    $baseAlert = "This is a system alert. Please stay safe.";

    // Simulate translations (replace with real translation API or DB lookup)
    $translations = [
        "English"  => "This is a system alert. Please stay safe.",
        "Filipino" => "Ito ay isang alerto ng sistema. Mangyaring manatiling ligtas.",
        "Japanese" => "これはシステムの警告です。安全にお過ごしください。",
        "Spanish"  => "Esta es una alerta del sistema. Por favor manténgase seguro.",
        "French"   => "Ceci est une alerte système. Veuillez rester en sécurité.",
        "German"   => "Dies ist eine Systemwarnung. Bitte bleiben Sie sicher."
    ];

    $translatedMessage = $translations[$language] ?? $baseAlert;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <title>Multilingual Alert Preview</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 min-h-screen flex">

  <!-- Sidebar -->
  <?php include '../../sidebar.php'; ?>

  <!-- Main Content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <div class="bg-white rounded-2xl shadow p-6">

      <h1 class="text-2xl font-bold mb-6">🌍 Multilingual Alert Preview</h1>
      <p class="text-gray-600 mb-6">Select a language to preview the translated alert.</p>

      <!-- Language Selection Form -->
      <form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
        <div>
          <label class="block text-sm font-medium mb-1">Choose Language</label>
          <select name="language" class="border rounded p-2 w-full" required>
            <option value="">-- Select Language --</option>
            <?php foreach ($languages as $lang): ?>
              <option value="<?= $lang ?>" <?= isset($_POST['language']) && $_POST['language'] === $lang ? 'selected' : '' ?>>
                <?= $lang ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="flex items-end">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg w-full">
             Preview
          </button>
        </div>
      </form>

      <!-- Preview Result -->
      <?php if ($translatedMessage): ?>
        <div class="p-4 bg-gray-50 border rounded-lg shadow">
          <h2 class="text-lg font-semibold mb-2">Translated Alert:</h2>
          <p class="text-gray-800"><?= htmlspecialchars($translatedMessage) ?></p>
        </div>
      <?php endif; ?>

    </div>
  </div>
</body>
</html>
