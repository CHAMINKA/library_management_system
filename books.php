<?php
require_once 'config.php';
require_once 'security.php';
requireLogin();

$pageTitle = 'Books';
$currentPage = 'books';
$csrf_token = generateCsrfToken();

$action = $_GET['action'] ?? 'list';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isset($_POST['csrf_token']) || !verifyCsrfToken($_POST['csrf_token'])) {
        setFlash('danger', 'Invalid security token.');
        header('Location: books.php');
        exit;
    }

    if (isset($_POST['add_book'])) {
        $title = sanitizeInput($_POST['title'] ?? '');
        $author = sanitizeInput($_POST['author'] ?? '');
        $isbn = sanitizeInput($_POST['isbn'] ?? '');
        $publisher = sanitizeInput($_POST['publisher'] ?? '');
        $publication_year = $_POST['publication_year'] ?? '';
        $total_copies = $_POST['total_copies'] ?? 1;

        $errors = [];
        if (!validateString($title, 1, 200)) $errors[] = 'Title required (1-200 chars)';
        if (!validateString($author, 1, 100)) $errors[] = 'Author required (1-100 chars)';
        if (!empty($isbn) && !validateString($isbn, 10, 20)) $errors[] = 'ISBN must be 10-20 chars';
        if (!empty($publication_year) && !validateInteger($publication_year, 1000, date('Y'))) $errors[] = 'Invalid year';
        if (!validateInteger($total_copies, 1, 100)) $errors[] = 'Copies must be 1-100';

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO books (title, author, isbn, publisher, publication_year, total_copies, available_copies)
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$title, $author, $isbn ?: null, $publisher ?: null, $publication_year ?: null, $total_copies, $total_copies]);
                setFlash('success', 'Book added successfully.');
                header('Location: books.php');
                exit;
            } catch (PDOException $e) {
                if (strpos($e->getMessage(), 'unique') !== false) {
                    $errors[] = 'ISBN already exists.';
                } else {
                    $errors[] = 'Database error.';
                }
            }
        }
    }

    if (isset($_POST['edit_book'])) {
        $id = $_POST['id'] ?? 0;
        $title = sanitizeInput($_POST['title'] ?? '');
        $author = sanitizeInput($_POST['author'] ?? '');
        $isbn = sanitizeInput($_POST['isbn'] ?? '');
        $publisher = sanitizeInput($_POST['publisher'] ?? '');
        $publication_year = $_POST['publication_year'] ?? '';
        $total_copies = $_POST['total_copies'] ?? 1;

        $errors = [];
        if (!validateInteger($id, 1)) $errors[] = 'Invalid ID';
        if (!validateString($title, 1, 200)) $errors[] = 'Title required';
        if (!validateString($author, 1, 100)) $errors[] = 'Author required';
        if (!validateInteger($total_copies, 1, 100)) $errors[] = 'Invalid copies';

        if (empty($errors)) {
            try {
                $stmt = $pdo->prepare("
                    UPDATE books
                    SET title = ?, author = ?, isbn = ?, publisher = ?, publication_year = ?, total_copies = ?
                    WHERE book_id = ?
                ");
                $stmt->execute([$title, $author, $isbn ?: null, $publisher ?: null, $publication_year ?: null, $total_copies, $id]);
                setFlash('success', 'Book updated successfully.');
                header('Location: books.php');
                exit;
            } catch (PDOException $e) {
                $errors[] = 'Database error.';
            }
        }
    }

    if (isset($_POST['delete_book'])) {
        $id = $_POST['id'] ?? 0;
        if (validateInteger($id, 1)) {
            // Check if book has borrowing history
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM borrow_records WHERE book_id = ?");
            $stmt->execute([$id]);
            $borrow_count = $stmt->fetchColumn();

            if ($borrow_count > 0) {
                setFlash('danger', 'Cannot delete book with borrowing history. Archive it instead.');
            } else {
                $stmt = $pdo->prepare("DELETE FROM books WHERE book_id = ?");
                $stmt->execute([$id]);
                setFlash('success', 'Book deleted successfully.');
            }
        }
        header('Location: books.php');
        exit;
    }

    if (isset($_POST['search_books'])) {
        $search = sanitizeInput($_POST['search'] ?? '');
        $stmt = $pdo->prepare("
            SELECT * FROM books
            WHERE title ILIKE ? OR author ILIKE ? OR isbn ILIKE ?
            ORDER BY title
        ");
        $searchTerm = "%$search%";
        $stmt->execute([$searchTerm, $searchTerm, $searchTerm]);
        $books = $stmt->fetchAll();
        $action = 'list';
    }
}

if ($action == 'edit' && isset($_GET['id'])) {
    $id = (int)$_GET['id'];
    $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ?");
    $stmt->execute([$id]);
    $book = $stmt->fetch();
} else {
    $book = null;
}

if (!isset($books)) {
    $books = $pdo->query("SELECT * FROM books ORDER BY title")->fetchAll();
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
        .badge.bg-danger { background: #ef4444 !important; }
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
            <a href="books.php" class="nav-link active"><i class="bi bi-book"></i> Manage Books</a>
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

        <?php if ($action == 'list'): ?>
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Manage Books</h3>
                <a href="books.php?action=add" class="btn btn-primary" style="background: #1e3a8a; border: none;">Add Book</a>
            </div>

            <div class="card mb-4">
                <div class="card-body">
                    <form method="POST" class="d-flex gap-2">
                        <?php echo csrfField(); ?>
                        <input type="text" class="form-control" name="search" placeholder="Search by title, author, or ISBN..." value="<?php echo htmlspecialchars($_POST['search'] ?? ''); ?>">
                        <button type="submit" name="search_books" class="btn btn-primary" style="background: #1e3a8a; border: none;">Search</button>
                        <?php if (!empty($_POST['search'])): ?><a href="books.php" class="btn btn-secondary">Reset</a><?php endif; ?>
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-header">All Books (<?php echo count($books); ?>)</div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Title</th><th>Author</th><th>ISBN</th><th>Publisher</th><th>Year</th><th>Total</th><th>Available</th><th>Actions</th></tr></thead>
                            <tbody>
                                <?php foreach ($books as $b): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($b['title']); ?></td>
                                        <td><?php echo htmlspecialchars($b['author']); ?></td>
                                        <td><?php echo htmlspecialchars($b['isbn']); ?></td>
                                        <td><?php echo htmlspecialchars($b['publisher']); ?></td>
                                        <td><?php echo $b['publication_year']; ?></td>
                                        <td><?php echo $b['total_copies']; ?></td>
                                        <td><span class="badge bg-<?php echo $b['available_copies'] > 0 ? 'success' : 'danger'; ?>"><?php echo $b['available_copies']; ?></span></td>
                                        <td>
                                            <a href="books.php?action=edit&id=<?php echo $b['book_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this book?');">
                                                <?php echo csrfField(); ?>
                                                <input type="hidden" name="id" value="<?php echo $b['book_id']; ?>">
                                                <button type="submit" name="delete_book" class="btn btn-sm btn-danger">Delete</button>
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
                        <div class="card-header"><?php echo $action == 'add' ? 'Add Book' : 'Edit Book'; ?></div>
                        <div class="card-body">
                            <?php if (!empty($errors)): ?>
                                <div class="alert alert-danger"><ul><?php foreach ($errors as $e) echo "<li>$e</li>"; ?></ul></div>
                            <?php endif; ?>
                            <form method="POST">
                                <?php echo csrfField(); ?>
                                <?php if ($action == 'edit'): ?><input type="hidden" name="id" value="<?php echo $book['book_id']; ?>"><?php endif; ?>
                                <div class="mb-3"><label>Title *</label><input type="text" class="form-control" name="title" required value="<?php echo $book ? htmlspecialchars($book['title']) : ''; ?>" maxlength="200"></div>
                                <div class="mb-3"><label>Author *</label><input type="text" class="form-control" name="author" required value="<?php echo $book ? htmlspecialchars($book['author']) : ''; ?>" maxlength="100"></div>
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label>ISBN</label><input type="text" class="form-control" name="isbn" value="<?php echo $book ? htmlspecialchars($book['isbn']) : ''; ?>" maxlength="20"></div>
                                    <div class="col-md-6 mb-3"><label>Publisher</label><input type="text" class="form-control" name="publisher" value="<?php echo $book ? htmlspecialchars($book['publisher']) : ''; ?>"></div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3"><label>Publication Year</label><input type="number" class="form-control" name="publication_year" value="<?php echo $book ? $book['publication_year'] : ''; ?>" min="1000" max="<?php echo date('Y'); ?>"></div>
                                    <div class="col-md-6 mb-3"><label>Total Copies *</label><input type="number" class="form-control" name="total_copies" required min="1" max="100" value="<?php echo $book ? $book['total_copies'] : '1'; ?>"></div>
                                </div>
                                <button type="submit" name="<?php echo $action == 'add' ? 'add_book' : 'edit_book'; ?>" class="btn btn-primary" style="background: #1e3a8a; border: none;">Save</button>
                                <a href="books.php" class="btn btn-secondary">Cancel</a>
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
