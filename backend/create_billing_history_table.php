<?php
// Create billing_history table script
header('Content-Type: application/json');

try {
    // Include the database configuration
    require_once __DIR__ . '/config/Database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    // Drop existing table if it exists
    $pdo->exec("DROP TABLE IF EXISTS billing_history");
    
    // Create billing_history table
    $sql = "CREATE TABLE billing_history (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        invoice_number VARCHAR(50) UNIQUE NOT NULL,
        plan_name VARCHAR(100) NOT NULL,
        plan_price DECIMAL(10,2) NOT NULL,
        plan_duration VARCHAR(50) NOT NULL,
        plan_start_date DATE NOT NULL,
        plan_end_date DATE NOT NULL,
        payment_method VARCHAR(100),
        transaction_id VARCHAR(255),
        payment_status ENUM('pending', 'completed', 'failed', 'refunded') DEFAULT 'pending',
        payment_date TIMESTAMP NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_invoice_number (invoice_number),
        INDEX idx_payment_status (payment_status)
    )";
    
    $pdo->exec($sql);
    
    // Insert sample billing data
    $sampleData = [
        [
            'user_id' => 1,
            'invoice_number' => 'INV-2024-001',
            'plan_name' => 'Basic',
            'plan_price' => 9.99,
            'plan_duration' => '1 month',
            'plan_start_date' => '2024-01-01',
            'plan_end_date' => '2024-02-01',
            'payment_method' => 'Credit Card',
            'transaction_id' => 'TXN-001-2024',
            'payment_status' => 'completed',
            'payment_date' => '2024-01-01 10:00:00'
        ],
        [
            'user_id' => 1,
            'invoice_number' => 'INV-2024-002',
            'plan_name' => 'Basic',
            'plan_price' => 9.99,
            'plan_duration' => '1 month',
            'plan_start_date' => '2024-02-01',
            'plan_end_date' => '2024-03-01',
            'payment_method' => 'Credit Card',
            'transaction_id' => 'TXN-002-2024',
            'payment_status' => 'completed',
            'payment_date' => '2024-02-01 10:00:00'
        ]
    ];
    
    $insertSql = "INSERT INTO billing_history (
        user_id, invoice_number, plan_name, plan_price, plan_duration, 
        plan_start_date, plan_end_date, payment_method, transaction_id, 
        payment_status, payment_date
    ) VALUES (
        :user_id, :invoice_number, :plan_name, :plan_price, :plan_duration,
        :plan_start_date, :plan_end_date, :payment_method, :transaction_id,
        :payment_status, :payment_date
    )";
    
    $stmt = $pdo->prepare($insertSql);
    
    foreach ($sampleData as $data) {
        $stmt->execute($data);
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Billing history table created successfully with sample data',
        'columns' => [
            'id', 'user_id', 'invoice_number', 'plan_name', 'plan_price',
            'plan_duration', 'plan_start_date', 'plan_end_date', 'payment_method',
            'transaction_id', 'payment_status', 'payment_date', 'created_at', 'updated_at'
        ],
        'sample_records' => count($sampleData)
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
