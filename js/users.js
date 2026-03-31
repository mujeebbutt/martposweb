// Users Management Module
class UsersModule {
    constructor() {
        this.users = [];
        this.currentRole = 'all';
        this.init();
    }

    async init() {
        await this.loadUsers();
        this.setupEventListeners();
        this.updateUserStats();
        this.renderPermissions();
    }

    async loadUsers() {
        try {
            this.users = await this.fetchUsers();
            this.renderUsersTable();
        } catch (error) {
            console.error('Error loading users:', error);
            this.showError('Failed to load users');
        }
    }

    async fetchUsers() {
        // Demo data - replace with API call
        return [
            {
                id: 1,
                name: 'Admin User',
                email: 'admin@mart.com',
                role: 'admin',
                phone: '+1 (555) 123-4567',
                last_login: '2024-01-15 10:30',
                status: 'active',
                created_at: '2023-01-01'
            },
            {
                id: 2,
                name: 'Manager John',
                email: 'manager@mart.com',
                role: 'manager',
                phone: '+1 (555) 987-6543',
                last_login: '2024-01-14 15:45',
                status: 'active',
                created_at: '2023-02-15'
            },
            {
                id: 3,
                name: 'Cashier Alice',
                email: 'cashier1@mart.com',
                role: 'cashier',
                phone: '+1 (555) 456-7890',
                last_login: '2024-01-15 08:20',
                status: 'active',
                created_at: '2023-03-10'
            },
            {
                id: 4,
                name: 'Cashier Bob',
                email: 'cashier2@mart.com',
                role: 'cashier',
                phone: '+1 (555) 321-6547',
                last_login: '2024-01-13 12:15',
                status: 'inactive',
                created_at: '2023-04-05'
            },
            {
                id: 5,
                name: 'Staff Sarah',
                email: 'staff@mart.com',
                role: 'staff',
                phone: '+1 (555) 789-0123',
                last_login: '2024-01-12 09:30',
                status: 'pending',
                created_at: '2023-05-20'
            }
        ];
    }

    renderUsersTable() {
        const tbody = document.getElementById('usersTableBody');
        if (!tbody) return;

        const filteredUsers = this.filterUsersByRole(this.users, this.currentRole);
        
        tbody.innerHTML = filteredUsers.map(user => `
            <tr>
                <td class="user-avatar-cell">
                    <div class="user-avatar">
                        ${user.name.split(' ').map(n => n[0]).join('')}
                    </div>
                </td>
                <td>
                    <div class="user-info">
                        <div class="user-name">${user.name}</div>
                        <div class="user-email">${user.email}</div>
                    </div>
                </td>
                <td>
                    <span class="badge bg-${this.getRoleBadgeClass(user.role)}">
                        ${user.role.charAt(0).toUpperCase() + user.role.slice(1)}
                    </span>
                </td>
                <td>${user.phone}</td>
                <td>${user.last_login}</td>
                <td>
                    <span class="user-status ${user.status}">
                        ${user.status.charAt(0).toUpperCase() + user.status.slice(1)}
                    </span>
                </td>
                <td>
                    <div class="user-actions">
                        <button class="btn-action" onclick="usersModule.editUser(${user.id})">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-action reset" onclick="usersModule.resetPassword(${user.id})">
                            <i class="fas fa-key"></i>
                        </button>
                        <button class="btn-action disable" onclick="usersModule.toggleUserStatus(${user.id})">
                            <i class="fas fa-user-${user.status === 'active' ? 'slash' : 'check'}"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    getRoleBadgeClass(role) {
        switch(role) {
            case 'admin': return 'danger';
            case 'manager': return 'warning';
            case 'cashier': return 'info';
            case 'staff': return 'success';
            default: return 'secondary';
        }
    }

    filterUsersByRole(users, role) {
        if (role === 'all') return users;
        return users.filter(user => user.role === role);
    }

    updateUserStats() {
        const totalUsers = this.users.length;
        const activeUsers = this.users.filter(u => u.status === 'active').length;
        const admins = this.users.filter(u => u.role === 'admin').length;
        const cashiers = this.users.filter(u => u.role === 'cashier').length;

        // Update stats display
        document.querySelectorAll('.user-stat-value')[0].textContent = totalUsers;
        document.querySelectorAll('.user-stat-value')[1].textContent = activeUsers;
        document.querySelectorAll('.user-stat-value')[2].textContent = admins;
        document.querySelectorAll('.user-stat-value')[3].textContent = cashiers;
    }

    renderPermissions() {
        const permissions = [
            {
                module: 'Dashboard',
                permissions: ['view_dashboard', 'view_reports', 'view_analytics']
            },
            {
                module: 'POS',
                permissions: ['create_sale', 'process_refund', 'view_pos']
            },
            {
                module: 'Inventory',
                permissions: ['view_inventory', 'update_stock', 'manage_products']
            },
            {
                module: 'Customers',
                permissions: ['view_customers', 'edit_customers', 'delete_customers']
            },
            {
                module: 'Sales',
                permissions: ['view_sales', 'export_sales', 'manage_discounts']
            },
            {
                module: 'Users',
                permissions: ['view_users', 'edit_users', 'delete_users', 'manage_roles']
            }
        ];

        const container = document.getElementById('permissionsGrid');
        if (!container) return;

        container.innerHTML = permissions.map(module => `
            <div class="permission-card">
                <div class="permission-header">
                    <h6>${module.module}</h6>
                    <label class="permission-switch">
                        <input type="checkbox" class="module-toggle">
                        <span class="permission-slider"></span>
                    </label>
                </div>
                <div class="permission-items">
                    ${module.permissions.map(perm => `
                        <div class="permission-item">
                            <label>${perm.replace(/_/g, ' ').toUpperCase()}</label>
                            <label class="permission-switch">
                                <input type="checkbox" class="permission-toggle" data-permission="${perm}">
                                <span class="permission-slider"></span>
                            </label>
                        </div>
                    `).join('')}
                </div>
            </div>
        `).join('');
    }

    setupEventListeners() {
        // Role filter
        document.querySelectorAll('.role-card').forEach(card => {
            card.addEventListener('click', (e) => {
                const role = e.currentTarget.dataset.role;
                this.filterByRole(role);
            });
        });

        // Search users
        const searchInput = document.getElementById('userSearch');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.searchUsers(e.target.value);
            });
        }

        // Status filter
        const statusFilter = document.getElementById('statusFilter');
        if (statusFilter) {
            statusFilter.addEventListener('change', (e) => {
                this.filterByStatus(e.target.value);
            });
        }

        // Add user button
        const addBtn = document.getElementById('addUserBtn');
        if (addBtn) {
            addBtn.addEventListener('click', () => {
                this.showUserForm();
            });
        }

        // User form submission
        const userForm = document.getElementById('userForm');
        if (userForm) {
            userForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.handleUserFormSubmit();
            });
        }

        // Permission toggles
        document.querySelectorAll('.module-toggle').forEach(toggle => {
            toggle.addEventListener('change', (e) => {
                const card = e.target.closest('.permission-card');
                const permissionToggles = card.querySelectorAll('.permission-toggle');
                permissionToggles.forEach(pt => {
                    pt.checked = e.target.checked;
                });
            });
        });

        // Export users
        const exportBtn = document.getElementById('exportUsers');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => {
                this.exportUsers();
            });
        }

        // Load audit log
        this.loadAuditLog();

        // Global search
        window.addEventListener('globalSearch', (e) => {
            if (searchInput) {
                searchInput.value = e.detail.query;
                this.searchUsers(e.detail.query);
            }
        });
    }

    filterByRole(role) {
        this.currentRole = role;
        
        // Update active role card
        document.querySelectorAll('.role-card').forEach(card => {
            card.classList.remove('active');
            if (card.dataset.role === role) {
                card.classList.add('active');
            }
        });

        this.renderUsersTable();
    }

    searchUsers(query) {
        const rows = document.querySelectorAll('#usersTableBody tr');
        query = query.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    }

    filterByStatus(status) {
        const rows = document.querySelectorAll('#usersTableBody tr');
        
        rows.forEach(row => {
            const statusCell = row.querySelector('.user-status');
            if (!statusCell) return;

            const userStatus = statusCell.textContent.toLowerCase();
            if (status === '' || userStatus === status) {
                row.style.display = '';
            } else {
                row.style.display = 'none';
            }
        });
    }

    editUser(userId) {
        const user = this.users.find(u => u.id == userId);
        if (!user) return;

        this.showUserForm(user);
    }

    async resetPassword(userId) {
        if (confirm('Reset password for this user? A temporary password will be generated.')) {
            try {
                const result = await this.resetPasswordAPI(userId);
                if (result.success) {
                    this.showSuccess(`Password reset. Temporary password: ${result.temp_password}`);
                } else {
                    this.showError(result.message);
                }
            } catch (error) {
                console.error('Password reset error:', error);
                this.showError('Failed to reset password');
            }
        }
    }

    async toggleUserStatus(userId) {
        const user = this.users.find(u => u.id == userId);
        if (!user) return;

        const action = user.status === 'active' ? 'deactivate' : 'activate';
        
        if (confirm(`${action.charAt(0).toUpperCase() + action.slice(1)} this user?`)) {
            try {
                const result = await this.toggleUserStatusAPI(userId, action);
                if (result.success) {
                    this.showSuccess(`User ${action}d successfully`);
                    this.loadUsers();
                } else {
                    this.showError(result.message);
                }
            } catch (error) {
                console.error('Status toggle error:', error);
                this.showError('Failed to update user status');
            }
        }
    }

    showUserForm(user = null) {
        const modal = document.getElementById('userModal');
        if (!modal) return;

        const title = modal.querySelector('#modalTitle');
        const form = document.getElementById('userForm');
        
        if (!user) {
            title.textContent = 'Add New User';
            form.reset();
            document.getElementById('userId').value = '';
        } else {
            title.textContent = 'Edit User';
            this.populateUserForm(user);
        }

        modal.classList.add('active');
    }

    populateUserForm(user) {
        document.getElementById('userName').value = user.name;
        document.getElementById('userEmail').value = user.email;
        document.getElementById('userPhone').value = user.phone;
        document.getElementById('userRole').value = user.role;
        document.getElementById('userStatus').value = user.status;
        document.getElementById('userId').value = user.id;

        // Set role selection
        document.querySelectorAll('.role-option-btn').forEach(option => {
            option.classList.remove('selected');
            if (option.dataset.role === user.role) {
                option.classList.add('selected');
            }
        });
    }

    async handleUserFormSubmit() {
        const form = document.getElementById('userForm');
        const formData = new FormData(form);
        
        const userData = {
            name: formData.get('name'),
            email: formData.get('email'),
            phone: formData.get('phone'),
            role: formData.get('role'),
            status: formData.get('status'),
            password: formData.get('password') || undefined,
            confirm_password: formData.get('confirm_password') || undefined
        };

        const userId = formData.get('userId');

        // Validation
        if (!userData.name || !userData.email) {
            this.showError('Name and email are required');
            return;
        }

        if (!userId && !userData.password) {
            this.showError('Password is required for new users');
            return;
        }

        if (userData.password && userData.password !== userData.confirm_password) {
            this.showError('Passwords do not match');
            return;
        }

        try {
            let result;
            if (userId) {
                // Update existing user
                result = await this.updateUserAPI(userId, userData);
            } else {
                // Add new user
                result = await this.addUserAPI(userData);
            }

            if (result.success) {
                this.showSuccess(result.message);
                this.closeUserModal();
                this.loadUsers();
            } else {
                this.showError(result.message);
            }
        } catch (error) {
            console.error('User form error:', error);
            this.showError('Failed to save user');
        }
    }

    async addUserAPI(userData) {
        // Demo implementation - replace with actual API call
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({
                    success: true,
                    message: 'User added successfully'
                });
            }, 1000);
        });
    }

    async updateUserAPI(id, userData) {
        // Demo implementation - replace with actual API call
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({
                    success: true,
                    message: 'User updated successfully'
                });
            }, 1000);
        });
    }

    async resetPasswordAPI(userId) {
        // Demo implementation - replace with actual API call
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({
                    success: true,
                    temp_password: 'Temp123!',
                    message: 'Password reset successfully'
                });
            }, 1000);
        });
    }

    async toggleUserStatusAPI(userId, action) {
        // Demo implementation - replace with actual API call
        return new Promise((resolve) => {
            setTimeout(() => {
                resolve({
                    success: true,
                    message: `User ${action}d successfully`
                });
            }, 1000);
        });
    }

    async loadAuditLog() {
        try {
            const log = await this.fetchAuditLog();
            this.renderAuditLog(log);
        } catch (error) {
            console.error('Error loading audit log:', error);
        }
    }

    async fetchAuditLog() {
        // Demo data - replace with API call
        return [
            {
                id: 1,
                action: 'login',
                user: 'Admin User',
                details: 'Successful login',
                timestamp: '2024-01-15 10:30:15',
                ip: '192.168.1.100'
            },
            {
                id: 2,
                action: 'create',
                user: 'Admin User',
                details: 'Created new product: Coca Cola 500ml',
                timestamp: '2024-01-15 09:45:22',
                ip: '192.168.1.100'
            },
            {
                id: 3,
                action: 'update',
                user: 'Manager John',
                details: 'Updated stock levels',
                timestamp: '2024-01-14 15:30:10',
                ip: '192.168.1.101'
            },
            {
                id: 4,
                action: 'logout',
                user: 'Cashier Alice',
                details: 'User logged out',
                timestamp: '2024-01-14 18:15:45',
                ip: '192.168.1.102'
            },
            {
                id: 5,
                action: 'delete',
                user: 'Admin User',
                details: 'Deleted expired product',
                timestamp: '2024-01-13 11:20:30',
                ip: '192.168.1.100'
            }
        ];
    }

    renderAuditLog(log) {
        const container = document.getElementById('auditLog');
        if (!container) return;

        container.innerHTML = log.map(entry => `
            <div class="log-entry">
                <div class="log-icon ${entry.action}">
                    <i class="fas fa-${this.getAuditIcon(entry.action)}"></i>
                </div>
                <div class="log-details">
                    <div class="log-action">${entry.user}</div>
                    <div class="log-meta">${entry.details}</div>
                </div>
                <div class="log-time">
                    <div>${entry.timestamp}</div>
                    <small>${entry.ip}</small>
                </div>
            </div>
        `).join('');
    }

    getAuditIcon(action) {
        switch(action) {
            case 'login': return 'sign-in-alt';
            case 'logout': return 'sign-out-alt';
            case 'create': return 'plus-circle';
            case 'update': return 'edit';
            case 'delete': return 'trash';
            default: return 'history';
        }
    }

    exportUsers() {
        // Export users to CSV
        const headers = ['Name', 'Email', 'Role', 'Phone', 'Status', 'Last Login'];
        const csvData = [
            headers.join(','),
            ...this.users.map(user => [
                user.name,
                user.email,
                user.role,
                user.phone,
                user.status,
                user.last_login
            ].join(','))
        ].join('\n');

        const blob = new Blob([csvData], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = 'users.csv';
        a.click();
    }

    closeUserModal() {
        const modal = document.getElementById('userModal');
        if (modal) {
            modal.classList.remove('active');
        }
    }

    showSuccess(message) {
        alert(`Success: ${message}`); // Replace with better notification system
    }

    showError(message) {
        alert(`Error: ${message}`); // Replace with better notification system
    }
}

// Initialize users module
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('.users-container')) {
        window.usersModule = new UsersModule();
    }
});