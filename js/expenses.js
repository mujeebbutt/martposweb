class ExpensesModule {
    constructor() {
        console.log("Initializing Expenses Module...");
        
        this.expenses = [];
        this.currentFilters = {};
        this.currentPage = 1;
        this.itemsPerPage = 10;
        this.totalPages = 1;
        this.totalRecords = 0;
        
        // API endpoints - relative to your base path /mart-pos/
        this.apiBase = 'php/api/expenses/';
        this.charts = {};
        
        this.init();
    }

    async init() {
        // Set default dates
        this.setDefaultDates();
        
        // Initialize
        await this.loadExpenses();
        this.setupEventListeners();
        
        // Load Chart.js dynamically
        await this.loadChartJS();
        this.renderCharts();
    }

    setDefaultDates() {
        const today = new Date();
        const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
        
        document.getElementById('dateFrom').value = this.formatDate(firstDay);
        document.getElementById('dateTo').value = this.formatDate(today);
        document.getElementById('expenseDate').value = this.formatDate(today);
    }

    formatDate(date) {
        const year = date.getFullYear();
        const month = String(date.getMonth() + 1).padStart(2, '0');
        const day = String(date.getDate()).padStart(2, '0');
        return `${year}-${month}-${day}`;
    }

    async loadChartJS() {
        if (typeof Chart === 'undefined') {
            return new Promise((resolve, reject) => {
                const script = document.createElement('script');
                script.src = 'https://cdn.jsdelivr.net/npm/chart.js';
                script.onload = resolve;
                script.onerror = reject;
                document.head.appendChild(script);
            });
        }
    }

    async loadExpenses() {
        this.showLoading();
        
        try {
            // Build query string
            const params = new URLSearchParams();
            params.append('page', this.currentPage);
            params.append('limit', this.itemsPerPage);
            
            // Add filters (REMOVED status filter)
            if (this.currentFilters.category) {
                params.append('category', this.currentFilters.category);
            }
            if (this.currentFilters.payment_method) {
                params.append('payment_method', this.currentFilters.payment_method);
            }
            if (this.currentFilters.date_from) {
                params.append('date_from', this.currentFilters.date_from);
            }
            if (this.currentFilters.date_to) {
                params.append('date_to', this.currentFilters.date_to);
            }
            
            const response = await fetch(`${this.apiBase}get_expenses.php?${params}`);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.expenses = data.data || [];
                this.totalRecords = data.total_count || 0;
                this.totalPages = Math.ceil(this.totalRecords / this.itemsPerPage);
                
                this.renderExpensesTable();
                this.updateSummary(data.summary || {});
                this.updatePagination();
                this.updateTableInfo();
            } else {
                throw new Error(data.message || 'Failed to load expenses');
            }
        } catch (error) {
            console.error('Error loading expenses:', error);
            this.showError('Failed to load expenses: ' + error.message);
            
            // Fallback to demo data (WITHOUT status field)
            this.expenses = this.getDemoData();
            this.totalRecords = this.expenses.length;
            this.totalPages = Math.ceil(this.totalRecords / this.itemsPerPage);
            
            this.renderExpensesTable();
            this.updateSummary({ total: 7450.75, monthly: 2450.25, daily_avg: 81.68 });
            this.updatePagination();
            this.updateTableInfo();
        } finally {
            this.hideLoading();
        }
    }

    getDemoData() {
        return [
            {
                id: 1,
                expense_date: '2024-01-15',
                category: 'rent',
                description: 'Monthly store rent payment',
                vendor: 'Property Management Inc.',
                amount: '2000.00',
                payment_method: 'bank_transfer',
                notes: 'Paid via bank transfer',
                user_id: 1,
                created_by: 'admin',
                created_at: '2024-01-15 10:30:00'
            },
            {
                id: 2,
                expense_date: '2024-01-10',
                category: 'salaries',
                description: 'Staff salaries for January',
                vendor: '',
                amount: '5000.00',
                payment_method: 'bank_transfer',
                notes: '',
                user_id: 1,
                created_by: 'admin',
                created_at: '2024-01-10 14:20:00'
            },
            {
                id: 3,
                expense_date: '2024-01-05',
                category: 'utilities',
                description: 'Electricity and water bill',
                vendor: 'City Utilities',
                amount: '450.75',
                payment_method: 'upi',
                notes: 'Due on 25th January',
                user_id: 2,
                created_by: 'manager',
                created_at: '2024-01-05 09:15:00'
            },
            {
                id: 4,
                expense_date: '2024-01-12',
                category: 'supplies',
                description: 'Office and cleaning supplies',
                vendor: 'Supply Co.',
                amount: '320.50',
                payment_method: 'card',
                notes: '',
                user_id: 3,
                created_by: 'cashier1',
                created_at: '2024-01-12 11:45:00'
            },
            {
                id: 5,
                expense_date: '2024-01-08',
                category: 'maintenance',
                description: 'Equipment maintenance',
                vendor: 'Maintenance Services',
                amount: '150.00',
                payment_method: 'cash',
                notes: 'Regular maintenance',
                user_id: 2,
                created_by: 'manager',
                created_at: '2024-01-08 16:30:00'
            }
        ];
    }

    renderExpensesTable() {
        const tbody = document.getElementById('expensesTableBody');
        if (!tbody) return;

        if (this.expenses.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="8" class="text-center"> <!-- Changed from 9 to 8 columns -->
                        <div class="empty-state">
                            <i class="fas fa-receipt fa-3x text-muted"></i>
                            <h5>No expenses found</h5>
                            <p class="text-muted">Try changing your filters or add a new expense</p>
                            <button class="btn btn-primary btn-sm" id="addFirstExpense">
                                <i class="fas fa-plus"></i> Add First Expense
                            </button>
                        </div>
                    </td>
                </tr>
            `;
            
            document.getElementById('addFirstExpense')?.addEventListener('click', () => {
                this.showExpenseForm();
            });
            
            return;
        }

        tbody.innerHTML = this.expenses.map(expense => `
            <tr>
                <td>
                    <div class="date-cell">
                        <span class="date-day">${new Date(expense.expense_date).getDate()}</span>
                        <span class="date-month">${new Date(expense.expense_date).toLocaleString('default', { month: 'short' })}</span>
                    </div>
                </td>
                <td>
                    <span class="badge badge-category badge-${expense.category}">
                        ${this.formatCategory(expense.category)}
                    </span>
                </td>
                <td>
                    <div class="description-cell">
                        <strong>${expense.description}</strong>
                        ${expense.notes ? `<small class="text-muted d-block mt-1">${expense.notes}</small>` : ''}
                    </div>
                </td>
                <td>${expense.vendor || '-'}</td>
                <td class="text-right">
                    <strong class="amount">₹${parseFloat(expense.amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</strong>
                </td>
                <td>
                    <span class="badge badge-payment badge-${expense.payment_method}">
                        ${this.formatPaymentMethod(expense.payment_method)}
                    </span>
                </td>
                <!-- REMOVED STATUS COLUMN -->
                <td>
                    <div class="user-cell">
                        <span class="user-avatar">${expense.created_by?.charAt(0).toUpperCase() || 'U'}</span>
                        <span class="user-name">${expense.created_by || 'Unknown'}</span>
                    </div>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-action btn-view" onclick="window.currentPageModule.viewExpense(${expense.id})" title="View">
                            <i class="fas fa-eye"></i>
                        </button>
                        <button class="btn-action btn-edit" onclick="window.currentPageModule.editExpense(${expense.id})" title="Edit">
                            <i class="fas fa-edit"></i>
                        </button>
                        <button class="btn-action btn-delete" onclick="window.currentPageModule.confirmDelete(${expense.id})" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    formatCategory(category) {
        const categories = {
            'rent': 'Rent',
            'utilities': 'Utilities',
            'salaries': 'Salaries',
            'supplies': 'Supplies',
            'maintenance': 'Maintenance',
            'marketing': 'Marketing',
            'transport': 'Transport',
            'other': 'Other'
        };
        return categories[category] || category;
    }

    formatPaymentMethod(method) {
        const methods = {
            'cash': 'Cash',
            'card': 'Card',
            'bank_transfer': 'Bank Transfer',
            'upi': 'UPI'
        };
        return methods[method] || method;
    }

    updateSummary(summary) {
        const total = summary.total || 0;
        const monthly = summary.monthly || 0;
        const dailyAvg = summary.daily_avg || 0;

        document.getElementById('totalExpenses').textContent = `₹${total.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        document.getElementById('monthlyExpenses').textContent = `₹${monthly.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        document.getElementById('dailyAverage').textContent = `₹${dailyAvg.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
        document.getElementById('totalCount').textContent = this.totalRecords;
    }

    updateTableInfo() {
        const start = ((this.currentPage - 1) * this.itemsPerPage) + 1;
        const end = Math.min(this.currentPage * this.itemsPerPage, this.totalRecords);
        
        document.getElementById('tableInfo').textContent = 
            `Showing ${start} to ${end} of ${this.totalRecords} expenses`;
    }

    updatePagination() {
        const pageNumbers = document.getElementById('pageNumbers');
        const firstBtn = document.getElementById('firstPage');
        const prevBtn = document.getElementById('prevPage');
        const nextBtn = document.getElementById('nextPage');
        const lastBtn = document.getElementById('lastPage');
        const paginationInfo = document.getElementById('paginationInfo');

        // Update buttons state
        firstBtn.disabled = this.currentPage === 1;
        prevBtn.disabled = this.currentPage === 1;
        nextBtn.disabled = this.currentPage === this.totalPages;
        lastBtn.disabled = this.currentPage === this.totalPages;

        // Update pagination info
        paginationInfo.textContent = `Page ${this.currentPage} of ${this.totalPages}`;

        // Generate page numbers
        let pageHtml = '';
        const maxPages = 5;
        let startPage = Math.max(1, this.currentPage - Math.floor(maxPages / 2));
        let endPage = Math.min(this.totalPages, startPage + maxPages - 1);

        if (endPage - startPage + 1 < maxPages) {
            startPage = Math.max(1, endPage - maxPages + 1);
        }

        for (let i = startPage; i <= endPage; i++) {
            pageHtml += `
                <button class="btn-page ${i === this.currentPage ? 'active' : ''}" 
                        onclick="window.currentPageModule.goToPage(${i})">
                    ${i}
                </button>
            `;
        }

        pageNumbers.innerHTML = pageHtml;
    }

    goToPage(page) {
        if (page < 1 || page > this.totalPages) return;
        
        this.currentPage = page;
        this.loadExpenses();
        this.renderCharts();
    }

    async renderCharts() {
        try {
            const response = await fetch(`${this.apiBase}get_expenses.php?charts=1`);
            const data = await response.json();
            
            if (data.success) {
                this.renderMonthlyChart(data.monthly_trend || []);
                this.renderCategoryChart(data.category_breakdown || []);
            }
        } catch (error) {
            console.error('Error loading charts:', error);
            // Use demo chart data
            this.renderMonthlyChart(this.getDemoMonthlyTrend());
            this.renderCategoryChart(this.getDemoCategoryBreakdown());
        }
    }

    getDemoMonthlyTrend() {
        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'];
        return months.map(month => ({
            month: month,
            total: Math.floor(Math.random() * 10000) + 2000
        }));
    }

    getDemoCategoryBreakdown() {
        return [
            { category: 'rent', total: 12000 },
            { category: 'salaries', total: 30000 },
            { category: 'utilities', total: 3000 },
            { category: 'supplies', total: 2000 },
            { category: 'maintenance', total: 1500 },
            { category: 'marketing', total: 5000 },
            { category: 'transport', total: 2500 },
            { category: 'other', total: 1000 }
        ];
    }

    renderMonthlyChart(monthlyData) {
        const ctx = document.getElementById('monthlyExpenseChart');
        if (!ctx) return;

        // Destroy existing chart
        if (this.charts.monthly) {
            this.charts.monthly.destroy();
        }

        const labels = monthlyData.map(item => item.month);
        const data = monthlyData.map(item => item.total);

        this.charts.monthly = new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Monthly Expenses',
                    data: data,
                    borderColor: '#4361ee',
                    backgroundColor: 'rgba(67, 97, 238, 0.1)',
                    borderWidth: 2,
                    fill: true,
                    tension: 0.4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '₹' + value.toLocaleString('en-IN');
                            }
                        }
                    }
                }
            }
        });
    }

    renderCategoryChart(categoryData) {
        const ctx = document.getElementById('categoryChart');
        if (!ctx) return;

        // Destroy existing chart
        if (this.charts.category) {
            this.charts.category.destroy();
        }

        const labels = categoryData.map(item => this.formatCategory(item.category));
        const data = categoryData.map(item => item.total);
        const colors = ['#4361ee', '#4cc9f0', '#7209b7', '#f8961e', '#20c997', '#ef476f', '#ffd166', '#06d6a0'];

        this.charts.category = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors.slice(0, labels.length),
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right'
                    }
                },
                cutout: '70%'
            }
        });
    }

    setupEventListeners() {
        // Add Expense Button
        document.getElementById('addExpenseBtn').addEventListener('click', () => {
            this.showExpenseForm();
        });

        // Export Button
        document.getElementById('exportExpenses').addEventListener('click', () => {
            this.exportExpenses();
        });

        // Refresh Button
        document.getElementById('refreshExpenses').addEventListener('click', () => {
            this.loadExpenses();
            this.renderCharts();
        });

        // Filter buttons
        document.getElementById('applyFilters').addEventListener('click', () => {
            this.applyFilters();
        });

        document.getElementById('clearFilters').addEventListener('click', () => {
            this.clearFilters();
        });

        // Quick period buttons
        document.querySelectorAll('.btn-period').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.handleQuickPeriod(e.target.dataset.period);
            });
        });

        // Search input
        document.getElementById('searchExpenses').addEventListener('input', (e) => {
            this.handleSearch(e.target.value);
        });

        // Pagination buttons
        document.getElementById('firstPage').addEventListener('click', () => {
            this.goToPage(1);
        });

        document.getElementById('prevPage').addEventListener('click', () => {
            this.goToPage(this.currentPage - 1);
        });

        document.getElementById('nextPage').addEventListener('click', () => {
            this.goToPage(this.currentPage + 1);
        });

        document.getElementById('lastPage').addEventListener('click', () => {
            this.goToPage(this.totalPages);
        });

        // Modal close buttons
        document.querySelectorAll('[data-dismiss="modal"]').forEach(btn => {
            btn.addEventListener('click', () => {
                this.closeModal();
            });
        });

        // Expense form submission
        document.getElementById('expenseForm').addEventListener('submit', (e) => {
            e.preventDefault();
            this.handleFormSubmit();
        });

        // Confirm delete
        document.getElementById('confirmDeleteBtn').addEventListener('click', () => {
            this.deleteExpense();
        });

        // Close modals on background click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeModal();
                }
            });
        });

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
            }
            if (e.ctrlKey && e.key === 'n') {
                e.preventDefault();
                this.showExpenseForm();
            }
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('searchExpenses').focus();
            }
        });
    }

    applyFilters() {
        this.currentFilters = {
            category: document.getElementById('categoryFilter').value,
            payment_method: document.getElementById('paymentMethodFilter').value,
            date_from: document.getElementById('dateFrom').value,
            date_to: document.getElementById('dateTo').value
        };
        
        this.currentPage = 1;
        this.loadExpenses();
        this.renderCharts();
    }

    clearFilters() {
        document.getElementById('categoryFilter').value = '';
        document.getElementById('paymentMethodFilter').value = '';
        this.setDefaultDates();
        
        // Reset quick periods
        document.querySelectorAll('.btn-period').forEach(btn => {
            btn.classList.remove('active');
        });
        document.querySelector('.btn-period[data-period="all"]').classList.add('active');
        
        this.currentFilters = {};
        this.currentPage = 1;
        this.loadExpenses();
        this.renderCharts();
    }

    handleQuickPeriod(period) {
        // Update active button
        document.querySelectorAll('.btn-period').forEach(btn => {
            btn.classList.remove('active');
        });
        event.target.classList.add('active');

        const today = new Date();
        let dateFrom, dateTo;

        switch(period) {
            case 'today':
                dateFrom = dateTo = this.formatDate(today);
                break;
            case 'week':
                const firstDayOfWeek = new Date(today.setDate(today.getDate() - today.getDay()));
                dateFrom = this.formatDate(firstDayOfWeek);
                dateTo = this.formatDate(new Date());
                break;
            case 'month':
                const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1);
                dateFrom = this.formatDate(firstDayOfMonth);
                dateTo = this.formatDate(new Date());
                break;
            case 'year':
                const firstDayOfYear = new Date(today.getFullYear(), 0, 1);
                dateFrom = this.formatDate(firstDayOfYear);
                dateTo = this.formatDate(new Date());
                break;
            default: // 'all'
                dateFrom = '';
                dateTo = '';
        }

        if (dateFrom && dateTo) {
            document.getElementById('dateFrom').value = dateFrom;
            document.getElementById('dateTo').value = dateTo;
        } else {
            document.getElementById('dateFrom').value = '';
            document.getElementById('dateTo').value = '';
        }

        this.applyFilters();
    }

    handleSearch(query) {
        const searchTerm = query.toLowerCase().trim();
        if (!searchTerm) {
            // Show all rows
            document.querySelectorAll('#expensesTableBody tr').forEach(row => {
                row.style.display = '';
            });
            return;
        }

        document.querySelectorAll('#expensesTableBody tr').forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(searchTerm) ? '' : 'none';
        });
    }

    showExpenseForm(expenseId = null) {
        const modal = document.getElementById('expenseModal');
        const title = document.getElementById('modalTitle');
        const form = document.getElementById('expenseForm');
        const saveBtn = document.getElementById('saveBtnText');
        
        if (expenseId) {
            // Edit mode
            title.innerHTML = '<i class="fas fa-money-bill-wave"></i> Edit Expense';
            saveBtn.textContent = 'Update Expense';
            this.loadExpenseData(expenseId);
        } else {
            // Add mode
            title.innerHTML = '<i class="fas fa-money-bill-wave"></i> Add New Expense';
            saveBtn.textContent = 'Save Expense';
            form.reset();
            document.getElementById('expenseId').value = '';
            document.getElementById('expenseDate').value = this.formatDate(new Date());
            // REMOVED status field setting
        }
        
        modal.style.display = 'block';
        modal.classList.add('show');
    }

    async loadExpenseData(id) {
        try {
            const response = await fetch(`${this.apiBase}get_expenses.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.data) {
                const expense = data.data;
                const form = document.getElementById('expenseForm');
                
                form.querySelector('[name="id"]').value = expense.id;
                form.querySelector('[name="expense_date"]').value = expense.expense_date;
                form.querySelector('[name="category"]').value = expense.category;
                form.querySelector('[name="description"]').value = expense.description;
                form.querySelector('[name="vendor"]').value = expense.vendor || '';
                form.querySelector('[name="amount"]').value = expense.amount;
                form.querySelector('[name="payment_method"]').value = expense.payment_method;
                // REMOVED status field
                form.querySelector('[name="notes"]').value = expense.notes || '';
            }
        } catch (error) {
            console.error('Error loading expense:', error);
            this.showError('Failed to load expense details');
        }
    }

    async handleFormSubmit() {
        const form = document.getElementById('expenseForm');
        const formData = new FormData(form);
        const expenseData = Object.fromEntries(formData.entries());
        const expenseId = expenseData.id;
        const saveBtn = document.getElementById('saveExpenseBtn');
        const spinner = document.getElementById('saveSpinner');

        // Validate (REMOVED status from validation)
        if (!expenseData.expense_date || !expenseData.amount || !expenseData.description || !expenseData.category) {
            this.showError('Please fill in all required fields');
            return;
        }

        // Show loading state
        saveBtn.disabled = true;
        spinner.classList.remove('d-none');

        try {
            let url;
            
            if (expenseId) {
                // Update existing expense
                url = `${this.apiBase}add_expense.php?action=update`;
            } else {
                // Create new expense
                url = `${this.apiBase}add_expense.php?action=create`;
            }
            
            console.log("Sending to:", url);
            console.log("Data:", expenseData);
            
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams(expenseData)
            });

            const text = await response.text();
            console.log("Raw response:", text);
            
            let data;
            try {
                data = JSON.parse(text);
            } catch (e) {
                console.error("Failed to parse JSON:", e);
                throw new Error('Invalid response from server');
            }
            
            if (data.success) {
                this.showSuccess(data.message || 'Expense saved successfully');
                this.closeModal();
                await this.loadExpenses();
                await this.renderCharts();
            } else {
                throw new Error(data.message || 'Failed to save expense');
            }
        } catch (error) {
            console.error('Error saving expense:', error);
            this.showError('Failed to save expense: ' + error.message);
        } finally {
            saveBtn.disabled = false;
            spinner.classList.add('d-none');
        }
    }

    viewExpense(id) {
        this.showExpenseForm(id);
        // Make form read-only for viewing
        const form = document.getElementById('expenseForm');
        const inputs = form.querySelectorAll('input, select, textarea');
        const submitBtn = document.getElementById('saveExpenseBtn');
        
        inputs.forEach(input => input.disabled = true);
        submitBtn.style.display = 'none';
        
        const modal = document.getElementById('expenseModal');
        modal.querySelector('.modal-title').innerHTML = '<i class="fas fa-eye"></i> View Expense';
    }

    editExpense(id) {
        this.showExpenseForm(id);
    }

    confirmDelete(id) {
        document.getElementById('deleteExpenseId').value = id;
        document.getElementById('deleteModal').style.display = 'block';
        document.getElementById('deleteModal').classList.add('show');
    }

    async deleteExpense() {
        const id = document.getElementById('deleteExpenseId').value;
        const deleteBtn = document.getElementById('confirmDeleteBtn');
        
        deleteBtn.disabled = true;
        deleteBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Deleting...';
        
        try {
            const response = await fetch(`${this.apiBase}add_expense.php?action=delete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: new URLSearchParams({ id: id })
            });

            const data = await response.json();
            
            if (data.success) {
                this.showSuccess(data.message || 'Expense deleted successfully');
                this.closeModal();
                await this.loadExpenses();
                await this.renderCharts();
            } else {
                this.showError(data.message || 'Failed to delete expense');
            }
        } catch (error) {
            console.error('Error deleting expense:', error);
            this.showError('Failed to delete expense');
        } finally {
            deleteBtn.disabled = false;
            deleteBtn.innerHTML = '<i class="fas fa-trash"></i> Delete';
        }
    }

    closeModal() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
            modal.classList.remove('show');
        });
        
        // Re-enable form inputs
        const form = document.getElementById('expenseForm');
        const inputs = form.querySelectorAll('input, select, textarea');
        const submitBtn = document.getElementById('saveExpenseBtn');
        
        inputs.forEach(input => input.disabled = false);
        submitBtn.style.display = 'block';
        
        // Reset delete button
        const deleteBtn = document.getElementById('confirmDeleteBtn');
        deleteBtn.disabled = false;
        deleteBtn.innerHTML = '<i class="fas fa-trash"></i> Delete';
    }

    exportExpenses() {
        // Create CSV content (REMOVED Status from headers)
        const headers = ['Date', 'Category', 'Description', 'Vendor', 'Amount', 'Payment Method', 'Notes'];
        const rows = this.expenses.map(exp => [
            exp.expense_date,
            this.formatCategory(exp.category),
            exp.description,
            exp.vendor || '',
            exp.amount,
            this.formatPaymentMethod(exp.payment_method),
            exp.notes || ''
        ]);

        const csvContent = [
            headers.join(','),
            ...rows.map(row => row.map(cell => `"${cell}"`).join(','))
        ].join('\n');

        // Create and trigger download
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const url = URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.setAttribute('download', `expenses_${new Date().toISOString().split('T')[0]}.csv`);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        this.showSuccess('Expenses exported successfully');
    }

    showLoading() {
        document.getElementById('loadingOverlay').style.display = 'flex';
    }

    hideLoading() {
        document.getElementById('loadingOverlay').style.display = 'none';
    }

    showSuccess(message) {
        if (window.posSystem && window.posSystem.showNotification) {
            window.posSystem.showNotification(message, 'success');
        } else {
            alert('Success: ' + message);
        }
    }

    showError(message) {
        if (window.posSystem && window.posSystem.showNotification) {
            window.posSystem.showNotification(message, 'error');
        } else {
            alert('Error: ' + message);
        }
    }

    cleanup() {
        // Cleanup charts
        if (this.charts.monthly) {
            this.charts.monthly.destroy();
        }
        if (this.charts.category) {
            this.charts.category.destroy();
        }
        
        console.log("Expenses module cleanup complete");
    }
}

// Initialize module when page loads
if (document.getElementById('expensesTableBody')) {
    window.currentPageModule = new ExpensesModule();
}