<?php
require_once 'config/session.php';
require_once 'config/database.php';

// Check if database is initialized
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'users'");
    if ($stmt->rowCount() == 0) {
        header('Location: install.php');
        exit();
    }
} catch(PDOException $e) {
    header('Location: install.php');
    exit();
}

require_once 'includes/functions.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';



// Check for session expired message
if (isset($_GET['expired']) && $_GET['expired'] == '1') {
    $error = 'Sesi Anda telah berakhir. Silakan login kembali.';
}

if ($_POST) {
    $username = sanitizeInput($_POST['username']);
    $password = $_POST['password'];

    if (empty($username) || empty($password)) {
        $error = 'Username dan password harus diisi!';
    } else {
        $user = authenticateUser($username, $password);
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['login_time'] = time();

            // Log successful login
            logAIActivity('auth', 'login', json_encode(['username' => $username]), json_encode(['success' => true]), null, null, $user['id']);

            // Redirect to intended page or dashboard
            $redirect = $_GET['redirect'] ?? 'index.php';
            header('Location: ' . $redirect);
            exit();
        } else {
            $error = 'Username atau password salah!';

            // Log failed login attempt
            logAIActivity('auth', 'login_failed', json_encode(['username' => $username]), json_encode(['success' => false]), null, null, null);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Aplikasi Guru SD</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body {
            margin: 0;
            padding: 0;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #007A0E 0%, #005a0a 100%);
            height: 100vh;
            position: relative;
            overflow: hidden;
        }

        /* Decorative background elements */
        body::before {
            content: '';
            position: absolute;
            top: -50%;
            left: -20%;
            width: 140%;
            height: 200%;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 200 200"><defs><pattern id="dots" width="20" height="20" patternUnits="userSpaceOnUse"><circle cx="10" cy="10" r="1.5" fill="rgba(255,255,255,0.1)"/></pattern></defs><rect width="200" height="200" fill="url(%23dots)"/></svg>');
            animation: backgroundMove 20s linear infinite;
            pointer-events: none;
        }

        body::after {
            content: '';
            position: absolute;
            top: 10%;
            right: -10%;
            width: 300px;
            height: 300px;
            background: rgba(255, 255, 255, 0.05);
            border-radius: 50%;
            animation: float 6s ease-in-out infinite;
            pointer-events: none;
        }

        @keyframes backgroundMove {
            0% { transform: translateX(0) translateY(0); }
            100% { transform: translateX(-20px) translateY(-20px); }
        }

        .login-container {
            height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            z-index: 1;
            box-sizing: border-box;
            overflow: hidden;
        }

        .top-section {
            flex: 1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 40px 20px 20px;
            position: relative;
        }

        .bottom-section {
            background: white;
            border-radius: 30px 30px 0 0;
            padding: 40px 30px 30px;
            min-height: 60vh;
            position: relative;
            box-shadow: 0 -10px 30px rgba(0, 0, 0, 0.1);
        }

        .illustration {
            width: 200px;
            height: 200px;
            margin: 0 auto 30px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .character {
            width: 150px;
            height: 150px;
            object-fit: contain;
            border-radius: 50%;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
            animation: float 3s ease-in-out infinite;
            background: white;
            padding: 10px;
        }

        .laptop {
            position: absolute;
            bottom: -20px;
            left: 50%;
            transform: translateX(-50%);
            width: 80px;
            height: 50px;
            background: #37474F;
            border-radius: 4px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.2);
        }

        .laptop::before {
            content: '';
            position: absolute;
            top: 5px;
            left: 5px;
            right: 5px;
            bottom: 15px;
            background: #263238;
            border-radius: 2px;
        }

        .laptop::after {
            content: '';
            position: absolute;
            bottom: -8px;
            left: 10px;
            right: 10px;
            height: 8px;
            background: #455A64;
            border-radius: 0 0 4px 4px;
        }

        .welcome-title {
            color: white;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 10px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }

        .welcome-subtitle {
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
            margin-bottom: 0;
            font-weight: 400;
        }



        .form-title {
            color: #333;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 10px;
            text-align: center;
        }

        .social-login {
            display: flex;
            justify-content: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .social-btn {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            border: 2px solid #E0E0E0;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            font-size: 20px;
        }

        .social-btn.facebook {
            color: #1877F2;
        }

        .social-btn.twitter {
            color: #1DA1F2;
        }

        .social-btn.google {
            color: #DB4437;
        }

        .social-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }

        .divider {
            text-align: center;
            margin: 20px 0;
            color: #999;
            font-size: 14px;
            position: relative;
        }

        .divider::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 0;
            right: 0;
            height: 1px;
            background: #E0E0E0;
            z-index: 1;
        }

        .divider span {
            background: white;
            padding: 0 15px;
            position: relative;
            z-index: 2;
        }
        
        .form-group {
            margin-bottom: 18px;
            text-align: left;
        }

        .form-control {
            width: 100%;
            padding: 18px 20px;
            border: 2px solid #E0E0E0;
            border-radius: 15px;
            font-size: 16px;
            transition: all 0.3s ease;
            box-sizing: border-box;
            background: #F5F5F5;
        }

        .form-control:focus {
            outline: none;
            border-color: #4CAF50;
            background: white;
            box-shadow: 0 0 0 3px rgba(76, 175, 80, 0.1);
        }

        .form-control::placeholder {
            color: #999;
            font-size: 15px;
        }


        
        .btn-register {
            width: 100%;
            padding: 18px;
            background: #4CAF50;
            color: white;
            border: none;
            border-radius: 25px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin: 30px 0 10px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .btn-register:hover {
            background: #45A049;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        .login-link {
            text-align: center;
            margin-top: 5px;
            color: #666;
            font-size: 14px;
        }

        .login-link a {
            color: #4CAF50;
            text-decoration: none;
            font-weight: 500;
        }

        .login-link a:hover {
            text-decoration: underline;
        }
        
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
        }


        




        .temp-message {
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 14px;
            animation: slideIn 0.3s ease;
        }

        .temp-message.error-message {
            background: #ffebee;
            color: #c62828;
            border-left: 4px solid #f44336;
        }

        .temp-message.success-message {
            background: #e8f5e8;
            color: #2e7d32;
            border-left: 4px solid #4caf50;
        }

        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (max-width: 480px) {
            .top-section {
                padding: 20px 15px 15px;
            }

            .illustration {
                width: 150px;
                height: 150px;
                margin-bottom: 20px;
            }

            .character {
                width: 120px;
                height: 120px;
                padding: 8px;
            }

            .welcome-title {
                font-size: 24px;
            }

            .welcome-subtitle {
                font-size: 14px;
            }

            .bottom-section {
                padding: 30px 20px 20px;
                min-height: 65vh;
            }

            .form-title {
                font-size: 20px;
            }

            .social-btn {
                width: 45px;
                height: 45px;
                font-size: 18px;
            }

            .form-control {
                padding: 16px 18px;
                font-size: 15px;
            }

            .btn-register {
                padding: 16px;
                font-size: 15px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <!-- Top Section with Illustration -->
        <div class="top-section">
            <div class="illustration">
                <img src="./assets/images/albiru.png" alt="Character" class="character">
            </div>
            <h1 class="welcome-title">Smart Student Management</h1>
            <h1 class="welcome-title">SD AlBirru</h1>
        </div>

        <!-- Bottom Section with Form -->
        <div class="bottom-section">
            <h2 class="form-title">Teacher Login</h2>
            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-triangle"></i> <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="" style="margin-top: 30px;">
                <div class="form-group">
                    <input type="text" id="username" name="username" class="form-control" placeholder="Name" required>
                </div>

                <div class="form-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Password" required>
                </div>

                <button type="submit" class="btn-register">
                    Login
                </button>
            </form>
            <div class="login-link">
                Already have an account? <a href="#">Login here</a>
            </div>
        </div>
    </div>
    
    <script>
        // Auto focus on username field
        document.getElementById('username').focus();

        // Form validation with better UX
        document.querySelector('form').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const email = document.getElementById('email').value.trim();
            const password = document.getElementById('password').value.trim();
            const submitBtn = document.querySelector('.btn-register');

            if (!username || !email || !password) {
                e.preventDefault();

                // Highlight empty fields
                if (!username) {
                    document.getElementById('username').style.borderColor = '#f44336';
                    document.getElementById('username').focus();
                }
                if (!email) {
                    document.getElementById('email').style.borderColor = '#f44336';
                }
                if (!password) {
                    document.getElementById('password').style.borderColor = '#f44336';
                }

                // Show error message
                showMessage('Please fill in all required fields', 'error');
                return;
            }

            // Email validation
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                document.getElementById('email').style.borderColor = '#f44336';
                document.getElementById('email').focus();
                showMessage('Please enter a valid email address', 'error');
                return;
            }

            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> REGISTERING...';
            submitBtn.disabled = true;
        });

        // Reset field border color on focus
        document.querySelectorAll('.form-control').forEach(field => {
            field.addEventListener('focus', function() {
                this.style.borderColor = '#4CAF50';
            });

            field.addEventListener('blur', function() {
                this.style.borderColor = '#E0E0E0';
            });
        });

        // Message display function
        function showMessage(message, type) {
            // Remove existing messages
            const existingMessage = document.querySelector('.temp-message');
            if (existingMessage) {
                existingMessage.remove();
            }

            const messageDiv = document.createElement('div');
            messageDiv.className = `temp-message ${type}-message`;
            messageDiv.innerHTML = `<i class="fas fa-${type === 'error' ? 'exclamation-triangle' : 'check-circle'}"></i> ${message}`;

            const form = document.querySelector('form');
            form.insertBefore(messageDiv, form.firstChild);

            // Auto remove after 5 seconds
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.remove();
                }
            }, 5000);
        }

        // Add floating animation to elements
        document.addEventListener('DOMContentLoaded', function() {
            const floatingElements = document.querySelectorAll('.floating-element');
            floatingElements.forEach((element, index) => {
                element.style.fontSize = '24px';
                element.style.animationDelay = `${index * 2}s`;
            });
        });



        // Handle image loading error
        function handleImageError() {
            const img = document.querySelector('.login-image');
            const illustration = document.querySelector('.login-illustration');

            if (img && illustration) {
                img.style.display = 'none';

                const fallback = document.createElement('div');
                fallback.className = 'login-image-fallback';
                illustration.appendChild(fallback);
            }
        }

        // Add subtle animations
        document.addEventListener('DOMContentLoaded', function() {
            const card = document.querySelector('.login-card');
            card.style.opacity = '0';
            card.style.transform = 'translateY(20px)';

            // Handle image error
            const loginImage = document.querySelector('.login-image');
            if (loginImage) {
                loginImage.addEventListener('error', handleImageError);
            }

            setTimeout(() => {
                card.style.transition = 'all 0.6s ease';
                card.style.opacity = '1';
                card.style.transform = 'translateY(0)';
            }, 100);
        });
    </script>
</body>
</html>
