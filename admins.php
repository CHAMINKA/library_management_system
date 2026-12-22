<?php
require_once 'config.php';
require_once 'security.php';
requireLogin();

$pageTitle = 'Admin Users';
$currentPage = 'admins';
$csrf_token = generateCsrfToken();
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        setFlash('danger', 'Invalid security token.');
        header('Location: admins.php');
        exit;
    }

    if (isset($_POST['add_admin'])) {
        $username = sanitizeInput($_POST['username'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $errors = [];
        if (!validateString($username, 3, 50)) $errors[] = 'Username must be 3-50 characters';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (!validateString($password, 8, 100)) $errors[] = 'Password must be at least 8 characters';
        if ($password !== $confirm_password) $errors[] = 'Passwords do not match';

        if (empty($errors)) {
            try {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO admins (username, email, password_hash) VALUES (?, ?, ?)");
                $stmt->execute([$username, $email, $password_hash]);
                setFlash('success', 'Admin user added successfully.');
                header('Location: admins.php');
                exit;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'unique') !== false) {
                    $errors[] = 'Username or email already exists.';
                } else {
                    $errors[] = 'Database error.';
                }
            }
        }
    }

    if (isset($_POST['delete_admin'])) {
        $id = $_POST['id'] ?? 0;
        if (validateInteger($id, 1)) {
            // Prevent deleting the last admin
            $count = $pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
            if ($count <= 1) {
                setFlash('danger', 'Cannot delete the last admin user.');
            } else {
                // Prevent deleting yourself
                if ($id == $_SESSION['admin_id']) {
                    setFlash('danger', 'Cannot delete your own account.');
                } else {
                    $stmt = $pdo->prepare("DELETE FROM admins WHERE admin_id = ?");
                    $stmt->execute([$id]);
                    setFlash('success', 'Admin user deleted successfully.');
                }
            }
        }
        header('Location: admins.php');
        exit;
    }

    if (isset($_POST['change_password'])) {
        $id = $_POST['id'] ?? 0;
        $current_password = $_POST['current_password'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        $errors = [];
        if (!validateInteger($id, 1)) $errors[] = 'Invalid ID';
        if (!validateString($new_password, 8, 100)) $errors[] = 'Password must be at least 8 characters';
        if ($new_password !== $confirm_password) $errors[] = 'Passwords do not match';

        if (empty($errors)) {
            try {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password_hash FROM admins WHERE admin_id = ?");
                $stmt->execute([$id]);
                $admin = $stmt->fetch();

                if (!$admin || !password_verify($current_password, $admin['password_hash'])) {
                    $errors[] = 'Current password is incorrect.';
                } else {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE admins SET password_hash = ? WHERE admin_id = ?");
                    $stmt->execute([$new_hash, $id]);
                    setFlash('success', 'Password changed successfully.');
                    header('Location: admins.php');
                    exit;
                }
            } catch (PDOException $e) {
                $errors[] = 'Database error.';
            }
        }
    }
}

if ($action == 'add') {
    $admins = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll();
} else {
    $admins = $pdo->query("SELECT * FROM admins ORDER BY created_at DESC")->fetchAll();
}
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
        .btn-primary { background: var(--primary-color); border-color: var(--primary-color); border-radius: 10px; padding: 10px 20px; font-weight: 500; }
        .btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }
        .form-control, .form-select { border-radius: 10px; border: 1px solid var(--border-color); }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(13, 148, 136, 0.25); }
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
            <a href="history.php" class="nav-link"><i class="bi bi-clock-history"></i> Borrowing History</a>
            
            <div class="nav-section">Admin</div>
            <a href="admins.php" class="nav-link active"><i class="bi bi-shield-lock"></i> Admin Users</a>
            
            <hr style="border-color: rgba(255,255,255,0.1); margin: 16px 0;">
            <a href="logout.php" class="nav-link"><i class="bi bi-box-arrow-right"></i> Logout</a>
        </div>
    </nav>

    <div class="main-content">
        <div class="d-flex justify-content-between align-items-center mb-5">
            <div>
                <h1 class="mb-1"><?php echo $pageTitle; ?></h1>
                <p class="text-muted mb-0">Manage system administrators</p>
            </div>
        </div>

        <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <?php if ($action == 'add'): ?>
            <div class="row justify-content-center">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">Add New Admin</div>
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger"><ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul></div>
                            <?php endif; ?>
                            <form method="POST">
                                <?php echo csrfField(); ?>
                                <div class="mb-3"><label>Username *</label><input type="text" class="form-control" name="username" required minlength="3" maxlength="50"></div>
                                <div class="mb-3"><label>Email *</label><input type="email" class="form-control" name="email" required></div>
                                <div class="mb-3"><label>Password *</label><input type="password" class="form-control" name="password" required minlength="8"></div>
                                <div class="mb-3"><label>Confirm Password *</label><input type="password" class="form-control" name="confirm_password" required></div>
                                <button type="submit" name="add_admin" class="btn btn-primary">Add Admin</button>
                                <a href="admins.php" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Admin Users</h3>
                <a href="admins.php?action=add" class="btn btn-primary"><i class="bi bi-plus-circle"></i> Add Admin</a>
            </div>

            <div class="card">
                <div class="card-header">All Administrators (<?php echo count($admins); ?>)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Username</th><th>Email</th><th>Created At</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($admins as $admin): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($admin['username']); ?> <?php echo $admin['admin_id'] == $_SESSION['admin_id'] ? '<span class="badge bg-success ms-2">You</span>' : ''; ?></td>
                                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                                        <td><?php echo formatDate($admin['created_at']); ?></td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#passwordModal<?php echo $admin['admin_id']; ?>">Change Password</button>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this admin?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="id" value="<?php echo $admin['admin_id']; ?>">
                                                <?php if ($admin['admin_id'] != $_SESSION['admin_id']): ?>
                                                    <button type="submit" name="delete_admin" class="btn btn-sm btn-danger">Delete</button>
                                                <?php endif; ?>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Password Change Modals -->
            <?php foreach ($admins as $admin): ?>
                <div class="modal fade" id="passwordModal<?php echo $admin['admin_id']; ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Change Password for <?php echo htmlspecialchars($admin['username']); ?></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <form method="POST">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="id" value="<?php echo $admin['admin_id']; ?>">
                                    <div class="mb-3"><label>Current Password *</label><input type="password" class="form-control" name="current_password" required></div>
                                    <div class="mb-3"><label>New Password *</label><input type="password" class="form-control" name="new_password" required minlength="8"></div>
                                    <div class="mb-3"><label>Confirm New Password *</label><input type="password" class="form-control" name="confirm_password" required></div>
                                    <button type="submit" name="change_password" class="btn btn-primary">Change Password</button>
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
