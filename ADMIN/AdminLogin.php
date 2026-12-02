<?php
// Start a session (needed for session-based authentication)
session_start();

// Database connection details
$host = 'localhost';
$user = 'root';
$password = ''; // Default for XAMPP
$database = 'blessed_oven';

// Initialize variables
$login_error = '';

// Check if the form has been submitted
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Get username and password from the form
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // Basic input validation (you should improve this)
    if (empty($username) || empty($password)) {
        $login_error = "Please enter both username and password.";
    } else {
        // Create a database connection
        $conn = new mysqli($host, $user, $password, $database);

        // Check connection
        if ($conn->connect_error) {
            die("Connection failed: " . $conn->connect_error);
        }

        // --- SQL Injection Prevention (using prepared statements) ---
        // Prepare the SQL statement to prevent SQL injection
        // Assuming your admin table is named 'admins' and has columns 'username' and 'password'
        $sql = "SELECT id, username, password FROM admins WHERE username = ?";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            // Bind the username parameter
            $stmt->bind_param("s", $username);

            // Execute the statement
            $stmt->execute();

            // Get the result
            $result = $stmt->get_result();

            // Check if a user with that username exists
            if ($result->num_rows == 1) {
                // Fetch the user data
                $user_data = $result->fetch_assoc();

                // --- Password Verification (using password_verify) ---
                // Verify the entered password against the hashed password in the database
                if (password_verify($password, $user_data['password'])) {
                    // Password is correct, start the session
                    $_SESSION['loggedin'] = true;
                    $_SESSION['username'] = $user_data['username'];
                    $_SESSION['user_id'] = $user_data['id']; // Store user ID if needed

                    // Redirect to the dashboard
                    header("location: AdminDashboard.php");
                    exit; // Stop further script execution
                } else {
                    // Incorrect password
                    $login_error = "Invalid username or password.";
                }
            } else {
                // Username not found
                $login_error = "Invalid username or password.";
            }

            // Close the statement and connection
            $stmt->close();
            $conn->close();
        } else {
            // Error preparing the statement
            $login_error = "Database error. Please try again later.";
            error_log("Error preparing login statement: " . $conn->error); // Log the error
            $conn->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Blessed Oven | Login </title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="AdminLogin.css">
    <style>
        /* Add some basic styling for the error message */
        .alert-danger {
            margin-top: 15px;
            padding: 10px;
        }
    </style>
</head>
<body>
    <div class="form-container">
        <div id="login-form" class="mini-window">
            <h3 class="card-title">Login</h3>

            <?php
            // Display login error message if it exists
            if (!empty($login_error)) {
                echo '<div class="alert alert-danger" role="alert">' . $login_error . '</div>';
            }
            ?>

            <form action="<?php echo htmlspecialchars($_SERVER["PHP_SELF"]); ?>" method="post">
                <div class="mb-3">
                    <label for="login-username" class="form-label">Username</label>
                    <input type="text" class="form-control" id="login-username" name="username" placeholder="Enter your username" required>
                </div>
                <div class="mb-3">
                    <label for="login-password" class="form-label">Password</label>
                    <input type="password" class="form-control" id="login-password" name="password" placeholder="Enter your password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Login</button>
            </form>
        </div>
    </div>

    <!-- Forgot Password Overlay (kept the structure, but it's not functional in this basic PHP) -->
    <div id="overlay" class="overlay" style="display:none;">
        <div class="overlay-content">
            <label id="code-label" for="code-input">Enter Code Number</label>
            <input type="password" id="code-input" placeholder="Enter code number" />
            <div class="button-container">
                <button id="close-overlay-btn" class="btn btn-danger">Cancel</button>
                <button id="verify-code-btn" class="btn btn-primary">Verify</button>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="AdminLogin.js"></script> <!-- Keep your existing JS for potential client-side interactions -->
</body>
</html>