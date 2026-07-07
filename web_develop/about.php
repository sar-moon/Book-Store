<?php
require_once 'includes/config.php';
$page_title = 'About Us';

$error = '';
$success = '';

// Language selection logic
$lang = isset($_GET['lang']) ? $_GET['lang'] : 'en';

// Handle Profile Image Upload (Admin Only)
if (isAdmin() && $_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_photo'])) {
    $target_dir = "assets/images/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_extension = strtolower(pathinfo($_FILES['profile_photo']['name'], PATHINFO_EXTENSION));
    $allowed_extensions = ['jpg', 'jpeg', 'png'];

    if (in_array($file_extension, $allowed_extensions)) {
        $target_file = $target_dir . "profile.jpg"; 
        if (move_uploaded_file($_FILES['profile_photo']['tmp_name'], $target_file)) {
            $success = "Profile photo updated successfully!";
        } else {
            $error = "Failed to upload photo.";
        }
    } else {
        $error = "Please upload a valid image file (JPG, JPEG, or PNG).";
    }
}

include 'includes/header.php';
?>

<style>
    .about-card {
        background: rgba(255, 255, 255, 0.85) !important;
        backdrop-filter: blur(10px);
        border-radius: 20px;
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
        border: 1px solid rgba(255, 255, 255, 0.5);
        padding: 40px;
        margin: 40px auto;
        max-width: 800px;
        text-align: center;
    }
    .profile-container {
        position: relative;
        display: inline-block;
        margin-bottom: 20px;
    }
    .upload-badge {
        position: absolute;
        bottom: 10px;
        right: 10px;
        background: #3b5646;
        color: white;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        cursor: pointer;
        border: 3px solid #26828c;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        transition: background 0.3s ease;
    }
    .upload-badge:hover {
        background: #325e56;
    }
    .profile-img {
        width: 180px;
        height: 180px;
        border-radius: 50%;
        object-fit: cover;
        border: 5px solid #407a61;
        box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        margin-bottom: 0;
        transition: transform 0.3s ease;
    }
    .profile-img:hover {
        transform: scale(1.05);
    }
    .department-badge {
        background: #2e4337;
        color: white;
        padding: 5px 15px;
        border-radius: 20px;
        display: inline-block;
        margin-bottom: 20px;
        font-weight: 600;
    }
    .description-text {
        text-align: left;
        line-height: 1.6;
        color: #444;
    }
    .lang-buttons {
        margin-bottom: 25px;
        display: flex;
        justify-content: center;
        gap: 15px;
    }
    .lang-btn {
        padding: 10px 20px;
        border: 2px solid #27ae60;
        border-radius: 10px;
        background: white;
        color: #27ae60;
        text-decoration: none;
        font-weight: 600;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }
    .lang-btn.active, .lang-btn:hover {
        background: #27ae60;
        color: white;
    }
</style>

<div class="container">
    <div class="about-card">
        <?php if ($error): ?><div class="alert alert-error"><?php echo $error; ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?php echo $success; ?></div><?php endif; ?>

        <div class="profile-container">
            <!-- Added a timestamp to the URL to force browser to show the new image immediately -->
            <img src="assets/images/profile.jpg?t=<?php echo time(); ?>" alt="Yadetan Tamiru" class="profile-img" onerror="this.src='https://via.placeholder.com/180?text=Your+Photo+Here'">
            
            <?php if (isAdmin()): ?>
                <form method="POST" enctype="multipart/form-data" id="photo-upload-form">
                    <label for="profile_upload" class="upload-badge" title="Click to change photo">
                        <i class="fas fa-plus"></i>
                    </label>
                    <input type="file" name="profile_photo" id="profile_upload" style="display: none;" accept="image/*" onchange="document.getElementById('photo-upload-form').submit();">
                </form>
            <?php endif; ?>
        </div>

        <h2 style="margin-bottom: 5px; color: #2c3e50;">Yadetan Tamiru</h2>
        <div class="department-badge">Computer Science Student</div>
        
        <div class="lang-buttons">
            <a href="?lang=or" class="lang-btn <?php echo $lang == 'or' ? 'active' : ''; ?>">About me : Afaan Oromoo</a>
            <a href="?lang=en" class="lang-btn <?php echo $lang == 'en' ? 'active' : ''; ?>">About me : English</a>
        </div>

        <div class="description-text">
            <?php if ($lang == 'or'): ?>
                <div style="color: black; font-family: 'Times New Roman', serif; font-style: normal; font-size: 17px;">
                    <p style="margin-bottom: 15px;"><strong>Waa'ee Website kanaa fi Akkaataa itti fayyadaman:</strong></p>
                    <p style="margin-bottom: 10px;">Websaayitiin kun kitaabota bifa dijitaalaatiin (PDF fi PPT) dubbistoota biraan gahuuf kan qophaaye dha. Akkasumas bittaa fi gurgurtaa kitaabotaa karaa salphaa fi amansiisaa ta'een ni mijeessa.</p>
                    <ul style="margin-left: 20px; margin-bottom: 15px;">
                        <li><strong>Akkaataa Galmeeffamaa:</strong> Menuu gubbaa irratti 'Register' kan jedhu cuqaasuun maqaa, email fi icciitii keessan galchuun galmaa'uu dandeessu.</li>
                        <li>Kuusaa kitaabota keenya bal'aa "Books" keessaa filachuu dandeessu.</li>
                        <li>Kitaaba bitachuu barbaaddan "Buy Book" cuqaasuun gara kaartii keessaniitti dabaluu dandeessu.</li>
                        <li>Telebirr ykn CBE Birr fayyadamuun kaffaltii raawwachuun kitaabota bitachuu dandeessu.</li>
                        <li>Kitaabota bitattan "My Library" keessatti dubbisuuf ykn buufachuuf (PDF/PPT) argattu.</li>
                        <li>Kitaabota jaallattan mallattoo onnee (Favorite) cuqaasuun adda baafachuu dandeessu.</li>
                    </ul>
                </div>
            <?php else: ?>
                <div style="color: black; font-family: 'Times New Roman', serif; font-style: normal; font-size: 17px;">
                    <p style="margin-bottom: 15px;"><strong>About this Website and How to use it:</strong></p>
                    <p style="margin-bottom: 10px;">This platform is dedicated to fostering a reading culture by providing a seamless digital bookstore experience. It allows users to browse, purchase, and access various literary works in PDF and PPT formats with ease and security.</p>
                    <ul style="margin-left: 20px; margin-bottom: 15px;">
                        <li><strong>How to Register:</strong> Click on the 'Register' link in the navigation menu and provide your full name, email address, and a secure password to create your account.</li>
                        <li>Browse our extensive collection in the "Books" section.</li>
                        <li>Add books you wish to purchase to your cart by clicking "Buy Book".</li>
                        <li>Pay for your books securely using Telebirr or CBE Birr.</li>
                        <li>Access your purchased books in "My Library" to read online or download (PDF/PPT).</li>
                        <li>Mark books as "Favorite" by clicking the heart icon to save them for later.</li>
                    </ul>
                </div>
            <?php endif; ?>
            <hr style="border: 0; border-top: 1px solid #ddd; margin: 20px 0;">
            <p style="text-align: center; color: black; font-family: 'Times New Roman', serif; font-style: normal; font-size: 17px;">
                <strong>Contact Us:</strong> <i class="fas fa-envelope"></i> yadetamiru@gmail.com</p>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>