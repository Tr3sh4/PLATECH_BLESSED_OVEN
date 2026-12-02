<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Landing Page</title>
    <link rel="stylesheet" href="LandingPage.css">
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

 <!-- Include the Navbar -->
 <?php include 'navbar.php'; ?>

<!-- Carousel -->
<div id="productCarousel" class="carousel slide" data-ride="carousel">
    <div class="carousel-inner">
        <!-- Carousel Item 1 -->
        <div class="carousel-item active">
            <img src="https://static.vecteezy.com/system/resources/previews/026/448/439/non_2x/homemade-cupcakes-baked-with-love-decorated-with-ornate-icing-generated-by-ai-free-photo.jpg" class="d-block w-100" alt="Welcome Banner">
            <div class="carousel-caption d-flex flex-column justify-content-center align-items-start">
                <h3>Start Your Day with Fresh Bakes at Our Bakeshop!</h3>
                <h1>BLESSED OVEN</h1>
                <p>Enjoy a faster, easier, and more convenient way to order your favorite baked goods!</p>
                <div class="button-group"> <!-- Container for side-by-side buttons -->
                    <a href="Order.php" class="btn btn-primary">Order Now</a>
                    <a href="About.php" class="btn btn-primary">Explore Us</a>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- New Content Section - Products -->
<div class="content-section">
    <h2>Our Special Products</h2>
    <div class="container">
        <div class="row">

            <!-- Black Forest Cake -->
            <div class="col-md-4">
                <div class="feature-card">
                    <img src="https://livforcake.com/wp-content/uploads/2017/07/black-forest-cake-6-768x1152.jpg" alt="Black Forest Cake" class="img-fluid">
                    <h4>Black Forest Cake</h4>
                    <p>₱600.00<br>Moist and fluffy layers of chocolate cake, cherries, and whipped cream — perfect for any celebration.</p>
                    <a href="Order.php" class="btn btn-secondary">Order Now</a>
                </div>
            </div>

            <!-- Ube Cupcakes -->
            <div class="col-md-4">
                <div class="feature-card">
                    <img src="https://th.bing.com/th/id/OIP.dg4gWHVvcHyfMngo2WqozAHaHa?rs=1&pid=ImgDetMain" alt="Ube Cupcakes" class="img-fluid">
                    <h4>Ube Cupcakes</h4>
                    <p>₱350.00 per dozen<br>A Filipino favorite! Moist ube cupcakes topped with creamy frosting — vibrant and delicious.</p>
                    <a href="Order.php" class="btn btn-secondary">Order Now</a>
                </div>
            </div>

            <!-- Chocolate Chip Cookies -->
            <div class="col-md-4">
                <div class="feature-card">
                    <img src="https://th.bing.com/th/id/OIP.Yas85-jqOnbVpynbDckiBQHaHa?rs=1&pid=ImgDetMain" alt="Chocolate Chip Cookies" class="img-fluid">
                    <h4>Chocolate Chip Cookies</h4>
                    <p>₱200.00 per dozen<br>Classic chewy cookies loaded with gooey chocolate chips — always a hit!</p>
                    <a href="Order.php" class="btn btn-secondary">Order Now</a>
                </div>
            </div>
        </div>
    </div>
</div>


<!-- Footer -->
<footer class="footer">
    <div class="footer-container">
        <!-- Logo and description -->
        <div class="footer-logo">
            <img src="BlessedOvenLogo.png" alt="Blessed Oven Logo">
            <p>Your Favorite Bakeshop in Pasig City.<br>Delicious freshly baked goods made with love every day.</p>
        </div>

        <!-- Menu -->
        <div class="footer-links">
            <h4>MENU</h4>
            <ul>
                <li><a href="LandingPage.php">Home</a></li>
                <li><a href="Products.php">Products</a></li>
                <li><a href="About.php">AboutUs</a></li>
                <li><a href="Contact.php">Contact</a></li>
                <li><a href="Reviews.php">Reviews</a></li>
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
    <p>© 2024 Blessed Oven. All rights reserved.</p>
</div>
</footer>

<!-- Bootstrap and jQuery JS -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>