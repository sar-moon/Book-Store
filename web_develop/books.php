<?php
require_once 'includes/config.php';
$page_title = 'Books';

// Auto-create favorites table if it doesn't exist
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    UNIQUE KEY unique_fav (user_id, book_id)
)");

// Ensure is_deleted column exists for soft delete
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM books LIKE 'is_deleted'");
if (mysqli_num_rows($col_check) == 0) {
    mysqli_query($conn, "ALTER TABLE books ADD COLUMN is_deleted TINYINT(1) DEFAULT 0");
}

// Handle delete book (admin only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_book_id'])) {
    if (!isAdmin()) {
        redirect('books.php');
    }

    $delete_id = (int)$_POST['delete_book_id'];

    // Safety Check: Check if book is in any orders (Financial records)
    $check_orders = mysqli_prepare($conn, "SELECT id FROM order_items WHERE book_id = ? LIMIT 1");
    mysqli_stmt_bind_param($check_orders, "i", $delete_id);
    mysqli_stmt_execute($check_orders);
    if (mysqli_num_rows(mysqli_stmt_get_result($check_orders)) > 0) {
        mysqli_query($conn, "UPDATE books SET is_deleted = 1 WHERE id = $delete_id");
        $_SESSION['message'] = "Book has sales records, so it was archived instead of being deleted.";
        redirect('books.php');
    }

    // Cleanup non-critical dependencies (Favorites and Library Access)
    mysqli_query($conn, "DELETE FROM favorites WHERE book_id = $delete_id");
    mysqli_query($conn, "DELETE FROM user_books WHERE book_id = $delete_id");

    $fetch_stmt = mysqli_prepare($conn, "SELECT image_url, file_url FROM books WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($fetch_stmt, "i", $delete_id);
    mysqli_stmt_execute($fetch_stmt);
    $fetch_result = mysqli_stmt_get_result($fetch_stmt);
    $paths = mysqli_fetch_assoc($fetch_result);

    // Delete DB record
    $del_stmt = mysqli_prepare($conn, "DELETE FROM books WHERE id = ? LIMIT 1");
    mysqli_stmt_bind_param($del_stmt, "i", $delete_id);
    mysqli_stmt_execute($del_stmt);

    // Delete files from disk (only inside allowed folders)
    if ($paths) {
        $allowed_image_dir = realpath(__DIR__ . '/assets/images/books/');
        $allowed_file_dir = realpath(__DIR__ . '/assets/files/books/');

        foreach (['image_url' => $allowed_image_dir, 'file_url' => $allowed_file_dir] as $key => $allowed_dir) {
            if (!empty($paths[$key]) && $allowed_dir) {
                $full_path = realpath(__DIR__ . '/' . $paths[$key]);
                if ($full_path !== false && strpos($full_path, $allowed_dir) === 0 && file_exists($full_path)) {
                    @unlink($full_path);
                }
            }
        }
    }

    redirect('books.php');
}

// Handle Favorite Toggle
if (isLoggedIn() && isset($_GET['favorite'])) {
    $user_id = $_SESSION['user_id'];
    $book_id = (int)$_GET['favorite'];
    
    $check_fav = mysqli_query($conn, "SELECT id FROM favorites WHERE user_id = $user_id AND book_id = $book_id");
    if (mysqli_num_rows($check_fav) > 0) {
        mysqli_query($conn, "DELETE FROM favorites WHERE user_id = $user_id AND book_id = $book_id");
    } else {
        mysqli_query($conn, "INSERT INTO favorites (user_id, book_id) VALUES ($user_id, $book_id)");
    }
    redirect('books.php');
}

// Search functionality
// Prepared statements waan fayyadamnuuf sanitize() dabalataan hin barbaachisu
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$category = isset($_GET['category']) ? (int)$_GET['category'] : 0;

try {
    // Build query
    $query = "SELECT b.*, c.name as category_name 
              FROM books b 
              LEFT JOIN categories c ON b.category_id = c.id 
              WHERE (b.is_deleted = 0 OR b.is_deleted IS NULL)";

    $params = [];
    $types = "";

    if ($search) {
        $query .= " AND (b.title LIKE ? OR b.author LIKE ?)";
        $search_param = "%{$search}%";
        array_push($params, $search_param, $search_param);
        $types .= "ss";
    }

    if ($category > 0) {
        $query .= " AND b.category_id = ?";
        $params[] = $category;
        $types .= "i";
    }

    $query .= " ORDER BY b.title";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception("Database Error: " . mysqli_error($conn));
    }

    if (!empty($params)) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} catch (Exception $e) {
    die("Error during search: " . $e->getMessage());
}

// Get categories for filter
$categories_query = "SELECT * FROM categories ORDER BY name";
try {
    $categories_result = mysqli_query($conn, $categories_query);
} catch (Exception $e) {
    $categories_result = false;
}

// Fetch IDs of books the user already owns (via manual grant or completed orders)
$owned_book_ids = [];
if (isLoggedIn()) {
    $u_id = $_SESSION['user_id'];
    $owned_query = "SELECT book_id FROM user_books WHERE user_id = $u_id 
                    UNION 
                    SELECT oi.book_id FROM order_items oi 
                    JOIN orders o ON oi.order_id = o.id 
                    WHERE o.user_id = $u_id AND o.status = 'completed'";
    $owned_res = mysqli_query($conn, $owned_query);
    while($row = mysqli_fetch_assoc($owned_res)) $owned_book_ids[] = (int)$row['book_id'];
}

include 'includes/header.php';
?>

<style>
    .book-card {
        background: #f0f9ff !important; /* Bifa sami (Sky blue) */
        backdrop-filter: blur(5px);
        border-radius: 15px;
        transition: all 0.3s ease;
        box-shadow: 0 5px 15px rgba(0,0,0,0.08);
        border: 1px solid #bae6fd;
    }
    .book-card:hover { 
        transform: translateY(-10px) scale(1.02);
        box-shadow: 0 20px 40px rgba(0,0,0,0.2);
    }
    .book-info {
        padding: 0 10px 10px !important; /* Shortened padding */
    }
    .book-info p, .book-info h3 {
        margin: 1px 0 !important; /* Minimized vertical margins */
    }
</style>

<div class="container">
    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error" style="margin-top: 20px;"><?php echo $_SESSION['error']; unset($_SESSION['error']); ?></div>
    <?php endif; ?>

    <div style="display: flex; flex-direction: column; align-items: center; margin: 20px 0 40px; gap: 20px;">
        <h2 style="margin: 0;">All Books</h2>
        <!-- Search and Category Filter -->
        <form method="GET" action="" style="display: flex; gap: 10px; width: 100%; justify-content: center;">
            <input type="text" name="search" placeholder="Search books..." value="<?php echo htmlspecialchars($search); ?>" 
                   style="padding: 10px 20px; border-radius: 8px; border: 1px solid #ccc; font-size: 1.1rem; width: 400px; background: white; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <select name="category" onchange="this.form.submit()" style="padding: 10px 15px; border-radius: 8px; border: 1px solid #ccc; font-size: 1.1rem; cursor: pointer; background: white; box-shadow: 0 2px 4px rgba(62, 91, 59, 0.05);">
                <option value="0">All Categories</option>
                <?php while($cat = mysqli_fetch_assoc($categories_result)): ?>
                    <option value="<?php echo $cat['id']; ?>" <?php echo $category == $cat['id'] ? 'selected' : ''; ?>>
                        <?php echo $cat['name']; ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>    
    <div class="books-grid">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while($book = mysqli_fetch_assoc($result)): ?>
                <div class="book-card" style="display: flex; flex-direction: column; justify-content: space-between;">
                    <div class="book-image" style="text-align: center; padding: 8px;">
                        <?php if($book['image_url']): ?>
                            <img src="<?php echo $book['image_url']; ?>" alt="<?php echo $book['title']; ?>" style="max-height: 400px; width: auto; max-width: 100%; object-fit: contain; border: 1px solid #ddd; border-radius: 8px; padding: 4px; background-color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                        <?php else: ?>
                            <span style="font-size: 5rem;">📖</span>
                        <?php endif; ?>
                    </div>
                    <div class="book-info">
                        <h3 class="book-title" style="font-size: 1rem;"><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p class="book-author" style="font-size: 0.8rem;">by <?php echo htmlspecialchars($book['author']); ?></p>
                        <p class="book-category" style="font-size: 0.75rem; color: #5a7b8f;"><?php echo $book['category_name']; ?></p>
                        <p class="book-price" style="font-size: 1rem; font-weight: bold; color: #2d6a7e;">$<?php echo number_format($book['price'], 2); ?></p>
                        <p class="stock" style="font-size: 0.75rem;">Stock: <?php echo $book['stock_quantity']; ?></p>
                        
                        <?php $is_owned = false; ?>
                        <?php if (isLoggedIn()): ?>
                            <?php 
                                $uid = $_SESSION['user_id']; $bid = $book['id'];
                                $is_fav = mysqli_num_rows(mysqli_query($conn, "SELECT id FROM favorites WHERE user_id = $uid AND book_id = $bid")) > 0;
                                $is_owned = isAdmin() || in_array((int)$book['id'], $owned_book_ids ?? []);
                            ?>
                            <a href="?favorite=<?php echo $book['id']; ?>" class="btn" style="width:100%; text-align:center; margin-top: 3px; padding: 6px; font-size: 0.8rem; background: <?php echo $is_fav ? '#5c7f97' : '#476f8a'; ?>; border: none; color: white;">
                                <i class="fas fa-heart"></i> <?php echo $is_fav ? 'Unfavorite' : 'Favorite'; ?>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <p>No books found.</p>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>