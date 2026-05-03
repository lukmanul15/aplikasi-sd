<?php
// Session configuration
// Fungsi untuk mengatur konfigurasi sesi jika belum dimulai
function configureSession() {
    if (session_status() == PHP_SESSION_NONE) {
        // Disable automatic session timeout
        ini_set('session.gc_maxlifetime', 0); // 0 = no timeout
        ini_set('session.cookie_lifetime', 0); // 0 = until browser closes
        ini_set('session.cache_expire', 0); // 0 = no expiration

        // Additional session security settings
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
        ini_set('session.use_strict_mode', 1);

        // Prevent session fixation
        ini_set('session.use_trans_sid', 0);
        
        // Start session
        session_start();
    }
}

// Jika session belum dimulai, konfigurasi dan mulai
if (session_status() == PHP_SESSION_NONE) {
    configureSession();
}
?>
