<?php
/**
 * KF Digitals 2.0 - VA Dashboard (SPA Shell)
 */

require_once __DIR__ . '/../assets/php/config.php';
require_once __DIR__ . '/../assets/php/auth.php';

init_session();
require_auth('va');

$user = get_logged_in_user();
$connection = require_db_or_503();

// Get assigned users
$assigned_users = get_va_assigned_users($user['id']);

// Get recent activity for assigned users
$user_ids = array_column($assigned_users, 'id');
$recent_activity = [];

if (!empty($user_ids)) {
    $placeholders = implode(',', array_fill(0, count($user_ids), '?'));
    $types = str_repeat('i', count($user_ids));
    
    $stmt = $connection->prepare("
        SELECT al.*, u.username 
        FROM activity_log al 
        JOIN users u ON al.user_id = u.id 
        WHERE al.user_id IN ($placeholders) 
        ORDER BY al.created_at DESC 
        LIMIT 20
    ");
    $stmt->bind_param($types, ...$user_ids);
    $stmt->execute();
    $recent_activity = stmt_fetch_all($stmt);
    $stmt->close();
}

// Get lead stats for VA
$va_leads = [];
$va_lead_stats = ['total' => 0, 'new' => 0, 'contacted' => 0, 'qualified' => 0];
$check = $connection->query("SHOW TABLES LIKE 'leads'");
if ($check && $check->num_rows > 0) {
    $stmt = $connection->prepare("SELECT lead_status, COUNT(*) as c FROM leads WHERE assigned_va = ? GROUP BY lead_status");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $rows = stmt_fetch_all($stmt);
    $stmt->close();
    foreach ($rows as $r) {
        $va_lead_stats[$r['lead_status']] = (int)$r['c'];
        $va_lead_stats['total'] += (int)$r['c'];
    }
}

// Get VA permissions
$va_permissions = ['can_view_leads'=>1,'can_edit_leads'=>1,'can_add_leads'=>0,'can_view_templates'=>1,'can_edit_templates'=>1,'can_view_activity'=>1,'can_view_calendar'=>1];
$perm_check = $connection->query("SHOW TABLES LIKE 'va_permissions'");
if ($perm_check && $perm_check->num_rows > 0) {
    $stmt = $connection->prepare("SELECT can_view_leads, can_edit_leads, can_add_leads, can_view_templates, can_edit_templates, can_view_activity, can_view_calendar FROM va_permissions WHERE va_id = ?");
    $stmt->bind_param('i', $user['id']);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        $stmt->bind_result($pvl, $pel, $pal, $pvt, $pet, $pva, $pvc);
        $stmt->fetch();
        $va_permissions = ['can_view_leads'=>$pvl,'can_edit_leads'=>$pel,'can_add_leads'=>$pal,'can_view_templates'=>$pvt,'can_edit_templates'=>$pet,'can_view_activity'=>$pva,'can_view_calendar'=>$pvc];
    }
    $stmt->close();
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
    <title>VA Dashboard | KF Digitals</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
                    colors: {
                        brand: { 50:'#eef2ff',100:'#e0e7ff',200:'#c7d2fe',300:'#a5b4fc',400:'#818cf8',500:'#6366f1',600:'#4f46e5',700:'#4338ca',800:'#3730a3',900:'#312e81' },
                        surface: { 50:'#f8fafc',100:'#f1f5f9',800:'#1e293b',900:'#0f172a',950:'#020617' }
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
        .status-completed { background: #d1fae5; color: #065f46; }
        .status-scheduled { background: #dbeafe; color: #1e40af; }
        .status-in_progress { background: #fef3c7; color: #92400e; }
        .status-cancelled { background: #fee2e2; color: #991b1b; }
        .modal-overlay { background: rgba(0,0,0,0.6); backdrop-filter: blur(4px); }
    </style>
</head>
<body class="bg-surface-950 text-white font-sans antialiased">
    <div class="flex h-screen overflow-hidden">
        <!-- Sidebar -->
        <aside id="sidebar" class="w-64 bg-surface-900 border-r border-white/5 flex flex-col shrink-0 transition-all duration-300 lg:translate-x-0 -translate-x-full fixed lg:relative z-40 h-full">
            <div class="p-5 border-b border-white/5">
                <a href="/va/dashboard.php" class="flex items-center gap-2 text-lg font-bold">
                    <div class="w-8 h-8 rounded-lg gradient-accent flex items-center justify-center"><i class="fas fa-code text-xs"></i></div>
                    KF Digitals
                </a>
            </div>
            <nav class="flex-1 py-4 overflow-y-auto" id="sidebar-nav">
                <a href="#dashboard" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="dashboard">
                    <i class="fas fa-home w-5 text-center"></i> Dashboard
                </a>
                <a href="#users" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="users">
                    <i class="fas fa-users w-5 text-center"></i> My Users
                </a>
                <?php if ($va_permissions['can_view_leads']): ?>
                <a href="#leads" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="leads">
                    <i class="fas fa-crosshairs w-5 text-center"></i> My Leads
                </a>
                <a href="#prospects" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="prospects">
                    <i class="fas fa-user-tag w-5 text-center"></i> Prospects
                </a>
                <?php endif; ?>
                <?php if ($va_permissions['can_view_templates']): ?>
                <a href="#templates" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="templates">
                    <i class="fas fa-palette w-5 text-center"></i> Templates
                </a>
                <?php endif; ?>
                <?php if ($va_permissions['can_view_activity']): ?>
                <a href="#activity" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="activity">
                    <i class="fas fa-history w-5 text-center"></i> Activity Log
                </a>
                <?php endif; ?>
                <?php if ($va_permissions['can_view_calendar']): ?>
                <a href="#calendar" class="sidebar-link flex items-center gap-3 px-5 py-3 text-sm font-medium text-gray-400 hover:text-white hover:bg-white/5 border-l-3 border-transparent transition-all" data-page="calendar">
                    <i class="fas fa-calendar-alt w-5 text-center"></i> Calendar
                </a>
                <?php endif; ?>
            </nav>
            <div class="p-4 border-t border-white/5">
                <div class="flex items-center gap-3 p-3 rounded-xl bg-white/5 mb-3">
                    <div class="w-9 h-9 rounded-full gradient-accent flex items-center justify-center text-sm font-bold">
                        <?= strtoupper(substr($user['first_name'] ?? $user['username'], 0, 1)) ?>
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-semibold truncate"><?= htmlspecialchars($user['first_name'] ?? $user['username']) ?></div>
                        <div class="text-xs text-gray-400">Virtual Assistant</div>
                    </div>
                </div>
                <button id="logout-btn" class="flex items-center gap-2 w-full px-3 py-2 text-sm text-gray-400 hover:text-red-400 rounded-lg hover:bg-white/5 transition-colors">
                    <i class="fas fa-sign-out-alt w-5 text-center"></i> Logout
                </button>
            </div>
        </aside>

        <!-- Main -->
        <div class="flex-1 flex flex-col min-w-0">
            <header class="h-16 bg-surface-900/80 backdrop-blur-xl border-b border-white/5 flex items-center justify-between px-6 shrink-0">
                <div class="flex items-center gap-4">
                    <button id="sidebar-toggle" class="lg:hidden text-gray-400 hover:text-white"><i class="fas fa-bars text-lg"></i></button>
                    <h1 id="page-title" class="text-lg font-bold">Dashboard</h1>
                </div>
                <span class="text-sm text-gray-400 hidden sm:inline">Welcome, <?= htmlspecialchars($user['first_name'] ?? $user['username']) ?></span>
            </header>
            <main id="page-content" class="flex-1 overflow-y-auto p-6"></main>
        </div>
    </div>

    <div id="sidebar-overlay" class="fixed inset-0 bg-black/50 z-30 hidden lg:hidden"></div>

    <script>
        window.VA_DATA = {
            user: <?= json_encode(['id'=>$user['id'],'username'=>$user['username'],'email'=>$user['email'],'role'=>$user['role'],'first_name'=>$user['first_name']??'','last_name'=>$user['last_name']??'']) ?>,
            assigned_users: <?= json_encode($assigned_users) ?>,
            recent_activity: <?= json_encode($recent_activity) ?>,
            lead_stats: <?= json_encode($va_lead_stats) ?>,
            permissions: <?= json_encode($va_permissions) ?>,
            csrf_token: '<?= $csrf_token ?>',
            api_url: '/assets/php/router.php'
        };
    </script>
    <script src="/assets/js/app.js"></script>
    <script src="/assets/js/make-it-for-me.js"></script>
    <script src="/assets/js/va.js"></script>
</body>
</html>
