<?php
/**
 * Campus Market - User Registration Page
 * 
 * This page handles user registration with comprehensive validation:
 * - Username, email, password, and confirm password fields
 * - Server-side validation (password length >= 6, email format, password match)
 * - Duplicate email checking
 * - Password hashing using password_hash() with PASSWORD_DEFAULT
 * - Prepared statements for secure database operations
 * - Redirects to login page on successful registration
 * 
 * Requirements: 1.1, 1.2, 1.3, 1.4, 1.5, 1.6, 1.7, 18.1, 18.2, 18.3, 18.5, 18.6, 20.1, 20.2, 20.3, 20.4
 */

// Start session
session_start();

// If user is already logged in, redirect to home page
if (isset($_SESSION['user_id'])) {
    header("Location: /market/index.php");
    exit();
}

// Include database connection
require_once '../config/db.php';

// Include helper functions
require_once '../includes/functions.php';

// Initialize variables
$error = '';
$success = '';

// Process form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Sanitize input data (Requirements 1.6, 18.6)
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password']; // Don't sanitize password - keep original for hashing
    $confirm_password = $_POST['confirm_password'];
    
    // Validation flags
    $validation_passed = true;
    
    // Validate username
    if (empty($username)) {
        $error = "Username is required.";
        $validation_passed = false;
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = "Username must be between 3 and 50 characters.";
        $validation_passed = false;
    }
    
    // Validate email format (Requirements 1.4, 18.3)
    if ($validation_passed) {
        if (empty($email)) {
            $error = "Email is required.";
            $validation_passed = false;
        } elseif (!validate_email($email)) {
            $error = "Invalid email format.";
            $validation_passed = false;
        }
    }
    
    // Validate password length (Requirements 1.5, 18.5)
    if ($validation_passed) {
        if (empty($password)) {
            $error = "Password is required.";
            $validation_passed = false;
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
            $validation_passed = false;
        }
    }
    
    // Validate password match
    if ($validation_passed) {
        if ($password !== $confirm_password) {
            $error = "Passwords do not match.";
            $validation_passed = false;
        }
    }
    
    // If validation passed, check for duplicate email and create account
    if ($validation_passed) {
        // Check if email already exists (Requirements 1.3, 20.1, 20.2)
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);
            
            if (mysqli_stmt_num_rows($stmt) > 0) {
                // Email already exists (Requirement 1.3)
                $error = "Email address is already registered. Please use a different email or login.";
            } else {
                // Check if username already exists
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");
                
                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "s", $username);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);
                    
                    if (mysqli_stmt_num_rows($stmt) > 0) {
                        $error = "Username is already taken. Please choose a different username.";
                    } else {
                        // Hash password (Requirements 1.2, 20.3)
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        
                        // Insert new user (Requirements 1.1, 20.1, 20.2, 20.4)
                        mysqli_stmt_close($stmt);
                        $stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
                        
                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, "sss", $username, $email, $hashed_password);
                            
                            if (mysqli_stmt_execute($stmt)) {
                                // Registration successful (Requirement 1.7)
                                mysqli_stmt_close($stmt);
                                mysqli_close($conn);
                                header("Location: /market/auth/login.php?registered=1");
                                exit();
                            } else {
                                $error = "Registration failed. Please try again.";
                            }
                        } else {
                            $error = "Database error. Please try again.";
                        }
                    }
                } else {
                    $error = "Database error. Please try again.";
                }
            }
            
            if ($stmt) {
                mysqli_stmt_close($stmt);
            }
        } else {
            $error = "Database error. Please try again.";
        }
    }
}

// Set page title
$page_title = 'Register';

// Include header
require_once '../includes/header.php';
?>

<div class="form-container">
    <h2>Create Your Account</h2>
    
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
    
    <form method="POST" action="register.php" id="registerForm">
        <div class="form-group">
            <label for="username">Username *</label>
            <input 
                type="text" 
                id="username" 
                name="username" 
                required 
                minlength="3"
                maxlength="50"
                value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                placeholder="Enter your username"
            >
        </div>
        
        <div class="form-group">
            <label for="email">Email Address *</label>
            <input 
                type="email" 
                id="email" 
                name="email" 
                required 
                value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                placeholder="Enter your email"
            >
        </div>
        
        <div class="form-group">
            <label for="password">Password *</label>
            <input 
                type="password" 
                id="password" 
                name="password" 
                required 
                minlength="6"
                placeholder="At least 6 characters"
            >
            <small style="color: #666;">Password must be at least 6 characters long</small>
        </div>
        
        <div class="form-group">
            <label for="confirm_password">Confirm Password *</label>
            <input 
                type="password" 
                id="confirm_password" 
                name="confirm_password" 
                required 
                minlength="6"
                placeholder="Re-enter your password"
            >
        </div>
        
        <div class="form-group">
            <button type="submit" class="btn btn-primary btn-block">Register</button>
        </div>
    </form>
    
    <div class="form-links">
        <p>Already have an account? <a href="login.php">Login here</a></p>
    </div>
</div>

<script>
// Client-side form validation (Requirements 18.1, 18.2, 18.5)
document.getElementById('registerForm').addEventListener('submit', function(e) {
    const username = document.getElementById('username').value.trim();
    const email = document.getElementById('email').value.trim();
    const password = document.getElementById('password').value;
    const confirmPassword = document.getElementById('confirm_password').value;
    
    // Validate username
    if (username.length < 3 || username.length > 50) {
        alert('Username must be between 3 and 50 characters.');
        e.preventDefault();
        return false;
    }
    
    // Validate email format (Requirement 18.3)
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailRegex.test(email)) {
        alert('Please enter a valid email address.');
        e.preventDefault();
        return false;
    }
    
    // Validate password length (Requirement 18.5)
    if (password.length < 6) {
        alert('Password must be at least 6 characters long.');
        e.preventDefault();
        return false;
    }
    
    // Validate password match
    if (password !== confirmPassword) {
        alert('Passwords do not match.');
        e.preventDefault();
        return false;
    }
    
    return true;
});
</script>

<?php
// Include footer
require_once '../includes/footer.php';
?>
