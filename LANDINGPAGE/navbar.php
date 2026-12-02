<?php
// You can add any PHP logic here if needed for the navbar
// For example, highlighting the current page link

// Get the current script name (e.g., "LandingPage.php")
$currentPage = basename($_SERVER['PHP_SELF']);
?>

<!-- Navbar -->
<nav class="navbar">
    <img src="https://icon-library.com/images/cake-icon/cake-icon-9.jpg" alt="Logo" class="navbar-logo">
    <div class="nav-links">
        <a href="LandingPage.php" class="<?php if($currentPage == 'LandingPage.php') echo 'active'; ?>">Home</a>
        <a href="Products.php" class="<?php if($currentPage == 'Products.php') echo 'active'; ?>">Products</a>
        <a href="About.php" class="<?php if($currentPage == 'About.php') echo 'active'; ?>">About</a>
        <a href="Contact.php" class="<?php if($currentPage == 'Contact.php') echo 'active'; ?>">Contact</a>
        <a href="Reviews.php" class="<?php if($currentPage == 'Reviews.php') echo 'active'; ?>">Reviews</a>
    </div>
    <div class="auth-buttons">
        <a href="Order.php">
            <button class="Order-btn">Order Now</button>
        </a>
    </div>
</nav>