<?php
require_once 'config/database.php';

try {
    // Check if profile_picture column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'profile_picture'");
    if ($stmt->rowCount() == 0) {
        // Add profile_picture column
        $pdo->exec("ALTER TABLE users ADD COLUMN profile_picture VARCHAR(255) AFTER avatar");
        echo "✅ Added profile_picture column to users table<br>";
    } else {
        echo "ℹ️ profile_picture column already exists<br>";
    }
    
    // Check if name column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'name'");
    if ($stmt->rowCount() == 0) {
        // Add name column
        $pdo->exec("ALTER TABLE users ADD COLUMN name VARCHAR(100) AFTER nama");
        echo "✅ Added name column to users table<br>";
    } else {
        echo "ℹ️ name column already exists<br>";
    }
    
    // Check if phone column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'phone'");
    if ($stmt->rowCount() == 0) {
        // Add phone column
        $pdo->exec("ALTER TABLE users ADD COLUMN phone VARCHAR(20) AFTER email");
        echo "✅ Added phone column to users table<br>";
    } else {
        echo "ℹ️ phone column already exists<br>";
    }
    
    // Check if subject column exists
    $stmt = $pdo->query("SHOW COLUMNS FROM users LIKE 'subject'");
    if ($stmt->rowCount() == 0) {
        // Add subject column
        $pdo->exec("ALTER TABLE users ADD COLUMN subject VARCHAR(100) AFTER phone");
        echo "✅ Added subject column to users table<br>";
    } else {
        echo "ℹ️ subject column already exists<br>";
    }
    
    echo "<br><strong>✅ Database update completed successfully!</strong><br>";
    echo "<a href='index.php' style='display: inline-block; margin-top: 20px; padding: 10px 20px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px;'>Go to Dashboard</a>";
    
} catch(PDOException $e) {
    echo "❌ Error updating database: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Update - Aplikasi SD</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            max-width: 600px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 30px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔧 Database Update</h1>
        <p>Updating database schema to support profile features...</p>
        <hr>
    </div>
</body>
</html>
