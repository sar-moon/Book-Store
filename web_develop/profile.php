<?php
require_once 'includes/config.php';
$page_title = 'My Profile';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];
$query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($result);

if (!$user) {
    redirect('logout.php');
}

include 'includes/header.php';
?>

<style>
    .profile-card {
        max-width: 600px;
        margin: 50px auto;
        background: rgba(255, 255, 255, 0.9);
        padding: 30px;
        border-radius: 15px;
        box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        text-align: center;
    }
    .profile-pic {
        width: 150px;
        height: 150px;
        border-radius: 50%;
        object-fit: cover;
        border: 5px solid #fff;
        box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        margin-bottom: 20px;
    }
    .info-grid {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 15px;
        text-align: left;
        margin-top: 20px;
    }
    .info-item {
        padding: 10px;
        background: #f8f9fa;
        border-radius: 8px;
    }
    .info-label {
        font-weight: bold;
        color: #666;
        display: block;
        font-size: 0.8rem;
    }
</style>

<div class="container">
    <div class="profile-card">
        <div style="text-align: left; margin-bottom: 20px;">
            <h2 style="color: #2c3e50; font-size: 1.8rem;"><i class="fas fa-user-circle"></i> Account Dashboard</h2>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 10px 0;">
        </div>

        <?php if (!empty($user['profile_photo'])): ?>
            <img src="<?php echo $user['profile_photo']; ?>" class="profile-pic" alt="Profile">
        <?php else: ?>
            <div class="profile-pic" style="background: #eee; line-height: 150px; font-size: 4rem; margin-left: auto; margin-right: auto;"><i class="fas fa-user"></i></div>
        <?php endif; ?>

        <h2><?php echo htmlspecialchars($user['name']); ?></h2>
        <p style="color: #27ae60; font-weight: 600;"><i class="fas fa-user-tag"></i> <?php echo ucfirst($user['role']); ?></p>

        <div class="info-grid">
            <div class="info-item">
                <span class="info-label"><i class="fas fa-envelope"></i> Email</span>
                <?php echo htmlspecialchars($user['email']); ?>
            </div>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-venus-mars"></i> Gender</span>
                <?php echo htmlspecialchars($user['gender'] ?? 'Not specified'); ?>
            </div>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-calendar-alt"></i> Date of Birth</span>
                <?php echo htmlspecialchars($user['dob'] ?? 'Not specified'); ?>
            </div>
            <div class="info-item">
                <span class="info-label"><i class="fas fa-map-marker-alt"></i> Location</span>
                <?php echo htmlspecialchars($user['location'] ?? 'Not specified'); ?>
            </div>
        </div>

        <div style="margin-top: 30px; display: grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 15px;">
            <a href="books.php" class="btn btn-primary"><i class="fas fa-search"></i> Browse</a>
            <a href="cart.php" class="btn" style="background: #2ecc71; color: white;"><i class="fas fa-shopping-cart"></i> My Cart</a>
            <a href="my-books.php" class="btn" style="background: #3498db; color: white;"><i class="fas fa-book"></i> My Library</a>
            <a href="favorites.php" class="btn" style="background: #f39c12; color: white;"><i class="fas fa-heart"></i> Favorites</a>
            <a href="logout.php" class="btn" style="background: #e74c3c; color: white;" onclick="return confirm('Are you sure you want to logout?')"><i class="fas fa-sign-out-alt"></i> Logout</a>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>