<?php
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

session_start();

// ✅ Staff-only restriction
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'staff') {
    header("Location: login.php");
    exit;
}

// ==================== DASHBOARD QUERIES ====================

// Active Incidents = high-priority rules (priority 1–3)
$activeIncidents = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM priority_rules WHERE priority_level <= 3");
if ($result) {
    $activeIncidents = $result->fetch_assoc()['total'] ?? 0;
}

// Total Alerts Sent = count of all deliveries
$totalAlerts = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM delivery_metrics");
if ($result) {
    $totalAlerts = $result->fetch_assoc()['total'] ?? 0;
}

// Unresolved Reports = scheduled messages in the past that still exist
$unresolvedReports = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM scheduled_messages WHERE scheduled_datetime < NOW()");
if ($result) {
    $unresolvedReports = $result->fetch_assoc()['total'] ?? 0;
}

// Recent Activity = latest 5 rows (mix deliveries + users)
$recentActivity = [];
$sql = "
    (SELECT 'Delivery' AS type, CONCAT('Notification #', notification_id) AS title,
            CASE WHEN delivered = 1 THEN 'Delivered' ELSE 'Pending' END AS detail,
            delivery_time AS time
     FROM delivery_metrics
     ORDER BY delivery_time DESC LIMIT 3)
    UNION
    (SELECT 'User' AS type, username AS title, email AS detail, updated_at AS time
     FROM users
     ORDER BY updated_at DESC LIMIT 2)
    ORDER BY time DESC
    LIMIT 5
";




$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentActivity[] = $row;
    }
}

// ✅ Changed API path from admin → staff
$apiUrl = "http://localhost/CAPSTONEFINAL/staff/module/ac/api/threat_types.php";

$response = file_get_contents($apiUrl);

if ($response === FALSE) {
    $threatTypes = [];
} else {
    $threatTypes = json_decode($response, true) ?? [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Staff Emergency Management Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
        }
        .stat-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .activity-item {
            transition: all 0.2s ease;
        }
        .activity-item:hover {
            background-color: #f8fafc;
            transform: translateX(4px);
        }
        .gradient-text {
            background: linear-gradient(135deg, #10b981, #059669);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .staff-badge {
            background: linear-gradient(135deg, #10b981, #059669);
        }
    </style>
</head>
<body class="antialiased min-h-screen">
    <div class="min-h-screen flex">
        <?php include 'sidebar.php'; ?>

        <div class="flex-1 lg:ml-80 ml-0">
            <!-- Header -->
            <div class="bg-white border-b border-slate-200 px-6 py-4 lg:px-8">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="flex items-center space-x-3">
                            <h1 class="text-2xl font-bold gradient-text">Staff Dashboard</h1>
                            <span class="staff-badge text-white text-xs font-medium px-3 py-1 rounded-full">Staff Portal</span>
                        </div>
                        <p class="text-slate-500 text-sm mt-1">Emergency response staff interface</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="hidden md:flex items-center space-x-2 bg-green-50 px-3 py-2 rounded-lg">
                            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span class="text-sm text-green-700 font-medium">System Online</span>
                        </div>
                        <div class="text-sm text-slate-500" id="current-time"></div>
                    </div>
                </div>
            </div>

            <!-- Main Dashboard Content -->
            <div class="p-6 lg:p-8">
                <!-- Stats Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
                    <!-- Active Incidents Card -->
                    <div class="stat-card bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gradient-to-r from-red-500 to-orange-500 rounded-xl flex items-center justify-center shadow-sm">
                                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-700">Active Incidents</h3>
                                    <p class="text-xs text-slate-500">Requiring attention</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-3xl font-bold text-slate-800"><?= $activeIncidents ?></p>
                                <p class="text-sm text-slate-500 mt-1">High priority cases</p>
                            </div>
                            <?php if($activeIncidents > 0): ?>
                                <span class="bg-red-100 text-red-700 text-xs font-medium px-2 py-1 rounded-full">Action Needed</span>
                            <?php else: ?>
                                <span class="bg-green-100 text-green-700 text-xs font-medium px-2 py-1 rounded-full">All Clear</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Total Alerts Card -->
                    <div class="stat-card bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center shadow-sm">
                                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-700">Alerts Processed</h3>
                                    <p class="text-xs text-slate-500">Total dispatched</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-3xl font-bold text-slate-800"><?= $totalAlerts ?></p>
                                <p class="text-sm text-slate-500 mt-1">Since midnight</p>
                            </div>
                            <span class="bg-blue-100 text-blue-700 text-xs font-medium px-2 py-1 rounded-full">Processed</span>
                        </div>
                    </div>

                    <!-- Pending Tasks Card -->
                    <div class="stat-card bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl flex items-center justify-center shadow-sm">
                                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-700">Pending Tasks</h3>
                                    <p class="text-xs text-slate-500">Awaiting response</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-3xl font-bold text-slate-800"><?= $unresolvedReports ?></p>
                                <p class="text-sm text-slate-500 mt-1">Requires follow-up</p>
                            </div>
                            <?php if($unresolvedReports > 0): ?>
                                <span class="bg-yellow-100 text-yellow-700 text-xs font-medium px-2 py-1 rounded-full">Pending</span>
                            <?php else: ?>
                                <span class="bg-green-100 text-green-700 text-xs font-medium px-2 py-1 rounded-full">Complete</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Two Column Layout -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <!-- Recent Activity -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gradient-to-r from-emerald-500 to-green-500 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-800">Recent Activity</h2>
                                    <p class="text-sm text-slate-500">Staff operations log</p>
                                </div>
                            </div>
                            <button class="text-emerald-600 hover:text-emerald-700 text-sm font-medium">View All</button>
                        </div>

                        <div class="space-y-4">
                            <?php if (!empty($recentActivity)): ?>
                                <?php foreach ($recentActivity as $activity): ?>
                                    <div class="activity-item p-4 rounded-lg border border-slate-100">
                                        <div class="flex items-start space-x-3">
                                            <?php if ($activity['type'] === 'Delivery'): ?>
                                                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                                    <svg class="w-4 h-4 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                                    </svg>
                                                </div>
                                            <?php else: ?>
                                                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center flex-shrink-0 mt-1">
                                                    <svg class="w-4 h-4 text-green-600" fill="currentColor" viewBox="0 0 24 24">
                                                        <path d="M12 2C13.1 2 14 2.9 14 4C14 5.1 13.1 6 12 6C10.9 6 10 5.1 10 4C10 2.9 10.9 2 12 2ZM21 9V7L15 1C14.7 0.7 14.4 0.5 14 0.5S13.3 0.7 13 1L7 7V9L13 15L19 9Z"/>
                                                    </svg>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <div class="flex-1 min-w-0">
                                                <?php if ($activity['type'] === 'Delivery'): ?>
                                                    <p class="text-slate-800 font-medium">Alert sent to <span class="text-emerald-600"><?= htmlspecialchars($activity['title']) ?></span></p>
                                                    <p class="text-sm text-slate-500"><?= htmlspecialchars($activity['detail']) ?></p>
                                                <?php else: ?>
                                                    <p class="text-slate-800 font-medium">User update: <span class="text-green-600"><?= htmlspecialchars($activity['title']) ?></span></p>
                                                    <p class="text-sm text-slate-500"><?= htmlspecialchars($activity['detail']) ?></p>
                                                <?php endif; ?>
                                                <p class="text-xs text-slate-400 mt-1"><?= date("M d, Y • g:i A", strtotime($activity['time'])) ?></p>
                                            </div>

                                            <div class="flex-shrink-0">
                                                <?php if ($activity['type'] === 'Delivery'): ?>
                                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-blue-100 text-blue-700 rounded-full">Alert</span>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-green-100 text-green-700 rounded-full">User</span>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="text-center py-8">
                                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <svg class="w-8 h-8 text-slate-400" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
                                        </svg>
                                    </div>
                                    <p class="text-slate-500">No recent activity</p>
                                    <p class="text-sm text-slate-400 mt-1">Activity will appear here when available</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Alert Categories Overview -->
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-red-500 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-800">Alert Categories</h2>
                                    <p class="text-sm text-slate-500">Available threat types</p>
                                </div>
                            </div>
                            <button class="text-orange-600 hover:text-orange-700 text-sm font-medium">View Details</button>
                        </div>

                        <div class="space-y-3">
                            <?php if (!empty($threatTypes)): ?>
                                <?php foreach (array_slice($threatTypes, 0, 5) as $threat): ?>
                                    <div class="p-4 rounded-lg border border-slate-100 hover:bg-slate-50 transition-colors">
                                        <div class="flex items-center justify-between">
                                            <div class="flex-1">
                                                <h4 class="font-medium text-slate-800"><?= htmlspecialchars($threat['threat_name']) ?></h4>
                                                <p class="text-sm text-slate-600 mt-1"><?= htmlspecialchars($threat['description']) ?></p>
                                            </div>
                                            <div class="ml-4">
                                                <?php 
                                                $severity = (int)$threat['severity_level'];
                                                if ($severity <= 2) {
                                                    echo '<span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-red-100 text-red-700 rounded-full">Critical</span>';
                                                } elseif ($severity <= 4) {
                                                    echo '<span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-yellow-100 text-yellow-700 rounded-full">High</span>';
                                                } else {
                                                    echo '<span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-green-100 text-green-700 rounded-full">Medium</span>';
                                                }
                                                ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                
                                <?php if (count($threatTypes) > 5): ?>
                                    <div class="text-center pt-2">
                                        <p class="text-sm text-slate-500">And <?= count($threatTypes) - 5 ?> more categories...</p>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <div class="text-center py-8">
                                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <svg class="w-8 h-8 text-slate-400" fill="currentColor" viewBox="0 0 24 24">
                                            <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                                        </svg>
                                    </div>
                                    <p class="text-slate-500">No threat categories available</p>
                                    <p class="text-sm text-slate-400 mt-1">Contact admin to configure alert types</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Staff Quick Actions -->
                <div class="mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-xl font-semibold text-slate-800 mb-6">Staff Actions</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-emerald-50 hover:border-emerald-200 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-emerald-500 to-green-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-emerald-700">Process Alert</p>
                                <p class="text-xs text-slate-500">Handle emergency notifications</p>
                            </div>
                        </button>

                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-blue-50 hover:border-blue-200 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-blue-700">Respond to Citizens</p>
                                <p class="text-xs text-slate-500">Handle incoming messages</p>
                            </div>
                        </button>

                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-slate-50 hover:border-slate-300 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-slate-500 to-slate-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 2 2h8c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-slate-700">View Activity Logs</p>
                                <p class="text-xs text-slate-500">Check system records</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function updateTime() {
            const now = new Date();
            const options = { 
                weekday: 'long', 
                year: 'numeric', 
                month: 'long', 
                day: 'numeric', 
                hour: 'numeric', 
                minute: 'numeric', 
                second: 'numeric' 
            };
            const formattedTime = now.toLocaleDateString('en-US', options).replace(',', ' •') + ', ' + now.toLocaleTimeString('en-US');
            
            const timeElement = document.getElementById('current-time');
            if (timeElement) {
                timeElement.textContent = formattedTime;
            }
        }

        updateTime();
        setInterval(updateTime, 1000);
    </script>
</body>
</html>