// js/auth.js - FULL WORKING VERSION

class Auth {
    constructor() {
        this.API_URL = '/mart-pos/php/api/auth';
        this.currentUser = null;
        this.isAuthenticated = false;
        this.init();
    }

    init() {
        console.log('Auth initialized');

        // If on login page
        if (window.location.pathname.includes('login.html')) {
            this.bindLoginEvents();
        }

        // If on SPA page
        if (document.getElementById('contentArea')) {
            this.checkAuth();
        }
    }

    // LOGIN
    async handleLogin(event) {
        event.preventDefault();

        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value.trim();
        const loginBtn = document.querySelector('#loginForm button[type="submit"]');

        if (!email || !password) {
            this.showError('Please enter email and password');
            return;
        }

        const originalText = loginBtn.innerHTML;
        loginBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Logging in...';
        loginBtn.disabled = true;

        try {
            const response = await fetch(`${this.API_URL}/login.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email, password })
            });

            const data = await response.json();

            if (data.success) {
                // Store token & user
                localStorage.setItem('auth_token', 'active'); // placeholder token
                localStorage.setItem('user', JSON.stringify(data.user));

                this.showSuccess('Login successful! Redirecting...');

                // Redirect to main index.html
                setTimeout(() => {
                    window.location.href = '../index.html';
                }, 500);
            } else {
                this.showError(data.message || 'Login failed');
                loginBtn.innerHTML = originalText;
                loginBtn.disabled = false;
            }
        } catch (error) {
            console.error('Login error:', error);
            this.showError('Server error. Please try again.');
            loginBtn.innerHTML = originalText;
            loginBtn.disabled = false;
        }
    }

    // CHECK AUTH
    checkAuth() {
        const token = localStorage.getItem('auth_token');
        const user = localStorage.getItem('user');

        if (!token || !user) {
            window.location.href = 'html/login.html';
            return false;
        }

        try {
            this.currentUser = JSON.parse(user);
            this.isAuthenticated = true;
            return true;
        } catch (error) {
            localStorage.clear();
            window.location.href = 'html/login.html';
            return false;
        }
    }

    // LOGOUT
    logout() {
        localStorage.removeItem('auth_token');
        localStorage.removeItem('user');
        window.location.href = 'html/login.html';
    }

    // DISPLAY ERRORS
    showError(message) {
        const errorDiv = document.getElementById('errorMessage');
        if (errorDiv) {
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            setTimeout(() => { errorDiv.style.display = 'none'; }, 5000);
        }
    }

    showSuccess(message) {
        const successDiv = document.getElementById('successMessage');
        if (successDiv) {
            successDiv.textContent = message;
            successDiv.style.display = 'block';
            setTimeout(() => { successDiv.style.display = 'none'; }, 5000);
        }
    }

    // VALIDATE EMAIL
    isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }

    // BIND LOGIN EVENTS
    bindLoginEvents() {
        const loginForm = document.getElementById('loginForm');
        if (loginForm) {
            loginForm.addEventListener('submit', (e) => this.handleLogin(e));
        }

        // Password toggle
        const toggleBtn = document.getElementById('togglePassword');
        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => {
                const passwordInput = document.getElementById('password');
                const type = passwordInput.type === 'password' ? 'text' : 'password';
                passwordInput.type = type;
                toggleBtn.innerHTML = type === 'password'
                    ? '<i class="fas fa-eye"></i>'
                    : '<i class="fas fa-eye-slash"></i>';
            });
        }

        // Quick login buttons (optional)
        const quickButtons = document.querySelectorAll('.quick-login-btn');
        quickButtons.forEach(btn => {
            btn.addEventListener('click', () => {
                document.getElementById('email').value = btn.dataset.email;
                document.getElementById('password').value = btn.dataset.password;
            });
        });
    }
}

// Initialize auth
document.addEventListener('DOMContentLoaded', () => {
    window.auth = new Auth();
});
