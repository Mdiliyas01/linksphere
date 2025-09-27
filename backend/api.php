<?php
// Simple API entry point for LinkSphere
header('Content-Type: application/json');
// Dynamic CORS origin handling
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$allowedOrigins = [
    'http://localhost:3000',
    'http://localhost:5173',
    'http://localhost/linksphere',
    'http://localhost',
    'https://qr.dzyte.com',
    'https://qr.dzyte.com/linksphere'
];

if (in_array($origin, $allowedOrigins)) {
    header('Access-Control-Allow-Origin: ' . $origin);
} else {
    header('Access-Control-Allow-Origin: https://qr.dzyte.com');
}
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'preflight', 'message' => 'CORS handled']);
    exit(0);
}

// Load environment variables

// Get the request path
$request_uri = $_SERVER['REQUEST_URI'];
$path = parse_url($request_uri, PHP_URL_PATH);
$path = trim($path, '/');

// Remove 'linksphere/backend/api' prefix if present
if (strpos($path, 'linksphere/backend/api') === 0) {
    $path = substr($path, strlen('linksphere/backend/api'));
}

$path = trim($path, '/');

// For now, just return a status message
echo json_encode([
    'status' => 'success',
    'message' => 'LinkSphere API is running',
    'endpoint' => $path,
    'method' => $_SERVER['REQUEST_METHOD'],
    'available_endpoints' => [
        'GET /profile/get' => 'Get user profile data',
        'POST /profile/upload-photo' => 'Upload profile photo',
        'POST /profile/remove-photo' => 'Remove profile photo',
        'POST /profile/update' => 'Update profile information',
        'POST /auth/register' => 'User registration',
        'POST /auth/login' => 'User login',
        'POST /auth/logout' => 'User logout'
    ]
]);

