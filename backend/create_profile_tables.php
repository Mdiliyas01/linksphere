<?php
// Create profile-related tables script
header('Content-Type: application/json');

try {
    // Include the database configuration
    require_once __DIR__ . '/config/Database.php';
    
    $database = new Database();
    $pdo = $database->getConnection();
    
    echo json_encode(['status' => 'info', 'message' => 'Creating profile tables...']);
    
    // 1. Create user_profiles table
    $pdo->exec("DROP TABLE IF EXISTS user_profiles");
    $sql = "CREATE TABLE user_profiles (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        bio TEXT,
        tagline VARCHAR(255),
        location VARCHAR(255),
        website VARCHAR(255),
        profile_photo VARCHAR(255),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id)
    )";
    $pdo->exec($sql);
    echo json_encode(['status' => 'success', 'message' => 'user_profiles table created']);
    
    // 2. Create social_links table
    $pdo->exec("DROP TABLE IF EXISTS social_links");
    $sql = "CREATE TABLE social_links (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        platform VARCHAR(100) NOT NULL,
        url VARCHAR(500) NOT NULL,
        title VARCHAR(255),
        icon VARCHAR(100),
        color VARCHAR(100),
        is_custom BOOLEAN DEFAULT FALSE,
        sort_order INT DEFAULT 0,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_platform (platform)
    )";
    $pdo->exec($sql);
    echo json_encode(['status' => 'success', 'message' => 'social_links table created']);
    
    // 3. Create partnerships table
    $pdo->exec("DROP TABLE IF EXISTS partnerships");
    $sql = "CREATE TABLE partnerships (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        partner_name VARCHAR(255) NOT NULL,
        partner_logo LONGTEXT,
        description TEXT,
        website VARCHAR(500),
        start_date DATE,
        end_date DATE,
        is_active BOOLEAN DEFAULT TRUE,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        INDEX idx_user_id (user_id),
        INDEX idx_is_active (is_active)
    )";
    $pdo->exec($sql);
    echo json_encode(['status' => 'success', 'message' => 'partnerships table created']);
    
    // 4. Insert sample data for user 1
    $userId = 1;
    
    // Insert sample profile
    $stmt = $pdo->prepare("INSERT INTO user_profiles (user_id, bio, tagline, location, website) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$userId, 'Turning coffee into code', 'Full-stack developer passionate about creating amazing web experiences', 'San Francisco, USA', 'https://example.com']);
    
    // Insert sample social links
    $socialLinks = [
        ['Instagram', 'https://instagram.com/testuser', 'Follow me on Instagram', 'instagram', 'bg-gradient-to-r from-pink-500 to-purple-500', 1],
        ['Twitter', 'https://twitter.com/testuser', 'Follow me on Twitter', 'twitter', 'bg-blue-400', 2],
        ['LinkedIn', 'https://linkedin.com/in/testuser', 'Connect on LinkedIn', 'linkedin', 'bg-blue-600', 3],
        ['GitHub', 'https://github.com/testuser', 'Check out my code', 'github', 'bg-gray-800', 4],
        ['Website', 'https://example.com', 'My personal website', 'globe', 'bg-green-600', 5]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO social_links (user_id, platform, url, title, icon, color, sort_order) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($socialLinks as $link) {
        $stmt->execute([$userId, $link[0], $link[1], $link[2], $link[3], $link[4], $link[5]]);
    }
    
    // Insert sample partnerships
    $partnerships = [
        ['TechCorp', 'Collaborating on innovative web solutions', 'https://techcorp.com', '2024-01-01', '2024-12-31'],
        ['StartupHub', 'Building the future of digital collaboration', 'https://startuphub.com', '2024-03-01', null]
    ];
    
    $stmt = $pdo->prepare("INSERT INTO partnerships (user_id, partner_name, description, website, start_date, end_date) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($partnerships as $partnership) {
        $stmt->execute([$userId, $partnership[0], $partnership[1], $partnership[2], $partnership[3], $partnership[4]]);
    }
    
    echo json_encode([
        'status' => 'success',
        'message' => 'All profile tables created successfully with sample data',
        'tables_created' => [
            'user_profiles',
            'social_links', 
            'partnerships'
        ],
        'sample_data_inserted' => [
            'profile' => 1,
            'social_links' => count($socialLinks),
            'partnerships' => count($partnerships)
        ]
    ]);
    
} catch (Exception $e) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>
