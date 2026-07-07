<?php
require_once '../includes/config.php';
$page_title = 'Add New Book';

if (!isAdmin()) {
    redirect('../login.php');
}

$error = '';
$success = '';

// Auto-fix columns
try {
    $columns_to_check = [
        'price' => "ALTER TABLE books ADD COLUMN price DECIMAL(10,2) DEFAULT 0.00 AFTER description",
        'stock_quantity' => "ALTER TABLE books ADD COLUMN stock_quantity INT DEFAULT 0 AFTER price",
        'category_id' => "ALTER TABLE books ADD COLUMN category_id INT NULL AFTER stock_quantity",
        'image_url' => "ALTER TABLE books ADD COLUMN image_url VARCHAR(255) NULL AFTER category_id",
        'file_url' => "ALTER TABLE books ADD COLUMN file_url VARCHAR(255) NULL AFTER image_url"
    ];

    foreach ($columns_to_check as $col => $sql) {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE '$col'");
        if (mysqli_num_rows($check) == 0) {
            mysqli_query($conn, $sql);
        }
    }
} catch (Exception $e) {
    // Silently continue
}

// Categories
try {
    $categories_result = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
} catch (Exception $e) {
    $categories_result = null;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $error = "File too large.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);

        if (empty($title) || empty($author)) {
            $error = "Title and Author required.";
        }

        $image_url = '';
        $file_url = '';

        // Image upload
        if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] == 0) {
            $rel_img_dir = "assets/images/books/";
            $abs_img_dir = dirname(__DIR__) . "/" . $rel_img_dir;
            if (!file_exists($abs_img_dir)) mkdir($abs_img_dir, 0777, true);

            $img_name = time() . '_img_' . basename($_FILES['book_image']['name']);
            if (move_uploaded_file($_FILES['book_image']['tmp_name'], $abs_img_dir . $img_name)) {
                $image_url = $rel_img_dir . $img_name;
            }
        }

        // File upload
        if (isset($_FILES['book_file']) && $_FILES['book_file']['error'] == 0) {
            $rel_file_dir = "assets/files/books/";
            $abs_file_dir = dirname(__DIR__) . "/" . $rel_file_dir;
            if (!file_exists($abs_file_dir)) mkdir($abs_file_dir, 0777, true);

            $file_name = time() . '_file_' . basename($_FILES['book_file']['name']);
            $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            $allowed_exts = ['pdf', 'ppt', 'pptx'];

            if (in_array($ext, $allowed_exts)) {
                if (move_uploaded_file($_FILES['book_file']['tmp_name'], $abs_file_dir . $file_name)) {
                    $file_url = $rel_file_dir . $file_name;
                } else {
                    $error = "Upload failed. Check permissions for $rel_file_dir";
                }
            } else {
                $error = "Invalid file type. PDF/PPT/PPTX only.";
            }
        }

        if (empty($error)) {
            try {
                $query = "INSERT INTO books (title, author, description, price, stock_quantity, category_id, image_url, file_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = mysqli_prepare($conn, $query);
                $cat_id_to_bind = ($category_id > 0) ? $category_id : null;
                mysqli_stmt_bind_param($stmt, "sssdiiss", $title, $author, $description, $price, $stock, $cat_id_to_bind, $image_url, $file_url);

                if (mysqli_stmt_execute($stmt)) {
                    $success = "Book added successfully!";
                } else {
                    $error = "DB error: " . mysqli_error($conn);
                }
                mysqli_stmt_close($stmt);
            } catch (Exception $e) {
                $error = "DB error: " . $e->getMessage();
            }
        }
    }
}

include '../includes/header.php';
?>
<style>
/* Same styles as root add-book.php - abbreviated for brevity */
.form-container { background: rgba(255,255,255,0.85); backdrop-filter: blur(10px); border-radius: 15px; box-shadow: 0 15px 35px rgba(0,0,0,0.2); margin: 0 auto; padding: 40px; max-width: 900px; }
.btn-primary { background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); border: none; color: white; padding: 18px; border-radius: 15px; font-weight: 700; }
</style>
<div class="container">
    <div class="form-container">
        <h2 style="color: #27ae60;">Add New Book (Admin)</h2>
        <?php if ($error): ?><div style="background: #fee; padding: 10px; border-radius: 5px; margin-bottom: 20px;"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div style="background: #dfd; padding: 10px; border-radius: 5px; margin-bottom: 20px;"><?php echo $success; ?></div><?php endif; ?>
        <form method="POST" enctype="multipart/form-data">
            <!-- Full form fields same as root add-book.php -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <input type="text" name="title" placeholder="Book Title" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                <input type="text" name="author" placeholder="Author" required style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
            </div>
            <input type="number" name="price" step="0.01" placeholder="Price" required style="width: 100%; padding: 12px; margin: 10px 0; border-radius: 8px; border: 1px solid #ddd;">
            <input type="number" name="stock" placeholder="Stock" required style="width: 100%; padding: 12px; margin: 10px 0; border-radius: 8px; border: 1px solid #ddd;">
            <textarea name="description" placeholder="Description" rows="3" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;"></textarea>
            <input type="file" name="book_image" accept="image/*" style="margin: 10px 0;">
            <input type="file" name="book_file" accept=".pdf,.ppt,.pptx" style="margin: 10px 0;">
            <select name="category_id" style="width: 100%; padding: 12px; border-radius: 8px; border: 1px solid #ddd;">
                <option value="">Select Category</option>
                <?php if ($categories_result): while($cat = mysqli_fetch_assoc($categories_result)): ?>
                    <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                <?php endwhile; endif; ?>
            </select>
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 20px;">Add Book</button>
        </form>
        <a href="dashboard.php" style="display: inline-block; margin-top: 20px; color: #666;">← Back to Dashboard</a>
    </div>
</div>
<?php include '../includes/footer.php'; ?>
