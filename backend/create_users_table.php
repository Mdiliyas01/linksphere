<?php
// Create users table script
header('Content-Type: application/json');

try {
    // Include the database configuration
    require_once __DIR__ . '/config/Database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Drop existing table if it exists
    $pdo->exec("DROP TABLE IF EXISTS users");
    
    // Create users table with correct schema
    $sql = "CREATE TABLE users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(100) UNIQUE NOT NULL,
        email VARCHAR(255) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        tagline VARCHAR(255),
        location VARCHAR(255),
        profile_pic VARCHAR(255),
        role ENUM('user', 'admin') DEFAULT 'user',
        subscription_plan ENUM('free', 'basic', 'premium') DEFAULT 'free',
        bio TEXT,
        avatar VARCHAR(255),
        website VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )";
    
    $pdo->exec($sql);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Users table created successfully with correct schema',
        'columns' => [
            'id', 'username', 'email', 'password', 'full_name', 
            'role', 'subscription_plan', 'bio', 'avatar', 
            'website', 'location', 'created_at', 'updated_at'
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
