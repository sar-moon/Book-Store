<?php
require_once 'includes/config.php';
$page_title = 'Checkout';

if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'checkout.php';
    redirect('login.php');
}

// Auto-fix: Ensure orders table has all necessary columns if missing
try {
    $required_order_columns = [
        'shipping_address' => "ALTER TABLE orders ADD COLUMN shipping_address TEXT AFTER total_amount",
        'shipping_city' => "ALTER TABLE orders ADD COLUMN shipping_city VARCHAR(100) AFTER shipping_address",
        'shipping_zip' => "ALTER TABLE orders ADD COLUMN shipping_zip VARCHAR(20) AFTER shipping_city",
        'shipping_country' => "ALTER TABLE orders ADD COLUMN shipping_country VARCHAR(100) AFTER shipping_zip",
        'payment_method' => "ALTER TABLE orders ADD COLUMN payment_method VARCHAR(50) AFTER shipping_country",
        'payment_screenshot' => "ALTER TABLE orders ADD COLUMN payment_screenshot VARCHAR(255) AFTER payment_method"
    ];
    foreach ($required_order_columns as $col => $sql) {
        $check_col = mysqli_query($conn, "SHOW COLUMNS FROM orders LIKE '$col'");
        if (mysqli_num_rows($check_col) == 0) {
            mysqli_query($conn, $sql);
        }
    }
} catch (Exception $e) { /* Database updates handled */ }

if (empty($_SESSION['cart'])) {
    redirect(SITE_URL . '/cart.php');
}

// Get cart items
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $cart_keys = array_keys($_SESSION['cart']);
    $ids = array_unique(array_map(function($k) { return (int)explode(':', $k)[0]; }, $cart_keys));
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $types = str_repeat('i', count($ids));

    $query = "SELECT * FROM books WHERE id IN ($placeholders)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, $types, ...$ids);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    while ($book = mysqli_fetch_assoc($result)) {
        foreach(['buy', 'read'] as $type) {
            $key = $book['id'] . ':' . $type;
            if (isset($_SESSION['cart'][$key])) {
                $item = $book;
                $item['cart_type'] = $type;
                $item['cart_quantity'] = $_SESSION['cart'][$key];
                $item['display_price'] = ($type === 'read') ? $book['price'] * 0.2 : $book['price'];
                $item['subtotal'] = $item['display_price'] * $item['cart_quantity'];
                $total += $item['subtotal'];
                $cart_items[] = $item;
            }
        }
    }
    mysqli_stmt_close($stmt);
}

// Process order
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = sanitize($_POST['payment_method']);
    $shipping_address = sanitize($_POST['shipping_address']);
    $shipping_city = sanitize($_POST['shipping_city']);
    $shipping_zip = sanitize($_POST['shipping_zip']);
    $shipping_country = sanitize($_POST['shipping_country']);

    $payment_screenshot = '';

    // Handle Screenshot Upload
    if (isset($_FILES['payment_screenshot']) && $_FILES['payment_screenshot']['error'] == 0) {
        $upload_dir = 'assets/images/payments/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        $ext = pathinfo($_FILES['payment_screenshot']['name'], PATHINFO_EXTENSION);
        $allowed_exts = ['jpg', 'jpeg', 'png', 'pdf'];
        
        if (in_array(strtolower($ext), $allowed_exts)) {
            $file_name = 'pay_' . time() . '_' . uniqid() . '.' . $ext;
            if (move_uploaded_file($_FILES['payment_screenshot']['tmp_name'], $upload_dir . $file_name)) {
                $payment_screenshot = $upload_dir . $file_name;
            }
        } else {
            $error = "Invalid file type for screenshot. Only JPG, PNG, and PDF allowed.";
        }
    }

    // Check stock availability before starting transaction
    foreach ($cart_items as $item) {
        if ($item['stock_quantity'] < $item['cart_quantity']) {
            $_SESSION['cart_error'] = "Not enough stock for the book: " . htmlspecialchars($item['title']) . ". Only " . $item['stock_quantity'] . " left.";
            redirect('cart.php');
        }
    }

    if (!isset($error)) {
        // Start transaction
        mysqli_begin_transaction($conn);
        
        try {
        // Create order
        $user_id = $_SESSION['user_id'];
        $status = 'pending';
        $order_query = "INSERT INTO orders (user_id, total_amount, shipping_address, shipping_city, shipping_zip, shipping_country, payment_method, payment_screenshot, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_order = mysqli_prepare($conn, $order_query);
        mysqli_stmt_bind_param($stmt_order, "idsssssss", $user_id, $total, $shipping_address, $shipping_city, $shipping_zip, $shipping_country, $payment_method, $payment_screenshot, $status);
        mysqli_stmt_execute($stmt_order);
        $order_id = mysqli_insert_id($conn);
        mysqli_stmt_close($stmt_order);
        
        // Add order items and update stock
        $item_query = "INSERT INTO order_items (order_id, book_id, quantity, price) VALUES (?, ?, ?, ?)";
        $stmt_item = mysqli_prepare($conn, $item_query);

        $stock_query = "UPDATE books SET stock_quantity = stock_quantity - ? WHERE id = ?";
        $stmt_stock = mysqli_prepare($conn, $stock_query);

        foreach ($cart_items as $item) {
            $book_id = $item['id'];
            $quantity = $item['cart_quantity'];
            $price = $item['display_price'];
            
            // Insert order item
            mysqli_stmt_bind_param($stmt_item, "iiid", $order_id, $book_id, $quantity, $price);
            mysqli_stmt_execute($stmt_item);
            
            // Update stock (decrementing in the query is safer for concurrency)
            mysqli_stmt_bind_param($stmt_stock, "ii", $quantity, $book_id);
            mysqli_stmt_execute($stmt_stock);
        }
        mysqli_stmt_close($stmt_item);
        mysqli_stmt_close($stmt_stock);
        
        // Commit transaction
        mysqli_commit($conn);
        
        // Send notification to Admin via Telegram
        sendOrderNotification($order_id, $total, 'placed');
        
        // Construct detailed notification message for Admin
        $book_titles = [];
        foreach ($cart_items as $item) {
            $book_titles[] = htmlspecialchars($item['title']);
        }
        $books_list = implode(', ', $book_titles);
        $customer_name = htmlspecialchars($_SESSION['user_name']);
        $customer_email = htmlspecialchars($_SESSION['user_email']);
        
        $msg = "<div class='admin-notif-box'>";
        $msg .= "<h4><i class='fas fa-shopping-basket'></i> Order Haaraa (#$order_id)</h4>";
        $msg .= "<p><strong>Customer:</strong> $customer_name</p>";
        $msg .= "<p><strong>Email:</strong> $customer_email</p>";
        $msg .= "<p><strong>Kitaabota:</strong> $books_list</p>";
        $msg .= "<p><strong>Gatii:</strong> $" . number_format($total, 2) . "</p>";
        
        if (!empty($payment_screenshot)) {
            $msg .= "<div class='screenshot-wrapper'><strong>Payment Proof:</strong><br>";
            $msg .= "<a href='" . SITE_URL . "/" . $payment_screenshot . "' target='_blank'><img src='" . SITE_URL . "/" . $payment_screenshot . "' class='notif-img-preview'></a></div>";
        }
        $msg .= "<a href='" . SITE_URL . "/admin/manage-orders.php' class='action-link'>Review & Confirm Order</a>";
        $msg .= "</div>";

        $admin_res = mysqli_query($conn, "SELECT id FROM users WHERE role = 'admin'");
        while($admin = mysqli_fetch_assoc($admin_res)) {
            addNotification($admin['id'], $msg);
        }

        // Clear cart
        $_SESSION['cart'] = [];
        // Redirect to success page
        $_SESSION['order_success'] = true;
        $_SESSION['order_id'] = $order_id;
        redirect(SITE_URL . '/order-success.php');
        
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $error = "Order processing failed. Please try again. Error: " . $e->getMessage();
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <h2><i class="fas fa-credit-card"></i> Checkout</h2>
    
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px; margin: 40px 0;">
        <!-- Checkout Form -->
        <div class="form-container" style="margin: 0;">
            <h3>Shipping Information</h3>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error">
                    <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>
            
            <form method="POST" action="" data-validate enctype="multipart/form-data">
                <div class="form-group">
                    <label for="shipping_address">Street Address *</label>
                    <input type="text" id="shipping_address" name="shipping_address" required>
                </div>
                
                <div class="form-group">
                    <label for="shipping_city">City *</label>
                    <input type="text" id="shipping_city" name="shipping_city" required>
                </div>
                
                <div class="form-group">
                    <label for="shipping_zip">ZIP/Postal Code *</label>
                    <input type="text" id="shipping_zip" name="shipping_zip" required>
                </div>
                
                <div class="form-group">
                    <label for="shipping_country">Country *</label>
                    <select id="shipping_country" name="shipping_country" required>
                        <option value="">Select Country</option>
                        <option value="Ethiopia">Ethiopia</option>
                        <option value="USA">United States</option>
                        <option value="Canada">Canada</option>
                        <option value="UK">United Kingdom</option>
                        <option value="Australia">Australia</option>
                        <option value="Kenya">Kenya</option>
                        <option value="Nigeria">Nigeria</option>
                        <option value="South Africa">South Africa</option>
                    </select>
                </div>
                
                <h3 style="margin-top: 30px;">Payment Method</h3>
                
                <div class="form-group">
                    <!-- Telebirr Option -->
                    <div style="margin: 10px 0;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="radio" name="payment_method" value="telebirr" checked>
                            <i class="fas fa-mobile-alt"></i> Telebirr
                        </label>
                    </div>

                    <!-- CBE Birr Option -->
                    <div style="margin: 10px 0;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="radio" name="payment_method" value="cbe_birr">
                            <i class="fas fa-university"></i> CBE Birr
                        </label>
                    </div>
                </div>
                
                <!-- Payment Details Display -->
                <div id="payment-details" style="margin-bottom: 20px;">
                    <div id="telebirr-info" class="payment-info" style="padding: 15px; background: #eafaf1; border-left: 4px solid #2ecc71; border-radius: 4px;">
                        <p>Please send the total amount to the following Telebirr number:</p>
                        <strong style="font-size: 1.2em; color: #2c3e50;">+251924365157</strong>
                        <p style="margin-top: 5px; font-size: 0.9em;">After payment, please contact us with your order ID.</p>
                    </div>
                    <div id="cbe_birr-info" class="payment-info" style="display: none; padding: 15px; background: #eafaf1; border-left: 4px solid #2ecc71; border-radius: 4px;">
                        <p>Please deposit the total amount to the following CBE account:</p>
                        <strong style="font-size: 1.2em; color: #041922;">1000313262816</strong>
                        <p style="margin-top: 5px; font-size: 0.9em;">After payment, please contact us with your order ID.</p>
                    </div>
                </div>

                <div class="form-group" style="margin-top: 20px; padding: 15px; border: 1px dashed #3498db; border-radius: 8px;">
                    <label for="payment_screenshot"><strong>Upload Payment Screenshot (Optional)</strong></label>
                    <p style="font-size: 0.85rem; color: #666; margin-bottom: 10px;">Upload a photo of your receipt to speed up verification.</p>
                    <input type="file" id="payment_screenshot" name="payment_screenshot" accept="image/*,.pdf" onchange="previewImage(this)">
                    <img id="image-preview" style="display:none; max-width: 100%; margin-top: 10px; border-radius: 5px; height: 150px; object-fit: contain;">
                </div>

                <button type="submit" class="btn btn-primary btn-block">
                    <i class="fas fa-check-circle"></i> Place Order
                </button>
            </form>
        </div>
        
        <!-- Order Summary -->
        <div class="cart-container" style="margin: 0; height: fit-content;">
            <h3>Order Summary</h3>
            
            <?php foreach ($cart_items as $item): ?>
                <div style="display: flex; justify-content: space-between; margin: 15px 0; padding: 10px 0; border-bottom: 1px solid #eee;">
                    <div>
                        <strong><?php echo htmlspecialchars($item['title']); ?></strong>
                        <br><small style="color: #3498db; text-transform: uppercase;">Type: <?php echo $item['cart_type']; ?></small>
                        <small>Qty: <?php echo $item['cart_quantity']; ?></small>
                    </div>
                    <span>$<?php echo number_format($item['subtotal'], 2); ?></span>
                </div>
            <?php endforeach; ?>
            
            <div style="margin: 20px 0; font-size: 1.2rem; font-weight: bold; display: flex; justify-content: space-between;">
                <span>Total:</span>
                <span>$<?php echo number_format($total, 2); ?></span>
            </div>
            
            <div class="alert alert-info">
                <i class="fas fa-info-circle"></i>
                By placing your order, you agree to our Terms of Service and Privacy Policy.
            </div>
        </div>
    </div>
</div>

<script>
    // Script to toggle payment details based on selection
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const telebirrInfo = document.getElementById('telebirr-info');
    const cbeInfo = document.getElementById('cbe_birr-info');

    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            telebirrInfo.style.display = (this.value === 'telebirr') ? 'block' : 'none';
            cbeInfo.style.display = (this.value === 'cbe_birr') ? 'block' : 'none';
        });
    });
</script>

<?php include 'includes/footer.php'; ?>