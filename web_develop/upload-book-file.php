<?php
require_once 'includes/config.php';
$page_title = 'Upload Book File';

if (!isAdmin()) {
    redirect('login.php');
}

if (!isset($_GET['id'])) {
    redirect('books.php');
}

$book_id = (int)$_GET['id'];
$error = '';
$success = '';

// Check if file_url column exists (must be done before selecting file_url)
$column_check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'file_url'");
$column_exists = mysqli_num_rows($column_check) > 0;

// Fetch book
$select_sql = $column_exists
    ? "SELECT id, title, author, file_url FROM books WHERE id = ? LIMIT 1"
    : "SELECT id, title, author FROM books WHERE id = ? LIMIT 1";

$book_stmt = mysqli_prepare($conn, $select_sql);
mysqli_stmt_bind_param($book_stmt, "i", $book_id);
mysqli_stmt_execute($book_stmt);
$book_result = mysqli_stmt_get_result($book_stmt);
$book = mysqli_fetch_assoc($book_result);

if (!$book) {
    redirect('books.php');
}

if (!$column_exists) {
    $error = "Database is missing 'file_url' column. Please run update_database.php.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($error)) {
    if (!isset($_FILES['book_file']) || $_FILES['book_file']['error'] !== 0) {
        $error = 'Please choose a PDF/PPT file to upload.';
    } else {
        $target_dir = "assets/files/books/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }

        $allowed_types = [
            'application/pdf',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation'
        ];

        $file_type = $_FILES['book_file']['type'];
        if (!in_array($file_type, $allowed_types)) {
            $error = 'Only PDF and PPT files are allowed.';
        } else {
            $file_name = time() . '_' . basename($_FILES['book_file']['name']);
            $target_file = $target_dir . $file_name;

            if (move_uploaded_file($_FILES['book_file']['tmp_name'], $target_file)) {
                $file_url = 'assets/files/books/' . $file_name;

                // Delete old file (if exists)
                if (!empty($book['file_url'])) {
                    $allowed_file_dir = realpath(__DIR__ . '/assets/files/books/');
                    $old_full = realpath(__DIR__ . '/' . $book['file_url']);
                    if ($allowed_file_dir && $old_full !== false && strpos($old_full, $allowed_file_dir) === 0 && file_exists($old_full)) {
                        @unlink($old_full);
                    }
                }

                $upd_stmt = mysqli_prepare($conn, "UPDATE books SET file_url = ? WHERE id = ? LIMIT 1");
                mysqli_stmt_bind_param($upd_stmt, "si", $file_url, $book_id);
                mysqli_stmt_execute($upd_stmt);

                $success = 'Book file uploaded successfully!';
                $book['file_url'] = $file_url;
            } else {
                $error = 'Upload failed. Please try again.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="form-container">
    <h2>Upload Book File</h2>

    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>

    <div class="form-group">
        <label>Book</label>
        <div style="padding: 12px 14px; background: rgba(0,0,0,0.03); border-radius: 10px;">
            <strong><?php echo htmlspecialchars($book['title']); ?></strong><br>
            <span>by <?php echo htmlspecialchars($book['author']); ?></span>
        </div>
    </div>

    <?php if (!empty($book['file_url'])): ?>
        <div class="form-group">
            <label>Current File</label>
            <a class="btn" style="background:#3498db; display:inline-block;" target="_blank" href="view-book.php?file=<?php echo urlencode($book['file_url']); ?>">Open Current File</a>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data">
        <div class="form-group">
            <label for="book_file">Book File (PDF/PPT) *</label>
            <input type="file" id="book_file" name="book_file" accept=".pdf,.ppt,.pptx" required>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Upload File</button>
        <a href="books.php" class="btn btn-block" style="background: #95a5a6; margin-top: 10px; text-align: center; text-decoration: none; display: block;">Back</a>
    </form>
</div>

<?php include 'includes/footer.php'; ?>
