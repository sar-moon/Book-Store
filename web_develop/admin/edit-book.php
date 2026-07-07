<?php
require_once '../includes/config.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$page_title = 'Edit Book';
$error = '';
$success = '';

// Validate Book ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    redirect('../books.php');
}
$book_id = (int)$_GET['id'];

// Fetch current book data
$stmt = mysqli_prepare($conn, "SELECT * FROM books WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    redirect('../books.php');
}

// Get categories for dropdown
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $author = trim($_POST['author']);
    $description = trim($_POST['description']);
    $price = (float)$_POST['price'];
    $category_id = (int)$_POST['category_id'];
    $stock_quantity = (int)$_POST['stock_quantity'];
    
    $image_url = $book['image_url'];
    $file_url = $book['file_url'];

    // 1. Handle Image Replacement
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../assets/images/books/";
        $image_name = time() . '_' . basename($_FILES['image']['name']);
        $target_file = $target_dir . $image_name;
        
        if (move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            // Delete old image if it exists
            if (!empty($book['image_url']) && file_exists("../" . $book['image_url'])) {
                @unlink("../" . $book['image_url']);
            }
            $image_url = 'assets/images/books/' . $image_name;
        }
    }

    // 2. Handle Digital File Replacement (PDF/PPT)
    if (isset($_FILES['book_file']) && $_FILES['book_file']['error'] == 0) {
        $file_dir = "../assets/files/books/";
        $file_name = time() . '_' . basename($_FILES['book_file']['name']);
        $target_file_path = $file_dir . $file_name;
        
        if (move_uploaded_file($_FILES['book_file']['tmp_name'], $target_file_path)) {
            // Delete old file if it exists
            if (!empty($book['file_url']) && file_exists("../" . $book['file_url'])) {
                @unlink("../" . $book['file_url']);
            }
            $file_url = 'assets/files/books/' . $file_name;
        }
    }

    try {
        $query = "UPDATE books SET title = ?, author = ?, description = ?, price = ?, category_id = ?, stock_quantity = ?, image_url = ?, file_url = ? WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sssdiissi", $title, $author, $description, $price, $category_id, $stock_quantity, $image_url, $file_url, $book_id);
        
        if (mysqli_stmt_execute($stmt)) {
            $success = 'Book updated successfully!';
            // Refresh local book data
            $book['image_url'] = $image_url;
            $book['file_url'] = $file_url;
        }
    } catch (Exception $e) {
        $error = 'Error updating book: ' . $e->getMessage();
    }
}

include '../includes/header.php';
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
    }
    .form-container {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 15px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.5);
        padding: 40px;
    }
</style>

<div class="container">
    <div class="form-container" style="max-width: 800px; margin: 40px auto;">
        <h2><i class="fas fa-edit"></i> Edit Book: <?php echo htmlspecialchars($book['title']); ?></h2>

        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>
        
        <form method="POST" enctype="multipart/form-data">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>Book Title *</label>
                    <input type="text" name="title" value="<?php echo htmlspecialchars($book['title']); ?>" required>
                </div>
                <div class="form-group">
                    <label>Author *</label>
                    <input type="text" name="author" value="<?php echo htmlspecialchars($book['author']); ?>" required>
                </div>
            </div>

            <div class="form-group">
                <label>Description</label>
                <textarea name="description" rows="4"><?php echo htmlspecialchars($book['description']); ?></textarea>
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 20px;">
                <div class="form-group">
                    <label>Price ($)</label>
                    <input type="number" name="price" step="0.01" value="<?php echo $book['price']; ?>" required>
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id">
                        <?php while($cat = mysqli_fetch_assoc($categories)): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $book['category_id']) ? 'selected' : ''; ?>>
                                <?php echo $cat['name']; ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Stock</label>
                    <input type="number" name="stock_quantity" value="<?php echo $book['stock_quantity']; ?>" required>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                <div class="form-group">
                    <label>Update Cover Image</label>
                    <?php if($book['image_url']): ?>
                        <div style="margin-bottom: 10px;"><img src="../<?php echo $book['image_url']; ?>" style="height: 60px; border-radius: 5px;"></div>
                    <?php endif; ?>
                    <input type="file" name="image" accept="image/*">
                </div>
                
                <div class="form-group">
                    <label>Update Book File (PDF/PPT)</label>
                    <?php if($book['file_url']): ?>
                        <div style="margin-bottom: 10px; font-size: 0.8rem; color: #27ae60;">
                            <i class="fas fa-file-pdf"></i> File currently attached
                        </div>
                    <?php endif; ?>
                    <input type="file" name="book_file" accept=".pdf,.ppt,.pptx">
                </div>
            </div>

            <div style="display: flex; gap: 15px; margin-top: 30px;">
                <button type="submit" class="btn btn-primary" style="flex: 2;">
                    <i class="fas fa-save"></i> Update Book Details
                </button>
                <a href="../books.php" class="btn" style="background: #95a5a6; flex: 1; text-align: center;">
                    Back to Books
                </a>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>