<?php
/**
 * Standard Navigation Bar - To be included in all frontend pages
 */
?>
<style>
/* ============================================
   ANTI-CORRUPTION REPORTING SYSTEM - NAVIGATION
   ============================================ */

:root {
    --npf-blue: #0a2647;
    --npf-blue-light: #144272;
    --npf-blue-dark: #051a33;
    --npf-gold: #f59e0b;
    --npf-gold-light: #fbbf24;
    --npf-green: #059669;
    --npf-red: #dc2626;
    --white: #ffffff;
    --gray-50: #f9fafb;
    --gray-100: #f3f4f6;
    --gray-200: #e5e7eb;
    --gray-300: #d1d5db;
    --gray-400: #9ca3af;
    --gray-500: #6b7280;
    --gray-600: #4b5563;
    --gray-700: #374151;
    --gray-800: #1f2937;
    --gray-900: #111827;
}

/* Navigation Styles */
.navbar {
    background: var(--white);
    border-bottom: 1px solid var(--gray-200);
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    z-index: 1000;
    width: 100%;
}

.nav-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 0 20px;
    height: 64px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}

/* Logo */
.nav-logo {
    display: flex;
    align-items: center;
    gap: 8px;
    text-decoration: none;
    transition: all 0.3s;
}

.nav-logo:hover {
    transform: scale(1.02);
}

.nav-logo .material-symbols-outlined {
    font-size: 28px;
    color: var(--npf-blue);
}

.nav-logo-text {
    font-size: 18px;
    font-weight: 800;
    color: var(--npf-blue);
}

.nav-logo-text span {
    color: var(--npf-gold);
}

/* Desktop Navigation */
.nav-desktop {
    display: flex;
    align-items: center;
    gap: 32px;
}

.nav-link {
    font-size: 14px;
    font-weight: 500;
    color: var(--gray-600);
    text-decoration: none;
    transition: color 0.2s;
    padding: 8px 0;
}

.nav-link:hover {
    color: var(--npf-blue);
}

.nav-link.active {
    color: var(--npf-blue);
    font-weight: 600;
    border-bottom: 2px solid var(--npf-blue);
}

/* Login Button */
.nav-login-btn {
    background: linear-gradient(135deg, var(--npf-blue), var(--npf-blue-dark));
    color: white;
    padding: 8px 20px;
    border-radius: 8px;
    font-size: 14px;
    font-weight: 600;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 6px;
    transition: all 0.3s;
}

.nav-login-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(10, 38, 71, 0.3);
}

/* Mobile Menu Button */
.mobile-menu-btn {
    display: none;
    background: none;
    border: none;
    cursor: pointer;
    padding: 8px;
    border-radius: 8px;
    color: var(--npf-blue);
}

.mobile-menu-btn:hover {
    background: var(--gray-100);
}

/* Mobile Navigation */
.nav-mobile {
    display: none;
    background: var(--white);
    border-top: 1px solid var(--gray-200);
    box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.nav-mobile.open {
    display: block;
}

.nav-mobile-items {
    display: flex;
    flex-direction: column;
    padding: 16px;
    gap: 8px;
}

.nav-mobile-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 12px 16px;
    border-radius: 12px;
    color: var(--gray-600);
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: all 0.2s;
}

.nav-mobile-link:hover {
    background: var(--gray-50);
    color: var(--npf-blue);
}

.nav-mobile-link.active {
    background: rgba(10, 38, 71, 0.05);
    color: var(--npf-blue);
    font-weight: 600;
}

.nav-mobile-link .material-symbols-outlined {
    font-size: 20px;
}

.nav-mobile-divider {
    height: 1px;
    background: var(--gray-200);
    margin: 12px 0;
}

.nav-mobile-login {
    background: var(--npf-blue);
    color: white !important;
    justify-content: center;
    margin-top: 8px;
}

.nav-mobile-login:hover {
    background: var(--npf-blue-dark);
}

/* Responsive */
@media (max-width: 768px) {
    .nav-desktop {
        display: none;
    }
    
    .mobile-menu-btn {
        display: flex;
        align-items: center;
        justify-content: center;
    }
}
</style>

<!-- TopNavBar - Complete Navigation Menu -->
<header class="navbar">
    <div class="nav-container">
        <!-- Logo -->
        <a href="index.php" class="nav-logo">
            <span class="material-symbols-outlined">gavel</span>
            <span class="nav-logo-text">WhistleTrack <span>Nigeria</span></span>
        </a>
        
        <!-- Desktop Navigation Links -->
        <div class="nav-desktop">
            <a href="report.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                Report Corruption
            </a>
            <a href="track.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'track.php' ? 'active' : ''; ?>">
                Track Report
            </a>
            <a href="public_dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'public_dashboard.php' ? 'active' : ''; ?>">
                Public Dashboard
            </a>
           
            <a href="http://localhost/reporting-system/admin/login.php" class="nav-login-btn">
                <span class="material-symbols-outlined" style="font-size: 18px;">login</span>
                Admin Login
            </a>

            <a href="http://localhost/reporting-system/staff/login.php" class="nav-login-btn">
                <span class="material-symbols-outlined" style="font-size: 18px;">login</span>
                Staff Login
            </a>
        </div>
        
        <!-- Mobile Menu Button -->
        <button class="mobile-menu-btn" id="mobileMenuBtn">
            <span class="material-symbols-outlined">menu</span>
        </button>
    </div>
    
    <!-- Mobile Navigation Menu -->
    <div class="nav-mobile" id="mobileMenu">
        <div class="nav-mobile-items">
            <a href="report.php" class="nav-mobile-link <?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">description</span>
                Report Corruption
            </a>
            <a href="track.php" class="nav-mobile-link <?php echo basename($_SERVER['PHP_SELF']) == 'track.php' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">search</span>
                Track Report
            </a>
            <a href="public_dashboard.php" class="nav-mobile-link <?php echo basename($_SERVER['PHP_SELF']) == 'public_dashboard.php' ? 'active' : ''; ?>">
                <span class="material-symbols-outlined">dashboard</span>
                Public Dashboard
            </a>
           
            <div class="nav-mobile-divider"></div>
            <a href="/admin/login.php" class="nav-mobile-link nav-mobile-login">
                <span class="material-symbols-outlined">login</span>
                Admin Login
            </a>

            <div class="nav-mobile-divider"></div>
            <a href="/staff/login.php" class="nav-mobile-link nav-mobile-login">
                <span class="material-symbols-outlined">login</span>
                Staff Login
            </a>
        </div>
    </div>
</header>

<script>
    // Mobile menu JavaScript
    (function() {
        const mobileMenuBtn = document.getElementById('mobileMenuBtn');
        const mobileMenu = document.getElementById('mobileMenu');
        
        if (mobileMenuBtn && mobileMenu) {
            mobileMenuBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                mobileMenu.classList.toggle('open');
                
                // Change icon between menu and close
                const icon = this.querySelector('.material-symbols-outlined');
                if (mobileMenu.classList.contains('open')) {
                    icon.textContent = 'close';
                } else {
                    icon.textContent = 'menu';
                }
            });
            
            // Close mobile menu when clicking outside
            document.addEventListener('click', function(event) {
                if (!mobileMenuBtn.contains(event.target) && !mobileMenu.contains(event.target)) {
                    mobileMenu.classList.remove('open');
                    const icon = mobileMenuBtn.querySelector('.material-symbols-outlined');
                    if (icon) icon.textContent = 'menu';
                }
            });
        }
    })();
</script>