<?php
require_once 'includes/config.php';
$page_title = 'Register';

if (isLoggedIn()) {
    redirect('index.php');
}

$error = '';
$success = '';

// Database Maintenance: Ensure columns exist
try {
    $columns_to_add = [
        'gender' => "ALTER TABLE users ADD COLUMN gender VARCHAR(20) NULL AFTER role",
        'dob' => "ALTER TABLE users ADD COLUMN dob DATE NULL AFTER gender",
        'location' => "ALTER TABLE users ADD COLUMN location VARCHAR(255) NULL AFTER dob",
        'profile_photo' => "ALTER TABLE users ADD COLUMN profile_photo VARCHAR(255) NULL AFTER location"
    ];
    foreach ($columns_to_add as $col => $sql) {
        $check = mysqli_query($conn, "SHOW COLUMNS FROM users LIKE '$col'");
        if (mysqli_num_rows($check) == 0) {
            mysqli_query($conn, $sql);
        }
    }
} catch (Exception $e) { /* Table structure update handled */ }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = sanitize($_POST['name']);
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $gender = sanitize($_POST['gender'] ?? '');
    $dob = sanitize($_POST['dob'] ?? '');
    
    // Location logic: Combine country and region
    $country = sanitize($_POST['country'] ?? '');
    $region = sanitize($_POST['region'] ?? '');
    $location = $country . ($country === 'Ethiopia' && !empty($region) ? " ($region)" : "");

    $profile_photo_path = '';

    // Profile Photo Upload Handling
    if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = 'assets/images/profiles/';
        if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $ext = pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION);
        $file_name = time() . '_' . uniqid() . '.' . $ext;
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $upload_dir . $file_name)) {
            $profile_photo_path = $upload_dir . $file_name;
        }
    }
    
    // Validation
    if (empty($name) || empty($email) || empty($password)) {
        $error = 'All fields are required';
    } elseif ($password !== $confirm_password) {
        $error = 'Passwords do not match';
    } elseif (strlen($password) < 6) {
        $error = 'Password must be at least 6 characters';
    } else {
        // Check if email exists
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $check_result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($check_result) > 0) {
            $error = 'Email already registered';
        } else {
            // Hash password and insert user
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'customer';

            $stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password, role, gender, dob, location, profile_photo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($stmt, "ssssssss", $name, $email, $hashed_password, $role, $gender, $dob, $location, $profile_photo_path);

            if (mysqli_stmt_execute($stmt)) {
                $success = 'Registration successful! You can now login.';
            } else {
                $error = 'Registration failed. Please try again.';
            }
        }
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
    .btn-primary {
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        transition: all 0.3s ease;
    }
    .btn-primary:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0, 0, 0, 0.3);
    }
</style>

<div class="form-container">
    <h2>Create Account</h2>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo $error; ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo $success; ?></div>
    <?php endif; ?>
    
    <form method="POST" action="" enctype="multipart/form-data">
        <div class="form-group">
            <label for="name">Full Name</label>
            <input type="text" id="name" name="name" required>
        </div>
        
        <div class="form-group">
            <label for="email">Email</label>
            <input type="email" id="email" name="email" required>
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" required>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password</label>
            <input type="password" id="confirm_password" name="confirm_password" required>
        </div>

        <div class="form-group">
            <label for="dob">Date of Birth</label>
            <input type="date" id="dob" name="dob" required>
        </div>

        <div class="form-group">
            <label for="profile_photo">Profile Photo (Max 2MB)</label>
            <input type="file" id="profile_photo" name="profile_photo" accept="image/*">
        </div>

        <div class="form-group">
            <label>Gender</label>
            <div style="display: flex; gap: 20px; padding: 5px 0;">
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 1rem; color: #555;">
                    <input type="radio" name="gender" value="Male" required> Male
                </label>
                <label style="display: flex; align-items: center; gap: 8px; font-weight: 500; font-size: 1rem; color: #555;">
                    <input type="radio" name="gender" value="Female"> Female
                </label>
            </div>
        </div>

        <div class="form-group">
            <label for="country">Country</label>
            <select id="country" name="country" required onchange="toggleRegions()">
                <option value="">Select Country</option>
                <option value="Ethiopia">Ethiopia</option>
                <option value="United States">United States</option>
                <option value="United Kingdom">United Kingdom</option>
                <option value="Canada">Canada</option>
                <option value="Kenya">Kenya</option>
                <option value="Nigeria">Nigeria</option>
            </select>
        </div>

        <div class="form-group" id="region_group" style="display: none;">
            <label for="region">Region (Ethiopia)</label>
            <select id="region" name="region">
                <option value="">Select Region</option>
                <option value="Afar">Afar</option>
                <option value="Amhara">Amhara</option>
                <option value="Benishangul-Gumuz">Benishangul-Gumuz</option>
                <option value="Central Ethiopia">Central Ethiopia</option>
                <option value="Gambela">Gambela</option>
                <option value="Harari">Harari</option>
                <option value="Oromia">Oromia</option>
                <option value="Sidama">Sidama</option>
                <option value="Somali">Somali</option>
                <option value="South Ethiopia">South Ethiopia</option>
                <option value="South West Ethiopia Peoples'">South West Ethiopia Peoples'</option>
                <option value="Tigray">Tigray</option>
            </select>
        </div>
        
        <button type="submit" class="btn btn-primary btn-block" style="padding: 10px; font-size: 1.1rem; margin-top: 10px;">Sign Up</button>
    </form>
    
    <p style="margin-top: 20px; text-align: center;">
        Already have an account? <a href="login.php">Login here</a>
    </p>
</div>

<script>
function toggleRegions() {
    const country = document.getElementById('country').value;
    const regionGroup = document.getElementById('region_group');
    const regionSelect = document.getElementById('region');
    
    if (country === 'Ethiopia') {
        regionGroup.style.display = 'block';
        regionSelect.required = true;
    } else {
        regionGroup.style.display = 'none';
        regionSelect.required = false;
        regionSelect.value = '';
    }
}
</script>

<?php include 'includes/footer.php'; ?>