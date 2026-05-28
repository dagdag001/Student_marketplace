<?php

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function validate_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validate_image($file) {
    $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
    $max_size = 5 * 1024 * 1024;

    if (!isset($file['tmp_name']) || empty($file['tmp_name'])) {
        return "No file uploaded.";
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return "File upload error occurred.";
    }

    $file_name = $file['name'];
    $file_extension = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
    $file_type = $file['type'];
    $file_size = $file['size'];

    if (!in_array($file_extension, $allowed_extensions)) {
        return "Invalid file extension. Allowed: jpg, jpeg, png, gif";
    }

    $name_without_ext = pathinfo($file_name, PATHINFO_FILENAME);
    if (strpos($name_without_ext, '.') !== false) {
        return "Invalid filename. Double extensions are not allowed.";
    }

    if (!in_array($file_type, $allowed_types)) {
        return "Invalid file type. Only image files are allowed.";
    }

    if ($file_size > $max_size) {
        return "File size exceeds 5MB limit.";
    }

    $image_info = @getimagesize($file['tmp_name']);
    if ($image_info === false) {
        return "File is not a valid image.";
    }

    $valid_mime_types = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG => 'image/png',
        IMAGETYPE_GIF => 'image/gif'
    ];

    if (!isset($valid_mime_types[$image_info[2]])) {
        return "Unsupported image type.";
    }

    return true;
}
?>
