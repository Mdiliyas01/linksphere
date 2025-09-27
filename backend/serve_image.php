<?php
/**
 * Simple image serving script
 * This script serves uploaded profile photos
 */

// Get the image path from URL parameter
$imagePath = $_GET['path'] ?? '';

if (empty($imagePath)) {
    http_response_code(400);
    echo 'No image path provided';
    exit;
}

// Remove cache-busting parameter if present
$imagePath = preg_replace('/&t=\d+$/', '', $imagePath);

// Security: Only allow access to uploads directory
if (strpos($imagePath, 'uploads/') !== 0) {
    http_response_code(403);
    echo 'Access denied';
    exit;
}

// Construct full file path
$fullPath = __DIR__ . '/../' . $imagePath;

// Check if file exists
if (!file_exists($fullPath)) {
    http_response_code(404);
    echo 'Image not found';
    exit;
}

// Check if it's an image file
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
$extension = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));

if (!in_array($extension, $allowedExtensions)) {
    http_response_code(403);
    echo 'Invalid file type';
    exit;
}

// Get image info
$imageInfo = getimagesize($fullPath);
if (!$imageInfo) {
    http_response_code(400);
    echo 'Invalid image file';
    exit;
}

// Set proper headers
header('Content-Type: ' . $imageInfo['mime']);
header('Content-Length: ' . filesize($fullPath));
header('Cache-Control: public, max-age=31536000'); // Cache for 1 year
header('Access-Control-Allow-Origin: *');

// Output the image
readfile($fullPath);
?>
