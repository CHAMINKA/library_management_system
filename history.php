<?php
require_once 'config.php';
require_once 'security.php';
requireLogin();

$pageTitle = 'Borrowing History';
$currentPage = 'history';
$csrf_token = generateCsrfToken();

// Get all borrowing history
$history = $pdo->query("
    SELECT
        br.borrow_id,
        b.title,
        m.full_name,
        br.borrowed_at,
        br.due_date,
        br.returned_at,
        br.status,
        br.due_date < CURRENT_DATE AND br.returned_at IS NULL as is_overdue
    FROM borrow_records br
    JOIN books b ON b.book_id = br.book_id
    JOIN members m ON m.member_id = br.member_id
    ORDER BY br.borrowed_at DESC
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - Library Management</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        :root { --sidebar-width: 280px; --primary-color: #0d9488; --primary-dark: #0f766e; --bg-light: #f1f5f9; --border-color: #e2e8f0; --text-dark: #1e293b; --text-muted: #64748b; }
        body { background-color: var(--bg-light); font-family: 'Inter', 'Segoe UI', system-ui, sans-serif; color: var(--text-dark); }
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; left: 0; top: 0; background: linear-gradient(180deg, #0f766e 0%, #0d9488 100%); color: white; overflow-y: auto; z-index: 1000; }
        .sidebar-brand { padding: 32px 24px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-brand h5 { margin: 0; font-weight: 700; font-size: 1.25rem; }
        .sidebar-brand small { opacity: 0.7; font-size: 0.75rem; }
        .sidebar-nav { padding: 24px 16px; }
        .sidebar-nav .nav-link { color: rgba(255,255,255,0.8); padding: 14px 16px; display: flex; align-items: center; gap: 14px; text-decoration: none; transition: all 0.2s; border-radius: 10px; margin-bottom: 4px; font-weight: 500; font-size: 0.9rem; }
        .sidebar-nav .nav-link:hover { color: white; background: rgba(255,255,255,0.1); }
        .sidebar-nav .nav-link.active { color: white; background: rgba(255,255,255,0.2); border-left: 4px solid white; }
        .sidebar-nav .nav-link i { font-size: 1.25rem; width: 24px; }
        .sidebar-nav .nav-section { padding: 12px 16px 8px; font-size: 0.7rem; text-transform: uppercase; letter-spacing: 1px; color: rgba(255,255,255,0.5); font-weight: 600; }
        .main-content { margin-left: var(--sidebar-width); padding: 32px; min-height: 100vh; }
        .card { border: 1px solid var(--border-color); border-radius: 16px; box-shadow: 0 1px 3px rgba(0,0,0,0.05); background: white; }
        .card-header { background: white; border-bottom: 1px solid var(--border-color); padding: 20px 24px; font-weight: 600; font-size: 1rem; }
        .table thead th { background: #f8fafc; border-bottom: 2px solid var(--border-color); font-weight: 600; color: var(--text-muted); font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.5px; }
        .table tbody tr:hover { background: #f8fafc; }
        .badge { padding: 6px 12px; border-radius: 8px; font-size: 0.75rem; font-weight: 500; }
        .badge.bg-success { background: #10b981 !important; }
        .badge.bg-warning { background: #f59e0b !important; }
        .badge.bg-danger { background: #ef4444 !important; }
    </style>
</head>
<body>
    <nav class="sidebar">
        <div class="sidebar-brand">
            <h5><i class="bi bi-book"></i> Library System</h5>
            <small>Management Portal</small>
        </div>
        <div class="sidebar-nav">
            <a href="index.php" class="nav-link"><i class="bi bi-speedometer2"></i> Dashboard</a>
            
            <div class="nav-section">Main Actions</div>
            <a href="borrow.php" class="nav-link"><i class="bi bi-bookmark-plus"></i> Borrow Book</a>
            <a href="return.php" class="nav-link"><i class="bi bi-bookmark-check"></i> Return Book</a>
            
            <div class="nav-section">Management</div>
            <a href="members.php?action=add" class="nav-link"><i class="bi bi-person-plus"></i> Add Member</a>
            <a href="books.php" class="nav-link"><i class="bi bi-book"></i> Manage Books</a>
            <a href="members.php" class="nav-link"><i class="bi bi-people"></i> View Members</a>
            <a href="history.php" class="nav-link active"><i class="bi bi-clock-history"></i> Borrowing History</a>
            
            <div class="nav-section">Admin</div>
            <a href="admins.php" class="nav-link"><i class="bi bi-shield-lock"></i> Admin Users</a>
            
            <hr style="border-color: rgba(255,255,255,0.1); margin: 16px 0;">
            <a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </nav>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2><?php echo $pageTitle; ?></h2>
        </div>

        <div class="card">
            <div class="card-header">All Borrowing Records (<?php echo count($history); ?>)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Book</th><th>Member</th><th>Borrowed Date</th><th>Due Date</th><th>Returned Date</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($history as $h): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($h['title']); ?></td>
                                    <td><?php echo htmlspecialchars($h['full_name']); ?></td>
                                    <td><?php echo formatDate($h['borrowed_at']); ?></td>
                                    <td><?php echo formatDate($h['due_date']); ?></td>
                                    <td><?php echo $h['returned_at'] ? formatDate($h['returned_at']) : '-'; ?></td>
                                    <td>
                                        <?php if ($h['status'] == 'borrowed'): ?>
                                            <?php if ($h['is_overdue']): ?>
                                                <span class="badge bg-danger">Overdue</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning">Borrowed</span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="badge bg-success">Returned</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
