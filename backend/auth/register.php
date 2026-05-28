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

session_start();

if (isset($_SESSION['user_id'])) {
    header("Location: /market/frontend/index.php");
    exit();
}

require_once '../config/db.php';
require_once '../includes/functions.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize_input($_POST['username']);
    $email = sanitize_input($_POST['email']);
    $phone = sanitize_input($_POST['phone']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    $validation_passed = true;

    if (empty($username)) {
        $error = "Username is required.";
        $validation_passed = false;
    } elseif (strlen($username) < 3 || strlen($username) > 50) {
        $error = "Username must be between 3 and 50 characters.";
        $validation_passed = false;
    }

    if ($validation_passed) {
        if (empty($email)) {
            $error = "Email is required.";
            $validation_passed = false;
        } elseif (!validate_email($email)) {
            $error = "Invalid email format.";
            $validation_passed = false;
        }
    }

    if ($validation_passed) {
        if (empty($phone)) {
            $error = "Phone number is required.";
            $validation_passed = false;
        } elseif (!preg_match('/^[0-9+\-\s()]{10,20}$/', $phone)) {
            $error = "Please enter a valid phone number (10-20 digits).";
            $validation_passed = false;
        }
    }

    if ($validation_passed) {
        if (empty($password)) {
            $error = "Password is required.";
            $validation_passed = false;
        } elseif (strlen($password) < 6) {
            $error = "Password must be at least 6 characters long.";
            $validation_passed = false;
        }
    }

    if ($validation_passed) {
        if ($password !== $confirm_password) {
            $error = "Passwords do not match.";
            $validation_passed = false;
        }
    }

    if ($validation_passed) {
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_store_result($stmt);

            if (mysqli_stmt_num_rows($stmt) > 0) {
                $error = "Email address is already registered. Please use a different email or login.";
            } else {
                mysqli_stmt_close($stmt);
                $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE username = ?");

                if ($stmt) {
                    mysqli_stmt_bind_param($stmt, "s", $username);
                    mysqli_stmt_execute($stmt);
                    mysqli_stmt_store_result($stmt);

                    if (mysqli_stmt_num_rows($stmt) > 0) {
                        $error = "Username is already taken. Please choose a different username.";
                    } else {
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

                        mysqli_stmt_close($stmt);
                        $stmt = mysqli_prepare($conn, "INSERT INTO users (username, email, phone, password) VALUES (?, ?, ?, ?)");

                        if ($stmt) {
                            mysqli_stmt_bind_param($stmt, "ssss", $username, $email, $phone, $hashed_password);

                            if (mysqli_stmt_execute($stmt)) {
                                mysqli_stmt_close($stmt);
                                mysqli_close($conn);
                                header("Location: /market/backend/auth/login.php?registered=1");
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

$page_title = 'Register';

require_once '../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card auth-card--wide">
        <div class="auth-header">
            <h1 class="auth-title">Create your account</h1>
            <p class="auth-subtitle">A quick setup to get you started.</p>
        </div>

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

        <form method="POST" action="register.php" id="registerForm" class="auth-form">
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    class="form-control"
                    required
                    minlength="3"
                    maxlength="50"
                    value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                    placeholder="Choose a username"
                    autocomplete="username"
                    autofocus
                >
            </div>

            <div class="form-group">
                <label for="email">Email Address</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    class="form-control"
                    required
                    value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>"
                    placeholder="you@example.com"
                    autocomplete="email"
                >
            </div>

            <div class="form-group">
                <label for="phone">Phone Number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    class="form-control"
                    required
                    pattern="[0-9+\-\s()]{10,20}"
                    value="<?php echo isset($_POST['phone']) ? htmlspecialchars($_POST['phone']) : ''; ?>"
                    placeholder="+251912345678 or 0912345678"
                    autocomplete="tel"
                >
                <small class="form-text">Enter your phone number for contact purposes</small>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    class="form-control"
                    required
                    minlength="6"
                    placeholder="At least 6 characters"
                    autocomplete="new-password"
                >
            </div>

            <div class="form-group">
                <label for="confirm_password">Confirm Password</label>
                <input
                    type="password"
                    id="confirm_password"
                    name="confirm_password"
                    class="form-control"
                    required
                    minlength="6"
                    placeholder="Re-enter your password"
                    autocomplete="new-password"
                >
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-primary btn-block">Create account</button>
            </div>
        </form>

        <div class="auth-footer">
            <p>Already have an account? <a href="login.php">Sign in</a></p>
        </div>
    </div>
</div>

<script>
(function () {
    document.getElementById('registerForm').addEventListener('submit', function(e) {
        const username = document.getElementById('username').value.trim();
        const email = document.getElementById('email').value.trim();
        const phone = document.getElementById('phone').value.trim();
        const password = document.getElementById('password').value;
        const confirmPassword = document.getElementById('confirm_password').value;

        if (username.length < 3 || username.length > 50) {
            alert('Username must be between 3 and 50 characters.');
            e.preventDefault();
            return false;
        }

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!emailRegex.test(email)) {
            alert('Please enter a valid email address.');
            e.preventDefault();
            return false;
        }

        const phoneRegex = /^[0-9+\-\s()]{10,20}$/;
        if (!phoneRegex.test(phone)) {
            alert('Please enter a valid phone number (10-20 digits).');
            e.preventDefault();
            return false;
        }

        if (password.length < 6) {
            alert('Password must be at least 6 characters long.');
            e.preventDefault();
            return false;
        }

        if (password !== confirmPassword) {
            alert('Passwords do not match.');
            e.preventDefault();
            return false;
        }

        return true;
    });

})();
</script>

<?php
require_once '../includes/footer.php';
?>
