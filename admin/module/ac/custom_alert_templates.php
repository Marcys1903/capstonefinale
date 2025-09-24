<?php
session_start();

// ==================== Restrict to Admin role ====================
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
    die("DB Connection failed: " . $conn->connect_error);
}

// ==================== Ensure Table Exists ====================
$conn->query("
CREATE TABLE IF NOT EXISTS custom_alert_templates (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    body TEXT NOT NULL,
    status ENUM('draft','pending','approved','rejected') DEFAULT 'draft',
    created_by VARCHAR(100) NOT NULL,
    approved_by VARCHAR(100) DEFAULT NULL,
    approved_at DATETIME DEFAULT NULL,
    reject_reason TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
");

function json_exit($arr) {
    header('Content-Type: application/json');
    echo json_encode($arr);
    exit();
}

// ==================== AJAX Actions ====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $admin = $_SESSION['username'] ?? "Admin";

    if ($action === 'create') {
        $title = trim($_POST['title'] ?? '');
        $body  = trim($_POST['body'] ?? '');
        if ($title === '' || $body === '') json_exit(['success'=>false,'msg'=>'Fields required']);

        $stmt = $conn->prepare("INSERT INTO custom_alert_templates (title, body, created_by) VALUES (?, ?, ?)");
        if (!$stmt) json_exit(['success'=>false,'msg'=>$conn->error]);
        $stmt->bind_param("sss", $title, $body, $admin);
        $ok = $stmt->execute();
        $stmt->close();
        json_exit(['success'=>$ok]);
    }

    if ($action === 'submit') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE custom_alert_templates SET status='pending' WHERE id=?");
        if (!$stmt) json_exit(['success'=>false,'msg'=>$conn->error]);
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        json_exit(['success'=>$ok]);
    }

    if ($action === 'approve') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("UPDATE custom_alert_templates 
            SET status='approved', approved_by=?, approved_at=NOW(), reject_reason=NULL 
            WHERE id=?");
        if (!$stmt) json_exit(['success'=>false,'msg'=>$conn->error]);
        $stmt->bind_param("si", $admin, $id);
        $ok = $stmt->execute();
        $stmt->close();
        json_exit(['success'=>$ok]);
    }

    if ($action === 'reject') {
        $id = intval($_POST['id'] ?? 0);
        $reason = trim($_POST['reason'] ?? '');
        $stmt = $conn->prepare("UPDATE custom_alert_templates SET status='rejected', reject_reason=? WHERE id=?");
        if (!$stmt) json_exit(['success'=>false,'msg'=>$conn->error]);
        $stmt->bind_param("si", $reason, $id);
        $ok = $stmt->execute();
        $stmt->close();
        json_exit(['success'=>$ok]);
    }

    if ($action === 'delete') {
        $id = intval($_POST['id'] ?? 0);
        $stmt = $conn->prepare("DELETE FROM custom_alert_templates WHERE id=?");
        if (!$stmt) json_exit(['success'=>false,'msg'=>$conn->error]);
        $stmt->bind_param("i", $id);
        $ok = $stmt->execute();
        $stmt->close();
        json_exit(['success'=>$ok]);
    }
}

// ==================== Fetch All Templates ====================
$res = $conn->query("SELECT * FROM custom_alert_templates ORDER BY created_at DESC");
$templates = [];
if ($res) {
    while ($r = $res->fetch_assoc()) $templates[] = $r;
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1"/>
  <title>Custom Alert Templates - Admin</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

  <!-- Sidebar -->
  <?php include $_SERVER['DOCUMENT_ROOT'] . "/CAPSTONEFINAL/admin/sidebar.php"; ?>

  <!-- Main content -->
  <div class="flex-1 ml-80 p-10 overflow-y-auto">
    <h1 class="text-2xl font-bold mb-4">Custom Alert Templates</h1>
    <p class="text-gray-600 mb-6">Create and manage standardized alert templates with approval workflow.</p>

    <!-- Create Form -->
    <div class="bg-white p-6 rounded-lg shadow mb-8">
      <h2 class="text-lg font-semibold mb-4">Create New Template</h2>
      <form id="createForm" class="space-y-4">
        <div>
          <label class="block text-sm font-medium">Title</label>
          <input name="title" class="mt-1 w-full border rounded p-2" required>
        </div>
        <div>
          <label class="block text-sm font-medium">Message Body</label>
          <textarea name="body" rows="4" class="mt-1 w-full border rounded p-2" required></textarea>
        </div>
        <button class="bg-blue-600 text-white px-4 py-2 rounded">Save Draft</button>
      </form>
    </div>

    <!-- Templates List -->
    <div class="bg-white p-6 rounded-lg shadow">
      <h2 class="text-lg font-semibold mb-4">Templates</h2>
      <table class="min-w-full text-sm">
        <thead class="bg-gray-100">
          <tr>
            <th class="px-4 py-2 text-left">Title</th>
            <th class="px-4 py-2">Status</th>
            <th class="px-4 py-2">Created</th>
            <th class="px-4 py-2">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($templates as $t): ?>
          <tr class="border-t">
            <td class="px-4 py-2 font-medium"><?= htmlspecialchars($t['title']) ?></td>
            <td class="px-4 py-2">
              <span class="px-2 py-1 rounded text-xs
                <?= $t['status']==='approved'?'bg-green-100 text-green-700':
                    ($t['status']==='pending'?'bg-yellow-100 text-yellow-700':
                    ($t['status']==='rejected'?'bg-red-100 text-red-700':'bg-gray-100 text-gray-700')) ?>">
                <?= ucfirst($t['status']) ?>
              </span>
            </td>
            <td class="px-4 py-2"><?= date("M d, Y H:i", strtotime($t['created_at'])) ?></td>
            <td class="px-4 py-2 space-x-2">
              <?php if ($t['status']==='draft'): ?>
                <button onclick="submitForApproval(<?= $t['id'] ?>)" class="bg-yellow-500 text-white px-2 py-1 rounded text-xs">Submit</button>
              <?php endif; ?>
              <?php if ($t['status']==='pending'): ?>
                <button onclick="approveTemplate(<?= $t['id'] ?>)" class="bg-green-600 text-white px-2 py-1 rounded text-xs">Approve</button>
                <button onclick="rejectTemplate(<?= $t['id'] ?>)" class="bg-red-600 text-white px-2 py-1 rounded text-xs">Reject</button>
              <?php endif; ?>
              <button onclick="deleteTemplate(<?= $t['id'] ?>)" class="bg-gray-600 text-white px-2 py-1 rounded text-xs">Delete</button>
            </td>
          </tr>
          <?php endforeach; ?>
          <?php if (empty($templates)): ?>
          <tr><td colspan="4" class="text-center py-4 text-gray-500">No templates yet</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

<script>
document.getElementById('createForm').addEventListener('submit', async e => {
  e.preventDefault();
  let formData = new FormData(e.target);
  formData.append('action','create');
  let res = await fetch('',{method:'POST',body:formData});
  let data = await res.json();
  if(data.success) location.reload(); else alert(data.msg||'Failed');
});

async function submitForApproval(id){
  let fd=new FormData(); fd.append('action','submit'); fd.append('id',id);
  let res=await fetch('',{method:'POST',body:fd}); let d=await res.json();
  if(d.success) location.reload();
}

async function approveTemplate(id){
  let fd=new FormData(); fd.append('action','approve'); fd.append('id',id);
  let res=await fetch('',{method:'POST',body:fd}); let d=await res.json();
  if(d.success) location.reload();
}

async function rejectTemplate(id){
  let reason=prompt("Reason for rejection?");
  if(!reason) return;
  let fd=new FormData(); fd.append('action','reject'); fd.append('id',id); fd.append('reason',reason);
  let res=await fetch('',{method:'POST',body:fd}); let d=await res.json();
  if(d.success) location.reload();
}

async function deleteTemplate(id){
  if(!confirm("Delete this template?")) return;
  let fd=new FormData(); fd.append('action','delete'); fd.append('id',id);
  let res=await fetch('',{method:'POST',body:fd}); let d=await res.json();
  if(d.success) location.reload();
}
</script>
</body>
</html>
