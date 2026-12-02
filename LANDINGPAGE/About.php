<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | About Us</title> <!-- Updated title -->
    <link rel="stylesheet" href="About.css">
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

 <!-- Include the Navbar -->
 <?php include 'navbar.php'; ?>

<!-- About Section -->
<section class="about-section">
    <div class="about-container">
        <div class="about-text">
            <h2>About Blessed Oven</h2>
            <p>Blessed Oven began as a small home-based pastry shop in Pasig City, lovingly run by a passionate baker who turned her dreams into reality. Over time, the business grew from selling cookies and cakes to becoming a beloved local spot offering tapsilog meals, chicken wings, and signature shakes.</p>

            <p>Our mission is to deliver delicious and freshly made food to our customers, whether you're craving sweet treats or savory meals. At Blessed Oven, we believe in quality, warmth, and community. Every product is made with love, ensuring that each bite feels like home.</p>

            <p>We are continuously improving our service and expanding our menu to meet the evolving tastes of our customers. Thank you for making us part of your everyday celebrations and cravings!</p>
        </div>
        <div class="about-image">
            <img src="https://images.unsplash.com/photo-1578985545062-69928b1d9587" alt="Blessed Oven Kitchen">
        </div>
    </div>
</section>

<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <!-- Logo and description -->
        <div class="footer-logo">
          <!-- Make sure this image source is correct -->
          <img src="BlessedOvenLogo.png" alt="Blessed Oven Logo">
            <p>Your Favorite Bakeshop in Pasig City.<br>Delicious freshly baked goods made with love every day.</p>
        </div>

        <!-- Menu -->
        <div class="footer-links">
            <h4>MENU</h4>
            <ul>
                <li><a href="LandingPage.php">Home</a></li>
                <li><a href="Products.php">Products</a></li>
                <li><a href="About.php">AboutUs</a></li> <!-- Changed to .php -->
                <li><a href="Contact.php">Contact</a></li> <!-- Changed to .php -->
                <li><a href="Reviews.php">Reviews</a></li> <!-- Changed to .php -->
            </ul>
        </div>

<!-- Contact info -->
<div class="footer-contact">
    <h4>CONTACT US</h4>
    <p>Email: info@blessedoven.com</p>
    <p>Phone: +1 (123) 456-7890</p>
    <p>Address: 123 Blessed Avenue, Pasig City</p>
</div>

<!-- Social media links -->
<div class="footer-social">
    <h4>FOLLOW US</h4>
    <div class="social-icons">
        <!-- Make sure these image sources are correct -->
        <a href="#"><img src="facebook-icon.png" alt="Facebook"></a>
        <a href="#"><img src="twitter-icon.png" alt="Twitter"></a>
        <a href="#"><img src="instagram-icon.png" alt="Instagram"></a>
    </div>
</div>
</div>

<div class="footer-bottom">
    <p>© 2024 Blessed Oven. All rights reserved.</p>
</div>
</footer>

<!-- Bootstrap and jQuery JS -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>