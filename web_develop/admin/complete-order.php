<?php
require_once '../includes/config.php';

if (!isAdmin()) {
    redirect('../login.php');
}

if (isset($_GET['id'])) {
    $order_id = (int)$_GET['id'];
    
    // Update order status to 'completed' which unlocks digital library access
    $query = "UPDATE orders SET status = 'completed' WHERE id = ? LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $order_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $res = mysqli_query($conn, "SELECT user_id, total_amount FROM orders WHERE id = $order_id");
        $order = mysqli_fetch_assoc($res);
        
        // Notify Customer that their order is confirmed
        $user_msg = "Order kee #$order_id mirkanaa'eera. Amma kitaaba kee 'My Library' keessatti dubbisuu dandeessa!";
        addNotification($order['user_id'], $user_msg);

        sendOrderNotification($order_id, $order['total_amount'], 'delivered');
    }
}

redirect('dashboard.php');