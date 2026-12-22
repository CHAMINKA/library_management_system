<?php
require_once 'config.php';
require_once 'security.php';
requireLogin();

$pageTitle = 'Members';
$currentPage = 'members';
$csrf_token = generateCsrfToken();
$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        setFlash('danger', 'Invalid security token.');
        header('Location: members.php');
        exit;
    }

    if (isset($_POST['add_member'])) {
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $status = $_POST['status'] ?? 'active';

        $errors = [];
        if (!validateString($full_name, 1, 100)) $errors[] = 'Name required (1-100 chars)';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (!empty($phone) && !validatePhone($phone)) $errors[] = 'Invalid phone';
        if (!in_array($status, ['active', 'inactive'])) $errors[] = 'Invalid status';

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("INSERT INTO members (full_name, email, phone, address, status) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$full_name, $email, $phone ?: null, $address ?: null, $status]);
                setFlash('success', 'Member added successfully.');
                header('Location: members.php');
                exit;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'unique') !== false) $errors[] = 'Email already exists.';
                else $errors[] = 'Database error.';
            }
        }
    }

    if (isset($_POST['edit_member'])) {
        $id = $_POST['id'] ?? 0;
        $full_name = sanitizeInput($_POST['full_name'] ?? '');
        $email = sanitizeInput($_POST['email'] ?? '');
        $phone = sanitizeInput($_POST['phone'] ?? '');
        $address = sanitizeInput($_POST['address'] ?? '');
        $status = $_POST['status'] ?? 'active';

        $errors = [];
        if (!validateInteger($id, 1)) $errors[] = 'Invalid ID';
        if (!validateString($full_name, 1, 100)) $errors[] = 'Name required';
        if (!validateEmail($email)) $errors[] = 'Invalid email';
        if (!in_array($status, ['active', 'inactive'])) $errors[] = 'Invalid status';

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("UPDATE members SET full_name = ?, email = ?, phone = ?, address = ?, status = ? WHERE member_id = ?");
                $stmt->execute([$full_name, $email, $phone ?: null, $address ?: null, $status, $id]);
                setFlash('success', 'Member updated successfully.');
                header('Location: members.php');
                exit;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'unique') !== false) $errors[] = 'Email already exists.';
                else $errors[] = 'Database error.';
            }
        }
    }

    if (isset($_POST['delete_member'])) {
        $id = $_POST['id'] ?? 0;
        if (validateInteger($id, 1)) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrow_records WHERE member_id = ?");
            $stmt->execute([$id]);
            $borrow_count = $stmt->fetchColumn();

            if ($borrow_count > 0) {
                setFlash('danger', 'Cannot delete member with borrowing history. Deactivate instead.');
            } else {
                $stmt = $pdo->prepare("DELETE FROM members WHERE member_id = ?");
                $stmt->execute([$id]);
                setFlash('success', 'Member deleted successfully.');
            }
        }
        header('Location: members.php');
        exit;
    }

    if (isset($_POST['search_members'])) {
        $search = sanitizeInput($_POST['search'] ?? '');
        $stmt = $pdo->prepare("SELECT * FROM members WHERE full_name ILIKE ? OR email ILIKE ? OR phone ILIKE ? ORDER BY full_name");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $members = $stmt->fetchAll();
        $action = 'list';
    }
}

if ($action == 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM members WHERE member_id = ?");
    $stmt->execute([$id]);
    $member = $stmt->fetch();
} else {
    $member = null;
}

if (!isset($members)) {
    $members = $pdo->query("SELECT * FROM members ORDER BY full_name")->fetchAll();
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
        .badge.bg-secondary { background: #64748b !important; }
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
            <a href="members.php?action=add" class="nav-link <?php echo $action == 'add' ? 'active' : ''; ?>"><i class="bi bi-person-plus"></i> Add Member</a>
            <a href="books.php" class="nav-link"><i class="bi bi-book"></i> Manage Books</a>
            <a href="members.php" class="nav-link <?php echo $action == 'list' ? 'active' : ''; ?>"><i class="bi bi-people"></i> View Members</a>
            <a href="history.php" class="nav-link"><i class="bi bi-clock-history"></i> Borrowing History</a>
            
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

        <?php $flash = getFlash(); if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?> alert-dismissible fade show"><?php echo $flash['message']; ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
        <?php endif; ?>

        <?php if ($action == 'list'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Manage Members</h3>
                <a href="members.php?action=add" class="btn btn-primary" style="background: #1e3a8a; border: none;">Add Member</a>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" class="d-flex gap-2">
                        <?php echo csrfField(); ?>
                        <input type="text" class="form-control" name="search" placeholder="Search by name, email, or phone..." value="<?php echo htmlspecialchars($_POST['search'] ?? ''); ?>">
                        <button type="submit" name="search_members" class="btn btn-primary" style="background: #1e3a8a; border: none;">Search</button>
                        <?php if (!empty($_POST['search'])): ?><a href="members.php" class="btn btn-secondary">Reset</a><?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">All Members (<?php echo count($members); ?>)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Address</th><th>Status</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($members as $m): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($m['full_name']); ?></td>
                                        <td><?php echo htmlspecialchars($m['email']); ?></td>
                                        <td><?php echo htmlspecialchars($m['phone']); ?></td>
                                        <td><?php echo htmlspecialchars(substr($m['address'], 0, 50)); ?>...</td>
                                        <td><span class="badge bg-<?php echo $m['status'] == 'active' ? 'success' : 'secondary'; ?>"><?php echo ucfirst($m['status']); ?></span></td>
                                        <td>
                                            <a href="members.php?action=edit&id=<?php echo $m['member_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this member?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="id" value="<?php echo $m['member_id']; ?>">
                                                <button type="submit" name="delete_member" class="btn btn-sm btn-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        <?php elseif ($action == 'add' || $action == 'edit'): ?>
            <div class="row justify-content-center">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header"><?php echo $action == 'add' ? 'Add Member' : 'Edit Member'; ?></div>
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger"><ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul></div>
                            <?php endif; ?>
                            <form method="POST">
                                <?php echo csrfField(); ?>
                                <?php if ($action == 'edit'): ?><input type="hidden" name="id" value="<?php echo $member['member_id']; ?>"><?php endif; ?>
                                <div class="mb-3"><label>Full Name *</label><input type="text" class="form-control" name="full_name" required value="<?php echo $member ? htmlspecialchars($member['full_name']) : ''; ?>" maxlength="100"></div>
                                <div class="mb-3"><label>Email *</label><input type="email" class="form-control" name="email" required value="<?php echo $member ? htmlspecialchars($member['email']) : ''; ?>" maxlength="100"></div>
                                <div class="mb-3"><label>Phone</label><input type="tel" class="form-control" name="phone" value="<?php echo $member ? htmlspecialchars($member['phone']) : ''; ?>" maxlength="20"></div>
                                <div class="mb-3"><label>Address</label><textarea class="form-control" name="address" rows="3" maxlength="500"><?php echo $member ? htmlspecialchars($member['address']) : ''; ?></textarea></div>
                                <div class="mb-3"><label>Status</label><select class="form-select" name="status"><option value="active" <?php echo ($member && $member['status'] == 'active') ? 'selected' : ''; ?>>Active</option><option value="inactive" <?php echo ($member && $member['status'] == 'inactive') ? 'selected' : ''; ?>>Inactive</option></select></div>
                                <button type="submit" name="<?php echo $action == 'add' ? 'add_member' : 'edit_member'; ?>" class="btn btn-primary" style="background: #1e3a8a; border: none;">Save</button>
                                <a href="members.php" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
