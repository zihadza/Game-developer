<?php
require 'config/db.php';

$count = (int)$pdo->query("SELECT COUNT(*) FROM admins")->fetchColumn();
if ($count > 0) die("❌ Admin already exists. Delete this file.");

$hash = password_hash('admin123', PASSWORD_DEFAULT);
$pdo->prepare("INSERT INTO admins (username, password) VALUES (?, ?)")
    ->execute(['admin', $hash]);

echo "<h2 style='font-family:sans-serif;padding:20px;background:#d4af37;color:#0a0a0f;border-radius:10px'>";
echo "✅ Admin created!<br>Username: <b>admin</b><br>Password: <b>admin123</b><br>";
echo "⚠️ <b>DELETE this file now!</b></h2>";

