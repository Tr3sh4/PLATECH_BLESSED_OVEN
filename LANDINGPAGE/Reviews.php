
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Landing Page</title>
    <link rel="stylesheet" href="Reviews.css"> 
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <link rel="script" href="/Reviews/Reviews.js">
</head>
<body>

 <!-- Navbar -->
 <?php include('navbar.php'); ?>

<div class="review-section">
    <h2>Customer Reviews</h2>

    <!-- Review Form -->
    <form class="review-form" id="review-form">
        <textarea placeholder="Write your review..." rows="4" required></textarea>
        <button type="submit">Submit Review</button>
    </form>

    <!-- Reviews Display Section -->
    <div class="reviews-display" id="reviews-display">
        <div class="review">
            <p class="review-text">"Unang kagat, Iniwan pa rin ako kahit, ibingay ko naman na ang lahat :< "</p>
            <p class="review-author">- Red</p>
            <p class="review-date">April 12, 2025</p>
        </div>
        <div class="review">
            <p class="review-text">"I love the bread here, btw kumain kana?"</p>
            <p class="review-author">- Jethro</p>
            <p class="review-date">April 11, 2025</p>
        </div>
        <div class="review hidden">
            <p class="review-text">"Mas masarap pa ‘to sa mga feelings na hindi na binalikan."</p>
            <p class="review-author">- Kyla</p>
            <p class="review-date">April 10, 2025</p>
        </div>
        <div class="review hidden">
            <p class="review-text">"Bread so soft, parang yakap mo, pero mas masarap."</p>
            <p class="review-author">- Tresh</p>
            <p class="review-date">April 9, 2025</p>
        </div>
        <div class="review hidden">
            <p class="review-text">"Perfect with coffee and a little heartbreak."</p>
            <p class="review-author">- Fergs</p>
            <p class="review-date">April 8, 2025</p>
        </div>
    </div>

    <!-- View All Button -->
    <div class="view-all-container">
        <button class="view-all-button" onclick="toggleReviews()">View All Reviews</button>
    </div>
</div>

<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <!-- Logo and description -->
        <div class="footer-logo">
          <img src="" alt="Blessed Oven Logo"> 
            <p>Your Favorite Bakeshop in Pasig City.<br>Delicious freshly baked goods made with love every day.</p>
        </div>

        <!-- Menu -->
        <div class="footer-links">
            <h4>MENU</h4>
            <ul>
                <li><a href="LandingPage.html">Home</a></li>
                <li><a href="Products.html">Products</a></li>
                <li><a href="About.html">AboutUs</a></li>
                <li><a href="Contact.html">Contact</a></li>
                <li><a href="Reviews.html">Reviews</a></li>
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
        <a href="#"><img src="facebook-icon.png" alt="Facebook"></a>
        <a href="#"><img src="twitter-icon.png" alt="Twitter"></a>
        <a href="#"><img src="instagram-icon.png" alt="Instagram"></a>
    </div>
</div>
</div>

<div class="footer-bottom">
    <p>&copy; 2024 Blessed Oven. All rights reserved.</p>
</div>
</footer>

<!-- Bootstrap and jQuery JS -->
<script src="Reviews.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>