// Main JavaScript file for Aplikasi Guru SD

// Global variables
let currentUser = null;
let notifications = [];

// Initialize app when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    initializeApp();
});

function initializeApp() {
    // Initialize touch gestures for mobile
    initializeTouchGestures();

    // Initialize notifications if on dashboard
    if (document.querySelector('.notification-badge')) {
        updateNotificationBadge();
    }

    // Initialize session management for protected pages
    if (window.location.pathname.includes('index.php') || window.location.pathname.includes('modules/')) {
        initializeSessionManagement();
    }
}

function updateNotificationBadge() {
    const badge = document.querySelector('.notification-badge');
    if (badge) {
        // For demo purposes, show random number
        const unreadCount = Math.floor(Math.random() * 5) + 1;
        badge.textContent = unreadCount;
        badge.style.display = unreadCount > 0 ? 'flex' : 'none';
    }
}

function initializeSessionManagement() {
    // Session management disabled - users stay logged in until manual logout
    // No automatic timeout or session checks
    console.log('Session management initialized - no automatic logout');
}

function initializeTouchGestures() {
    let startX, startY, endX, endY;
    
    document.addEventListener('touchstart', function(e) {
        startX = e.touches[0].clientX;
        startY = e.touches[0].clientY;
    });
    
    document.addEventListener('touchend', function(e) {
        endX = e.changedTouches[0].clientX;
        endY = e.changedTouches[0].clientY;
        handleSwipe();
    });
    
    function handleSwipe() {
        const deltaX = endX - startX;
        const deltaY = endY - startY;
        
        // Minimum swipe distance
        if (Math.abs(deltaX) < 50 && Math.abs(deltaY) < 50) return;
        
        // Horizontal swipe
        if (Math.abs(deltaX) > Math.abs(deltaY)) {
            if (deltaX > 0) {
                // Swipe right - go back
                if (window.history.length > 1) {
                    window.history.back();
                }
            } else {
                // Swipe left - could implement forward navigation
            }
        }
    }
}

// Utility functions
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `toast toast-${type}`;
    toast.innerHTML = `
        <div class="toast-content">
            <i class="fas fa-${getToastIcon(type)}"></i>
            <span>${message}</span>
        </div>
    `;
    
    document.body.appendChild(toast);
    
    // Show toast
    setTimeout(() => toast.classList.add('show'), 100);
    
    // Hide toast after 3 seconds
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => document.body.removeChild(toast), 300);
    }, 3000);
}

function getToastIcon(type) {
    const icons = {
        'success': 'check-circle',
        'error': 'exclamation-triangle',
        'warning': 'exclamation-circle',
        'info': 'info-circle'
    };
    return icons[type] || 'info-circle';
}

function formatDate(dateString) {
    const options = { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric',
        timeZone: 'Asia/Jakarta'
    };
    return new Date(dateString).toLocaleDateString('id-ID', options);
}

function formatTime(timeString) {
    const options = { 
        hour: '2-digit', 
        minute: '2-digit',
        timeZone: 'Asia/Jakarta'
    };
    return new Date(`2000-01-01 ${timeString}`).toLocaleTimeString('id-ID', options);
}

function formatCurrency(amount) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        minimumFractionDigits: 0
    }).format(amount);
}

// Loading states
function showLoading(element) {
    if (typeof element === 'string') {
        element = document.querySelector(element);
    }
    
    if (element) {
        element.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin"></i>
                <span>Memuat...</span>
            </div>
        `;
    }
}

function hideLoading(element, originalContent) {
    if (typeof element === 'string') {
        element = document.querySelector(element);
    }
    
    if (element) {
        element.innerHTML = originalContent;
    }
}

// API helper functions
function apiRequest(url, options = {}) {
    const defaultOptions = {
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    const mergedOptions = { ...defaultOptions, ...options };
    
    return fetch(url, mergedOptions)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .catch(error => {
            console.error('API request failed:', error);
            showToast('Terjadi kesalahan saat menghubungi server', 'error');
            throw error;
        });
}

// Form validation
function validateForm(formElement) {
    const requiredFields = formElement.querySelectorAll('[required]');
    let isValid = true;
    
    requiredFields.forEach(field => {
        if (!field.value.trim()) {
            showFieldError(field, 'Field ini wajib diisi');
            isValid = false;
        } else {
            clearFieldError(field);
        }
    });
    
    return isValid;
}

function showFieldError(field, message) {
    clearFieldError(field);
    
    const errorDiv = document.createElement('div');
    errorDiv.className = 'field-error';
    errorDiv.textContent = message;
    
    field.parentNode.appendChild(errorDiv);
    field.classList.add('error');
}

function clearFieldError(field) {
    const existingError = field.parentNode.querySelector('.field-error');
    if (existingError) {
        existingError.remove();
    }
    field.classList.remove('error');
}

// Logout functionality
function confirmLogout() {
    if (confirm('Apakah Anda yakin ingin logout?')) {
        performLogout();
    }
}

function performLogout() {
    // Show loading state
    const logoutIcon = document.querySelector('.logout-icon');
    if (logoutIcon) {
        const originalContent = logoutIcon.innerHTML;
        logoutIcon.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
    }

    // Show toast
    showToast('Sedang logout...', 'info');

    // Redirect to logout
    setTimeout(() => {
        window.location.href = 'logout.php';
    }, 500);
}

// Export functions for use in other scripts
window.AppUtils = {
    showToast,
    formatDate,
    formatTime,
    formatCurrency,
    showLoading,
    hideLoading,
    apiRequest,
    validateForm,
    confirmLogout,
    performLogout
};
