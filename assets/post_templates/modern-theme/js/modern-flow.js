/**
 * MODERN FLOW - Step Management System
 * Handles navigation between different steps/screens
 */

// Current active step
let currentStep = 'welcome-screen';

// Track if flow is already initialized to prevent double initialization
let isInitialized = false;

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    console.log('DOMContentLoaded fired in modern-flow.js');
    
    // Skip if Vue is handling the rendering (DISABLE_MODERN_FLOW flag set)
    if (window.DISABLE_MODERN_FLOW) {
        console.log('Modern Flow disabled - Vue is handling rendering');
        return;
    }
    
    if (!isInitialized) {
        console.log('Initializing Modern Flow...');
        initializeFlow();
        setupThemeToggle();
        isInitialized = true;
    } else {
        console.log('Modern Flow already initialized, skipping...');
    }
}, { once: true });

/**
 * Initialize the flow system
 */
function initializeFlow() {
    console.log('Modern Flow Initialized');
    
    // Show welcome screen by default
    const welcomeScreen = document.getElementById('welcome-screen');
    if (welcomeScreen) {
        welcomeScreen.classList.add('active');
        
        // Force reflow
        void welcomeScreen.offsetWidth;
        
        // Add ready class to trigger smooth transition
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                welcomeScreen.classList.add('ready');
                animateWelcomeScreen();
            });
        });
    }
    
    // Setup event listeners for buttons
    setupEventListeners();
}

/**
 * Animate welcome screen elements
 */
function animateWelcomeScreen() {
    // انیمیشن‌های ورود حذف شدند - فقط صفحه را نمایش می‌دهیم
    const welcomeScreen = document.getElementById('welcome-screen');
    if (welcomeScreen) {
        welcomeScreen.setAttribute('data-animated', 'true');
        console.log('Welcome screen shown (no animation)');
    }
}

/**
 * Setup all event listeners - only once
 */
function setupEventListeners() {
    // Start Order Button
    const startBtn = document.getElementById('start-order-btn');
    if (startBtn && !startBtn.hasAttribute('data-listener-added')) {
        startBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            startOrder();
        });
        startBtn.setAttribute('data-listener-added', 'true');
    }

    // Track Order Button
    const trackBtn = document.getElementById('track-order-btn');
    if (trackBtn && !trackBtn.hasAttribute('data-listener-added')) {
        trackBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            trackOrder();
        });
        trackBtn.setAttribute('data-listener-added', 'true');
    }

    // Back buttons and Category cards - use event delegation (only set up once)
    if (!document.body.hasAttribute('data-delegation-setup')) {
        // Back buttons with data-go-to attribute
        document.body.addEventListener('click', function(e) {
            const backBtn = e.target.closest('[data-go-to]');
            if (backBtn) {
                e.preventDefault();
                e.stopPropagation();
                const targetStep = backBtn.getAttribute('data-go-to');
                goToStep(targetStep);
            }
        });

        // Category cards
        document.body.addEventListener('click', function(e) {
            const categoryCard = e.target.closest('.category-card.menu-category');
            if (categoryCard && !document.body.classList.contains('animating')) {
                e.preventDefault();
                e.stopPropagation();
                const categoryId = categoryCard.getAttribute('data-catid');
                if (categoryId) {
                    selectCategory(parseInt(categoryId));
                }
            }
        });
        
        document.body.setAttribute('data-delegation-setup', 'true');
    }
}

/**
 * Show a specific step with animation
 * @param {string} stepId - The ID of the step to show
 */
function showStep(stepId) {
    console.log('showStep called for:', stepId);
    
    const allSteps = document.querySelectorAll('.step-container');
    const targetStep = document.getElementById(stepId);

    if (!targetStep) {
        console.error('Step not found:', stepId);
        return;
    }

    // Add animating class to body to prevent overflow
    document.body.classList.add('animating');

    // Hide all steps
    allSteps.forEach(step => {
        if (step.classList.contains('active')) {
            console.log('Hiding step:', step.id);
            
            // Remove ready class first to trigger reverse transition
            step.classList.remove('ready');
            
            // Then hide after transition
            setTimeout(() => {
                step.classList.remove('active');
                step.style.display = 'none';
            }, 300);
        }
    });

    // Show target step
    setTimeout(() => {
        targetStep.classList.add('active');
        targetStep.style.display = 'block';
        
        // Force reflow to ensure display: block is applied before animation
        void targetStep.offsetWidth;
        
        // Add ready class with a small delay to trigger smooth transition
        requestAnimationFrame(() => {
            requestAnimationFrame(() => {
                targetStep.classList.add('ready');
            });
        });
        
        const isFirstTimeShowing = targetStep.getAttribute('data-step-animated') !== 'true';
        if (isFirstTimeShowing) {
            targetStep.setAttribute('data-step-animated', 'true');
        }
        
        // Show children elements
        setTimeout(() => {
            if (isFirstTimeShowing) {
                console.log('First time showing step');
                animateStepChildren(stepId, targetStep);
            } else {
                console.log('Step was shown before');
                // Just remove clicked class from cards
                if (stepId === 'restaurants-container') {
                    targetStep.querySelectorAll('.category-card').forEach(card => {
                        card.classList.remove('clicked');
                    });
                }
            }
            document.body.classList.remove('animating');
        }, 100);
        
        currentStep = stepId;
        updateActionBar(stepId);
    }, 300);
}

/**
 * Animate children elements of a step
 * @param {string} stepId - The step ID
 * @param {HTMLElement} targetStep - The target step element
 */
function animateStepChildren(stepId, targetStep) {
    // انیمیشن‌های ورود عناصر حذف شدند
    if (stepId === 'restaurants-container') {
        console.log('Showing category cards (no animation)');
        const categoryCards = targetStep.querySelectorAll('.category-card');
        categoryCards.forEach((card) => {
            // Remove clicked class
            card.classList.remove('clicked');
            card.setAttribute('data-animated', 'true');
        });
    } else if (stepId === 'menu-container') {
        const categoryId = window.selectedCategoryId;
        console.log('Showing menu items for category:', categoryId, '(no animation)');
        const allMenuItems = targetStep.querySelectorAll('.menu-category-item');
        
        allMenuItems.forEach((item) => {
            if (item.style.display !== 'none' && item.classList.contains(`menu-category-${categoryId}`)) {
                const animatedKey = `animated-cat-${categoryId}`;
                item.setAttribute(animatedKey, 'true');
            }
        });
    }
}

/**
 * Go to a specific step (used by back buttons)
 * @param {string} stepId - The ID of the step to navigate to
 */
function goToStep(stepId) {
    showStep(stepId);
}

/**
 * Start the order process
 */
function startOrder() {
    console.log('startOrder() called from modern-flow.js');
    
    // Prevent multiple clicks during animation
    if (document.body.classList.contains('animating')) {
        console.log('Animation in progress, ignoring start order...');
        return;
    }
    
    console.log('Starting order process...');
    showStep('restaurants-container');
}

/**
 * Track existing order
 */
function trackOrder() {
    console.log('Tracking order...');
    alert('قابلیت پیگیری سفارش به زودی فعال خواهد شد');
}

/**
 * Update action bar based on current step
 * @param {string} stepId - The current step ID
 */
function updateActionBar(stepId) {
    const typingArea = document.querySelector('.typing-area');

    // Show/hide typing area based on step
    switch(stepId) {
        case 'welcome-screen':
            if (typingArea) typingArea.style.display = 'block';
            break;
        case 'restaurants-container':
        case 'menu-container':
            if (typingArea) typingArea.style.display = 'none';
            break;
    }
}

/**
 * Select a category
 * @param {number} categoryId - The ID of the selected category
 */
function selectCategory(categoryId) {
    // Prevent multiple clicks during animation
    if (document.body.classList.contains('animating')) {
        console.log('Animation in progress, ignoring click...');
        return;
    }
    
    console.log('Category selected:', categoryId);
    
    // Store selected category
    window.selectedCategoryId = categoryId;

    // Add animating class to body
    document.body.classList.add('animating');

    // Get clicked card
    const clickedCard = event.target.closest('.category-card');
    if (clickedCard) {
        // Add clicked animation
        clickedCard.classList.add('clicked');
        
        // Wait for animation to complete before navigating
        setTimeout(() => {
            showMenuForCategory(categoryId);
        }, 400);
    } else {
        // Navigate immediately if card not found
        showMenuForCategory(categoryId);
    }
}

/**
 * Show menu items for a specific category
 * @param {number} categoryId - The category ID
 */
function showMenuForCategory(categoryId) {
    console.log('Showing menu for category:', categoryId);
    
    // Show/hide menu items based on category
    const allMenuItems = document.querySelectorAll('.menu-category-item');
    
    allMenuItems.forEach(item => {
        if (item.classList.contains(`menu-category-${categoryId}`)) {
            item.style.display = 'block';
        } else {
            item.style.display = 'none';
        }
    });

    // Navigate to menu container
    showStep('menu-container');
}


/**
 * Setup theme toggle functionality
 */
function setupThemeToggle() {
    const themeToggle = document.getElementById('theme-toggle');
    
    if (!themeToggle) return;
    
    // Prevent multiple setups
    if (themeToggle.hasAttribute('data-theme-setup')) return;
    themeToggle.setAttribute('data-theme-setup', 'true');

    // Check for saved theme preference
    const currentTheme = localStorage.getItem('theme') || 'light';
    document.documentElement.setAttribute('data-theme', currentTheme);
    updateThemeIcon(currentTheme);

    themeToggle.addEventListener('click', function() {
        const theme = document.documentElement.getAttribute('data-theme');
        const newTheme = theme === 'dark' ? 'light' : 'dark';
        
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('theme', newTheme);
        updateThemeIcon(newTheme);
    });
}

/**
 * Update theme toggle icon
 * @param {string} theme - Current theme ('light' or 'dark')
 */
function updateThemeIcon(theme) {
    const themeToggle = document.getElementById('theme-toggle');
    
    if (!themeToggle) return;

    const icon = themeToggle.querySelector('.material-symbols-outlined');
    if (icon) {
        if (theme === 'dark') {
            icon.textContent = 'dark_mode';
        } else {
            icon.textContent = 'light_mode';
        }
    }
}

/**
 * Add smooth scroll behavior
 */
window.addEventListener('load', function() {
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth'
                });
            }
        });
    });
}, { once: true });

// Export functions for global use
window.goToStep = goToStep;
window.startOrder = startOrder;
window.trackOrder = trackOrder;
window.selectCategory = selectCategory;
