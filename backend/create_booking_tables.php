<?php
// Create booking and availability tables
header('Content-Type: application/json');

try {
    // Connect to the linksphere database
    $pdo = new PDO('mysql:host=localhost;dbname=linksphere', 'root', '');
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Create bookings table
    $sql = "CREATE TABLE IF NOT EXISTS bookings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        client_name VARCHAR(255) NOT NULL,
        client_email VARCHAR(255) NOT NULL,
        client_phone VARCHAR(50),
        meeting_type VARCHAR(255) NOT NULL,
        scheduled_date DATE NOT NULL,
        scheduled_time TIME NOT NULL,
        duration INT NOT NULL DEFAULT 30,
        status ENUM('pending', 'confirmed', 'cancelled', 'completed') DEFAULT 'pending',
        notes TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )";
    
    $pdo->exec($sql);
    echo "Table 'bookings' created successfully\n";
    
    // Create user_availability table
    $sql = "CREATE TABLE IF NOT EXISTS user_availability (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        day_of_week INT NOT NULL, -- 1=Monday, 2=Tuesday, etc.
        day_name VARCHAR(20) NOT NULL,
        is_available BOOLEAN DEFAULT TRUE,
        start_time TIME DEFAULT '09:00:00',
        end_time TIME DEFAULT '17:00:00',
        slot_duration INT DEFAULT 30,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        UNIQUE KEY unique_user_day (user_id, day_of_week)
    )";
    
    $pdo->exec($sql);
    echo "Table 'user_availability' created successfully\n";
    
    // Insert default availability for each day of the week
    $days = [
        ['day_of_week' => 1, 'day_name' => 'Monday'],
        ['day_of_week' => 2, 'day_name' => 'Tuesday'],
        ['day_of_week' => 3, 'day_name' => 'Wednesday'],
        ['day_of_week' => 4, 'day_name' => 'Thursday'],
        ['day_of_week' => 5, 'day_name' => 'Friday'],
        ['day_of_week' => 6, 'day_name' => 'Saturday'],
        ['day_of_week' => 7, 'day_name' => 'Sunday']
    ];
    
    // Get all users and create default availability
    $stmt = $pdo->query("SELECT id FROM users");
    $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($users as $userId) {
        foreach ($days as $day) {
            $sql = "INSERT IGNORE INTO user_availability (user_id, day_of_week, day_name, is_available, start_time, end_time, slot_duration) 
                    VALUES (?, ?, ?, TRUE, '09:00:00', '17:00:00', 30)";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$userId, $day['day_of_week'], $day['day_name']]);
        }
    }
    
    echo "Default availability created for all users\n";
    
    echo json_encode([
        'status' => 'success',
        'message' => 'Booking tables created successfully'
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Failed to create booking tables: ' . $e->getMessage()
    ]);
}
?>

