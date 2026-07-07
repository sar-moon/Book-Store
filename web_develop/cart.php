<?php
require_once 'includes/config.php';
$page_title = 'Shopping Cart';

if (!isLoggedIn()) {
    $_SESSION['redirect_url'] = 'cart.php';
    redirect('login.php');
}

// Initialize cart in session if not exists
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add to cart
if (isset($_GET['add'])) {
    $book_id = (int)$_GET['add'];
    $type = isset($_GET['type']) ? sanitize($_GET['type']) : 'buy';
    $cart_key = $book_id . ':' . $type;
    
    // Check if book exists and has stock
    $query = "SELECT * FROM books WHERE id = $book_id";
    $result = mysqli_query($conn, $query);
    
    if (mysqli_num_rows($result) > 0) {
        $book = mysqli_fetch_assoc($result);
        
        if ($book['stock_quantity'] > 0) {
            if (isset($_SESSION['cart'][$cart_key])) {
                if ($_SESSION['cart'][$cart_key] < $book['stock_quantity']) {
                    $_SESSION['cart'][$cart_key]++;
                    $message = "Book quantity updated in cart!";
                } else {
                    $error = "Cannot add more than available stock!";
                }
            } else {
                $_SESSION['cart'][$cart_key] = 1;
                $message = "Book added to cart!";
            }
        } else {
            $error = "Book is out of stock!";
        }
    }
    redirect('cart.php');
}

// Update cart
if (isset($_POST['update_cart'])) {
    foreach ($_POST['quantity'] as $cart_key => $quantity) {
        $book_id = (int)explode(':', $cart_key)[0];
        if ($quantity > 0) {
            // Check stock
            $query = "SELECT stock_quantity FROM books WHERE id = $book_id";
            $result = mysqli_query($conn, $query);
            $book = mysqli_fetch_assoc($result);
            
            if ($quantity <= $book['stock_quantity']) {
                $_SESSION['cart'][$cart_key] = $quantity;
            } else {
                $error = "Some items exceed available stock!";
            }
        } else {
            unset($_SESSION['cart'][$cart_key]);
        }
    }
    $message = "Cart updated successfully!";
    redirect('cart.php');
}

// Remove from cart
if (isset($_GET['remove'])) {
    $cart_key = $_GET['remove'];
    unset($_SESSION['cart'][$cart_key]);
    $message = "Book removed from cart!";
    redirect('cart.php');
}

// Clear cart
if (isset($_GET['clear'])) {
    $_SESSION['cart'] = [];
    $message = "Cart cleared!";
    redirect('cart.php');
}

// Get cart items details
$cart_items = [];
$total = 0;

if (!empty($_SESSION['cart'])) {
    $cart_keys = array_keys($_SESSION['cart']);
    $ids = array_unique(array_map(function($k) { return (int)explode(':', $k)[0]; }, $cart_keys));
    $book_ids = implode(',', $ids);

    $query = "SELECT * FROM books WHERE id IN ($book_ids)";
    $result = mysqli_query($conn, $query);
    
    while ($book = mysqli_fetch_assoc($result)) {
        foreach(['buy', 'read'] as $type) {
            $key = $book['id'] . ':' . $type;
            if (isset($_SESSION['cart'][$key])) {
                $item = $book;
                $item['cart_key'] = $key;
                $item['cart_type'] = $type;
                $item['cart_quantity'] = $_SESSION['cart'][$key];
                $item['display_price'] = ($type === 'read') ? $book['price'] * 0.2 : $book['price'];
                $item['subtotal'] = $item['display_price'] * $item['cart_quantity'];
                $total += $item['subtotal'];
                $cart_items[] = $item;
            }
        }
    }
}

include 'includes/header.php';
?>

<style>
    .cart-container {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 15px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.5);
        padding: 30px;
        margin-top: 30px;
    }
    .cart-item {
        background: rgba(255, 255, 255, 0.5);
        margin-bottom: 15px;
        padding: 20px;
        border-radius: 12px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        transition: transform 0.3s ease;
    }
    .cart-item:hover {
        transform: scale(1.01);
        background: rgba(255, 255, 255, 0.8);
    }
    .btn {
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        transition: all 0.3s ease;
    }
    .btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.2);
    }
    .btn-success {
        background: linear-gradient(135deg, #27ae60 0%, #2ecc71 100%) !important;
        border: none;
    }
</style>

<div class="container">
    <h2><i class="fas fa-shopping-cart"></i> Shopping Cart</h2>
    
    <?php if (isset($message)): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo $message; ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($error)): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
        </div>
    <?php endif; ?>
    
    <?php if (empty($cart_items)): ?>
        <div class="cart-container" style="text-align: center; padding: 60px;">
            <i class="fas fa-shopping-cart" style="font-size: 5rem; color: #ccc; margin-bottom: 20px;"></i>
            <h3>Your cart is empty</h3>
            <p style="margin: 20px 0; color: #666;">Browse our books and add some items to your cart!</p>
            <a href="books.php" class="btn btn-primary">
                <i class="fas fa-book-open"></i> Browse Books
            </a>
        </div>
    <?php else: ?>
        <form method="POST" action="">
            <div class="cart-container">
                <?php foreach ($cart_items as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-image">
                            <?php if($item['image_url']): ?>
                                <img src="<?php echo $item['image_url']; ?>" alt="<?php echo htmlspecialchars($item['title']); ?>" style="width: 50px; height: auto;">
                            <?php else: ?>
                                <i class="fas fa-book"></i>
                            <?php endif; ?>
                        </div>
                        
                        <div class="cart-item-details">
                            <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                            <small style="color: #2980b9; font-weight: bold; text-transform: uppercase;">
                                <?php echo $item['cart_type'] === 'read' ? 'Digital Access Only' : 'Full Ownership'; ?>
                            </small>
                        </div>
                        
                        <div class="cart-item-price">
                            $<?php echo number_format($item['display_price'], 2); ?>
                        </div>
                        
                        <div class="cart-item-quantity">
                            <button type="button" onclick="decrementQuantity('<?php echo $item['cart_key']; ?>')" class="btn" style="padding: 5px 10px;">-</button>
                            <input type="number" name="quantity[<?php echo $item['cart_key']; ?>]" 
                                   id="qty_<?php echo $item['cart_key']; ?>"
                                   value="<?php echo $item['cart_quantity']; ?>" 
                                   min="0" max="<?php echo $item['stock_quantity']; ?>" 
                                   style="width: 60px; text-align: center;">
                            <button type="button" onclick="incrementQuantity('<?php echo $item['cart_key']; ?>')" class="btn" style="padding: 5px 10px;">+</button>
                        </div>
                        
                        <div class="cart-item-subtotal">
                            <strong>$<?php echo number_format($item['subtotal'], 2); ?></strong>
                        </div>
                        
                        <a href="?remove=<?php echo $item['cart_key']; ?>" class="cart-item-remove" onclick="return confirm('Remove this item from cart?')">
                            <i class="fas fa-trash"></i>
                        </a>
                    </div>
                <?php endforeach; ?>
                
                <div class="cart-summary">
                    <div class="cart-total">
                        <span>Total:</span>
                        <span id="cart-total">$<?php echo number_format($total, 2); ?></span>
                    </div>
                    
                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="submit" name="update_cart" class="btn">
                            <i class="fas fa-sync-alt"></i> Update Cart
                        </button>
                        <a href="?clear=1" class="btn" onclick="return confirm('Clear all items from cart?')">
                            <i class="fas fa-trash"></i> Clear Cart
                        </a>
                        <a href="checkout.php" class="btn btn-success">
                            <i class="fas fa-credit-card"></i> Buy Book
                        </a>
                    </div>
                </div>
            </div>
        </form>
    <?php endif; ?>
</div>

<script>
function incrementQuantity(cartKey) {
    let input = document.getElementById('qty_' + cartKey);
    let max = parseInt(input.getAttribute('max'));
    let current = parseInt(input.value);
    if (current < max) {
        input.value = current + 1;
    }
}

function decrementQuantity(cartKey) {
    let input = document.getElementById('qty_' + cartKey);
    let current = parseInt(input.value);
    if (current > 0) {
        input.value = current - 1;
    }
}
</script>

<?php include 'includes/footer.php'; ?>