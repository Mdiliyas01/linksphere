<?php
// Check table structure script
header('Content-Type: application/json');

try {
    // Include the database configuration
    require_once __DIR__ . '/config/Database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Check if users table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() === 0) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Users table does not exist'
        ]);
        exit;
    }
    
    // Get table structure
    $stmt = $pdo->query("DESCRIBE users");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Table structure retrieved',
        'table' => 'users',
        'columns' => $columns
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
