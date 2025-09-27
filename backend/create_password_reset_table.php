<?php
// Create password_resets table for password reset functionality
header('Content-Type: application/json');

try {
    // Connect to the linksphere database
    $pdo = new PDO('mysql:host=localhost;dbname=linksphere', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create password_resets table
    $sql = "CREATE TABLE IF NOT EXISTS password_resets (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        token VARCHAR(255) NOT NULL UNIQUE,
        expires_at TIMESTAMP NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_token (token),
        INDEX idx_expires_at (expires_at)
    )";
    
    $pdo->exec($sql);
    echo "Table 'password_resets' created successfully\n";
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Password reset table created successfully'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to create password reset table: ' . $e->getMessage()
    ]);
}
?>

