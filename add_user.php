<?php
require_once 'config/database.php';

// Data user baru
$username = 'guru1';
$password_plain = 'guru123';
$nama = 'Guru Satu';
$email = 'guru1@sekolah.com';
$jabatan = 'Guru';
$avatar = 'default.png';
$profile_picture = null;
$created_at = date('Y-m-d H:i:s');
$updated_at = $created_at;

// Hash password
$password_hash = password_hash($password_plain, PASSWORD_DEFAULT);

// Cek apakah username sudah ada
$stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
$stmt->execute([$username]);
if ($stmt->fetch()) {
    echo 'User sudah ada.';
    exit;
}

// Insert user baru
$stmt = $pdo->prepare('INSERT INTO users (username, password, nama, email, jabatan, avatar, profile_picture, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
$success = $stmt->execute([
    $username,
    $password_hash,
    $nama,
    $email,
    $jabatan,
    $avatar,
    $profile_picture,
    $created_at,
    $updated_at
]);

if ($success) {
    echo 'User baru berhasil ditambahkan!<br>Username: guru1<br>Password: guru123';
} else {
    echo 'Gagal menambah user baru.';
} 