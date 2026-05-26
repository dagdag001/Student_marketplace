<?php
/**
 * Campus Market - Helper Functions
 * 
 * This file contains utility functions for input sanitization and validation
 * to ensure security and data integrity across the application.
 */

/**
 * Sanitize user input to prevent XSS attacks
 * 
 * Applies trim, stripslashes, and htmlspecialchars with ENT_QUOTES
 * to clean user-provided data before processing or display.
 * 
 * @param string $data The input data to sanitize
 * @return string The sanitized data
 */
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

/**
 * Validate email address format
 * 
 * Uses PHP's built-in filter_var function with FILTER_VALIDATE_EMAIL
 * to ensure the email address follows a valid format.
 * 
 * @param string $email The email address to validate
 * @return bool|string Returns the validated email on success, false on failure
 */
function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

/**
 * Validate uploaded image file
 * 
 * Performs comprehensive validation on uploaded image files including:
 * - File extension check (jpg, jpeg, png, gif)
 * - MIME type validation
 * - File size limit (5MB maximum)
 * - Double extension prevention
 * 
 * @param array $file The $_FILES array element for the uploaded file
 * @return bool|string Returns true if valid, error message string if invalid
 */
function validate_image($file) {
    // Define allowed file types and extensions
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $max_size = 5 * 1024 * 1024; // 5MB in bytes
    
    // Check if file was uploaded
    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return "No file uploaded.";
    }
    
    // Check for upload errors
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "File upload error occurred.";
    }
    
    // Extract file information
    $file_name = $file['name'];
    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $file_type = $file['type'];
    $file_size = $file['size'];
    
    // Validate file extension
    if (!in_array($file_extension, $allowed_extensions)) {
        return "Invalid file extension. Allowed: jpg, jpeg, png, gif";
    }
    
    // Check for double extensions (e.g., image.php.jpg)
    $name_without_ext = pathinfo($file_name, PATHINFO_FILENAME);
    if (strpos($name_without_ext, '.') !== false) {
        return "Invalid filename. Double extensions are not allowed.";
    }
    
    // Validate MIME type
    if (!in_array($file_type, $allowed_types)) {
        return "Invalid file type. Only image files are allowed.";
    }
    
    // Validate file size
    if ($file_size > $max_size) {
        return "File size exceeds 5MB limit.";
    }
    
    // Additional validation using getimagesize to verify it's a real image
    $image_info = @getimagesize($file['tmp_name']);
    if ($image_info === false) {
        return "File is not a valid image.";
    }
    
    // Verify MIME type matches actual image type
    $valid_mime_types = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_GIF => 'image/gif'
    ];
    
    if (!isset($valid_mime_types[$image_info[2]])) {
        return "Unsupported image type.";
    }
    
    // All validations passed
    return true;
}
?>
