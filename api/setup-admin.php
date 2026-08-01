<?php
// setup-admin.php – Insert admin with auto-hashed password
require_once __DIR__ . '/db.php';

// Change these to your desired credentials
$username = 'Nadia';
$plainPassword = 'admin123';

// Hash the password
$hashedPassword = password_hash($plainPassword, PASSWORD_DEFAULT);

try {
    // Check if user already exists
    $check = $pdo->prepare("SELECT id FROM admin_users WHERE username = :username");
    $check->execute([':username' => $username]);
    if ($check->fetch()) {
        // Update existing user's password
        $stmt = $pdo->prepare("UPDATE admin_users SET password_hash = :hash WHERE username = :username");
        $stmt->execute([':hash' => $hashedPassword, ':username' => $username]);
        echo "✅ Password updated for existing user '$username'.\n";
    } else {
        // Insert new user
        $stmt = $pdo->prepare("INSERT INTO admin_users (username, password_hash) VALUES (:username, :hash)");
        $stmt->execute([':username' => $username, ':hash' => $hashedPassword]);
        echo "✅ Admin user created successfully.\n";
    }
    echo "Username: $username\n";
    echo "Password: $plainPassword\n";
    echo "Hash: $hashedPassword\n";
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>