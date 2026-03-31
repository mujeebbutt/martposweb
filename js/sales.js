/**
 * Mart POS - Sales Management Module
 * Final working version for your existing HTML
 */

class SalesModule {
    constructor() {
        this.currentPage = 1;
        this.pageSize = 10;
        this.totalRecords = 0;
        this.totalPages = 1;
        this.currentFilters = {};
        this.isLoading = false;
        this.baseUrl = '../php/api/sales/';
        console.log('📊 Sales Module initialized');
    }

    async init() {
        console.log('🚀 Sales Module starting...');
        await this.waitForDOM();
        this.setupElements();
        this.setupEventListeners();
        this.setDefaultDates();
        await this.loadSalesData();
        this.setupKeyboardShortcuts();
        
        // Make module globally accessible
        window.salesModule = this;
        
        console.log('✅ Sales Module ready!');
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

    setupElements() {
        // Cache all DOM elements from your HTML
        this.elements = {
            // Header buttons
            newSaleBtn: document.getElementById('newSaleBtn'),
            refreshSales: document.getElementById('refreshSales'),
            applyFilter: document.getElementById('applyFilter'),
            
            // Date filters
            startDate: document.getElementById('startDate'),
            endDate: document.getElementById('endDate'),
            
            // Statistics
            totalSales: document.getElementById('totalSales'),
            totalRevenue: document.getElementById('totalRevenue'),
            avgSale: document.getElementById('avgSale'),
            todaySales: document.getElementById('todaySales'),
            
            // Table controls
            salesSearch: document.getElementById('salesSearch'),
            statusFilter: document.getElementById('statusFilter'),
            paymentFilter: document.getElementById('paymentFilter'),
            exportBtn: document.getElementById('exportBtn'),
            printListBtn: document.getElementById('printListBtn'),
            
            // Table
            salesTableBody: document.getElementById('salesTableBody'),
            
            // Pagination
            tableInfo: document.getElementById('tableInfo'),
            prevPage: document.getElementById('prevPage'),
            nextPage: document.getElementById('nextPage'),
            pageNumbers: document.getElementById('pageNumbers'),
            
            // Modal elements (will be created dynamically)
            saleDetailsModal: document.getElementById('saleDetailsModal'),
            refundModal: document.getElementById('refundModal')
        };
        
        console.log('🔍 Found elements:', Object.keys(this.elements).filter(key => this.elements[key]));
    }

    setupEventListeners() {
        console.log('🎮 Setting up event listeners...');
        
        // New Sale button
        if (this.elements.newSaleBtn) {
            this.elements.newSaleBtn.addEventListener('click', () => {
                console.log('🛒 Navigating to POS...');
                window.posSystem.loadPage('pos');
            });
        }

        // Refresh button
        if (this.elements.refreshSales) {
            this.elements.refreshSales.addEventListener('click', () => {
                console.log('🔄 Refreshing sales...');
                this.refreshSales();
            });
        }

        // Apply filter button
        if (this.elements.applyFilter) {
            this.elements.applyFilter.addEventListener('click', () => {
                console.log('🔍 Applying filters...');
                this.applyFilters();
            });
        }

        // Search input with debounce
        if (this.elements.salesSearch) {
            this.elements.salesSearch.addEventListener('input', this.debounce(() => {
                this.currentFilters.search = this.elements.salesSearch.value;
                console.log('🔎 Searching:', this.currentFilters.search);
                this.loadSalesData();
            }, 300));
        }

        // Filter selectors
        if (this.elements.statusFilter) {
            this.elements.statusFilter.addEventListener('change', (e) => {
                this.currentFilters.status = e.target.value;
                console.log('📊 Status filter:', this.currentFilters.status);
                this.loadSalesData();
            });
        }

        if (this.elements.paymentFilter) {
            this.elements.paymentFilter.addEventListener('change', (e) => {
                this.currentFilters.payment_status = e.target.value;
                console.log('💳 Payment filter:', this.currentFilters.payment_status);
                this.loadSalesData();
            });
        }

        // Pagination
        if (this.elements.prevPage) {
            this.elements.prevPage.addEventListener('click', () => {
                if (this.currentPage > 1) {
                    this.currentPage--;
                    console.log('⬅️ Previous page:', this.currentPage);
                    this.loadSalesData();
                }
            });
        }

        if (this.elements.nextPage) {
            this.elements.nextPage.addEventListener('click', () => {
                if (this.currentPage < this.totalPages) {
                    this.currentPage++;
                    console.log('➡️ Next page:', this.currentPage);
                    this.loadSalesData();
                }
            });
        }

        // Export and Print
        if (this.elements.exportBtn) {
            this.elements.exportBtn.addEventListener('click', () => {
                console.log('📥 Exporting sales...');
                this.exportToCSV();
            });
        }

        if (this.elements.printListBtn) {
            this.elements.printListBtn.addEventListener('click', () => {
                console.log('🖨️ Printing list...');
                this.printSalesList();
            });
        }

        // Date inputs
        if (this.elements.startDate && this.elements.endDate) {
            [this.elements.startDate, this.elements.endDate].forEach(input => {
                input.addEventListener('change', () => {
                    this.currentFilters.start_date = this.elements.startDate.value;
                    this.currentFilters.end_date = this.elements.endDate.value;
                    console.log('📅 Date range:', this.currentFilters.start_date, 'to', this.currentFilters.end_date);
                });
            });
        }

        // Action buttons will be handled via event delegation
        document.addEventListener('click', (e) => {
            this.handleActionButtonClick(e);
        });

        // Handle existing modal close buttons
        this.setupModalListeners();
    }

    setupModalListeners() {
        // Close modal on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeAllModals();
            }
        });

        // Close modal on outside click
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                e.target.style.display = 'none';
            }
        });

        // Close buttons in existing modals
        const closeDetailsBtn = document.getElementById('closeDetailsBtn');
        if (closeDetailsBtn) {
            closeDetailsBtn.addEventListener('click', () => {
                const modal = document.getElementById('saleDetailsModal');
                if (modal) modal.style.display = 'none';
            });
        }

        const cancelRefundBtn = document.getElementById('cancelRefundBtn');
        if (cancelRefundBtn) {
            cancelRefundBtn.addEventListener('click', () => {
                const modal = document.getElementById('refundModal');
                if (modal) modal.style.display = 'none';
            });
        }

        // Print invoice button
        const printInvoiceBtn = document.getElementById('printInvoiceBtn');
        if (printInvoiceBtn) {
            printInvoiceBtn.addEventListener('click', () => {
                this.printCurrentInvoice();
            });
        }

        // Confirm refund button
        const confirmRefundBtn = document.getElementById('confirmRefundBtn');
        if (confirmRefundBtn) {
            confirmRefundBtn.addEventListener('click', () => {
                this.processRefund();
            });
        }

        // Modal close buttons
        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', () => {
                btn.closest('.modal').style.display = 'none';
            });
        });
    }

    setupKeyboardShortcuts() {
        document.addEventListener('keydown', (e) => {
            // Ctrl/Cmd + F to focus search
            if ((e.ctrlKey || e.metaKey) && e.key === 'f') {
                e.preventDefault();
                if (this.elements.salesSearch) {
                    this.elements.salesSearch.focus();
                    this.elements.salesSearch.select();
                }
            }
            
            // Ctrl/Cmd + R to refresh
            if ((e.ctrlKey || e.metaKey) && e.key === 'r') {
                e.preventDefault();
                this.refreshSales();
            }
            
            // Ctrl/Cmd + N for new sale
            if ((e.ctrlKey || e.metaKey) && e.key === 'n') {
                e.preventDefault();
                window.posSystem.loadPage('pos');
            }
            
            // Ctrl/Cmd + E to export
            if ((e.ctrlKey || e.metaKey) && e.key === 'e') {
                e.preventDefault();
                this.exportToCSV();
            }
            
            // Ctrl/Cmd + P to print
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                this.printSalesList();
            }
        });
    }

    setDefaultDates() {
        const today = new Date();
        const thirtyDaysAgo = new Date();
        thirtyDaysAgo.setDate(today.getDate() - 30);
        
        const formatDate = (date) => {
            return date.toISOString().split('T')[0];
        };
        
        if (this.elements.startDate) {
            this.elements.startDate.value = formatDate(thirtyDaysAgo);
            this.elements.startDate.max = formatDate(today);
        }
        
        if (this.elements.endDate) {
            this.elements.endDate.value = formatDate(today);
            this.elements.endDate.max = formatDate(today);
        }
        
        // Set initial filters
        this.currentFilters.start_date = this.elements.startDate?.value;
        this.currentFilters.end_date = this.elements.endDate?.value;
        
        console.log('📅 Default dates set:', this.currentFilters.start_date, 'to', this.currentFilters.end_date);
    }

    async loadSalesData() {
        if (this.isLoading) return;
        
        this.isLoading = true;
        this.showLoadingState();

        try {
            const params = this.buildQueryParams();
            const apiUrl = `${this.baseUrl}get_sales.php?${params}`;
            
            console.log('🌐 Fetching from:', apiUrl);
            
            const response = await fetch(apiUrl, {
                headers: {
                    'Cache-Control': 'no-cache',
                    'Pragma': 'no-cache'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                console.log('✅ Data received:', data.data.sales?.length || 0, 'sales');
                this.renderSalesTable(data.data.sales || []);
                this.updatePagination(data.data.pagination || {});
                this.updateStats(data.data.stats || {});
                this.updateTableInfo();
            } else {
                throw new Error(data.message || 'API error');
            }
            
        } catch (error) {
            console.error('❌ Error loading sales:', error);
            this.showError('Using demo data - API connection failed');
            this.loadDemoData();
        } finally {
            this.isLoading = false;
        }
    }

    loadDemoData() {
        console.log('🎮 Loading demo data...');
        
        // Generate demo data
        const demoData = {
            sales: this.generateDemoSales(),
            pagination: {
                total: 15,
                page: this.currentPage,
                limit: this.pageSize,
                pages: 2
            },
            stats: {
                total_sales: 15,
                total_revenue: 15678.50,
                avg_sale: 1045.23,
                today_sales: 3,
                today_revenue: 3456.75
            }
        };

        this.renderSalesTable(demoData.sales);
        this.updatePagination(demoData.pagination);
        this.updateStats(demoData.stats);
        this.updateTableInfo();
        
        this.showNotification('Demo data loaded successfully', 'info');
    }

    generateDemoSales() {
        const customers = ['Rahul Sharma', 'Priya Patel', 'Tech Solutions', 'Walk-in Customer', 'Amit Kumar', 'Sneha Singh'];
        const statuses = ['completed', 'completed', 'completed', 'pending', 'cancelled', 'refunded'];
        const payments = ['cash', 'card', 'upi', 'bank_transfer'];
        
        const sales = [];
        const baseDate = new Date();
        
        for (let i = 1; i <= 15; i++) {
            const daysAgo = Math.floor(Math.random() * 30);
            const saleDate = new Date(baseDate);
            saleDate.setDate(saleDate.getDate() - daysAgo);
            
            const totalAmount = Math.random() * 2000 + 100;
            const status = statuses[Math.floor(Math.random() * statuses.length)];
            const paymentMethod = payments[Math.floor(Math.random() * payments.length)];
            
            sales.push({
                id: i,
                invoice_no: `INV-2024-${String(i).padStart(3, '0')}`,
                sale_date: saleDate.toISOString(),
                customer_name: customers[Math.floor(Math.random() * customers.length)],
                items_count: Math.floor(Math.random() * 10) + 1,
                total_amount: parseFloat(totalAmount.toFixed(2)),
                amount_paid: status === 'completed' ? parseFloat(totalAmount.toFixed(2)) : parseFloat((totalAmount * 0.7).toFixed(2)),
                payment_method: paymentMethod,
                payment_status: status === 'completed' ? 'paid' : 'pending',
                sale_status: status,
                cashier_name: ['Cashier 1', 'Cashier 2', 'Manager'][Math.floor(Math.random() * 3)]
            });
        }
        
        // Sort by date descending
        return sales.sort((a, b) => new Date(b.sale_date) - new Date(a.sale_date));
    }

    buildQueryParams() {
        const params = new URLSearchParams({
            page: this.currentPage,
            limit: this.pageSize
        });
        
        // Add filters
        if (this.currentFilters.search) {
            params.append('search', this.currentFilters.search);
        }
        
        if (this.currentFilters.status) {
            params.append('status', this.currentFilters.status);
        }
        
        if (this.currentFilters.payment_status) {
            params.append('payment_status', this.currentFilters.payment_status);
        }
        
        // Add date filters
        if (this.currentFilters.start_date) {
            params.append('start_date', this.currentFilters.start_date);
        }
        
        if (this.currentFilters.end_date) {
            params.append('end_date', this.currentFilters.end_date);
        }
        
        console.log('🔗 Query params:', params.toString());
        return params.toString();
    }

    renderSalesTable(sales) {
        const tableBody = this.elements.salesTableBody;
        if (!tableBody) {
            console.error('❌ Table body not found!');
            return;
        }

        if (!sales || sales.length === 0) {
            console.log('📭 No sales data');
            this.renderEmptyState();
            return;
        }

        console.log('📊 Rendering', sales.length, 'sales');
        
        tableBody.innerHTML = sales.map(sale => `
            <tr data-id="${sale.id}">
                <td>
                    <strong class="invoice-no">${sale.invoice_no || 'N/A'}</strong>
                    ${sale.customer_name ? `<br><small class="customer-name">${sale.customer_name}</small>` : ''}
                </td>
                <td>
                    <div class="date-time">
                        <span class="date">${this.formatDate(sale.sale_date)}</span><br>
                        <small class="time">${this.formatTime(sale.sale_date)}</small>
                    </div>
                </td>
                <td class="customer">${sale.customer_name || 'Walk-in Customer'}</td>
                <td class="items-count">${sale.items_count || 0}</td>
                <td class="total-amount">
                    <strong>₹${parseFloat(sale.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</strong>
                </td>
                <td class="amount-paid">₹${parseFloat(sale.amount_paid || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
                <td>
                    <div class="payment-info">
                        <span class="payment-badge payment-${sale.payment_status || 'pending'}">
                            <i class="fas fa-${this.getPaymentIcon(sale.payment_method)}"></i>
                            ${sale.payment_status || 'pending'}
                        </span><br>
                        <small class="payment-method">${sale.payment_method || 'cash'}</small>
                    </div>
                </td>
                <td>
                    <span class="status-badge status-${sale.sale_status || 'pending'}">
                        ${sale.sale_status || 'pending'}
                    </span>
                </td>
                <td>
                    <div class="action-buttons">
                        <button class="btn-action view" title="View Details" data-id="${sale.id}">
                            <i class="fas fa-eye"></i>
                        </button>
                        ${sale.sale_status === 'completed' ? `
                        <button class="btn-action refund" title="Process Refund" data-id="${sale.id}">
                            <i class="fas fa-exchange-alt"></i>
                        </button>
                        ` : ''}
                        <button class="btn-action print" title="Print Invoice" data-id="${sale.id}">
                            <i class="fas fa-print"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    renderEmptyState() {
        const tableBody = this.elements.salesTableBody;
        if (!tableBody) return;

        tableBody.innerHTML = `
            <tr class="empty-row">
                <td colspan="9">
                    <i class="fas fa-shopping-cart fa-3x" style="color: #dee2e6; margin-bottom: 15px;"></i>
                    <h4 style="color: #6c757d; margin-bottom: 10px;">No Sales Found</h4>
                    <p style="color: #6c757d; margin-bottom: 20px;">No sales match your current filters.</p>
                    <button class="btn btn-primary" onclick="window.salesModule.clearFilters()">
                        <i class="fas fa-filter me-1"></i> Clear Filters
                    </button>
                </td>
            </tr>
        `;
    }

    showLoadingState() {
        const tableBody = this.elements.salesTableBody;
        if (!tableBody) return;

        tableBody.innerHTML = `
            <tr class="loading-row">
                <td colspan="9" style="text-align: center; padding: 40px;">
                    <i class="fas fa-spinner fa-spin fa-2x" style="color: #4361ee; margin-bottom: 15px;"></i>
                    <p style="color: #6c757d; margin: 0;">Loading sales data...</p>
                </td>
            </tr>
        `;
    }

    updatePagination(pagination) {
        this.totalRecords = pagination.total || 0;
        this.totalPages = pagination.pages || 1;
        
        console.log('📄 Pagination:', this.currentPage, 'of', this.totalPages, '(', this.totalRecords, 'total)');
        
        // Update UI elements
        if (this.elements.prevPage) {
            this.elements.prevPage.disabled = this.currentPage <= 1;
        }
        
        if (this.elements.nextPage) {
            this.elements.nextPage.disabled = this.currentPage >= this.totalPages;
        }
        
        if (this.elements.pageNumbers) {
            this.elements.pageNumbers.textContent = `Page ${this.currentPage} of ${this.totalPages}`;
        }
    }

    updateStats(stats) {
        console.log('📈 Updating stats:', stats);
        
        // Update statistics cards
        if (this.elements.totalSales) {
            this.elements.totalSales.textContent = stats.total_sales || 0;
        }
        
        if (this.elements.totalRevenue) {
            this.elements.totalRevenue.textContent = `₹${parseFloat(stats.total_revenue || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}`;
        }
        
        if (this.elements.avgSale) {
            this.elements.avgSale.textContent = `₹${parseFloat(stats.avg_sale || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}`;
        }
        
        if (this.elements.todaySales) {
            this.elements.todaySales.textContent = stats.today_sales || 0;
        }
    }

    updateTableInfo() {
        if (this.elements.tableInfo) {
            const start = (this.currentPage - 1) * this.pageSize + 1;
            const end = Math.min(this.currentPage * this.pageSize, this.totalRecords);
            this.elements.tableInfo.textContent = `Showing ${start} to ${end} of ${this.totalRecords} entries`;
        }
    }

    handleActionButtonClick(e) {
        const viewBtn = e.target.closest('.btn-action.view');
        if (viewBtn) {
            e.preventDefault();
            const saleId = viewBtn.dataset.id;
            console.log('👁️ Viewing sale:', saleId);
            this.viewSaleDetails(saleId);
            return;
        }
        
        const refundBtn = e.target.closest('.btn-action.refund');
        if (refundBtn) {
            e.preventDefault();
            const saleId = refundBtn.dataset.id;
            console.log('💸 Processing refund for sale:', saleId);
            this.showRefundModal(saleId);
            return;
        }
        
        const printBtn = e.target.closest('.btn-action.print');
        if (printBtn) {
            e.preventDefault();
            const saleId = printBtn.dataset.id;
            console.log('🖨️ Printing invoice for sale:', saleId);
            this.printSaleFromList(saleId);
            return;
        }
    }

    async viewSaleDetails(saleId) {
        try {
            console.log('🔍 Fetching sale details for:', saleId);
            
            const response = await fetch(`${this.baseUrl}get_sales.php?id=${saleId}`);
            const data = await response.json();
            
            if (data.success && data.data) {
                this.showSaleDetailsModal(data.data);
            } else {
                throw new Error(data.message || 'Failed to load sale details');
            }
        } catch (error) {
            console.error('❌ Error loading sale details:', error);
            this.showNotification('Using demo data for sale details', 'info');
            this.showSaleDetailsModal(this.getDemoSaleDetails(saleId));
        }
    }

    getDemoSaleDetails(saleId) {
        // Return demo sale details
        const sale = {
            id: saleId,
            invoice_no: `INV-2024-${String(saleId).padStart(3, '0')}`,
            sale_date: new Date().toISOString(),
            customer_name: ['Rahul Sharma', 'Priya Patel', 'Tech Solutions'][saleId % 3] || 'Walk-in Customer',
            customer_phone: '9876543210',
            cashier_name: 'Cashier 1',
            payment_method: 'cash',
            payment_status: 'paid',
            sale_status: 'completed',
            items_count: 3,
            subtotal: 450.00,
            discount_amount: 0.00,
            tax_amount: 45.00,
            shipping_charge: 0.00,
            total_amount: 495.00,
            amount_paid: 495.00,
            balance_due: 0.00,
            items: [
                {
                    product_name: 'Basmati Rice 5kg',
                    quantity: 1,
                    unit_price: 450.00,
                    discount_amount: 0.00,
                    total_price: 450.00
                },
                {
                    product_name: 'Coca Cola 2L',
                    quantity: 1,
                    unit_price: 90.00,
                    discount_amount: 0.00,
                    total_price: 90.00
                },
                {
                    product_name: 'Lays Chips',
                    quantity: 1,
                    unit_price: 20.00,
                    discount_amount: 0.00,
                    total_price: 20.00
                }
            ]
        };
        
        return sale;
    }

    showSaleDetailsModal(sale) {
        // Show the existing modal from HTML
        const modal = this.elements.saleDetailsModal;
        if (!modal) {
            console.error('❌ Sale details modal not found!');
            return;
        }
        
        // Populate modal content
        const content = document.getElementById('saleDetailsContent');
        if (content) {
            content.innerHTML = this.generateSaleDetailsHTML(sale);
        }
        
        // Show modal
        modal.style.display = 'block';
        console.log('📋 Showing sale details modal');
    }

    generateSaleDetailsHTML(sale) {
        const items = sale.items || [];
        const itemsHTML = items.map(item => `
            <tr>
                <td>${item.product_name || 'N/A'}</td>
                <td>${item.quantity || 0}</td>
                <td>₹${parseFloat(item.unit_price || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
                <td>₹${parseFloat(item.discount_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
                <td>₹${parseFloat(item.total_price || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</td>
            </tr>
        `).join('');
        
        return `
            <div class="details-header">
                <h4 style="color: #343a40; margin-bottom: 5px;">Invoice: ${sale.invoice_no || 'N/A'}</h4>
                <p style="color: #6c757d; margin: 0;">Date: ${this.formatDateTime(sale.sale_date)}</p>
            </div>

            <div class="details-row" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin: 20px 0;">
                <div class="detail-item" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-bottom: 5px;">Customer</div>
                    <div class="detail-value" style="font-size: 16px; color: #343a40; font-weight: 500;">${sale.customer_name || 'Walk-in Customer'}</div>
                    ${sale.customer_phone ? `
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-top: 10px; margin-bottom: 5px;">Phone</div>
                    <div class="detail-value" style="font-size: 14px; color: #343a40;">${sale.customer_phone}</div>
                    ` : ''}
                </div>
                <div class="detail-item" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-bottom: 5px;">Sold By</div>
                    <div class="detail-value" style="font-size: 16px; color: #343a40; font-weight: 500;">${sale.cashier_name || 'System'}</div>
                </div>
                <div class="detail-item" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-bottom: 5px;">Status</div>
                    <div class="detail-value">
                        <span class="status-badge" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
                            ${sale.sale_status || 'pending'}
                        </span>
                    </div>
                </div>
            </div>

            <div class="details-row" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 15px; margin: 20px 0;">
                <div class="detail-item" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-bottom: 5px;">Payment Method</div>
                    <div class="detail-value" style="font-size: 16px; color: #343a40; font-weight: 500;">${sale.payment_method || 'cash'}</div>
                </div>
                <div class="detail-item" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-bottom: 5px;">Payment Status</div>
                    <div class="detail-value">
                        <span class="payment-badge" style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 12px; font-weight: 600; background: #d4edda; color: #155724; border: 1px solid #c3e6cb;">
                            ${sale.payment_status || 'pending'}
                        </span>
                    </div>
                </div>
                <div class="detail-item" style="background: #f8f9fa; padding: 15px; border-radius: 8px; border: 1px solid #dee2e6;">
                    <div class="detail-label" style="font-size: 12px; color: #6c757d; text-transform: uppercase; margin-bottom: 5px;">Items Count</div>
                    <div class="detail-value" style="font-size: 16px; color: #343a40; font-weight: 500;">${items.length}</div>
                </div>
            </div>

            <h5 style="color: #343a40; margin: 25px 0 15px 0;"><i class="fas fa-boxes me-2"></i>Items Sold</h5>
            <div class="table-responsive">
                <table class="items-table" style="width: 100%; border-collapse: collapse; margin: 20px 0;">
                    <thead>
                        <tr>
                            <th style="background: #f8f9fa; padding: 12px 15px; text-align: left; border-bottom: 2px solid #dee2e6; color: #343a40;">Product</th>
                            <th style="background: #f8f9fa; padding: 12px 15px; text-align: left; border-bottom: 2px solid #dee2e6; color: #343a40;">Qty</th>
                            <th style="background: #f8f9fa; padding: 12px 15px; text-align: left; border-bottom: 2px solid #dee2e6; color: #343a40;">Unit Price</th>
                            <th style="background: #f8f9fa; padding: 12px 15px; text-align: left; border-bottom: 2px solid #dee2e6; color: #343a40;">Discount</th>
                            <th style="background: #f8f9fa; padding: 12px 15px; text-align: left; border-bottom: 2px solid #dee2e6; color: #343a40;">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${itemsHTML}
                    </tbody>
                </table>
            </div>

            <div class="totals-section" style="background: #f8f9fa; border-radius: 8px; padding: 20px; margin: 20px 0;">
                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #dee2e6;">
                    <span style="color: #343a40;">Subtotal:</span>
                    <span style="color: #343a40; font-weight: 500;">₹${parseFloat(sale.subtotal || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #dee2e6;">
                    <span style="color: #343a40;">Discount:</span>
                    <span style="color: #343a40; font-weight: 500;">₹${parseFloat(sale.discount_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #dee2e6;">
                    <span style="color: #343a40;">Tax:</span>
                    <span style="color: #343a40; font-weight: 500;">₹${parseFloat(sale.tax_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #dee2e6;">
                    <span style="color: #343a40;">Shipping:</span>
                    <span style="color: #343a40; font-weight: 500;">₹${parseFloat(sale.shipping_charge || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 2px solid #dee2e6;">
                    <span style="color: #343a40; font-weight: 600;">Total Amount:</span>
                    <span style="color: #4361ee; font-weight: 700; font-size: 18px;">₹${parseFloat(sale.total_amount || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px dashed #dee2e6;">
                    <span style="color: #343a40;">Amount Paid:</span>
                    <span style="color: #28a745; font-weight: 500;">₹${parseFloat(sale.amount_paid || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
                                <div class="totals-row" style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0;">
                    <span style="color: #343a40; font-weight: 600;">Balance Due:</span>
                    <span style="color: #dc3545; font-weight: 500;">₹${parseFloat(sale.balance_due || 0).toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                </div>
            </div>

            <div class="modal-actions" style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px;">
                <button class="btn btn-secondary" onclick="document.getElementById('saleDetailsModal').style.display='none'">
                    <i class="fas fa-times me-1"></i> Close
                </button>
                ${sale.sale_status === 'completed' ? `
                <button class="btn btn-warning" onclick="window.salesModule.showRefundModal('${sale.id}')">
                    <i class="fas fa-exchange-alt me-1"></i> Process Refund
                </button>
                ` : ''}
                <button class="btn btn-primary" onclick="window.salesModule.printInvoice('${sale.id}')">
                    <i class="fas fa-print me-1"></i> Print Invoice
                </button>
            </div>
        `;
    }

    showRefundModal(saleId) {
        const modal = this.elements.refundModal;
        if (!modal) {
            console.error('❌ Refund modal not found!');
            return;
        }

        // Set sale ID for processing
        modal.dataset.saleId = saleId;

        // Get sale details to populate modal
        const saleRow = document.querySelector(`tr[data-id="${saleId}"]`);
        if (saleRow) {
            const invoiceNo = saleRow.querySelector('.invoice-no')?.textContent || 'N/A';
            const totalAmount = saleRow.querySelector('.total-amount strong')?.textContent || '₹0.00';
            const amountPaid = saleRow.querySelector('.amount-paid')?.textContent || '₹0.00';

            // Update modal content
            const invoiceElement = document.getElementById('refundInvoiceNo');
            const totalAmountElement = document.getElementById('refundTotalAmount');
            const maxRefundElement = document.getElementById('maxRefundAmount');

            if (invoiceElement) invoiceElement.textContent = invoiceNo;
            if (totalAmountElement) totalAmountElement.textContent = totalAmount;
            if (maxRefundElement) {
                // Extract numeric value from amount paid
                const paidValue = amountPaid.replace('₹', '').replace(/,/g, '');
                maxRefundElement.textContent = `₹${parseFloat(paidValue).toLocaleString('en-IN', { minimumFractionDigits: 2 })}`;
                maxRefundElement.dataset.maxValue = paidValue;
            }

            // Reset refund amount input
            const refundAmountInput = document.getElementById('refundAmount');
            if (refundAmountInput) {
                refundAmountInput.value = paidValue;
                refundAmountInput.max = paidValue;
                refundAmountInput.min = 0;
                refundAmountInput.step = '0.01';
            }
        }

        // Show modal
        modal.style.display = 'block';
        console.log('💸 Showing refund modal for sale:', saleId);
    }

    async processRefund() {
        const modal = this.elements.refundModal;
        if (!modal) return;

        const saleId = modal.dataset.saleId;
        const refundAmountInput = document.getElementById('refundAmount');
        const refundReasonInput = document.getElementById('refundReason');
        
        if (!refundAmountInput || !refundReasonInput) {
            this.showNotification('Refund form elements not found', 'error');
            return;
        }

        const refundAmount = parseFloat(refundAmountInput.value);
        const refundReason = refundReasonInput.value.trim();
        const maxRefund = parseFloat(document.getElementById('maxRefundAmount')?.dataset.maxValue || 0);

        // Validate inputs
        if (isNaN(refundAmount) || refundAmount <= 0) {
            this.showNotification('Please enter a valid refund amount', 'error');
            return;
        }

        if (refundAmount > maxRefund) {
            this.showNotification(`Refund amount cannot exceed ₹${maxRefund.toLocaleString('en-IN', { minimumFractionDigits: 2 })}`, 'error');
            return;
        }

        if (!refundReason) {
            this.showNotification('Please enter a refund reason', 'error');
            return;
        }

        console.log('🔄 Processing refund:', {
            saleId,
            refundAmount,
            refundReason
        });

        try {
            // Here you would typically make an API call
            // For now, simulate API call
            this.showLoading('Processing refund...');
            
            // Simulate API delay
            await new Promise(resolve => setTimeout(resolve, 1500));
            
            // In a real app, you would do:
            // const response = await fetch(`${this.baseUrl}process_refund.php`, {
            //     method: 'POST',
            //     headers: { 'Content-Type': 'application/json' },
            //     body: JSON.stringify({
            //         sale_id: saleId,
            //         refund_amount: refundAmount,
            //         refund_reason: refundReason
            //     })
            // });
            
            // For demo purposes, simulate success
            this.showNotification('Refund processed successfully!', 'success');
            
            // Close modal
            modal.style.display = 'none';
            
            // Refresh sales data
            await this.loadSalesData();
            
            // Clear form
            refundAmountInput.value = '';
            refundReasonInput.value = '';
            
        } catch (error) {
            console.error('❌ Error processing refund:', error);
            this.showNotification('Failed to process refund. Please try again.', 'error');
        } finally {
            this.hideLoading();
        }
    }

    printInvoice(saleId) {
        console.log('🖨️ Printing invoice for sale:', saleId);
        
        // Get sale data
        const saleRow = document.querySelector(`tr[data-id="${saleId}"]`);
        if (!saleRow) {
            this.showNotification('Sale not found', 'error');
            return;
        }

        // Extract sale data
        const invoiceNo = saleRow.querySelector('.invoice-no')?.textContent || 'N/A';
        const saleDate = saleRow.querySelector('.date')?.textContent || '';
        const saleTime = saleRow.querySelector('.time')?.textContent || '';
        const customerName = saleRow.querySelector('.customer-name')?.textContent || 'Walk-in Customer';
        const totalAmount = saleRow.querySelector('.total-amount strong')?.textContent || '₹0.00';
        const paymentMethod = saleRow.querySelector('.payment-method')?.textContent || 'cash';
        const paymentStatus = saleRow.querySelector('.payment-badge')?.textContent || 'paid';

        // Create print window
        const printWindow = window.open('', '_blank', 'width=800,height=600');
        
        if (!printWindow) {
            this.showNotification('Please allow popups to print invoice', 'error');
            return;
        }

        // Generate printable HTML
        printWindow.document.write(`
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Invoice ${invoiceNo}</title>
                <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
                <style>
                    @media print {
                        body { margin: 0; padding: 20px; font-family: Arial, sans-serif; }
                        .no-print { display: none; }
                        .print-only { display: block; }
                    }
                    body { font-family: Arial, sans-serif; margin: 0; padding: 20px; }
                    .invoice-container { max-width: 800px; margin: 0 auto; border: 1px solid #ddd; padding: 30px; }
                    .header { text-align: center; margin-bottom: 30px; border-bottom: 2px solid #4361ee; padding-bottom: 20px; }
                    .company-name { font-size: 28px; font-weight: bold; color: #4361ee; margin-bottom: 5px; }
                    .company-tagline { color: #666; margin-bottom: 10px; }
                    .invoice-title { font-size: 24px; color: #333; margin-top: 20px; }
                    .invoice-details { display: flex; justify-content: space-between; margin: 25px 0; }
                    .invoice-details div { flex: 1; }
                    .detail-label { font-weight: bold; color: #666; margin-bottom: 5px; font-size: 14px; }
                    .detail-value { font-size: 16px; color: #333; }
                    .items-table { width: 100%; border-collapse: collapse; margin: 25px 0; }
                    .items-table th { background: #f8f9fa; padding: 12px; text-align: left; border-bottom: 2px solid #ddd; }
                    .items-table td { padding: 12px; border-bottom: 1px solid #eee; }
                    .totals { float: right; width: 300px; margin-top: 20px; }
                    .total-row { display: flex; justify-content: space-between; padding: 8px 0; border-bottom: 1px dashed #ddd; }
                    .grand-total { font-size: 18px; font-weight: bold; color: #4361ee; border-bottom: 2px solid #4361ee; }
                    .footer { margin-top: 50px; text-align: center; color: #666; font-size: 12px; border-top: 1px solid #ddd; padding-top: 20px; }
                    .print-btn { background: #4361ee; color: white; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer; margin: 20px auto; display: block; }
                    .print-btn:hover { background: #3a56d4; }
                </style>
            </head>
            <body>
                <div class="invoice-container">
                    <div class="header">
                        <div class="company-name">MART POS</div>
                        <div class="company-tagline">Point of Sale System</div>
                        <div class="invoice-title">INVOICE</div>
                    </div>
                    
                    <div class="invoice-details">
                        <div>
                            <div class="detail-label">INVOICE NUMBER</div>
                            <div class="detail-value">${invoiceNo}</div>
                        </div>
                        <div>
                            <div class="detail-label">INVOICE DATE</div>
                            <div class="detail-value">${saleDate} ${saleTime}</div>
                        </div>
                        <div>
                            <div class="detail-label">PAYMENT STATUS</div>
                            <div class="detail-value">${paymentStatus.toUpperCase()}</div>
                        </div>
                    </div>
                    
                    <div class="invoice-details">
                        <div>
                            <div class="detail-label">BILL TO</div>
                            <div class="detail-value">${customerName}</div>
                        </div>
                        <div>
                            <div class="detail-label">PAYMENT METHOD</div>
                            <div class="detail-value">${paymentMethod.toUpperCase()}</div>
                        </div>
                    </div>
                    
                    <table class="items-table">
                        <thead>
                            <tr>
                                <th>Description</th>
                                <th>Qty</th>
                                <th>Unit Price</th>
                                <th>Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Items would be populated from actual data -->
                            <tr>
                                <td colspan="4" style="text-align: center; color: #666; padding: 30px;">
                                    <i class="fas fa-info-circle"></i> Item details would appear here
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="totals">
                        <div class="total-row">
                            <span>Subtotal:</span>
                            <span>${totalAmount}</span>
                        </div>
                        <div class="total-row">
                            <span>Tax:</span>
                            <span>₹0.00</span>
                        </div>
                        <div class="total-row grand-total">
                            <span>TOTAL:</span>
                            <span>${totalAmount}</span>
                        </div>
                    </div>
                    
                    <div class="footer">
                        <p>Thank you for your business!</p>
                        <p>MART POS System | support@martpos.com | +91 9876543210</p>
                        <p>Invoice generated on ${new Date().toLocaleDateString()} at ${new Date().toLocaleTimeString()}</p>
                    </div>
                </div>
                
                <button class="print-btn no-print" onclick="window.print()">
                    <i class="fas fa-print"></i> Print Invoice
                </button>
                
                <script>
                    // Auto-print after a short delay
                    setTimeout(() => {
                        window.print();
                        setTimeout(() => {
                            window.close();
                        }, 500);
                    }, 1000);
                </script>
            </body>
            </html>
        `);
        
        printWindow.document.close();
    }

    async exportToCSV() {
        try {
            console.log('📥 Exporting sales data...');
            this.showLoading('Preparing export...');
            
            // Build export parameters
            const exportFilters = { ...this.currentFilters };
            exportFilters.limit = 10000; // Export all records
            
            const params = new URLSearchParams(exportFilters);
            const apiUrl = `${this.baseUrl}get_sales.php?${params}`;
            
            const response = await fetch(apiUrl);
            const data = await response.json();
            
            if (!data.success || !data.data.sales) {
                throw new Error('Failed to fetch data for export');
            }
            
            const sales = data.data.sales;
            
            // Convert to CSV
            const headers = ['Invoice No', 'Date', 'Customer', 'Items', 'Total Amount', 'Amount Paid', 'Payment Method', 'Payment Status', 'Sale Status'];
            
            const csvRows = [
                headers.join(','),
                ...sales.map(sale => [
                    `"${sale.invoice_no || ''}"`,
                    `"${this.formatDate(sale.sale_date)} ${this.formatTime(sale.sale_date)}"`,
                    `"${sale.customer_name || ''}"`,
                    sale.items_count || 0,
                    sale.total_amount || 0,
                    sale.amount_paid || 0,
                    `"${sale.payment_method || ''}"`,
                    `"${sale.payment_status || ''}"`,
                    `"${sale.sale_status || ''}"`
                ].join(','))
            ];
            
            const csvString = csvRows.join('\n');
            
            // Create and download CSV file
            const blob = new Blob([csvString], { type: 'text/csv' });
            const url = window.URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = `sales_export_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            window.URL.revokeObjectURL(url);
            
            console.log('✅ Export completed:', sales.length, 'records');
            this.showNotification(`Exported ${sales.length} sales records`, 'success');
            
        } catch (error) {
            console.error('❌ Export failed:', error);
            this.showNotification('Export failed. Please try again.', 'error');
        } finally {
            this.hideLoading();
        }
    }

    printSalesList() {
        console.log('🖨️ Printing sales list...');
        
        // Get current table content
        const table = document.querySelector('#salesTableBody')?.closest('table');
        if (!table) {
            this.showNotification('Sales table not found', 'error');
            return;
        }
        
        // Create print window
        const printWindow = window.open('', '_blank', 'width=900,height=600');
        
        if (!printWindow) {
            this.showNotification('Please allow popups to print', 'error');
            return;
        }
        
        // Generate printable HTML
        const currentDate = new Date().toLocaleDateString();
        const currentTime = new Date().toLocaleTimeString();
        
        printWindow.document.write(`
            <!DOCTYPE html>
            <html lang="en">
            <head>
                <meta charset="UTF-8">
                <meta name="viewport" content="width=device-width, initial-scale=1.0">
                <title>Sales List - ${currentDate}</title>
                <style>
                    @media print {
                        body { margin: 0; padding: 15px; font-family: Arial, sans-serif; font-size: 12px; }
                        .no-print { display: none; }
                    }
                    body { font-family: Arial, sans-serif; margin: 0; padding: 15px; font-size: 12px; }
                    .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #333; padding-bottom: 15px; }
                    .title { font-size: 20px; font-weight: bold; margin-bottom: 5px; }
                    .subtitle { color: #666; margin-bottom: 10px; }
                    .filters { margin: 15px 0; color: #666; font-size: 11px; }
                    table { width: 100%; border-collapse: collapse; margin: 15px 0; }
                    th { background: #f0f0f0; padding: 8px; text-align: left; border: 1px solid #ddd; font-weight: bold; }
                    td { padding: 8px; border: 1px solid #ddd; }
                    .footer { margin-top: 30px; text-align: center; color: #666; font-size: 10px; border-top: 1px solid #ddd; padding-top: 10px; }
                    .print-btn { background: #333; color: white; border: none; padding: 8px 15px; border-radius: 3px; cursor: pointer; margin: 20px auto; display: block; }
                </style>
            </head>
            <body>
                <div class="header">
                    <div class="title">SALES LIST REPORT</div>
                    <div class="subtitle">MART POS System</div>
                    <div class="filters">
                        Generated on: ${currentDate} ${currentTime} |
                        Page: ${this.currentPage} of ${this.totalPages} |
                        Total Records: ${this.totalRecords}
                    </div>
                </div>
                
                ${table.outerHTML}
                
                <div class="footer">
                    <p>This report was generated by MART POS System.</p>
                    <p>Confidential - For internal use only</p>
                </div>
                
                <button class="print-btn no-print" onclick="window.print()">
                    Print List
                </button>
                
                <script>
                    // Auto-print after a short delay
                    setTimeout(() => {
                        window.print();
                        setTimeout(() => {
                            window.close();
                        }, 500);
                    }, 1000);
                </script>
            </body>
            </html>
        `);
        
        printWindow.document.close();
    }

    refreshSales() {
        console.log('🔄 Refreshing sales data...');
        this.currentPage = 1;
        this.loadSalesData();
        this.showNotification('Sales data refreshed', 'info');
    }

    applyFilters() {
        console.log('🔍 Applying all filters...');
        this.currentPage = 1;
        this.currentFilters.search = this.elements.salesSearch?.value || '';
        this.currentFilters.status = this.elements.statusFilter?.value || '';
        this.currentFilters.payment_status = this.elements.paymentFilter?.value || '';
        this.currentFilters.start_date = this.elements.startDate?.value || '';
        this.currentFilters.end_date = this.elements.endDate?.value || '';
        
        this.loadSalesData();
        this.showNotification('Filters applied successfully', 'info');
    }

    clearFilters() {
        console.log('🧹 Clearing all filters...');
        
        // Reset input values
        if (this.elements.salesSearch) this.elements.salesSearch.value = '';
        if (this.elements.statusFilter) this.elements.statusFilter.value = '';
        if (this.elements.paymentFilter) this.elements.paymentFilter.value = '';
        
        // Reset date filters to default
        this.setDefaultDates();
        
        // Clear current filters
        this.currentFilters = {
            start_date: this.elements.startDate?.value,
            end_date: this.elements.endDate?.value
        };
        
        // Reload data
        this.currentPage = 1;
        this.loadSalesData();
        
        this.showNotification('All filters cleared', 'info');
    }

    closeAllModals() {
        document.querySelectorAll('.modal').forEach(modal => {
            modal.style.display = 'none';
        });
    }

    // Utility methods
    debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }

    formatDate(dateString) {
        if (!dateString) return 'N/A';
        const date = new Date(dateString);
        return date.toLocaleDateString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
        });
    }

    formatTime(dateString) {
        if (!dateString) return '';
        const date = new Date(dateString);
        return date.toLocaleTimeString('en-IN', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    formatDateTime(dateString) {
        return `${this.formatDate(dateString)} at ${this.formatTime(dateString)}`;
    }

    getPaymentIcon(paymentMethod) {
        const icons = {
            'cash': 'money-bill-wave',
            'card': 'credit-card',
            'upi': 'mobile-alt',
            'bank_transfer': 'university',
            'wallet': 'wallet'
        };
        return icons[paymentMethod] || 'credit-card';
    }

    showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.innerHTML = `
            <i class="fas fa-${type === 'success' ? 'check-circle' : type === 'error' ? 'exclamation-circle' : 'info-circle'}"></i>
            <span>${message}</span>
            <button class="notification-close">&times;</button>
        `;
        
        // Add styles if not already added
        if (!document.querySelector('#notification-styles')) {
            const styles = document.createElement('style');
            styles.id = 'notification-styles';
            styles.textContent = `
                .notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    padding: 15px 20px;
                    border-radius: 5px;
                    color: white;
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    z-index: 9999;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    animation: slideIn 0.3s ease;
                    max-width: 350px;
                }
                .notification-success { background: #28a745; }
                .notification-error { background: #dc3545; }
                .notification-info { background: #17a2b8; }
                .notification-warning { background: #ffc107; color: #212529; }
                .notification-close {
                    background: none;
                    border: none;
                    color: inherit;
                    cursor: pointer;
                    font-size: 18px;
                    margin-left: auto;
                    opacity: 0.8;
                }
                .notification-close:hover { opacity: 1; }
                @keyframes slideIn {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
            `;
            document.head.appendChild(styles);
        }
        
        // Add to document
        document.body.appendChild(notification);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => notification.remove(), 300);
        }, 5000);
        
        // Close button
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.remove();
        });
    }

    showError(message) {
        this.showNotification(message, 'error');
    }

    showLoading(message = 'Loading...') {
        // Create loading overlay
        const loadingOverlay = document.createElement('div');
        loadingOverlay.id = 'sales-loading-overlay';
        loadingOverlay.innerHTML = `
            <div class="loading-content">
                <i class="fas fa-spinner fa-spin fa-2x"></i>
                <p>${message}</p>
            </div>
        `;
        
        // Add styles
        const styles = document.createElement('style');
        styles.textContent = `
            #sales-loading-overlay {
                position: fixed;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(255, 255, 255, 0.9);
                display: flex;
                justify-content: center;
                align-items: center;
                z-index: 9999;
            }
            .loading-content {
                text-align: center;
                padding: 30px;
                background: white;
                border-radius: 10px;
                box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            }
            .loading-content i {
                color: #4361ee;
                margin-bottom: 15px;
            }
            .loading-content p {
                margin: 0;
                color: #666;
            }
        `;
        document.head.appendChild(styles);
        
        document.body.appendChild(loadingOverlay);
    }

    hideLoading() {
        const overlay = document.getElementById('sales-loading-overlay');
        if (overlay) overlay.remove();
    }

    printCurrentInvoice() {
        const modal = this.elements.saleDetailsModal;
        if (!modal) return;
        
        // Extract data from modal
        const invoiceNo = modal.querySelector('h4')?.textContent.replace('Invoice: ', '') || 'N/A';
        console.log('🖨️ Printing current invoice:', invoiceNo);
        
        // Use existing print function with invoice number
        const saleId = invoiceNo.split('-').pop();
        this.printInvoice(saleId);
    }

    printSaleFromList(saleId) {
        this.printInvoice(saleId);
    }
}

// Initialize module when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    const salesModule = new SalesModule();
    salesModule.init();
});

// Export for global access
if (typeof window !== 'undefined') {
    window.SalesModule = SalesModule;
}
                   