<?php
require_once 'includes/config.php';
$page_title = 'My Favorites';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$query = "SELECT b.* FROM books b JOIN favorites f ON b.id = f.book_id WHERE f.user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

include 'includes/header.php';
?>

<div class="container">
    <h2 style="margin: 30px 0;"><i class="fas fa-heart" style="color: #e74c3c;"></i> My Favorite Books</h2>
    
    <div class="books-grid">
        <?php if (mysqli_num_rows($result) > 0): ?>
            <?php while($book = mysqli_fetch_assoc($result)): ?>
                <div class="book-card">
                    <div class="book-image" style="text-align: center; padding: 10px;">
                        <?php if($book['image_url']): ?>
                            <img src="<?php echo $book['image_url']; ?>" style="max-height: 150px;">
                        <?php else: ?>
                            <span style="font-size: 5rem;">📖</span>
                        <?php endif; ?>
                    </div>
                    <div class="book-info" style="padding: 15px;">
                        <h3><?php echo htmlspecialchars($book['title']); ?></h3>
                        <p>$<?php echo number_format($book['price'], 2); ?></p>
                        
                        <div style="display: flex; gap: 5px;">
                            <a href="cart.php?add=<?php echo $book['id']; ?>" class="btn btn-primary" style="flex: 1;">Buy</a>
                            <a href="books.php?favorite=<?php echo $book['id']; ?>" class="btn" style="background: #e74c3c; color: white;">
                                <i class="fas fa-trash"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="text-align: center; padding: 50px;">
                <p>You haven't added any favorites yet.</p>
                <a href="books.php" class="btn btn-primary">Explore Books</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>