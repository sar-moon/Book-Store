<?php
require_once 'includes/config.php';
$page_title = 'Notifications';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Check if notifications table exists to avoid fatal error
$table_check = mysqli_query($conn, "SHOW TABLES LIKE 'notifications'");
$table_exists = mysqli_num_rows($table_check) > 0;

// Mark all as read when visiting this page
if ($table_exists) {
    mysqli_query($conn, "UPDATE notifications SET is_read = 1 WHERE user_id = $user_id");
}

// Fetch notifications
$result = false;
if ($table_exists) {
    $query = "SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 50";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
}

include 'includes/header.php';
?>

<style>
    .notif-container {
        max-width: 800px;
        margin: 40px auto;
        background: white;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        overflow: hidden;
    }
    .notif-header {
        padding: 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .notif-item {
        padding: 20px;
        border-bottom: 1px solid #f1f5f9;
        transition: background 0.2s;
    }
    .notif-item:hover {
        background: #f8fafc;
    }
    /* Admin Specific Notification Styling */
    .admin-notif-box {
        background: #fff;
        border: 1px solid #e2e8f0;
        padding: 15px;
        border-radius: 10px;
    }
    .admin-notif-box h4 {
        color: #e67e22;
        margin-bottom: 10px;
        border-bottom: 1px solid #eee;
        padding-bottom: 5px;
    }
    .admin-notif-box p {
        margin: 5px 0;
        font-size: 0.95rem;
    }
    .screenshot-wrapper {
        margin-top: 15px;
        padding: 10px;
        background: #f1f5f9;
        border-radius: 8px;
    }
    .notif-img-preview {
        max-width: 250px;
        border-radius: 6px;
        margin-top: 8px;
        border: 2px solid #fff;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        transition: transform 0.2s;
    }
    .notif-img-preview:hover { transform: scale(1.02); }
    .action-link {
        display: inline-block;
        margin-top: 15px;
        padding: 8px 16px;
        background: #27ae60;
        color: white !important;
        border-radius: 6px;
        text-decoration: none;
        font-weight: 600;
    }
    .notif-time { font-size: 0.8rem; color: #94a3b8; display: block; margin-top: 10px; }
</style>

<div class="container">
    <div class="notif-container">
        <div class="notif-header">
            <h2 style="margin:0; font-size: 1.5rem;"><i class="fas fa-bell"></i> Notifications</h2>
        </div>
        
        <?php if ($result && mysqli_num_rows($result) > 0): ?>
            <?php while($row = mysqli_fetch_assoc($result)): ?>
                <div class="notif-item">
                    <div class="notif-message"><?php echo $row['message']; ?></div>
                    <div class="notif-time"><?php echo date('M d, Y - h:i A', strtotime($row['created_at'])); ?></div>
                </div>
            <?php endwhile; ?>
        <?php else: ?>
            <div style="padding: 60px; text-align: center; color: #64748b;">
                <i class="fas fa-bell-slash" style="font-size: 3rem; margin-bottom: 20px; display: block;"></i>
                No notifications yet.
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'includes/footer.php'; ?>