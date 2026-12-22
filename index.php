<?php
require_once 'config.php';
require_once 'security.php';
requireLogin();

$pageTitle = 'Dashboard';
$currentPage = 'dashboard';
$csrf_token = generateCsrfToken();

// Get dashboard statistics
$total_books = $pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
$total_copies = $pdo->query("SELECT SUM(total_copies) FROM books")->fetchColumn();
$available_copies = $pdo->query("SELECT SUM(available_copies) FROM books")->fetchColumn();
$currently_borrowed = $pdo->query("SELECT COUNT(*) FROM borrow_records WHERE status = 'borrowed'")->fetchColumn();
$total_members = $pdo->query("SELECT COUNT(*) FROM members")->fetchColumn();
$active_members = $pdo->query("SELECT COUNT(*) FROM members WHERE status = 'active'")->fetchColumn();

// Get overdue books
$overdue_query = "
    SELECT
        br.borrow_id,
        m.full_name,
        b.title,
        br.due_date,
        CURRENT_DATE - br.due_date AS days_overdue
    FROM borrow_records br
    JOIN members m ON m.member_id = br.member_id
    JOIN books b ON b.book_id = br.book_id
    WHERE br.status = 'borrowed'
    AND br.due_date < CURRENT_DATE
";
$overdue_books = $pdo->query($overdue_query)->fetchAll();
$overdue_count = count($overdue_books);

// Get recent borrowing activity
$recent_activity = $pdo->query("
    SELECT
        br.borrow_id,
        b.title,
        m.full_name,
        br.borrowed_at,
        br.due_date,
        br.status
    FROM borrow_records br
    JOIN books b ON b.book_id = br.book_id
    JOIN members m ON m.member_id = br.member_id
    ORDER BY br.borrowed_at DESC
    LIMIT 10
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
        :root {
            --sidebar-width: 280px;
            --primary-color: #0d9488;
            --primary-dark: #0f766e;
            --secondary-color: #64748b;
            --bg-light: #f1f5f9;
            --border-color: #e2e8f0;
            --text-dark: #1e293b;
            --text-muted: #64748b;
        }
        body {
            background-color: var(--bg-light);
            font-family: 'Inter', 'Segoe UI', system-ui, sans-serif;
            color: var(--text-dark);
        }
        .sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: linear-gradient(180deg, #0f766e 0%, #0d9488 100%);
            color: white;
            overflow-y: auto;
            z-index: 1000;
        }
        .sidebar-brand {
            padding: 32px 24px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        .sidebar-brand h5 {
            margin: 0;
            font-weight: 700;
            font-size: 1.25rem;
            letter-spacing: -0.5px;
        }
        .sidebar-brand small {
            opacity: 0.7;
            font-size: 0.75rem;
        }
        .sidebar-nav {
            padding: 24px 16px;
        }
        .sidebar-nav .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 14px 16px;
            display: flex;
            align-items: center;
            gap: 14px;
            text-decoration: none;
            transition: all 0.2s;
            border-radius: 10px;
            margin-bottom: 4px;
            font-weight: 500;
            font-size: 0.9rem;
        }
        .sidebar-nav .nav-link:hover {
            color: white;
            background: rgba(255,255,255,0.1);
        }
        .sidebar-nav .nav-link.active {
            color: white;
            background: rgba(255,255,255,0.2);
            border-left: 4px solid white;
        }
        .sidebar-nav .nav-link i {
            font-size: 1.25rem;
            width: 24px;
        }
        .sidebar-nav .nav-section {
            padding: 12px 16px 8px;
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: rgba(255,255,255,0.5);
            font-weight: 600;
        }
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 32px;
            min-height: 100vh;
        }
        .card {
            border: 1px solid var(--border-color);
            border-radius: 16px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.05);
            background: white;
        }
        .card-header {
            background: white;
            border-bottom: 1px solid var(--border-color);
            padding: 20px 24px;
            font-weight: 600;
            font-size: 1rem;
        }
        .stat-card {
            border: 1px solid var(--border-color);
            border-radius: 16px;
            padding: 24px;
            background: white;
            transition: all 0.2s;
            display: block;
            text-decoration: none;
            color: var(--text-dark);
        }
        .stat-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            transform: translateY(-2px);
            border-color: var(--primary-color);
        }
        .stat-card .number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--text-dark);
            margin-bottom: 4px;
        }
        .stat-card .label {
            color: var(--text-muted);
            font-size: 0.875rem;
            font-weight: 500;
        }
        .action-card {
            background: linear-gradient(135deg, #0d9488 0%, #0f766e 100%);
            color: white;
            border: none;
            padding: 32px;
            border-radius: 16px;
            cursor: pointer;
            transition: all 0.2s;
            display: block;
            text-decoration: none;
        }
        .action-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 24px rgba(13, 148, 136, 0.3);
        }
        .action-card .icon {
            font-size: 3rem;
            margin-bottom: 16px;
            opacity: 0.9;
        }
        .action-card h3 {
            margin: 0 0 8px 0;
            font-size: 1.5rem;
            font-weight: 600;
        }
        .action-card p {
            margin: 0;
            opacity: 0.8;
            font-size: 0.9rem;
        }
        .action-card.secondary {
            background: linear-gradient(135deg, #6366f1 0%, #4f46e5 100%);
        }
        .table thead th {
            background: #f8fafc;
            border-bottom: 2px solid var(--border-color);
            font-weight: 600;
            color: var(--text-muted);
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .table tbody tr:hover {
            background: #f8fafc;
        }
        .badge {
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        .badge.bg-success { background: #10b981 !important; }
        .badge.bg-warning { background: #f59e0b !important; }
        .badge.bg-danger { background: #ef4444 !important; }
        .text-danger { color: #ef4444 !important; }
        .btn-primary {
            background: var(--primary-color);
            border-color: var(--primary-color);
            border-radius: 10px;
            padding: 10px 20px;
            font-weight: 500;
        }
        .btn-primary:hover {
            background: var(--primary-dark);
            border-color: var(--primary-dark);
        }
    </style>
</head>
<body>
    <nav class="sidebar">
        <div class="sidebar-brand">
            <h5><i class="bi bi-book"></i> Library System</h5>
            <small>Management Portal</small>
        </div>
        <div class="sidebar-nav">
            <a href="index.php" class="nav-link <?php echo $currentPage == 'dashboard' ? 'active' : ''; ?>">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            
            <div class="nav-section">Main Actions</div>
            <a href="borrow.php" class="nav-link <?php echo $currentPage == 'borrow' ? 'active' : ''; ?>">
                <i class="bi bi-bookmark-plus"></i> Borrow Book
            </a>
            <a href="return.php" class="nav-link <?php echo $currentPage == 'return' ? 'active' : ''; ?>">
                <i class="bi bi-bookmark-check"></i> Return Book
            </a>
            
            <div class="nav-section">Management</div>
            <a href="members.php?action=add" class="nav-link <?php echo $currentPage == 'members' ? 'active' : ''; ?>">
                <i class="bi bi-person-plus"></i> Add Member
            </a>
            <a href="books.php" class="nav-link <?php echo $currentPage == 'books' ? 'active' : ''; ?>">
                <i class="bi bi-book"></i> Manage Books
            </a>
            <a href="members.php" class="nav-link <?php echo $currentPage == 'members' ? 'active' : ''; ?>">
                <i class="bi bi-people"></i> View Members
            </a>
            <a href="history.php" class="nav-link <?php echo $currentPage == 'history' ? 'active' : ''; ?>">
                <i class="bi bi-clock-history"></i> Borrowing History
            </a>
            
            <div class="nav-section">Admin</div>
            <a href="admins.php" class="nav-link <?php echo $currentPage == 'admins' ? 'active' : ''; ?>">
                <i class="bi bi-shield-lock"></i> Admin Users
            </a>
            
            <hr style="border-color: rgba(255,255,255,0.1); margin: 16px 0;">
            <a href="logout.php" class="nav-link">
                <i class="bi bi-box-arrow-right"></i> Logout
            </a>
        </div>
    </nav>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h1 class="mb-1">Dashboard</h1>
                <p class="text-muted mb-0">Welcome back, <?php echo htmlspecialchars($_SESSION['admin_username']); ?></p>
            </div>
        </div>

        <?php
        $flash = getFlash();
        if ($flash):
        ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show" role="alert">
                <?php echo $flash['message']; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Main Action Cards - Prominent -->
        <div class="row g-4 mb-5">
            <div class="col-12 col-md-6">
                <a href="borrow.php" class="action-card text-decoration-none">
                    <div class="icon"><i class="bi bi-bookmark-plus"></i></div>
                    <h3>Borrow a Book</h3>
                    <p>Lend a book to a member</p>
                </a>
            </div>
            <div class="col-12 col-md-6">
                <a href="return.php" class="action-card secondary text-decoration-none">
                    <div class="icon"><i class="bi bi-bookmark-check"></i></div>
                    <h3>Return a Book</h3>
                    <p>Process book returns</p>
                </a>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="row g-4 mb-5">
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="members.php?action=add" class="stat-card text-decoration-none">
                    <div class="number">+</div>
                    <div class="label">Add New Member</div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="books.php?action=add" class="stat-card text-decoration-none">
                    <div class="number">+</div>
                    <div class="label">Add New Book</div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="history.php" class="stat-card text-decoration-none">
                    <div class="number"><i class="bi bi-clock-history"></i></div>
                    <div class="label">View History</div>
                </a>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <a href="admins.php" class="stat-card text-decoration-none">
                    <div class="number"><i class="bi bi-shield-lock"></i></div>
                    <div class="label">Admin Users</div>
                </a>
            </div>
        </div>

        <!-- Statistics -->
        <div class="row g-4 mb-5">
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="stat-card">
                    <div class="number"><?php echo $total_books; ?></div>
                    <div class="label">Total Book Titles</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="stat-card">
                    <div class="number"><?php echo $available_copies; ?></div>
                    <div class="label">Available Copies</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="stat-card">
                    <div class="number"><?php echo $currently_borrowed; ?></div>
                    <div class="label">Currently Borrowed</div>
                </div>
            </div>
            <div class="col-12 col-sm-6 col-lg-3">
                <div class="stat-card">
                    <div class="number text-danger"><?php echo $overdue_count; ?></div>
                    <div class="label">Overdue Books</div>
                </div>
            </div>
        </div>

        <!-- Overdue and Recent Activity -->
        <div class="row g-4">
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header">Overdue Books</div>
                    <div class="card-body p-0">
                        <?php if ($overdue_count > 0): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead>
                                        <tr>
                                            <th>Book</th>
                                            <th>Member</th>
                                            <th>Days Overdue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($overdue_books as $book): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($book['title']); ?></td>
                                                <td><?php echo htmlspecialchars($book['full_name']); ?></td>
                                                <td class="text-danger fw-bold"><?php echo $book['days_overdue']; ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">No overdue books</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header">Recent Activity</div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Book</th>
                                        <th>Member</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($recent_activity as $activity): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($activity['title']); ?></td>
                                            <td><?php echo htmlspecialchars($activity['full_name']); ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $activity['status'] == 'borrowed' ? 'warning' : 'success'; ?>">
                                                    <?php echo ucfirst($activity['status']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
