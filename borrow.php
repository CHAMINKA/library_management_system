<?php
require_once 'config.php';
require_once 'security.php';
requireLogin();

$pageTitle = 'Borrow Books';
$currentPage = 'borrow';
$csrf_token = generateCsrfToken();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        setFlash('danger', 'Invalid security token.');
        header('Location: borrow.php');
        exit;
    }

    if (isset($_POST['borrow_book'])) {
        $member_id = $_POST['member_id'] ?? 0;
        $book_id = $_POST['book_id'] ?? 0;
        $borrowed_at = $_POST['borrowed_at'] ?? date('Y-m-d');

        $errors = [];
        if (!validateInteger($member_id, 1)) $errors[] = 'Invalid member';
        if (!validateInteger($book_id, 1)) $errors[] = 'Invalid book';

        if (empty($errors)) {
            try {
                $pdo->beginTransaction();

                // Check member is active
                $stmt = $pdo->prepare("SELECT status FROM members WHERE member_id = ?");
                $stmt->execute([$member_id]);
                $member = $stmt->fetch();

                if (!$member || $member['status'] != 'active') {
                    throw new Exception('Member not found or inactive.');
                }

                // Check book availability
                $stmt = $pdo->prepare("SELECT available_copies FROM books WHERE book_id = ? FOR UPDATE");
                $stmt->execute([$book_id]);
                $book = $stmt->fetch();

                if (!$book || $book['available_copies'] <= 0) {
                    throw new Exception('Book not available.');
                }

                // Calculate due date (14 days from borrow date)
                $due_date = date('Y-m-d', strtotime($borrowed_at . ' +14 days'));

                // Create borrow record
                $stmt = $pdo->prepare("
                    INSERT INTO borrow_records (member_id, book_id, borrowed_at, due_date, status)
                    VALUES (?, ?, ?, ?, 'borrowed')
                ");
                $stmt->execute([$member_id, $book_id, $borrowed_at, $due_date]);

                // Decrease available copies
                $stmt = $pdo->prepare("UPDATE books SET available_copies = available_copies - 1 WHERE book_id = ?");
                $stmt->execute([$book_id]);

                $pdo->commit();
                setFlash('success', 'Book borrowed successfully.');
                header('Location: borrow.php');
                exit;

            } catch (Exception $e) {
                $pdo->rollBack();
                setFlash('danger', $e->getMessage());
                header('Location: borrow.php');
                exit;
            }
        }
    }
}

// Get active members
$members = $pdo->query("SELECT * FROM members WHERE status = 'active' ORDER BY full_name")->fetchAll();

// Get available books
$books = $pdo->query("SELECT * FROM books WHERE available_copies > 0 ORDER BY title")->fetchAll();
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
        .form-control, .form-select { border-radius: 10px; border: 1px solid var(--border-color); }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 0.2rem rgba(13, 148, 136, 0.25); }
        .btn-primary { background: var(--primary-color); border-color: var(--primary-color); border-radius: 10px; padding: 10px 20px; font-weight: 500; }
        .btn-primary:hover { background: var(--primary-dark); border-color: var(--primary-dark); }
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
            <a href="borrow.php" class="nav-link active"><i class="bi bi-bookmark-plus"></i> Borrow Book</a>
            <a href="return.php" class="nav-link"><i class="bi bi-bookmark-check"></i> Return Book</a>
            
            <div class="nav-section">Management</div>
            <a href="members.php?action=add" class="nav-link"><i class="bi bi-person-plus"></i> Add Member</a>
            <a href="books.php" class="nav-link"><i class="bi bi-book"></i> Manage Books</a>
            <a href="members.php" class="nav-link"><i class="bi bi-people"></i> View Members</a>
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

        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">Borrow a Book</div>
                    <div class="card-body">
                        <form method="POST">
                            <?php echo csrfField(); ?>
                            <div class="mb-3">
                                <label>Select Member *</label>
                                <select class="form-select" name="member_id" required>
                                    <option value="">-- Select Member --</option>
                                    <?php foreach ($members as $m): ?>
                                        <option value="<?php echo $m['member_id']; ?>"><?php echo htmlspecialchars($m['full_name']); ?> (<?php echo htmlspecialchars($m['email']); ?>)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label>Select Book *</label>
                                <select class="form-select" name="book_id" required>
                                    <option value="">-- Select Book --</option>
                                    <?php foreach ($books as $b): ?>
                                        <option value="<?php echo $b['book_id']; ?>"><?php echo htmlspecialchars($b['title']); ?> by <?php echo htmlspecialchars($b['author']); ?> (<?php echo $b['available_copies']; ?> available)</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label>Borrow Date *</label>
                                <input type="date" class="form-control" name="borrowed_at" value="<?php echo date('Y-m-d'); ?>" required>
                            </div>

                            <div class="alert alert-info">
                                <i class="bi bi-info-circle"></i> Due date will be automatically set to 14 days from borrow date.
                            </div>

                            <button type="submit" name="borrow_book" class="btn btn-primary" style="background: #1e3a8a; border: none;">Borrow Book</button>
                            <a href="index.php" class="btn btn-secondary">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
