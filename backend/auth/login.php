<?php
/**
 * Campus Market - User Login Page and Handler
 * 
 * This file handles user authentication by verifying credentials,
 * checking banned status, and creating secure sessions.
 * 
 * Requirements: 2.1, 2.2, 2.3, 2.6, 3.1, 3.4, 20.1, 20.2, 20.3, 20.4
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

if (isset($_GET['registered']) && $_GET['registered'] == '1') {
    $success = "Registration successful! Please log in.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize_input($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!validate_email($email)) {
        $error = "Invalid email format.";
    } else {
        $stmt = mysqli_prepare($conn, "SELECT id, username, email, password, role, status FROM users WHERE email = ?");

        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);

            if ($user = mysqli_fetch_assoc($result)) {
                if ($user['status'] === 'banned') {
                    $error = "Your account has been banned. Please contact support.";
                }
                elseif (password_verify($password, $user['password'])) {

                    session_regenerate_id(true);

                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role'] = $user['role'];

                    header("Location: /market/frontend/index.php");
                    exit();
                } else {
                    $error = "Invalid credentials. Please check your email and password.";
                }
            } else {
                $error = "Invalid credentials. Please check your email and password.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "An error occurred. Please try again later.";
        }
    }
}

$page_title = 'Login';

require_once '../includes/header.php';
?>

<div class="auth-container">
    <div class="auth-card auth-card--narrow">
        <div class="auth-header">
            <h1 class="auth-title">Login to Campus Market</h1>
            <p class="auth-subtitle">Sign in to continue.</p>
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
                    autocomplete="email"
                    autofocus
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
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>

        <div class="auth-footer">
            <p>Don't have an account? <a href="register.php">Create one</a></p>
        </div>
    </div>
</div>

<?php
require_once '../includes/footer.php';
?>
