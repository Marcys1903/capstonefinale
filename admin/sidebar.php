<?php
// Always start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in AND is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: /CAPSTONEFINAL/auth/login.php");
    exit();
}
?>
<!-- Modern Sidebar Component -->
<div class="sidebar-overlay fixed inset-0 bg-black bg-opacity-40 z-40 lg:hidden hidden" id="sidebar-overlay"></div>

<!-- Mobile Menu Toggle -->
<button id="mobile-menu-toggle" class="lg:hidden fixed top-4 left-4 z-50 bg-white text-slate-700 p-3 rounded-xl shadow-lg hover:bg-slate-50 transition-all duration-300 transform hover:scale-105 border border-slate-200" aria-label="Toggle navigation menu">
    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"></path>
    </svg>
</button>

<!-- Sidebar -->
<aside id="sidebar" class="sidebar fixed left-0 top-0 h-full w-80 
           bg-white text-slate-700 shadow-xl z-40 transform -translate-x-full 
           lg:translate-x-0 transition-transform duration-300 ease-in-out 
           overflow-y-auto scrollbar-thin scrollbar-thumb-slate-300 scrollbar-track-slate-100 border-r border-slate-200">
    
    <!-- Header -->
    <div class="flex items-center justify-between p-6 border-b border-slate-200 bg-gradient-to-r from-blue-50 to-indigo-50">
        <div class="flex items-center space-x-3">
            <div class="w-12 h-12 bg-gradient-to-r from-blue-600 to-indigo-600 rounded-xl flex items-center justify-center shadow-md">
                <svg class="w-7 h-7 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2L2 7v10c0 5.55 3.84 9.739 9 11 5.16-1.261 9-5.45 9-11V7l-10-5z"/>
                </svg>
            </div>
            <div>
                <h1 class="text-xl font-bold text-slate-800">LGU Admin Portal</h1>
                <p class="text-sm text-slate-500">Emergency Management System</p>
            </div>
        </div>
        <button id="close-sidebar" class="lg:hidden text-slate-400 hover:text-slate-600 transition-colors p-1">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
            </svg>
        </button>
    </div>

    <!-- Quick Stats -->
    <div class="p-4 bg-gradient-to-r from-slate-50 to-gray-50 border-b border-slate-200">
        <div class="grid grid-cols-2 gap-3">
            <div class="bg-white p-3 rounded-lg shadow-sm border border-slate-100">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                        <div class="w-3 h-3 bg-green-500 rounded-full"></div>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">System Status</p>
                        <p class="text-sm font-semibold text-green-600">Online</p>
                    </div>
                </div>
            </div>
            <div class="bg-white p-3 rounded-lg shadow-sm border border-slate-100">
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                        <svg class="w-4 h-4 text-blue-600" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                        </svg>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500">Active Alerts</p>
                        <p class="text-sm font-semibold text-slate-700">3</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Navigation -->
    <nav class="p-4 space-y-2">
        <!-- Dashboard -->
        <a href="/CAPSTONEFINAL/admin/dashboard.php" class="nav-item group flex items-center px-4 py-3 rounded-xl transition-all duration-200 hover:bg-blue-50 hover:border-blue-200 border border-transparent">
            <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-blue-500 to-blue-600 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/>
                </svg>
            </div>
            <div>
                <span class="font-semibold text-slate-700 group-hover:text-blue-700">Dashboard</span>
                <p class="text-xs text-slate-500">Overview & Analytics</p>
            </div>
        </a>

        <!-- Mass Notification -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-orange-50 hover:border-orange-200 border border-transparent group" data-target="mn-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-orange-500 to-red-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-orange-700">Mass Notification</span>
                        <p class="text-xs text-slate-500">Send alerts to citizens</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="mn-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-orange-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/mn/message_composer.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📝 Message Composer</a>
                <a href="/CAPSTONEFINAL/admin/module/mn/channel_dispatcher.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📡 Channel Dispatcher</a>
                <a href="/CAPSTONEFINAL/admin/module/mn/delivery_status_tracker.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📊 Delivery Status Tracker</a>
                <a href="/CAPSTONEFINAL/admin/module/mn/redundancy_failover_engine.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🔄 Redundancy Failover Engine</a>
                <a href="/CAPSTONEFINAL/admin/module/mn/priority_queue_manager.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">⚡ Priority Queue Manager</a>
            </div>
        </div>

        <!-- Alert Categorization -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-yellow-50 hover:border-yellow-200 border border-transparent group" data-target="ac-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-yellow-500 to-orange-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M1 21h22L12 2 1 21zm12-3h-2v-2h2v2zm0-4h-2v-4h2v4z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-yellow-700">Alert Categorization</span>
                        <p class="text-xs text-slate-500">Manage alert types & rules</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="ac-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-yellow-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/ac/threat_type_registry.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📋 Threat Type Registry</a>
                <a href="/CAPSTONEFINAL/admin/module/ac/severity_level_classifier.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">⚠️ Alert Rules</a>
                <a href="/CAPSTONEFINAL/admin/module/ac/geo_targeting.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🔔 Notification Settings</a>
                <a href="/CAPSTONEFINAL/admin/module/ac/custom_alert_templates.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🚨 Incident Response</a>
                <a href="/CAPSTONEFINAL/admin/module/ac/escalation_logic.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📈 Reporting</a>
            </div>
        </div>

        <!-- Two-Way Communication Interface -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-cyan-50 hover:border-cyan-200 border border-transparent group" data-target="twci-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-cyan-500 to-blue-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M20 2H4c-1.1 0-1.99.9-1.99 2L2 22l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-2 12H6v-2h12v2zm0-3H6V9h12v2zm0-3H6V6h12v2z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-cyan-700">Two-Way Communication</span>
                        <p class="text-xs text-slate-500">Chat with citizens</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="twci-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-cyan-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/twci/inbound_message_handler.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📨 Inbound Message Handler</a>
                <a href="/CAPSTONEFINAL/admin/module/twci/response_categorization_engine.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🏷️ Response Categorization Engine</a>
                <a href="/CAPSTONEFINAL/admin/module/twci/live_chat_console.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">💬 Live Chat Console</a>
                <a href="/CAPSTONEFINAL/admin/module/twci/auto_responder_bot.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🤖 Auto Responder Bot</a>
                <a href="/CAPSTONEFINAL/admin/module/twci/feedback_analyzer.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📊 Feedback Analyzer</a>
            </div>
        </div>

        <!-- Automated Warning Integration -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-purple-50 hover:border-purple-200 border border-transparent group" data-target="awi-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-purple-500 to-pink-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M12 1.5c-2.21 0-4 1.79-4 4s1.79 4 4 4 4-1.79 4-4-1.79-4-4-4zm0 6c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm6 6.5c0-2.5-2-4.5-4.5-4.5h-3C8 9.5 6 11.5 6 14v6.5c0 .83.67 1.5 1.5 1.5S9 21.33 9 20.5V19h6v1.5c0 .83.67 1.5 1.5 1.5s1.5-.67 1.5-1.5V14z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-purple-700">Automated Warning</span>
                        <p class="text-xs text-slate-500">External system integration</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="awi-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-purple-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/awi/feed_listener_n_parser.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📡 Feed Listener and Parser</a>
                <a href="/CAPSTONEFINAL/admin/module/awi/trigger_mapping_engine.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🎯 Trigger Mapping Engine</a>
                <a href="/CAPSTONEFINAL/admin/module/awi/data_validation_n_filtering.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">✅ Data Validation and Filtering</a>
                <a href="/CAPSTONEFINAL/admin/module/awi/update_frequency_controller.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">⏰ Update Frequency Controller</a>
                <a href="/CAPSTONEFINAL/admin/module/awi/integration_dashboard.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📊 Integration Dashboard</a>
            </div>
        </div>

        <!-- Multilingual Support -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-emerald-50 hover:border-emerald-200 border border-transparent group" data-target="msa-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-emerald-500 to-green-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zm6.93 6h-2.95c-.32-1.25-.78-2.45-1.38-3.56 1.84.63 3.37 1.91 4.33 3.56zM12 4.04c.83 1.2 1.48 2.53 1.91 3.96h-3.82c.43-1.43 1.08-2.76 1.91-3.96zM4.26 14C4.1 13.36 4 12.69 4 12s.1-1.36.26-2h3.38c-.08.66-.14 1.32-.14 2 0 .68.06 1.34.14 2H4.26zm.82 2h2.95c.32 1.25.78 2.45 1.38 3.56-1.84-.63-3.37-1.9-4.33-3.56zm2.95-8H5.08c.96-1.66 2.49-2.93 4.33-3.56C8.81 5.55 8.35 6.75 8.03 8zM12 19.96c-.83-1.2-1.48-2.53-1.91-3.96h3.82c-.43 1.43-1.08 2.76-1.91 3.96zM14.34 14H9.66c-.09-.66-.16-1.32-.16-2 0-.68.07-1.35.16-2h4.68c.09.65.16 1.32.16 2 0 .68-.07 1.34-.16 2zm.25 5.56c.6-1.11 1.06-2.31 1.38-3.56h2.95c-.96 1.65-2.49 2.93-4.33 3.56zM16.36 14c.08-.66.14-1.32.14-2 0-.68-.06-1.34-.14-2h3.38c.16.64.26 1.31.26 2s-.1 1.36-.26 2h-3.38z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-emerald-700">Multilingual Support</span>
                        <p class="text-xs text-slate-500">Language management</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="msa-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-emerald-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/msa/language_translation_engine.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🌐 Language Translation Engine</a>
                <a href="/CAPSTONEFINAL/admin/module/msa/localization_templates.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📄 Localization Templates</a>
                <a href="/CAPSTONEFINAL/admin/module/msa/user_language_preference_manager.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">⚙️ User Language Preference Manager</a>
                <a href="/CAPSTONEFINAL/admin/module/msa/user_fallback_language_logic.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🔄 Fallback Language Logic</a>
                <a href="/CAPSTONEFINAL/admin/module/msa/multilingual_preview_tool.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">👁️ Multilingual Preview Tool</a>
            </div>
        </div>

        <!-- Citizen Subscription -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-indigo-50 hover:border-indigo-200 border border-transparent group" data-target="cs-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-indigo-500 to-blue-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M16 4c0-1.11.89-2 2-2s2 .89 2 2-.89 2-2 2-2-.89-2-2zm4 18v-6h2.5l-2.54-7.63A3.004 3.004 0 0 0 16.93 6H15c-.8 0-1.5.4-1.95 1.04L11.1 9.6C10.45 10.6 10.8 12 12 12.4v7.6h2v-6h2v6h4zm-7.5-10.5c.83 0 1.5-.67 1.5-1.5s-.67-1.5-1.5-1.5S11 9.17 11 10s.67 1.5 1.5 1.5zM5.5 6c1.11 0 2-.89 2-2s-.89-2-2-2-2 .89-2 2 .89 2 2 2zm1.5 4h-2c-.8 0-1.5.4-1.95 1.04L.6 13.6C-.05 14.6.3 16 1.5 16.4V22h2v-6h2v6h2v-7.6L5.5 10z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-indigo-700">Citizen Subscription</span>
                        <p class="text-xs text-slate-500">Manage user preferences</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="cs-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-indigo-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/csap/user_registration_n_profile_manager.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">👤 User Registration and Profile Manager</a>
                <a href="/CAPSTONEFINAL/admin/module/csap/alert_type_selector.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🔔 Alert Type Selector</a>
                <a href="/CAPSTONEFINAL/admin/module/csap/location_based_subscription.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📍 Location-Based Subscription</a>
                <a href="/CAPSTONEFINAL/admin/module/csap/notification_channel_preferences.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📱 Notification Channel Preferences</a>
                <a href="/CAPSTONEFINAL/admin/module/csap/opt_in_out_tracker.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">✅ Opt-In/Out Tracker</a>
            </div>
        </div>

        <!-- Log and Audit Trails -->
        <div class="nav-group">
            <button class="nav-toggle w-full flex items-center justify-between px-4 py-3 rounded-xl transition-all duration-200 hover:bg-slate-50 hover:border-slate-200 border border-transparent group" data-target="log-submenu">
                <div class="flex items-center">
                    <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-slate-500 to-gray-500 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                        <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                            <path d="M14 2H6c-1.1 0-1.99.9-1.99 2L4 20c0 1.1.89 2 2 2h8c1.1 0 2-.9 2-2V8l-6-6zm2 16H8v-2h8v2zm0-4H8v-2h8v2zm-3-5V3.5L18.5 9H13z"/>
                        </svg>
                    </div>
                    <div class="text-left">
                        <span class="font-semibold text-slate-700 group-hover:text-slate-700">Log & Audit Trails</span>
                        <p class="text-xs text-slate-500">System activity tracking</p>
                    </div>
                </div>
                <svg class="w-4 h-4 transform transition-transform duration-200 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
            <div id="log-submenu" class="submenu ml-6 mt-2 space-y-1 hidden bg-slate-50/50 rounded-lg p-2">
                <a href="/CAPSTONEFINAL/admin/module/latsn/notification_history_archive.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">🗂️ Notification History Archive</a>
                <a href="/CAPSTONEFINAL/admin/module/latsn/delivery_audit_logs.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📋 Delivery Audit Logs</a>
                <a href="/CAPSTONEFINAL/admin/module/latsn/user_interaction_logs.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">👆 User Interaction Logs</a>
                <a href="/CAPSTONEFINAL/admin/module/latsn/admin_action_tracker.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">⚡ Admin Action Tracker</a>
                <a href="/CAPSTONEFINAL/admin/module/latsn/compliance_and_export_tools.php" class="submenu-item block px-4 py-2 rounded-lg text-sm text-slate-600 hover:text-slate-800 hover:bg-white hover:shadow-sm transition-all duration-150">📤 Compliance and Export Tools</a>
            </div>
        </div>

        <!-- Divider -->
        <div class="border-t border-slate-200 my-4"></div>

        <!-- Settings -->
        <a href="/CAPSTONEFINAL/admin/settings.php" class="nav-item group flex items-center px-4 py-3 rounded-xl transition-all duration-200 hover:bg-slate-50 hover:border-slate-200 border border-transparent">
            <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-slate-600 to-slate-700 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M19.14,12.94c0.04-0.3,0.06-0.61,0.06-0.94c0-0.32-0.02-0.64-0.07-0.94l2.03-1.58c0.18-0.14,0.23-0.41,0.12-0.61 l-1.92-3.32c-0.12-0.22-0.37-0.29-0.59-0.22l-2.39,0.96c-0.5-0.38-1.03-0.7-1.62-0.94L14.4,2.81c-0.04-0.24-0.24-0.41-0.48-0.41 h-3.84c-0.24,0-0.43,0.17-0.47,0.41L9.25,5.35C8.66,5.59,8.12,5.92,7.63,6.29L5.24,5.33c-0.22-0.08-0.47,0-0.59,0.22L2.74,8.87 C2.62,9.08,2.66,9.34,2.86,9.48l2.03,1.58C4.84,11.36,4.82,11.69,4.82,12s0.02,0.64,0.07,0.94l-2.03,1.58 c-0.18,0.14-0.23,0.41-0.12,0.61l1.92,3.32c0.12,0.22,0.37,0.29,0.59,0.22l2.39-0.96c0.5,0.38,1.03,0.7,1.62,0.94l0.36,2.54 c0.05,0.24,0.24,0.41,0.48,0.41h3.84c0.24,0,0.44-0.17,0.47-0.41l0.36-2.54c0.59-0.24,1.13-0.56,1.62-0.94l2.39,0.96 c0.22,0.08,0.47,0,0.59-0.22l1.92-3.32c0.12-0.22,0.07-0.47-0.12-0.61L19.14,12.94z M12,15.6c-1.98,0-3.6-1.62-3.6-3.6 s1.62-3.6,3.6-3.6s3.6,1.62,3.6,3.6S13.98,15.6,12,15.6z"/>
                </svg>
            </div>
            <div>
                <span class="font-semibold text-slate-700 group-hover:text-slate-700">Settings</span>
                <p class="text-xs text-slate-500">System configuration</p>
            </div>
        </a>

        <!-- Logout -->
        <a href="/CAPSTONEFINAL/auth/logout.php" class="nav-item group flex items-center px-4 py-3 rounded-xl transition-all duration-200 hover:bg-red-50 hover:border-red-200 border border-transparent text-red-600">
            <div class="flex items-center justify-center w-10 h-10 bg-gradient-to-r from-red-500 to-red-600 rounded-lg mr-3 group-hover:scale-105 transition-transform shadow-sm">
                <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/>
                </svg>
            </div>
            <div>
                <span class="font-semibold group-hover:text-red-700">Sign Out</span>
                <p class="text-xs text-red-400">End current session</p>
            </div>
        </a>
    </nav>

    <!-- Footer -->
    <div class="p-4 border-t border-slate-200 bg-slate-50">
        <div class="flex items-center justify-between text-sm text-slate-500">
            <div class="flex items-center space-x-2">
                <div class="w-2 h-2 bg-green-400 rounded-full animate-pulse"></div>
                <span>All systems operational</span>
            </div>
            <div class="text-xs">v2.1.0</div>
        </div>
    </div>
</aside>

<!-- JavaScript for Sidebar Functionality -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarOverlay = document.getElementById('sidebar-overlay');
    const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
    const closeSidebar = document.getElementById('close-sidebar');
    const navToggles = document.querySelectorAll('.nav-toggle');

    // Mobile menu toggle
    function toggleSidebar() {
        sidebar.classList.toggle('-translate-x-full');
        sidebarOverlay.classList.toggle('hidden');
        document.body.classList.toggle('overflow-hidden');
    }

    // Event listeners for mobile menu
    mobileMenuToggle?.addEventListener('click', toggleSidebar);
    closeSidebar?.addEventListener('click', toggleSidebar);
    sidebarOverlay?.addEventListener('click', toggleSidebar);

    // Submenu toggles
    navToggles.forEach(toggle => {
        toggle.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const submenu = document.getElementById(targetId);
            const arrow = this.querySelector('svg:last-child');
            
            if (submenu) {
                const isHidden = submenu.classList.contains('hidden');
                
                // Close all other submenus
                document.querySelectorAll('.submenu').forEach(menu => {
                    if (menu !== submenu) {
                        menu.classList.add('hidden');
                    }
                });
                
                // Reset all arrows
                document.querySelectorAll('.nav-toggle svg:last-child').forEach(arr => {
                    if (arr !== arrow) {
                        arr.style.transform = 'rotate(0deg)';
                    }
                });
                
                // Toggle current submenu
                submenu.classList.toggle('hidden');
                
                // Rotate arrow
                if (isHidden) {
                    arrow.style.transform = 'rotate(180deg)';
                    submenu.style.maxHeight = submenu.scrollHeight + 'px';
                } else {
                    arrow.style.transform = 'rotate(0deg)';
                    submenu.style.maxHeight = '0px';
                }
            }
        });
    });

    // Close sidebar on window resize if screen becomes large
    window.addEventListener('resize', function() {
        if (window.innerWidth >= 1024) {
            sidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.add('hidden');
            document.body.classList.remove('overflow-hidden');
        }
    });

    // Smooth scrolling for navigation
    document.querySelectorAll('.nav-item').forEach(item => {
        item.addEventListener('click', function(e) {
            if (window.innerWidth < 1024) {
                setTimeout(toggleSidebar, 150);
            }
        });
    });

    // Add active state to current page
    const currentPath = window.location.pathname;
    document.querySelectorAll('.nav-item, .submenu-item').forEach(link => {
        if (link.getAttribute('href') && currentPath.includes(link.getAttribute('href'))) {
            link.classList.add('bg-blue-100', 'border-blue-300', 'text-blue-700');
            
            // If it's a submenu item, open its parent
            if (link.classList.contains('submenu-item')) {
                const submenu = link.closest('.submenu');
                const toggle = document.querySelector(`[data-target="${submenu.id}"]`);
                if (submenu && toggle) {
                    submenu.classList.remove('hidden');
                    const arrow = toggle.querySelector('svg:last-child');
                    if (arrow) arrow.style.transform = 'rotate(180deg)';
                }
            }
        }
    });
});
</script>

<!-- Custom Styles -->
<style>
.scrollbar-thin::-webkit-scrollbar {
    width: 6px;
}
.scrollbar-thin::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 3px;
}
.scrollbar-thin::-webkit-scrollbar-thumb {
    background: #cbd5e1;
    border-radius: 3px;
}
.scrollbar-thin::-webkit-scrollbar-thumb:hover {
    background: #94a3b8;
}

.submenu {
    overflow: hidden;
    transition: max-height 0.3s ease-in-out;
}

.nav-toggle svg:last-child {
    transition: transform 0.2s ease-in-out;
}

/* Improved mobile responsiveness */
@media (max-width: 1023px) {
    .sidebar {
        box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }
}

/* Smooth transitions for all interactive elements */
.nav-item, .nav-toggle, .submenu-item {
    transition: all 0.2s ease-in-out;
}

/* Better focus states for accessibility */
.nav-item:focus,
.nav-toggle:focus,
.submenu-item:focus {
    outline: 2px solid #3b82f6;
    outline-offset: 2px;
}
</style>