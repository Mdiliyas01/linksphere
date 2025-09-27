<?php
// Script to update partnerships table to fix partner_logo column size
header('Content-Type: application/json');

try {
    // Load database configuration
    require_once __DIR__ . '/config/Database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo json_encode(['status' => 'info', 'message' => 'Updating partnerships table...']);
    
    // Check current table structure
    $stmt = $pdo->query("DESCRIBE partnerships");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode(['status' => 'info', 'message' => 'Current table structure retrieved']);
    
    // Find the partner_logo column
    $partnerLogoColumn = null;
    foreach ($columns as $column) {
        if ($column['Field'] === 'partner_logo') {
            $partnerLogoColumn = $column;
            break;
        }
    }
    
    if ($partnerLogoColumn) {
        echo json_encode(['status' => 'info', 'message' => 'Found partner_logo column: ' . $partnerLogoColumn['Type']]);
        
        // Check if we need to update the column
        if (strpos($partnerLogoColumn['Type'], 'varchar(255)') !== false) {
            // Update the column to LONGTEXT
            $sql = "ALTER TABLE partnerships MODIFY COLUMN partner_logo LONGTEXT";
            $pdo->exec($sql);
            
            echo json_encode(['status' => 'success', 'message' => 'partner_logo column updated to LONGTEXT']);
        } else {
            echo json_encode(['status' => 'info', 'message' => 'partner_logo column is already LONGTEXT or different type']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'partner_logo column not found']);
    }
    
    // Verify the update
    $stmt = $pdo->query("DESCRIBE partnerships");
    $updatedColumns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($updatedColumns as $column) {
        if ($column['Field'] === 'partner_logo') {
            echo json_encode(['status' => 'success', 'message' => 'Final partner_logo column type: ' . $column['Type']]);
            break;
        }
        }
    
    echo json_encode(['status' => 'success', 'message' => 'Partnerships table update completed']);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error updating partnerships table: ' . $e->getMessage()
    ]);
}
?>
