<?php
/**
 * Campus Market - User Login Page and Handler
 * 
 * This file handles user authentication by verifying credentials,
 * checking banned status, and creating secure sessions.
 * 
 * Requirements: 2.1, 2.2, 2.3, 2.6, 3.1, 3.4, 20.1, 20.2, 20.3, 20.4
 */

// Start session
session_start();

// If user is already logged in, redirect to home page
if (isset($_SESSION['user_id'])) {
    header("Location: /market/index.php");
    exit();
}

// Include database connection and helper functions
require_once '../config/db.php';
require_once '../includes/functions.php';

// Initialize variables
$error = '';
$success = '';

// Check for registration success message
if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success = "Registration successful! Please log in.";
}

// Process login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get and sanitize input
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password']; // Don't sanitize password (will be verified against hash)
    
    // Validate required fields
    if (empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!validate_email($email)) {
        $error = "Invalid email format.";
    } else {
        // Prepare statement to fetch user by email
        $stmt = mysqli_prepare($conn, "SELECT id, username, email, password, role, status FROM users WHERE email = ?");
        
        if ($stmt) {
            // Bind parameters and execute
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            
            // Check if user exists
            if ($user = mysqli_fetch_assoc($result)) {
                // Check if user is banned
                if ($user['status'] === 'banned') {
                    $error = "Your account has been banned. Please contact support.";
                } 
                // Verify password
                elseif (password_verify($password, $user['password'])) {
                    // Password is correct - create session
                    
                    // Regenerate session ID to prevent session fixation attacks
                    session_regenerate_id(true);
                    
                    // Store user data in session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];
                    
                    // Redirect to home page
                    header("Location: /market/index.php");
                    exit();
                } else {
                    // Invalid password - use generic error message
                    $error = "Invalid credentials. Please check your email and password.";
                }
            } else {
                // User not found - use generic error message
                $error = "Invalid credentials. Please check your email and password.";
            }
            
            // Close statement
            mysqli_stmt_close($stmt);
        } else {
            $error = "An error occurred. Please try again later.";
        }
    }
}

// Set page title for header
$page_title = 'Login';

// Include header
require_once '../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card">
        <h1 class="auth-title">Login to Campus Market</h1>
        <p class="auth-subtitle">Welcome back! Please enter your credentials.</p>
        
        <?php if (!empty($error)): ?>
            <div class="alert alert-error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <?php if (!empty($success)): ?>
            <div class="alert alert-success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="login.php" class="auth-form" id="loginForm">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input 
                    type="email" 
                    id="email" 
                    name="email" 
                    class="form-control" 
                    placeholder="Enter your email"
                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                    required
                >
            </div>
            
            <div class="form-group">
                <label for="password">Password</label>
                <input 
                    type="password" 
                    id="password" 
                    name="password" 
                    class="form-control" 
                    placeholder="Enter your password"
                    required
                >
            </div>
            
            <button type="submit" class="btn btn-primary btn-block">Login</button>
        </form>
        
        <div class="auth-footer">
            <p>Don't have an account? <a href="register.php">Register here</a></p>
        </div>
    </div>
</div>

<?php
// Include footer
require_once '../includes/footer.php';
?>
