<?php
require_once 'includes/config.php';
$page_title = 'Add New Book';

if (!isAdmin() && !isSeller()) {
    redirect('login.php');
}

$error = '';
$success = '';

try {
    // Ensure books table exists first
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS books (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        author VARCHAR(255) NOT NULL
    )");

    // Auto-fix: Ensure all necessary columns exist (including description)
    $columns_to_check = [
        'description'    => "ALTER TABLE books ADD COLUMN description TEXT NULL AFTER author",
        'price'          => "ALTER TABLE books ADD COLUMN price DECIMAL(10,2) DEFAULT 0.00 AFTER description",
        'stock_quantity' => "ALTER TABLE books ADD COLUMN stock_quantity INT DEFAULT 0 AFTER price",
        'category_id'    => "ALTER TABLE books ADD COLUMN category_id INT NULL AFTER stock_quantity",
        'image_url'      => "ALTER TABLE books ADD COLUMN image_url VARCHAR(255) NULL AFTER category_id",
        'file_url'       => "ALTER TABLE books ADD COLUMN file_url VARCHAR(255) NULL AFTER image_url"
    ];

    foreach ($columns_to_check as $col => $sql) {
        try {
            $check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE '$col'");
            if (mysqli_num_rows($check) == 0) {
                mysqli_query($conn, $sql);
            }
        } catch (Exception $inner) {
            // Column might exist or table issue handled by outer catch
        }
    }
} catch (Exception $e) {
    // Log or handle initial table errors
}

// Get categories for the dropdown
try {
    mysqli_query($conn, "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(100) NOT NULL
    )");
    $categories_result = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");
} catch (Exception $e) {
    $categories_result = null;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Check if the post was too large (e.g., uploading a very large PDF)
    if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH'])) {
        $error = "The file you are trying to upload is too large for the server settings.";
    } else {
        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $stock = (int)($_POST['stock'] ?? 0);
        $category_id = (int)($_POST['category_id'] ?? 0);

        if (empty($title) || empty($author) || $price <= 0 || $stock < 0) {
            $error = "Title, Author, Price, and Stock are required fields.";
        }

    $image_url = '';
    $file_url = '';

    // 1. Handle Image Upload
    if (isset($_FILES['book_image']) && $_FILES['book_image']['error'] == 0) {
        $rel_img_dir = "assets/images/books/";
        $abs_img_dir = __DIR__ . "/" . $rel_img_dir;
        if (!file_exists($abs_img_dir)) mkdir($abs_img_dir, 0777, true);

        $img_name = time() . '_img_' . basename($_FILES['book_image']['name']);
        if (move_uploaded_file($_FILES['book_image']['tmp_name'], $abs_img_dir . $img_name)) {
            $image_url = $rel_img_dir . $img_name;
        }
    } elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && empty($error)) {
        $error = "Cover image is required.";
    }

    // 2. Handle Book File Upload (PDF/PPT)
    if (isset($_FILES['book_file']) && $_FILES['book_file']['error'] == 0) {
        $rel_file_dir = "assets/files/books/";
        $abs_file_dir = __DIR__ . "/" . $rel_file_dir;
        if (!file_exists($abs_file_dir)) mkdir($abs_file_dir, 0777, true);

        $file_name = time() . '_file_' . basename($_FILES['book_file']['name']);
        $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        $allowed_exts = ['pdf', 'ppt', 'pptx'];

        if (in_array($ext, $allowed_exts)) {
            if (move_uploaded_file($_FILES['book_file']['tmp_name'], $abs_file_dir . $file_name)) {
                $file_url = $rel_file_dir . $file_name;
            } else {
                $error = "Failed to upload file. Check permissions for $rel_file_dir";
            }
        } else {
            $error = "Invalid file type (.$ext). Only PDF, PPT, and PPTX allowed.";
        }
    }

    if (empty($error)) {
        try {
            $query = "INSERT INTO books (title, author, description, price, stock_quantity, category_id, image_url, file_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            
            if (!$stmt) {
                throw new Exception("Failed to prepare statement: " . mysqli_error($conn));
            }

            $cat_id_param = ($category_id > 0) ? $category_id : null;
            mysqli_stmt_bind_param($stmt, "sssdiiss", $title, $author, $description, $price, $stock, $cat_id_param, $image_url, $file_url);

            if (mysqli_stmt_execute($stmt)) {
                $success = "Book added successfully!";
                mysqli_stmt_close($stmt);
            } else {
                $error = "Database error: " . mysqli_error($conn);
            }
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
    }
}

include 'includes/header.php';
?>
<style>
    body {
        background:
            radial-gradient(circle, rgba(255,255,255,0.1) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,0.05) 1px, transparent 1px),
            linear-gradient(0deg, rgba(255,255,255,0.05) 1px, transparent 1px),
            linear-gradient(to bottom, #075985 0%, #0ea5e9 100%);
        background-size: 30px 30px, 30px 30px, 30px 30px, 100% 100%;
        background-attachment: fixed;
        min-height: 100vh;
    }
    .container {
        padding: 40px 20px;
    }
    .form-container {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 15px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.5);
        margin: 0 auto;
        padding: 40px;
        max-width: 900px;
    }
    .form-group label {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 600;
        color: #2c3e50;
        margin-bottom: 10px;
    }
    .form-group input, .form-group select, .form-group textarea {
        border: 1px solid rgba(0,0,0,0.1);
        background: rgba(255,255,255,0.9);
        border-radius: 10px;
        padding: 12px 15px;
        transition: all 0.3s ease;
    }
    .form-group input:focus {
        border-color: #27ae60;
        box-shadow: 0 0 10px rgba(39, 174, 96, 0.2);
        transform: translateY(-2px);
    }
    .payment-box {
        background: rgba(39, 174, 96, 0.08);
        padding: 20px;
        border-radius: 15px;
        border: 2px dashed rgba(39, 174, 96, 0.3);
        margin-top: 25px;
    }
</style>

<div class="container">
    <div class="form-container">
        <div style="text-align: center; margin-bottom: 30px;">
            <h2 style="color: #27ae60; font-size: 2.5rem; display: inline-flex; align-items: center; gap: 15px;">
                <i class="fas fa-book-medical"></i> Register New Book
            </h2>
            <p style="color: #666; font-style: italic;">Enter book details to add it to your digital library</p>
        </div>
        
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo $success; ?></div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">
            <div class="form-group">
                <label><i class="fas fa-heading"></i> Maqaa Kitaabaa (Title) *</label>
                <input type="text" name="title" required placeholder="Enter book title">
            </div>
            
            <div class="form-group">
                <label><i class="fas fa-user-edit"></i> Barreessaa (Author) *</label>
                <input type="text" name="author" required placeholder="Enter author name">
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label><i class="fas fa-tags"></i> Category *</label>
                    <select name="category_id">
                        <option value="">Select Category</option>
                        <?php if ($categories_result): ?>
                            <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo $cat['name']; ?></option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label><i class="fas fa-dollar-sign"></i> Gatii (Price) *</label>
                    <input type="number" name="price" step="0.01" required placeholder="0.00">
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label><i class="fas fa-boxes"></i> Baay'ina jiru (Stock Quantity) *</label>
                    <input type="number" name="stock" required placeholder="0">
                </div>
                <div class="form-group">
                    <label><i class="fas fa-image"></i> Suuraa (Cover Image)</label>
                    <input type="file" name="book_image" accept="image/*" required>
                </div>
            </div>

            <div class="form-group">
                <label><i class="fas fa-align-left"></i> Description</label>
                <textarea name="description" rows="3" placeholder="Brief description of the book..."></textarea>
            </div>

            <div class="form-group">
                <label><i class="fas fa-file-pdf"></i> Digital Book File (PDF/PPT)</label>
                <input type="file" name="book_file" accept=".pdf,.ppt,.pptx">
                <small style="color: #666;">Allows users to read the book digitally after purchase.</small>
            </div>

            <div class="payment-box">
                <h3 style="margin-bottom: 15px; color: #27ae60; border-bottom: 1px solid rgba(39,174,96,0.2); padding-bottom: 10px;">
                    <i class="fas fa-wallet"></i> Store Payment Info (For Reference)
                </h3>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <p style="color: #27ae60; font-weight: bold;"><i class="fas fa-mobile-alt"></i> Telebirr:</p>
                        <code style="font-size: 1.1rem; background: #fff; padding: 5px 10px; border-radius: 8px; border: 1px solid #ddd; display: block;">0924365157</code>
                    </div>
                    <div>
                        <p style="color: #27ae60; font-weight: bold;"><i class="fas fa-university"></i> CBE Account:</p>
                        <code style="font-size: 1.1rem; background: #fff; padding: 5px 10px; border-radius: 8px; border: 1px solid #ddd; display: block;">1000313262816</code>
                    </div>
                </div>
            </div>
            
            <div style="display: flex; gap: 20px; margin-top: 40px;">
                <button type="submit" class="btn btn-primary" style="flex: 2; padding: 18px; font-size: 1.3rem; border-radius: 15px; background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%); border: none; box-shadow: 0 10px 20px rgba(39, 174, 96, 0.3); font-weight: 700;">
                    <i class="fas fa-save" style="margin-right: 10px;"></i> Register Book to Store
                </button>
                <a href="<?php echo SITE_URL; ?>/admin/dashboard.php" class="btn" style="flex: 1; background: #95a5a6; text-align: center; padding: 18px; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 700;">
                    <i class="fas fa-times-circle" style="margin-right: 8px;"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php include 'includes/footer.php'; ?>