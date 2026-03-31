/**
 * Mart POS - Main System Controller
 * Updated to match your exact file structure
 */
class POSSystem {
    constructor() {
        this.currentPage = 'dashboard';
        this.currentUser = null;
        this.basePath = this.getBasePath();
        this.loadedCSS = new Set();
        this.loadedJS = new Set();
        console.log("POSSystem initialized with base path:", this.basePath);
    }

    getBasePath() {
        const path = window.location.pathname;
        if (path.includes('/mart-pos/')) {
            return '/mart-pos/';
        }
        return '/';
    }

    async init() {
        console.log("Initializing POS System...");

        await this.waitForDOM();
        this.checkAuth();
        this.setupEventListeners();
        this.updateDateTime();
        this.updateUserDisplay();
        await this.loadPage(this.currentPage);
    }

    waitForDOM() {
        return new Promise(resolve => {
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', resolve);
            } else {
                resolve();
            }
        });
    }

    checkAuth() {
        console.log("Checking authentication...");
        
        try {
            const userData = localStorage.getItem('pos_user');
            if (userData) {
                this.currentUser = JSON.parse(userData);
                console.log("User found:", this.currentUser);
            } else {
                console.log("No user found in localStorage");
                this.currentUser = {
                    username: 'cashier',
                    full_name: 'Cashier User',
                    role: 'cashier'
                };
            }
        } catch (e) {
            console.error("Error parsing user data:", e);
            this.currentUser = {
                username: 'guest',
                full_name: 'Guest User',
                role: 'guest'
            };
        }
    }

    updateUserDisplay() {
        const usernameElem = document.getElementById('username');
        const userRoleElem = document.getElementById('userRole');
        
        if (usernameElem && this.currentUser) {
            usernameElem.textContent = this.currentUser.full_name || this.currentUser.username || 'User';
        }
        
        if (userRoleElem && this.currentUser) {
            userRoleElem.textContent = this.currentUser.role ? this.currentUser.role.charAt(0).toUpperCase() + this.currentUser.role.slice(1) : 'Staff';
        }
    }

    async loadPage(page) {
        console.log(`Loading page: ${page}`);
        
        const contentArea = document.getElementById('contentArea');
        if (!contentArea) {
            console.error("Content area not found!");
            return;
        }

        // Show loading
        contentArea.innerHTML = `
            <div class="loading-spinner">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>Loading ${page}...</p>
            </div>
        `;

        try {
            // Load HTML
            let htmlContent = '';
            const possiblePaths = [
                `html/${page}.html`,
                `${this.basePath}html/${page}.html`,
                `./html/${page}.html`
            ];

            for (const path of possiblePaths) {
                try {
                    console.log(`Trying to load HTML from: ${path}`);
                    const response = await fetch(path);
                    if (response.ok) {
                        htmlContent = await response.text();
                        console.log(`Successfully loaded HTML from: ${path}`);
                        break;
                    }
                } catch (e) {
                    continue;
                }
            }

            if (!htmlContent) {
                throw new Error(`Could not load ${page}.html`);
            }

            // Update content
            contentArea.innerHTML = htmlContent;

            // Update page title
            const pageTitle = document.getElementById('pageTitle');
            if (pageTitle) {
                pageTitle.textContent = page.charAt(0).toUpperCase() + page.slice(1);
            }

            // Update active nav item
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
                if (item.dataset.page === page) {
                    item.classList.add('active');
                }
            });

            // Load CSS and JS for this page
            await this.loadPageCSS(page);
            await this.loadPageJS(page);

        } catch (error) {
            console.error("Failed to load page:", error);
            contentArea.innerHTML = `
                <div class="error-message">
                    <h3><i class="fas fa-exclamation-triangle"></i> Error Loading Page</h3>
                    <p>${error.message}</p>
                    <p>The page "${page}" could not be loaded.</p>
                    <button onclick="window.posSystem.loadPage('dashboard')" class="btn btn-primary">
                        Return to Dashboard
                    </button>
                </div>
            `;
        }
    }

    async loadPageCSS(page) {
        console.log(`Loading CSS for page: ${page}`);
        
        // YOUR ACTUAL CSS FILES
        const cssFiles = [
            'main.css',           // Main styles (exists)
            `${page}.css`,        // Page-specific CSS (like dashboard.css, sales.css, etc.)
        ];

        for (const cssFile of cssFiles) {
            await this.loadCSSFile(cssFile);
        }
    }

    async loadCSSFile(filename) {
        // Skip if already loaded
        if (this.loadedCSS.has(filename)) {
            console.log(`CSS already loaded: ${filename}`);
            return;
        }

        // Try multiple possible paths
        const possiblePaths = [
            `css/${filename}`,
            `${this.basePath}css/${filename}`,
            `./css/${filename}`
        ];

        for (const path of possiblePaths) {
            try {
                console.log(`Trying to load CSS: ${path}`);
                const response = await fetch(path, { method: 'HEAD' });
                if (response.ok) {
                    const link = document.createElement('link');
                    link.rel = 'stylesheet';
                    link.type = 'text/css';
                    link.href = path;
                    document.head.appendChild(link);
                    
                    this.loadedCSS.add(filename);
                    console.log(`Successfully loaded CSS: ${path}`);
                    break;
                }
            } catch (e) {
                // Silent fail - try next path
                continue;
            }
        }
    }

    async loadPageJS(page) {
        console.log(`Loading JS for page: ${page}`);
        
        // YOUR ACTUAL JS FILES
        const jsFiles = [
            'auth.js',            // Authentication functions
            `${page}.js`,         // Page-specific JS (like dashboard.js, sales.js, etc.)
        ];

        for (const jsFile of jsFiles) {
            await this.loadJSFile(jsFile);
        }
    }

    async loadJSFile(filename) {
        // Skip if already loaded (except we want to reinitialize page modules)
        if (this.loadedJS.has(filename) && filename !== `${this.currentPage}.js`) {
            console.log(`JS already loaded: ${filename}`);
            return;
        }

        // Try multiple possible paths
        const possiblePaths = [
            `js/${filename}`,
            `${this.basePath}js/${filename}`,
            `./js/${filename}`
        ];

        for (const path of possiblePaths) {
            try {
                console.log(`Trying to load JS: ${path}`);
                const response = await fetch(path, { method: 'HEAD' });
                if (response.ok) {
                    await new Promise((resolve, reject) => {
                        const script = document.createElement('script');
                        script.type = 'text/javascript';
                        script.src = path;
                        script.onload = () => {
                            this.loadedJS.add(filename);
                            console.log(`Successfully loaded JS: ${path}`);
                            
                            // Initialize module if it's a page-specific JS file
                            if (filename.includes('.js') && filename !== 'auth.js' && filename !== 'main.js') {
                                const moduleName = this.getModuleName(filename);
                                if (moduleName && typeof window[moduleName] === 'function') {
                                    try {
                                        if (window.currentPageModule && window.currentPageModule.cleanup) {
                                            window.currentPageModule.cleanup();
                                        }
                                        window.currentPageModule = new window[moduleName]();
                                        console.log(`Initialized module: ${moduleName}`);
                                    } catch (e) {
                                        console.error(`Error initializing ${moduleName}:`, e);
                                    }
                                }
                            }
                            resolve();
                        };
                        script.onerror = reject;
                        document.body.appendChild(script);
                    });
                    break;
                }
            } catch (e) {
                continue;
            }
        }
    }

    getModuleName(filename) {
        const name = filename.replace('.js', '');
        return name.charAt(0).toUpperCase() + name.slice(1) + 'Module';
    }

    setupEventListeners() {
        console.log("Setting up event listeners...");

        // Navigation
        document.addEventListener('click', (e) => {
            const navItem = e.target.closest('.nav-item[data-page]');
            if (navItem && !navItem.classList.contains('logout')) {
                e.preventDefault();
                const page = navItem.dataset.page;
                this.loadPage(page);
                return;
            }

            if (e.target.closest('#logoutBtn')) {
                e.preventDefault();
                this.logout();
                return;
            }

            if (e.target.closest('#sidebarToggle')) {
                const sidebar = document.getElementById('sidebar');
                sidebar.classList.toggle('collapsed');
                return;
            }

            if (e.target.closest('#calculatorBtn')) {
                document.getElementById('calculatorModal').style.display = 'block';
                return;
            }

            if (e.target.closest('#closeCalculator')) {
                document.getElementById('calculatorModal').style.display = 'none';
                return;
            }

            const calcBtn = e.target.closest('.calculator-buttons button');
            if (calcBtn) {
                this.handleCalculator(calcBtn.textContent.trim());
                return;
            }
        });

        // Close modal on outside click
        document.addEventListener('click', (e) => {
            const modal = document.getElementById('calculatorModal');
            if (e.target === modal) {
                modal.style.display = 'none';
            }
        });

        // Global search
        const searchInput = document.getElementById('globalSearch');
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    const term = searchInput.value.trim();
                    if (term) {
                        this.handleSearch(term);
                    }
                }
            });
        }

        // Print button
        const printBtn = document.getElementById('printBtn');
        if (printBtn) {
            printBtn.addEventListener('click', () => {
                window.print();
            });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                const searchInput = document.getElementById('globalSearch');
                if (searchInput) searchInput.focus();
            }
            
            if (e.key === 'Escape') {
                const modal = document.getElementById('calculatorModal');
                if (modal && modal.style.display === 'block') {
                    modal.style.display = 'none';
                }
            }
        });
    }

    handleCalculator(value) {
        const display = document.getElementById('calcDisplay');
        if (!display) return;

        if (value === 'C' || value === 'CE') {
            display.value = '';
        } else if (value === '=') {
            try {
                const sanitized = display.value.replace(/[^0-9+\-*/.()\s]/g, '');
                const result = new Function('return ' + sanitized)();
                display.value = result;
            } catch (error) {
                display.value = 'Error';
                setTimeout(() => {
                    display.value = '';
                }, 1000);
            }
        } else {
            display.value += value;
        }
    }

    handleSearch(term) {
        console.log(`Searching for: ${term}`);
        const contentArea = document.getElementById('contentArea');
        if (contentArea) {
            contentArea.innerHTML = `
                <div class="search-results">
                    <h2>Search Results</h2>
                    <p>Search functionality for "${term}" is coming soon!</p>
                    <button onclick="window.posSystem.loadPage('dashboard')" class="btn">
                        Back to Dashboard
                    </button>
                </div>
            `;
        }
    }

    updateDateTime() {
        const update = () => {
            const now = new Date();
            const dateElem = document.getElementById('currentDate');
            const timeElem = document.getElementById('currentTime');

            if (dateElem) {
                dateElem.textContent = now.toLocaleDateString('en-US', {
                    weekday: 'long',
                    year: 'numeric',
                    month: 'long',
                    day: 'numeric'
                });
            }

            if (timeElem) {
                timeElem.textContent = now.toLocaleTimeString('en-US');
            }
        };

        update();
        setInterval(update, 1000);
    }

    logout() {
        console.log("Logging out...");
        localStorage.removeItem('pos_user');
        this.loadedCSS.clear();
        this.loadedJS.clear();
        window.location.href = 'html/login.html';
    }

    showNotification(message, type = 'info') {
        const existing = document.querySelector('.global-notification');
        if (existing) existing.remove();

        const notification = document.createElement('div');
        notification.className = `global-notification ${type}`;
        notification.innerHTML = `
            <span>${message}</span>
            <button onclick="this.parentElement.remove()">&times;</button>
        `;

        document.body.appendChild(notification);

        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    clearCache() {
        this.loadedCSS.clear();
        this.loadedJS.clear();
        console.log("Cache cleared");
        this.showNotification('Cache cleared', 'success');
    }
}

// Initialize the system
document.addEventListener('DOMContentLoaded', () => {
    console.log("DOM loaded, initializing POS System...");
    
    if (!document.getElementById('contentArea')) {
        console.log("Not on main page, skipping initialization");
        return;
    }
    
    try {
        window.posSystem = new POSSystem();
        window.posSystem.init().catch(error => {
            console.error("Failed to initialize POS System:", error);
            const contentArea = document.getElementById('contentArea');
            if (contentArea) {
                contentArea.innerHTML = `
                    <div class="error-message">
                        <h2>System Error</h2>
                        <p>${error.message}</p>
                        <button onclick="window.location.reload()" class="btn">
                            Reload Application
                        </button>
                        <button onclick="window.posSystem.clearCache()" class="btn" style="margin-left: 10px;">
                            Clear Cache
                        </button>
                    </div>
                `;
            }
        });
    } catch (error) {
        console.error("Critical error during initialization:", error);
    }
});

// Add CSS for notifications
const style = document.createElement('style');
style.textContent = `
    .global-notification {
        position: fixed;
        top: 20px;
        right: 20px;
        padding: 12px 20px;
        background: #333;
        color: white;
        border-radius: 4px;
        box-shadow: 0 2px 10px rgba(0,0,0,0.2);
        z-index: 9999;
        display: flex;
        align-items: center;
        gap: 15px;
        animation: slideIn 0.3s ease;
    }
    .global-notification button {
        background: none;
        border: none;
        color: white;
        font-size: 18px;
        cursor: pointer;
        padding: 0;
        width: 24px;
        height: 24px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    .global-notification.info {
        background: #17a2b8;
    }
    .global-notification.success {
        background: #28a745;
    }
    .global-notification.warning {
        background: #ffc107;
        color: #333;
    }
    .global-notification.error {
        background: #dc3545;
    }
    @keyframes slideIn {
        from { transform: translateX(100%); }
        to { transform: translateX(0); }
    }
    .loading-spinner {
        text-align: center;
        padding: 40px;
    }
    .loading-spinner i {
        color: #4361ee;
        margin-bottom: 10px;
    }
    .error-message {
        text-align: center;
        padding: 40px;
        color: #dc3545;
    }
    .search-results {
        padding: 20px;
    }
    .btn {
        padding: 8px 16px;
        background: #4361ee;
        color: white;
        border: none;
        border-radius: 4px;
        cursor: pointer;
        margin: 5px;
    }
    .btn:hover {
        background: #3a56d4;
    }
    .btn-primary {
        background: #4361ee;
    }
`;
document.head.appendChild(style);