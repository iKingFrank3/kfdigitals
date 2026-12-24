<?php
/**
 * KF Digitals 2.0 - Admin Dashboard (SPA Shell)
 * Uses hash-based routing with modular JS like HopSkipLeads
 */

require_once __DIR__ . '/../assets/php/config.php';
require_once __DIR__ . '/../assets/php/auth.php';

init_session();
require_auth('admin');

$user = get_logged_in_user();
$connection = get_db_connection();

// Gather dashboard stats
$stats = [];
$result = $connection->query("SELECT COUNT(*) as c FROM users WHERE role = 'user'");
$stats['users'] = $result->fetch_assoc()['c'];

$result = $connection->query("SELECT COUNT(*) as c FROM users WHERE role = 'va'");
$stats['vas'] = $result->fetch_assoc()['c'];

$result = $connection->query("SELECT COUNT(*) as c FROM user_templates");
$stats['templates'] = $result->fetch_assoc()['c'];

// Count prospects as leads with username set (prospects table is now just for login)
$result = $connection->query("SELECT COUNT(*) as c FROM leads WHERE username IS NOT NULL AND username != ''");
$stats['prospects'] = $result->fetch_assoc()['c'];

// Check if leads table exists
$leads_count = 0;
$check = $connection->query("SHOW TABLES LIKE 'leads'");
if ($check && $check->num_rows > 0) {
    $result = $connection->query("SELECT COUNT(*) as c FROM leads");
    $leads_count = $result->fetch_assoc()['c'];
}
$stats['leads'] = $leads_count;

// Lead stats by status
$lead_stats = ['new' => 0, 'contacted' => 0, 'qualified' => 0, 'proposal_sent' => 0, 'needs_template' => 0, 'won' => 0];
if ($check && $check->num_rows > 0) {
    $result = $connection->query("SELECT lead_status, COUNT(*) as c FROM leads GROUP BY lead_status");
    while ($row = $result->fetch_assoc()) {
        $lead_stats[$row['lead_status']] = (int)$row['c'];
    }
}
$stats['lead_stats'] = $lead_stats;

// Support tickets count
$tickets_count = 0;
$check_tickets = $connection->query("SHOW TABLES LIKE 'support_tickets'");
if ($check_tickets && $check_tickets->num_rows > 0) {
    $result = $connection->query("SELECT COUNT(*) as c FROM support_tickets WHERE status NOT IN ('closed','resolved')");
    $tickets_count = $result->fetch_assoc()['c'];
}
$stats['open_tickets'] = $tickets_count;

// Contact submissions count
$contacts_count = 0;
$check_contacts = $connection->query("SHOW TABLES LIKE 'contact_submissions'");
if ($check_contacts && $check_contacts->num_rows > 0) {
    $result = $connection->query("SELECT COUNT(*) as c FROM contact_submissions WHERE status IN ('new','contacted')");
    $contacts_count = $result->fetch_assoc()['c'];
}
$stats['pending_contacts'] = $contacts_count;

// Active projects (published user_templates)
$active_projects = 0;
$result = $connection->query("SELECT COUNT(*) as c FROM user_templates WHERE status = 'published'");
if ($result) { $active_projects = (int)$result->fetch_assoc()['c']; }
$stats['active_projects'] = $active_projects;

// Total users
$result = $connection->query("SELECT COUNT(*) as c FROM users");
$stats['total_users'] = (int)$result->fetch_assoc()['c'];

// Recent activity
$result = $connection->query("
    SELECT al.*, u.username, u.email 
    FROM activity_log al 
    LEFT JOIN users u ON al.user_id = u.id 
    ORDER BY al.created_at DESC 
    LIMIT 20
");
$recent_activity = [];
while ($row = $result->fetch_assoc()) {
    $recent_activity[] = $row;
}

close_db_connection($connection);

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf_token" content="<?= $csrf_token ?>">
    <title>Admin Dashboard | KF Digitals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' },
                        surface: { 50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',800:'#1e293b',900:'#0f172a',950:'#020617' }
                    }
                }
            }
        }
    </script>
    <style>
        .gradient-accent { background: linear-gradient(135deg, #6366f1, #8b5cf6); }
        .sidebar-link.active { background: rgba(99,102,241,0.15); color: #818cf8; border-left-color: #6366f1; }
        .glass { background: rgba(255,255,255,0.03); border: 1px solid rgba(255,255,255,0.06); }
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #334155; border-radius: 3px; }
        .status-new { background: #dbeafe; color: #1e40af; }
        .status-contacted { background: #fef3c7; color: #92400e; }
        .status-qualified { background: #d1fae5; color: #065f46; }
        .status-proposal_sent { background: #ede9fe; color: #5b21b6; }
        .status-won { background: #d1fae5; color: #065f46; }
        .status-lost { background: #fee2e2; color: #991b1b; }
        .status-not_interested { background: #f1f5f9; color: #475569; }
        .status-needs_template { background: #fce7f3; color: #be185d; }
        .status-open { background: #dbeafe; color: #1e40af; }
        .status-in_progress { background: #fef3c7; color: #92400e; }
        .status-waiting_customer { background: #ede9fe; color: #5b21b6; }
        .status-resolved { background: #d1fae5; color: #065f46; }
        .status-closed { background: #f1f5f9; color: #475569; }
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .status-contacted { background: #fef3c7; color: #92400e; }
        .status-draft { background: #e0e7ff; color: #3730a3; }
        .status-preview { background: #fef3c7; color: #92400e; }
        .status-published { background: #d1fae5; color: #065f46; }
        .status-archived { background: #f1f5f9; color: #475569; }
        .status-scheduled { background: #dbeafe; color: #1e40af; }
        .priority-urgent { background: #fecaca; color: #b91c1c; }
        .priority-high { background: #fee2e2; color: #dc2626; }
        .priority-medium { background: #fef3c7; color: #d97706; }
        .priority-low { background: #dbeafe; color: #2563eb; }
        .modal-overlay { background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); }
        .pb-section { transition: all 0.2s ease; }
        .pb-section-body { transition: all 0.2s ease; }
        .pb-chevron { transition: transform 0.2s ease; }
        .rotate-180 { transform: rotate(180deg); }
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 bg-surface-900 border-r border-white/5 flex flex-col shrink-0 transition-all duration-300 lg:translate-x-0 -translate-x-full fixed lg:relative z-40 h-full">
            <div class="p-5 border-b border-white/5">
                <a href="/admin/dashboard.php" class="flex items-center gap-2 text-lg font-bold">
                    <div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div>
                    KF Digitals
                </a>
            </div>
            <nav class="flex-1 py-4 overflow-y-auto" id="sidebar-nav">
                <a href="#dashboard" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="dashboard">
                    <i class="fas fa-home w-5 text-center"></i> Dashboard
                </a>
                <a href="#users" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="users">
                    <i class="fas fa-users w-5 text-center"></i> Users
                </a>
                <a href="#vas" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="vas">
                    <i class="fas fa-user-tie w-5 text-center"></i> Virtual Assistants
                </a>
                <a href="#leads" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="leads">
                    <i class="fas fa-crosshairs w-5 text-center"></i> Leads / CRM
                </a>
                <a href="#templates" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="templates">
                    <i class="fas fa-palette w-5 text-center"></i> Templates
                </a>
                <a href="#calendar" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="calendar">
                    <i class="fas fa-calendar-alt w-5 text-center"></i> Calendar
                </a>
                <a href="#analytics" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="analytics">
                    <i class="fas fa-chart-bar w-5 text-center"></i> Analytics
                </a>
                <a href="#prospects" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="prospects">
                    <i class="fas fa-user-plus w-5 text-center"></i> Prospects
                </a>
                <a href="#support" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="support">
                    <i class="fas fa-headset w-5 text-center"></i> Support / Contacts
                </a>
                <a href="#settings" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="settings">
                    <i class="fas fa-cog w-5 text-center"></i> Settings
                </a>
            </nav>
            <div class="p-4 border-t border-white/5">
                <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5 mb-3">
                    <div class="w-9 h-9 rounded-full gradient-accent flex items-center justify-center text-sm font-bold">
                        <?= strtoupper(substr($user['first_name'] ?? $user['username'], 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold truncate"><?= htmlspecialchars($user['first_name'] ?? $user['username']) ?></div>
                        <div class="text-xs text-gray-400">Administrator</div>
                    </div>
                </div>
                <button id="logout-btn" class="flex items-center gap-2 w-full px-3 py-2 text-sm text-gray-400 hover:text-red-400 rounded-lg hover:bg-white/5 transition-colors">
                    <i class="fas fa-sign-out-alt w-5 text-center"></i> Logout
                </button>
            </div>
        </aside>

        <!-- Main Content -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Bar -->
            <header class="h-16 bg-surface-900/80 backdrop-blur-xl border-b border-white/5 flex items-center justify-between px-6 shrink-0">
                <div class="flex items-center gap-4">
                    <button id="sidebar-toggle" class="lg:hidden text-gray-400 hover:text-white">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                    <h1 id="page-title" class="text-lg font-bold">Dashboard</h1>
                </div>
                <div class="flex items-center gap-4">
                    <span class="text-sm text-gray-400 hidden sm:inline">Welcome, <?= htmlspecialchars($user['first_name'] ?? $user['username']) ?></span>
                </div>
            </header>

            <!-- Page Content -->
            <main id="page-content" class="flex-1 overflow-y-auto p-6">
                <!-- Content injected by JS -->
            </main>
        </div>
    </div>

    <!-- Mobile sidebar overlay -->
    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden" onclick="toggleSidebar()"></div>

    <!-- Inject server data for JS -->
    <script>
        window.DASHBOARD_DATA = {
            user: <?= json_encode([
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email'],
                'role' => $user['role'],
                'first_name' => $user['first_name'] ?? '',
                'last_name' => $user['last_name'] ?? ''
            ]) ?>,
            stats: <?= json_encode($stats) ?>,
            recent_activity: <?= json_encode($recent_activity) ?>,
            csrf_token: '<?= $csrf_token ?>',
            api_url: '/assets/php/router.php'
        };
    </script>
    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/make-it-for-me.js"></script>
    <script src="/assets/js/admin.js"></script>
</body>
</html>
