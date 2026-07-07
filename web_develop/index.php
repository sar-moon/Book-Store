<?php
require_once 'includes/config.php';
$page_title = 'Home';

include 'includes/header.php';
?>

<style>
    .hero {
        background: rgba(255, 255, 255, 0.2) !important;
        backdrop-filter: blur(10px);
        border-radius: 20px;
        margin: 20px;
        border: 1px solid rgba(255, 255, 255, 0.3);
        box-shadow: 0 20px 40px rgba(0,0,0,0.1);
    }
    .hero h2 {
        color: #2c3e50 !important; /* Darker color for better contrast on light background */
        text-shadow: 1px 1px 2px rgba(255,255,255,0.5);
    }
    .hero p {
        color: #34495e !important; /* Darker color for better contrast on light background */
        text-shadow: 1px 1px 2px rgba(255,255,255,0.5);
    }
    .rotating-book-image {
        width: 250px; 
        height: 250px;
        object-fit: cover;
        border-radius: 50%;
        border: 5px solid #ffffff;
        animation: spin 15s linear infinite;
        box-shadow: 0 10px 25px rgba(0,0,0,0.3);
        display: inline-block;
        transition: transform 0.3s ease;
    }
    .rotating-book-image:hover {
        animation-play-state: paused;
        transform: scale(1.1);
    }
</style>

<section class="hero">
    <div class="container">
        <h2>WELCOME TO BOOK STORE</h2>
        <form action="books.php" method="GET" style="margin: 25px auto; display: flex; align-items: center; max-width: 650px; background: white; border-radius: 50px; padding: 6px; box-shadow: 0 10px 25px rgba(0,0,0,0.1); transition: transform 0.3s ease;">
            <input type="text" name="search" placeholder="Search for books, authors..." 
                   style="padding: 12px 25px; border-radius: 50px; border: none; font-size: 1.1rem; flex: 1; outline: none; background: transparent;">
            <button type="submit" style="background: #27ae60; color: white; border: none; padding: 12px 30px; border-radius: 50px; cursor: pointer; font-size: 1.1rem; font-weight: 600; display: flex; align-items: center; gap: 10px; transition: background 0.3s;">
                <i class="fas fa-search"></i> Search
            </button>
        </form>
        <p>Discover your next favorite book from our extensive collection</p>
    </div>
</section>

<div class="ticker-wrap">
    <div class="ticker-content">
        Baga gara Bookstore keenyaatti nagaan dhuftan! Websaayitiin kun kitaabota bifa dijitaalaatiin (PDF fi PPT) dubbistoota biraan gahuuf kan qophaaye dha. Akkasumas bittaa fi gurgurtaa kitaabotaa karaa salphaa fi amansiisaa ta'een ni mijeessa. Ammuma galmaa'uun kitaabota jaallattan dubbisuuf bittaa raawwadhaa!
    </div>
</div>

<div class="container">
    <div style="text-align: center; margin: 80px 0;">
        <h2 style="color: #ffffff; font-size: 2.5rem; margin-bottom: 20px; text-shadow: 2px 2px 4px rgba(0,0,0,0.5);"><img src="background.png" alt="Icon" style="height: 1.2em; width: 1.2em; object-fit: cover; vertical-align: middle; margin-right: 10px; border-radius: 50%;"> Explore Our Collection</h2>
        <p style="color: #ffffff; font-size: 1.5rem; margin-bottom: 30px; text-shadow: 1px 1px 3px rgba(0,0,0,0.5);">
            Kitaabota bifa haaraa fi ammayyaa ta'een dhihaatan asitti argattu.
        </p>
        <div style="margin-bottom: 30px;">
            <img src="background.png" alt="Rotating Book" class="rotating-book-image">
        </div>
        <a href="books.php" class="btn btn-primary" style="font-size: 1.3rem; padding: 15px 30px;">
            View All Books →
        </a>
    </div>
</div>

<?php include 'includes/footer.php'; ?>