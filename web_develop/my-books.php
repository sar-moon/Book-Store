<?php
require_once 'includes/config.php';
$page_title = 'My Library';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Auto-create user_books table if it doesn't exist
mysqli_query($conn, "CREATE TABLE IF NOT EXISTS user_books (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    book_id INT NOT NULL,
    UNIQUE KEY unique_purchase (user_id, book_id)
)");

// Fetch books from:
// 1. Manual/Free access (user_books) 
// 2. Successfully paid orders (status='completed')
$query = "SELECT DISTINCT b.* FROM books b 
          LEFT JOIN user_books ub ON b.id = ub.book_id AND ub.user_id = ?
          LEFT JOIN order_items oi ON b.id = oi.book_id
          LEFT JOIN orders o ON oi.order_id = o.id AND o.user_id = ? AND o.status = 'completed'
          WHERE ub.id IS NOT NULL OR o.id IS NOT NULL
          ORDER BY b.title ASC";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $user_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

include 'includes/header.php';
?>

<style>
    .library-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 25px;
        margin-top: 30px;
    }
    .library-card {
        background: white;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        text-align: center;
        border: 1px solid #e1e8ed;
    }
    .library-card img {
        max-height: 180px;
        margin-bottom: 15px;
        border-radius: 4px;
    }
    .action-btns {
        display: flex;
        flex-direction: column;
        gap: 10px;
        margin-top: 15px;
    }
</style>

<div class="container" style="padding: 40px 20px;">
    <h2 style="color: #2c3e50;"><i class="fas fa-book-reader"></i> My Digital Library</h2>
    <p>All your purchased books are available here for reading and download.</p>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="library-grid">
            <?php while($book = mysqli_fetch_assoc($result)): ?>
                <div class="library-card">
                    <?php if($book['image_url']): ?>
                        <img src="<?php echo htmlspecialchars($book['image_url']); ?>" alt="Cover">
                    <?php else: ?>
                        <div style="font-size: 4rem; margin-bottom: 10px;">📖</div>
                    <?php endif; ?>
                    
                    <h3 style="font-size: 1.1rem; margin-bottom: 5px;"><?php echo htmlspecialchars($book['title']); ?></h3>
                    <p style="color: #666; font-size: 0.9rem;">By <?php echo htmlspecialchars($book['author']); ?></p>

                    <div class="action-btns">
                        <?php if (!empty($book['file_url'])): ?>
                            <a href="view-book.php?id=<?php echo $book['id']; ?>" class="btn btn-primary" target="_blank">Read Online</a>
                            <a href="download.php?id=<?php echo $book['id']; ?>" class="btn" style="background: #34495e;">Download PDF/PPT</a>
                        <?php else: ?>
                            <span style="color: #e74c3c; font-size: 0.8rem;">Digital file not available.</span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="alert alert-info" style="margin-top: 30px;">
            You haven't purchased any books yet. <a href="books.php">Browse our collection here</a>.
        </div>
    <?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>