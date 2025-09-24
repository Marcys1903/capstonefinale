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
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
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

// Unresolved Reports = scheduled messages in the past
$unresolvedReports = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM scheduled_messages WHERE scheduled_datetime < NOW()");
if ($result) {
    $unresolvedReports = $result->fetch_assoc()['total'] ?? 0;
}

// Recent Activity = latest 5 rows (mix deliveries + users + subscriptions)
$recentActivity = [];
$sql = "
    (SELECT 'Delivery' AS type, recipient AS title, status AS detail, delivery_time AS time
     FROM delivery_metrics ORDER BY delivery_time DESC LIMIT 3)
    UNION
    (SELECT 'User' AS type, username AS title, email AS detail, created_at AS time
     FROM users ORDER BY created_at DESC LIMIT 2)
    UNION
    (SELECT 'Subscription' AS type, user_id AS title, id AS detail, updated_at AS time
     FROM subscriptions ORDER BY updated_at DESC LIMIT 2)
    ORDER BY time DESC
    LIMIT 5
";
$result = $conn->query($sql);
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $recentActivity[] = $row;
    }
}





// ==================== API CALL (Threat Types) ====================
$apiUrl = "http://localhost/CAPSTONEFINAL/admin/module/ac/api/threat_types.php";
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
    <title>LGU Emergency Management Dashboard</title>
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
            background: linear-gradient(135deg, #3b82f6, #8b5cf6);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
    </style>
</head>
<body class="antialiased min-h-screen">
    <div class="min-h-screen flex">
        <?php include 'sidebar.php'; ?>

        <div class="flex-1 lg:ml-80 ml-0">
            <div class="bg-white border-b border-slate-200 px-6 py-4 lg:px-8">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold gradient-text">Emergency Management Dashboard</h1>
                        <p class="text-slate-500 text-sm mt-1">Real-time system overview and activity monitoring</p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <div class="hidden md:flex items-center space-x-2 bg-green-50 px-3 py-2 rounded-lg">
                            <div class="w-2 h-2 bg-green-500 rounded-full animate-pulse"></div>
                            <span class="text-sm text-green-700 font-medium">System Online</span>
                        </div>
                        <div class="text-sm text-slate-500" id="current-time">
                            </div>
                    </div>
                </div>
            </div>

            <div class="p-6 lg:p-8">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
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
                                    <p class="text-xs text-slate-500">High priority alerts</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-3xl font-bold text-slate-800"><?= $activeIncidents ?></p>
                                <p class="text-sm text-slate-500 mt-1">Currently being managed</p>
                            </div>
                            <?php if($activeIncidents > 0): ?>
                                <span class="bg-red-100 text-red-700 text-xs font-medium px-2 py-1 rounded-full">Urgent</span>
                            <?php else: ?>
                                <span class="bg-green-100 text-green-700 text-xs font-medium px-2 py-1 rounded-full">Clear</span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-cyan-500 rounded-xl flex items-center justify-center shadow-sm">
                                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-700">Total Alerts Sent</h3>
                                    <p class="text-xs text-slate-500">All notifications</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-3xl font-bold text-slate-800"><?= $totalAlerts ?></p>
                                <p class="text-sm text-slate-500 mt-1">Since midnight</p>
                            </div>
                            <span class="bg-blue-100 text-blue-700 text-xs font-medium px-2 py-1 rounded-full">Delivered</span>
                        </div>
                    </div>

                    <div class="stat-card bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-4">
                            <div class="flex items-center space-x-3">
                                <div class="w-12 h-12 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-xl flex items-center justify-center shadow-sm">
                                    <svg class="w-6 h-6 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 2 2h8c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="font-semibold text-slate-700">Unresolved Reports</h3>
                                    <p class="text-xs text-slate-500">Pending review</p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-end justify-between">
                            <div>
                                <p class="text-3xl font-bold text-slate-800"><?= $unresolvedReports ?></p>
                                <p class="text-sm text-slate-500 mt-1">New user reports</p>
                            </div>
                            <?php if($unresolvedReports > 0): ?>
                                <span class="bg-yellow-100 text-yellow-700 text-xs font-medium px-2 py-1 rounded-full">Pending</span>
                            <?php else: ?>
                                <span class="bg-green-100 text-green-700 text-xs font-medium px-2 py-1 rounded-full">Up to date</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center space-x-3">
                                <div class="w-10 h-10 bg-gradient-to-r from-indigo-500 to-purple-500 rounded-lg flex items-center justify-center">
                                    <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M13 3c-4.97 0-9 4.03-9 9H1l3.89 3.89.07.14L9 12H6c0-3.87 3.13-7 7-7s7 3.13 7 7-3.13 7-7 7c-1.93 0-3.68-.79-4.94-2.06l-1.42 1.42C8.27 19.99 10.51 21 13 21c4.97 0 9-4.03 9-9s-4.03-9-9-9zm-1 5v5l4.28 2.54.72-1.21-3.5-2.08V8H12z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h2 class="text-xl font-semibold text-slate-800">Recent Activity</h2>
                                    <p class="text-sm text-slate-500">Latest system events</p>
                                </div>
                            </div>
                            <button class="text-indigo-600 hover:text-indigo-700 text-sm font-medium">View All</button>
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
                                                    <p class="text-slate-800 font-medium">Message delivered to <span class="text-indigo-600"><?= htmlspecialchars($activity['title']) ?></span></p>
                                                    <p class="text-sm text-slate-500"><?= htmlspecialchars($activity['detail']) ?></p>
                                                <?php else: ?>
                                                    <p class="text-slate-800 font-medium">User profile updated: <span class="text-green-600"><?= htmlspecialchars($activity['title']) ?></span></p>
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
                                    <p class="text-slate-500">No recent activity found</p>
                                    <p class="text-sm text-slate-400 mt-1">System activity will appear here</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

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
                                    <p class="text-sm text-slate-500">Configured threat types</p>
                                </div>
                            </div>
                            <button class="text-orange-600 hover:text-orange-700 text-sm font-medium">Manage</button>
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
                                    <p class="text-slate-500">No threat types configured</p>
                                    <p class="text-sm text-slate-400 mt-1">Set up alert categories to get started</p>
                                    <button class="mt-3 text-orange-600 hover:text-orange-700 text-sm font-medium">Configure Now</button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <div class="mt-8 bg-white rounded-xl shadow-sm border border-slate-200 p-6">
                    <h2 class="text-xl font-semibold text-slate-800 mb-6">Quick Actions</h2>
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-blue-50 hover:border-blue-200 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-blue-700">Send Alert</p>
                                <p class="text-xs text-slate-500">Create new notification</p>
                            </div>
                        </button>

                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-orange-50 hover:border-orange-200 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-orange-500 to-red-500 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-orange-700">Manage Alerts</p>
                                <p class="text-xs text-slate-500">Configure categories</p>
                            </div>
                        </button>

                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-green-50 hover:border-green-200 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-green-500 to-emerald-500 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M16 4c0-1.11.89-2 2-2s2 .89 2 2-.89 2-2 2-2-.89-2-2zm4 18v-6h2.5l-2.54-7.63A3.004 3.004 0 0 0 16.93 6H15c-.8 0-1.5.4-1.95 1.04L11.1 9.6C10.45 10.6 10.8 12 12 12.4v7.6h2v-6h2v6h4zm-7.5-10.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5S11 9.17 11 10s.67 1.5 1.5 1.5zM5.5 6c1.11 0 2-.89 2-2s-.89-2-2-2-2 .89-2 2 .89 2 2 2zm1.5 4h-2c-.8 0-1.5.4-1.95 1.04L.6 13.6C-.05 14.6.3 16 1.5 16.4V22h2v-6h2v6h2v-7.6L5.5 10z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-green-700">View Users</p>
                                <p class="text-xs text-slate-500">Citizen subscriptions</p>
                            </div>
                        </button>

                        <button class="flex items-center space-x-3 p-4 rounded-lg border border-slate-200 hover:bg-slate-50 hover:border-slate-300 transition-all duration-200 group">
                            <div class="w-10 h-10 bg-gradient-to-r from-slate-500 to-slate-600 rounded-lg flex items-center justify-center group-hover:scale-105 transition-transform">
                                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                                    <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 2 2h8c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                                </svg>
                            </div>
                            <div class="text-left">
                                <p class="font-medium text-slate-700 group-hover:text-slate-700">View Reports</p>
                                <p class="text-xs text-slate-500">System logs & audit</p>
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