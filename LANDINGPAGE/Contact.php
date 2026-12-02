<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Blessed Oven | Contact</title>
    <link rel="stylesheet" href="Contact.css"> 
    <!-- Bootstrap CSS -->
    <link href="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>

<!-- Include the Navbar -->
<?php include 'navbar.php'; ?>

<header>
    <h1>Contact Us</h1>
</header>

<div class="container py-5">
    <div class="row">
        <!-- Contact Information Card -->
        <div class="col-md-6 mb-0">
            <div class="card shadow-lg border-0 rounded-lg">
                <div class="card-header bg-primary text-white">
                    <h4>Contact Information</h4>
                </div>
                <div class="card-body">
                    <p>If you have any questions or inquiries, feel free to reach out to us. We are here to assist you!</p>
                    <ul>
                        <li><strong>Email:</strong> info@bakeshop.com</li>
                        <li><strong>Phone:</strong> +1 (123) 456-7890</li>
                        <li><strong>Address:</strong> Pasig City, Flexihomes</li>
                    </ul>
                </div>

                <!-- Follow Us Section -->
                <div class="card-header bg-success text-white">
                    <h4>Follow Us</h4>
                </div>
                <div class="card-body">
                    <p>Stay connected with us through our social media channels:</p>
                    <div class="social-icons">
                        <a href="#"><img src="facebook-icon.png" alt="Facebook"></a>
                        <a href="#"><img src="twitter-icon.png" alt="Twitter"></a>
                        <a href="#"><img src="instagram-icon.png" alt="Instagram"></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Contact Form Card -->
        <div class="col-md-6 mb-0">
            <div class="card shadow-lg">
                <div class="card-header bg-success text-white">
                    <h4>Send Us a Message</h4>
                </div>
                <div class="card-body">
                    <form action="submitContactForm.php" method="POST">
                        <div class="form-group">
                            <label for="name">Your Name:</label>
                            <input type="text" id="name" name="name" class="form-control" placeholder="Enter your full name" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Your Email:</label>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email address" required>
                        </div>
                        <div class="form-group">
                            <label for="message">Your Message:</label>
                            <textarea id="message" name="message" rows="4" class="form-control" placeholder="Write your message here" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-secondary">Send Message</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Google Map Location -->
        <div class="col-md-12 mt-4">
            <div class="card shadow-lg">
                <div class="card-header bg-success text-white">
                    <h4>Our Location</h4>
                </div>
                <div class="card-body p-0">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d12292.321768108737!2d121.07140322947961!3d14.575567801539428!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x3397c9ef9f4b01db%3A0x66b421dd7b70cfe1!2sFlexihomes%20-%20Pasig!5e0!3m2!1sen!2sus!4v1681323668887!5m2!1sen!2sus" width="100%" height="400" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Include the Footer -->
<?php include 'footer.php'; ?>

<!-- Bootstrap and jQuery JS -->
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>
