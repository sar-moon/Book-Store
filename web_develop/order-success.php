<?php
require_once 'includes/config.php';
$page_title = 'Order Success';

if (!isLoggedIn() || !isset($_SESSION['order_success'])) {
    redirect('index.php');
}

$order_id = $_SESSION['order_id'] ?? 0;

// Clear the success flag so refreshing doesn't keep them here
unset($_SESSION['order_success']);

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
        min-height: 100vh;
    }
    .success-card {
        max-width: 600px;
        margin: 80px auto;
        background: rgba(255, 255, 255, 0.95);
        padding: 40px;
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        text-align: center;
        backdrop-filter: blur(10px);
        border: 1px solid rgba(255, 255, 255, 0.5);
    }
</style>

<div class="container">
    <div class="success-card">
        <i class="fas fa-check-circle" style="font-size: 5rem; color: #27ae60; margin-bottom: 20px;"></i>
        <h2 style="color: #2c3e50; font-size: 2.2rem; margin-bottom: 10px;">Mahala! Order Placed!</h2>
        <p style="font-size: 1.1rem; color: #666; margin-bottom: 30px;">
            Your order <strong>#<?php echo $order_id; ?></strong> has been received successfully.
        </p>
        
        <div style="background: #f8fafc; padding: 20px; border-radius: 12px; border: 1px solid #e2e8f0; margin-bottom: 30px; text-align: left;">
            <h4 style="margin-bottom: 10px; color: #1e40af;">How to pay:</h4>
            <p style="margin-bottom: 5px;">1. Transfer the total amount via <strong>Telebirr: 0924365157</strong> or <strong>CBE: 1000313262816</strong>.</p>
            <p>2. Send the transaction screenshot/details with your <strong>Order #<?php echo $order_id; ?></strong> to the administrator.</p>
        </div>

        <a href="index.php" class="btn btn-primary">Return Home</a>
        <a href="books.php" class="btn">Continue Shopping</a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>