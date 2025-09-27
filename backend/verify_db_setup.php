<?php
/**
 * Database Setup Verification
 * 
 * This script verifies that the database is properly set up
 * with all required tables and initial data.
 */

// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<h2>🔧 LinkSphere Database Setup Verification</h2>";
echo "<hr>";

// Load environment variables
$envFile = __DIR__ . '/.env';
if (!file_exists($envFile)) {
    echo "❌ Environment file not found. Please create .env file first.<br>";
    exit;
}

$envVars = [];
$lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
foreach ($lines as $line) {
    if (strpos($line, '=') !== false && strpos($line, '#') !== 0) {
        list($key, $value) = explode('=', $line, 2);
        $envVars[trim($key)] = trim($value);
    }
}

$dbHost = $envVars['DB_HOST'] ?? 'localhost';
$dbName = $envVars['DB_NAME'] ?? 'linksphere';
$dbUser = $envVars['DB_USER'] ?? 'root';
$dbPass = $envVars['DB_PASS'] ?? '';

try {
    $dsn = "mysql:host={$dbHost};dbname={$dbName};charset=utf8";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
    
    echo "✅ Database connection successful<br><br>";
    
    // Check required tables
    $requiredTables = [
        'users' => 'User accounts and authentication',
        'social_links' => 'User social media links',
        'partnerships' => 'Partnership and collaboration data',
        'bookings' => 'Booking and appointment data',
        'team_members' => 'Team management data',
        'analytics' => 'Analytics and tracking data',
        'support_tickets' => 'Support system data'
    ];
    
    echo "<h3>📋 Required Tables Check</h3>";
    $stmt = $pdo->query("SHOW TABLES");
    $existingTables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    $allTablesExist = true;
    foreach ($requiredTables as $table => $description) {
        if (in_array($table, $existingTables)) {
            echo "✅ {$table} - {$description}<br>";
        } else {
            echo "❌ {$table} - {$description} (MISSING)<br>";
            $allTablesExist = false;
        }
    }
    
    if (!$allTablesExist) {
        echo "<br><strong>⚠️ Some required tables are missing!</strong><br>";
        echo "Please run the database schema import:<br>";
        echo "1. Go to phpMyAdmin<br>";
        echo "2. Select your database<br>";
        echo "3. Click 'Import'<br>";
        echo "4. Upload database/schema.sql<br>";
        echo "<br>";
    }
    
    // Check table structures
    echo "<h3>🔍 Table Structure Check</h3>";
    foreach ($requiredTables as $table => $description) {
        if (in_array($table, $existingTables)) {
            echo "<strong>{$table}:</strong><br>";
            $stmt = $pdo->query("DESCRIBE {$table}");
            $columns = $stmt->fetchAll();
            foreach ($columns as $column) {
                echo "&nbsp;&nbsp;• {$column['Field']} ({$column['Type']})<br>";
            }
            echo "<br>";
        }
    }
    
    // Check for sample data
    echo "<h3>📊 Data Check</h3>";
    
    // Check users table
    if (in_array('users', $existingTables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM users");
        $userCount = $stmt->fetch();
        echo "Users: {$userCount['count']}<br>";
        
        if ($userCount['count'] > 0) {
            $stmt = $pdo->query("SELECT id, username, email, role FROM users LIMIT 5");
            $users = $stmt->fetchAll();
            echo "Sample users:<br>";
            foreach ($users as $user) {
                echo "&nbsp;&nbsp;• {$user['username']} ({$user['email']}) - {$user['role']}<br>";
            }
        }
    }
    
    // Check social_links table
    if (in_array('social_links', $existingTables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM social_links");
        $linkCount = $stmt->fetch();
        echo "Social Links: {$linkCount['count']}<br>";
    }
    
    // Check partnerships table
    if (in_array('partnerships', $existingTables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM partnerships");
        $partnershipCount = $stmt->fetch();
        echo "Partnerships: {$partnershipCount['count']}<br>";
    }
    
    // Check bookings table
    if (in_array('bookings', $existingTables)) {
        $stmt = $pdo->query("SELECT COUNT(*) as count FROM bookings");
        $bookingCount = $stmt->fetch();
        echo "Bookings: {$bookingCount['count']}<br>";
    }
    
    echo "<br><strong>🎉 Database setup verification completed!</strong><br>";
    
    // Provide next steps
    echo "<h3>🚀 Next Steps</h3>";
    echo "1. If all tables exist, your database is ready<br>";
    echo "2. If some tables are missing, import the schema<br>";
    echo "3. Test the application functionality<br>";
    echo "4. Remove this verification file for security<br>";
    
} catch (PDOException $e) {
    echo "❌ Database connection failed!<br>";
    echo "Error: " . $e->getMessage() . "<br>";
    echo "<br><strong>Please check:</strong><br>";
    echo "1. Database credentials in .env file<br>";
    echo "2. Database exists and is accessible<br>";
    echo "3. MySQL service is running<br>";
}
?>


