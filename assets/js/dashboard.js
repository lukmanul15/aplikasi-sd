// Dashboard specific JavaScript

document.addEventListener('DOMContentLoaded', function() {
    initializeDashboard();
});

function initializeDashboard() {
    // Initialize dashboard components
    updateStats();
    loadRecentActivity();
    
    // Add click handlers for menu items
    addMenuClickHandlers();
    
    // Initialize pull to refresh
    initializePullToRefresh();
}

function updateStats() {
    // Update statistics cards with animation
    const statNumbers = document.querySelectorAll('.stat-number');
    
    statNumbers.forEach(stat => {
        const finalValue = parseInt(stat.textContent);
        animateNumber(stat, 0, finalValue, 1000);
    });
}

function animateNumber(element, start, end, duration) {
    const startTime = performance.now();
    
    function update(currentTime) {
        const elapsed = currentTime - startTime;
        const progress = Math.min(elapsed / duration, 1);
        
        const current = Math.floor(start + (end - start) * progress);
        element.textContent = current;
        
        if (progress < 1) {
            requestAnimationFrame(update);
        }
    }
    
    requestAnimationFrame(update);
}

function loadRecentActivity() {
    // Load recent activity data
    // This would typically fetch from API
    const activities = [
        {
            type: 'attendance',
            message: 'Absensi kelas 5A telah selesai',
            time: '10 menit yang lalu',
            icon: 'user-check',
            color: 'green'
        },
        {
            type: 'grade',
            message: 'Nilai matematika telah diinput',
            time: '30 menit yang lalu',
            icon: 'chart-line',
            color: 'blue'
        },
        {
            type: 'wellness',
            message: 'Alert: Siswa memerlukan perhatian',
            time: '1 jam yang lalu',
            icon: 'heart',
            color: 'red'
        }
    ];
    
    // Display activities (if there's an activity container)
    const activityContainer = document.querySelector('.activity-list');
    if (activityContainer) {
        displayActivities(activities);
    }
}

function displayActivities(activities) {
    const activityContainer = document.querySelector('.activity-list');
    
    activities.forEach(activity => {
        const activityElement = document.createElement('div');
        activityElement.className = 'activity-item';
        activityElement.innerHTML = `
            <div class="activity-icon ${activity.color}">
                <i class="fas fa-${activity.icon}"></i>
            </div>
            <div class="activity-content">
                <div class="activity-message">${activity.message}</div>
                <div class="activity-time">${activity.time}</div>
            </div>
        `;
        
        activityContainer.appendChild(activityElement);
    });
}

function addMenuClickHandlers() {
    const menuItems = document.querySelectorAll('.menu-item');
    
    menuItems.forEach(item => {
        item.addEventListener('click', function(e) {
            // Add click animation
            this.style.transform = 'scale(0.95)';
            setTimeout(() => {
                this.style.transform = '';
            }, 150);
            
            // Track menu usage
            const menuName = this.querySelector('span').textContent;
            trackMenuUsage(menuName);
        });
    });
}

function trackMenuUsage(menuName) {
    // Track which menus are used most
    const usage = JSON.parse(localStorage.getItem('menuUsage') || '{}');
    usage[menuName] = (usage[menuName] || 0) + 1;
    localStorage.setItem('menuUsage', JSON.stringify(usage));
}

function initializePullToRefresh() {
    let startY = 0;
    let currentY = 0;
    let pullDistance = 0;
    let isPulling = false;
    
    const container = document.querySelector('.mobile-container');
    const pullIndicator = createPullIndicator();
    
    container.addEventListener('touchstart', function(e) {
        startY = e.touches[0].clientY;
        isPulling = window.scrollY === 0;
    });
    
    container.addEventListener('touchmove', function(e) {
        if (!isPulling) return;
        
        currentY = e.touches[0].clientY;
        pullDistance = currentY - startY;
        
        if (pullDistance > 0 && pullDistance < 100) {
            e.preventDefault();
            updatePullIndicator(pullDistance);
        }
    });
    
    container.addEventListener('touchend', function(e) {
        if (isPulling && pullDistance > 60) {
            refreshDashboard();
        }
        
        resetPullIndicator();
        isPulling = false;
        pullDistance = 0;
    });
}

function createPullIndicator() {
    const indicator = document.createElement('div');
    indicator.className = 'pull-to-refresh';
    indicator.innerHTML = '<i class="fas fa-arrow-down"></i> Tarik untuk refresh';
    document.body.appendChild(indicator);
    return indicator;
}

function updatePullIndicator(distance) {
    const indicator = document.querySelector('.pull-to-refresh');
    if (indicator) {
        const opacity = Math.min(distance / 60, 1);
        indicator.style.opacity = opacity;
        indicator.style.transform = `translateX(-50%) translateY(${Math.min(distance - 60, 0)}px)`;
        
        if (distance > 60) {
            indicator.innerHTML = '<i class="fas fa-sync-alt"></i> Lepas untuk refresh';
            indicator.classList.add('active');
        } else {
            indicator.innerHTML = '<i class="fas fa-arrow-down"></i> Tarik untuk refresh';
            indicator.classList.remove('active');
        }
    }
}

function resetPullIndicator() {
    const indicator = document.querySelector('.pull-to-refresh');
    if (indicator) {
        indicator.style.opacity = '0';
        indicator.style.transform = 'translateX(-50%) translateY(-60px)';
        indicator.classList.remove('active');
    }
}

function refreshDashboard() {
    const indicator = document.querySelector('.pull-to-refresh');
    if (indicator) {
        indicator.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memuat...';
    }
    
    // Simulate refresh
    setTimeout(() => {
        updateStats();
        loadRecentActivity();
        
        if (window.AppUtils) {
            window.AppUtils.showToast('Dashboard telah diperbarui', 'success');
        }
        
        resetPullIndicator();
    }, 1500);
}

// Weather widget (if needed)
function loadWeatherInfo() {
    // This would typically fetch weather data
    const weatherWidget = document.querySelector('.weather-widget');
    if (weatherWidget) {
        weatherWidget.innerHTML = `
            <div class="weather-info">
                <div class="weather-icon">☀️</div>
                <div class="weather-temp">28°C</div>
                <div class="weather-desc">Cerah</div>
            </div>
        `;
    }
}

// Quick actions
function initializeQuickActions() {
    const quickActionBtn = document.querySelector('.quick-action-btn');
    if (quickActionBtn) {
        quickActionBtn.addEventListener('click', function() {
            showQuickActionsMenu();
        });
    }
}

function showQuickActionsMenu() {
    const menu = document.createElement('div');
    menu.className = 'quick-actions-menu';
    menu.innerHTML = `
        <div class="quick-action" onclick="quickAttendance()">
            <i class="fas fa-user-check"></i>
            <span>Absensi Cepat</span>
        </div>
        <div class="quick-action" onclick="quickGrade()">
            <i class="fas fa-plus"></i>
            <span>Input Nilai</span>
        </div>
        <div class="quick-action" onclick="quickReport()">
            <i class="fas fa-file-alt"></i>
            <span>Buat Laporan</span>
        </div>
    `;
    
    document.body.appendChild(menu);
    
    // Remove menu when clicking outside
    setTimeout(() => {
        document.addEventListener('click', function(e) {
            if (!menu.contains(e.target)) {
                menu.remove();
            }
        });
    }, 100);
}

function quickAttendance() {
    window.location.href = 'modules/absensi/index.php';
}

function quickGrade() {
    window.location.href = 'modules/nilai/index.php';
}

function quickReport() {
    window.location.href = 'modules/laporan/index.php';
}

// Initialize additional features
document.addEventListener('DOMContentLoaded', function() {
    loadWeatherInfo();
    initializeQuickActions();
});

// Export dashboard functions
window.Dashboard = {
    updateStats,
    loadRecentActivity,
    refreshDashboard,
    quickAttendance,
    quickGrade,
    quickReport
};
