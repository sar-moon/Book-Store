<?php
require_once 'includes/config.php';
$page_title = 'Login';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Sanitize email for safety, though prepared statements are the main protection
    $email = trim(filter_var($_POST['email'], FILTER_SANITIZE_EMAIL));
    $password = $_POST['password'];
    
    if (empty($email) || empty($password)) {
        $error = 'Please enter email and password';
    } else {
        // Use prepared statements to prevent SQL injection
        $query = "SELECT id, name, email, password, role FROM users WHERE email = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if ($user = mysqli_fetch_assoc($result)) {
            if (password_verify($password, $user['password'])) {
                // Login success - Clear old session data and set new
                session_regenerate_id(true);
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];

                // Force trim and lowercase to ensure 'admin' matches 'admin'
                $role = !empty($user['role']) ? strtolower(trim($user['role'])) : 'customer';
                $_SESSION['user_role'] = $role;
                
                // Redirect to dashboard if admin, otherwise to intended page or home
                if (isAdmin() || isSeller()) {
                    $redirect_url = SITE_URL . '/admin/dashboard.php';
                } else {
                    $redirect_url = isset($_SESSION['redirect_url']) ? $_SESSION['redirect_url'] : 'index.php';
                }
                
                unset($_SESSION['redirect_url']);
                redirect($redirect_url);
            }
        }
        
        // If we reach here, login failed. Use a generic error message to prevent user enumeration.
        $error = 'Invalid email or password';
    }
}

include 'includes/header.php';
?>

<style>
    .form-container {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 15px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.5);
    }
</style>

<div class="form-container">
    <h2>Login</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <button type="submit" class="btn btn-primary btn-block">Login</button>
    </form>
    
    <p style="margin-top: 20px; text-align: center;">
        Don't have an account? <a href="register.php">Register here</a>
    </p>
</div>

<?php include 'includes/footer.php'; ?>