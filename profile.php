<?php
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Database connection
$host = 'localhost';
$dbname = 'aplikasi_sd';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Get current user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Handle profile picture upload
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['profile_picture'])) {
    $uploadDir = 'assets/images/profile/';
    
    // Create directory if it doesn't exist
    if (!file_exists($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    $file = $_FILES['profile_picture'];
    $fileName = $file['name'];
    $fileTmpName = $file['tmp_name'];
    $fileSize = $file['size'];
    $fileError = $file['error'];
    $fileType = $file['type'];
    
    // Check for upload errors
    if ($fileError === 0) {
        // Validate file type
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
        if (in_array($fileType, $allowedTypes)) {
            // Validate file size (max 5MB)
            if ($fileSize < 5000000) {
                // Generate unique filename
                $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
                $newFileName = 'profile_' . $_SESSION['user_id'] . '_' . time() . '.' . $fileExt;
                $fileDestination = $uploadDir . $newFileName;
                
                // Move uploaded file
                if (move_uploaded_file($fileTmpName, $fileDestination)) {
                    // Update database
                    $stmt = $pdo->prepare("UPDATE users SET profile_picture = ? WHERE id = ?");
                    if ($stmt->execute([$fileDestination, $_SESSION['user_id']])) {
                        $success_message = "Profile picture updated successfully!";
                        // Refresh user data
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
                        $stmt->execute([$_SESSION['user_id']]);
                        $user = $stmt->fetch(PDO::FETCH_ASSOC);
                    } else {
                        $error_message = "Failed to update database.";
                    }
                } else {
                    $error_message = "Failed to upload file.";
                }
            } else {
                $error_message = "File size too large. Maximum 5MB allowed.";
            }
        } else {
            $error_message = "Invalid file type. Only JPG, JPEG, PNG, and GIF allowed.";
        }
    } else {
        $error_message = "Error uploading file.";
    }
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_profile'])) {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);
    $subject = trim($_POST['subject']);
    
    if (!empty($name) && !empty($email)) {
        $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, subject = ? WHERE id = ?");
        if ($stmt->execute([$name, $email, $phone, $subject, $_SESSION['user_id']])) {
            $success_message = "Profile updated successfully!";
            // Refresh user data
            $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
        } else {
            $error_message = "Failed to update profile.";
        }
    } else {
        $error_message = "Name and email are required.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Guru - Aplikasi SD</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
</head>
<body>
    <div class="mobile-container">
        <!-- Header -->
        <header class="profile-header">
            <div class="profile-header-content">
                <div class="header-top">
                    <a href="index.php" class="back-btn">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <a href="#" class="settings-btn">
                        <i class="fas fa-cog"></i>
                    </a>
                </div>

                <div class="profile-info">
                    <div class="profile-avatar" onclick="document.getElementById('profile_picture').click()">
                        <?php if (!empty($user['profile_picture']) && file_exists($user['profile_picture'])): ?>
                            <img src="<?php echo $user['profile_picture']; ?>" alt="Profile Picture" class="avatar-img">
                        <?php else: ?>
                            <div class="default-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                        <?php endif; ?>
                        <div class="upload-overlay">
                            <i class="fas fa-camera"></i>
                        </div>
                    </div>
                    <h2 class="profile-name editable-name" onclick="editField('name')" id="name-value"><?php echo htmlspecialchars($user['name'] ?? 'Lukmanul Hakim Jayadi'); ?></h2>
                    <input type="text" class="name-input" id="name-input" value="<?php echo htmlspecialchars($user['name'] ?? 'Lukmanul Hakim Jayadi'); ?>" style="display: none;">
                    <p class="profile-email"><?php echo htmlspecialchars($user['email'] ?? 'hakimjayadi@gmail.com'); ?></p>
                </div>
            </div>
        </header>

        <!-- Profile Card Container -->
        <div class="profile-card-container">
            <div class="profile-main-card">
                <!-- Success/Error Messages -->
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        <?php echo $success_message; ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($error_message)): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i>
                        <?php echo $error_message; ?>
                    </div>
                <?php endif; ?>

                <!-- Profile Items -->
                <div class="profile-item editable" onclick="editField('address')">
                    <div class="item-icon address">
                        <i class="fas fa-home"></i>
                    </div>
                    <div class="item-content">
                        <span class="item-label">Alamat</span>
                        <span class="item-value" id="address-value"><?php echo htmlspecialchars($user['address'] ?? 'Belum diisi'); ?></span>
                        <input type="text" class="item-input" id="address-input" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>" style="display: none;">
                    </div>
                    <div class="item-actions" style="display: none;">
                        <button class="save-btn" onclick="saveField('address')"><i class="fas fa-check"></i></button>
                        <button class="cancel-btn" onclick="cancelEdit('address')"><i class="fas fa-times"></i></button>
                    </div>
                </div>

                <div class="profile-item editable" onclick="editField('email')">
                    <div class="item-icon email">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div class="item-content">
                        <span class="item-label">Email</span>
                        <span class="item-value" id="email-value"><?php echo htmlspecialchars($user['email'] ?? 'hakimjayadi@gmail.com'); ?></span>
                        <input type="email" class="item-input" id="email-input" value="<?php echo htmlspecialchars($user['email'] ?? 'hakimjayadi@gmail.com'); ?>" style="display: none;">
                    </div>
                    <div class="item-actions" style="display: none;">
                        <button class="save-btn" onclick="saveField('email')"><i class="fas fa-check"></i></button>
                        <button class="cancel-btn" onclick="cancelEdit('email')"><i class="fas fa-times"></i></button>
                    </div>
                </div>

                <div class="profile-item editable" onclick="editField('phone')">
                    <div class="item-icon phone">
                        <i class="fas fa-phone"></i>
                    </div>
                    <div class="item-content">
                        <span class="item-label">No Telepon</span>
                        <span class="item-value" id="phone-value"><?php echo htmlspecialchars($user['phone'] ?? '083853900297'); ?></span>
                        <input type="tel" class="item-input" id="phone-input" value="<?php echo htmlspecialchars($user['phone'] ?? '083853900297'); ?>" style="display: none;">
                    </div>
                    <div class="item-actions" style="display: none;">
                        <button class="save-btn" onclick="saveField('phone')"><i class="fas fa-check"></i></button>
                        <button class="cancel-btn" onclick="cancelEdit('phone')"><i class="fas fa-times"></i></button>
                    </div>
                </div>

                <div class="profile-item" onclick="window.location.href='#'">
                    <div class="item-icon history">
                        <i class="fas fa-history"></i>
                    </div>
                    <div class="item-content">
                        <span class="item-label">Riwayat</span>
                        <span class="item-value">Lihat aktivitas</span>
                    </div>
                </div>

                <!-- Logout Button Inside Card -->
                <div class="logout-section">
                    <a href="logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i>
                        <span>Logout</span>
                    </a>
                </div>

                <!-- Hidden Forms for Updates -->
                <div style="display: none;">
                    <form method="POST" enctype="multipart/form-data" id="picture-form">
                        <input type="file" name="profile_picture" id="profile_picture" accept="image/*">
                    </form>

                    <form method="POST" id="profile-form">
                        <input type="text" name="name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                        <input type="email" name="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>">
                        <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                        <input type="text" name="subject" value="<?php echo htmlspecialchars($user['subject'] ?? ''); ?>">
                        <input type="hidden" name="update_profile" value="1">
                    </form>
                </div>
            </div>
        </div>
    </div>
    <script>
        // Preview uploaded image
        document.getElementById('profile_picture').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const avatar = document.querySelector('.profile-avatar');
                    avatar.innerHTML = `
                        <img src="${e.target.result}" alt="Profile Picture" class="avatar-img">
                        <div class="upload-overlay">
                            <i class="fas fa-camera"></i>
                        </div>
                    `;
                    // Auto submit form
                    document.getElementById('picture-form').submit();
                };
                reader.readAsDataURL(file);
            }
        });

        // Edit field function
        function editField(fieldName) {
            event.stopPropagation();

            if (fieldName === 'name') {
                const valueElement = document.getElementById('name-value');
                const inputElement = document.getElementById('name-input');

                valueElement.style.display = 'none';
                inputElement.style.display = 'block';
                inputElement.focus();

                inputElement.addEventListener('blur', function() {
                    saveField('name');
                });

                inputElement.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter') {
                        saveField('name');
                    }
                    if (e.key === 'Escape') {
                        cancelEdit('name');
                    }
                });
            } else {
                const item = document.querySelector(`#${fieldName}-value`).closest('.profile-item');
                const valueElement = item.querySelector('.item-value');
                const inputElement = item.querySelector('.item-input');
                const actionsElement = item.querySelector('.item-actions');

                valueElement.style.display = 'none';
                inputElement.style.display = 'block';
                actionsElement.style.display = 'flex';
                inputElement.focus();

                item.classList.add('editing');
            }
        }

        // Save field function
        function saveField(fieldName) {
            event.stopPropagation();

            if (fieldName === 'name') {
                const valueElement = document.getElementById('name-value');
                const inputElement = document.getElementById('name-input');
                const newValue = inputElement.value.trim();

                if (newValue) {
                    valueElement.textContent = newValue;
                    updateProfile(fieldName, newValue);
                }

                valueElement.style.display = 'block';
                inputElement.style.display = 'none';
            } else {
                const item = document.querySelector(`#${fieldName}-value`).closest('.profile-item');
                const valueElement = item.querySelector('.item-value');
                const inputElement = item.querySelector('.item-input');
                const actionsElement = item.querySelector('.item-actions');
                const newValue = inputElement.value.trim();

                if (newValue) {
                    valueElement.textContent = newValue;
                    updateProfile(fieldName, newValue);
                } else if (fieldName === 'address') {
                    valueElement.textContent = 'Belum diisi';
                }

                valueElement.style.display = 'block';
                inputElement.style.display = 'none';
                actionsElement.style.display = 'none';
                item.classList.remove('editing');
            }
        }

        // Cancel edit function
        function cancelEdit(fieldName) {
            event.stopPropagation();

            if (fieldName === 'name') {
                const valueElement = document.getElementById('name-value');
                const inputElement = document.getElementById('name-input');

                valueElement.style.display = 'block';
                inputElement.style.display = 'none';
            } else {
                const item = document.querySelector(`#${fieldName}-value`).closest('.profile-item');
                const valueElement = item.querySelector('.item-value');
                const inputElement = item.querySelector('.item-input');
                const actionsElement = item.querySelector('.item-actions');

                valueElement.style.display = 'block';
                inputElement.style.display = 'none';
                actionsElement.style.display = 'none';
                item.classList.remove('editing');
            }
        }

        // Update profile via AJAX
        function updateProfile(field, value) {
            const formData = new FormData();
            formData.append('update_profile', '1');
            formData.append(field, value);

            fetch('profile.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.text())
            .then(data => {
                // Show success message
                showMessage('Data berhasil diperbarui!', 'success');
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Terjadi kesalahan saat memperbarui data.', 'error');
            });
        }

        // Show message function
        function showMessage(message, type) {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.innerHTML = `
                <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                ${message}
            `;

            const cardContent = document.querySelector('.profile-main-card');
            cardContent.insertBefore(alertDiv, cardContent.firstChild);

            setTimeout(() => {
                alertDiv.style.opacity = '0';
                setTimeout(() => alertDiv.remove(), 300);
            }, 3000);
        }

        // Auto-hide alerts after 5 seconds
        setTimeout(() => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                alert.style.opacity = '0';
                setTimeout(() => alert.remove(), 300);
            });
        }, 5000);
    </script>
</body>
</html>
