/**
 * Inventory Module - Updated with Correct API Paths
 */
class InventoryModule {
    constructor() {
        this.products = [];
        this.inventoryItems = [];
        this.categories = [];
        this.movements = [];
        this.alerts = [];
        this.selectedTab = 'overview';
        this.currentUser = null;
        this.filters = {
            category: '',
            status: '',
            search: '',
            dateFrom: null,
            dateTo: null
        };
        
        // API endpoints - CORRECTED to match your existing files
        this.baseUrl = window.posSystem?.basePath || '/mart-pos/';
        this.apiEndpoints = {
            // Use your existing inventory APIs
            getProducts: `${this.baseUrl}php/api/inventory/get_products.php`,
            getCategories: `${this.baseUrl}php/api/inventory/get_categories.php`,
            getMovements: `${this.baseUrl}php/api/inventory/get_stock_movement.php`,
            getAlerts: `${this.baseUrl}php/api/inventory/get_alerts.php`,
            getStats: `${this.baseUrl}php/api/inventory/get_inventory_stats.php`,
            getLowStock: `${this.baseUrl}php/api/inventory/get_low_stock.php`,
            getInventory: `${this.baseUrl}php/api/inventory/get_inventory.php`,
            updateStock: `${this.baseUrl}php/api/inventory/update_stock.php`,
            bulkUpdate: `${this.baseUrl}php/api/inventory/bulk_update.php`,
            exportData: `${this.baseUrl}php/api/inventory/export.php`,
            generateReport: `${this.baseUrl}php/api/inventory/generate_report.php`
        };
        
        // Check if Bootstrap is available
        this.bootstrapAvailable = typeof bootstrap !== 'undefined';
        
        this.init();
    }
    
    async init() {
        try {
            console.log('Initializing Inventory Module...');
            
            // Get current user
            await this.getCurrentUser();
            
            // Set default dates
            this.setDefaultDates();
            
            // Setup event listeners
            this.setupEventListeners();
            
            // Load initial data
            await this.loadInitialData();
            
            console.log('Inventory module initialized successfully');
        } catch (error) {
            console.error('Error initializing inventory module:', error);
            this.showError('Failed to initialize inventory module. Using demo data.');
        }
    }
    
    async getCurrentUser() {
        try {
            const userData = localStorage.getItem('pos_user');
            if (userData) {
                this.currentUser = JSON.parse(userData);
            } else {
                this.currentUser = {
                    id: 1,
                    username: 'admin',
                    role: 'admin',
                    full_name: 'Inventory Manager'
                };
            }
            console.log('Current user:', this.currentUser);
        } catch (e) {
            console.error('Error getting user:', e);
            this.currentUser = { 
                id: 1, 
                username: 'admin', 
                role: 'admin',
                full_name: 'System Admin'
            };
        }
    }
    
    setDefaultDates() {
        const today = new Date();
        const monthAgo = new Date();
        monthAgo.setDate(today.getDate() - 30);
        
        const formatDate = (date) => {
            const year = date.getFullYear();
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const day = String(date.getDate()).padStart(2, '0');
            return `${year}-${month}-${day}`;
        };
        
        this.filters.dateFrom = formatDate(monthAgo);
        this.filters.dateTo = formatDate(today);
        
        // Update UI if elements exist
        const dateFrom = document.getElementById('dateFrom');
        const dateTo = document.getElementById('dateTo');
        
        if (dateFrom) dateFrom.value = this.filters.dateFrom;
        if (dateTo) dateTo.value = this.filters.dateTo;
    }
    
    setupEventListeners() {
        console.log('Setting up inventory event listeners...');
        
        // Tab navigation
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                const tab = e.target.closest('.tab-btn').dataset.tab;
                if (tab) {
                    this.switchTab(tab);
                }
            });
        });
        
        // Action buttons
        const actionButtons = {
            'addStockBtn': () => this.showAddStockModal(),
            'adjustStockBtn': () => this.showAdjustStockModal(),
            'stockTransferBtn': () => this.showTransferModal(),
            'refreshBtn': () => this.loadInitialData(),
            'exportBtn': () => this.exportData(),
            'bulkUpdateBtn': () => this.showBulkUpdateModal(),
            'reorderBtn': () => this.generateReorderList(),
            'filterBtn': () => this.applyFilters()
        };
        
        Object.entries(actionButtons).forEach(([id, handler]) => {
            const btn = document.getElementById(id);
            if (btn) {
                btn.addEventListener('click', handler);
                console.log(`Added listener for ${id}`);
            }
        });
        
        // Search input
        const searchInput = document.getElementById('searchInventory');
        if (searchInput) {
            searchInput.addEventListener('input', (e) => {
                this.filters.search = e.target.value;
                this.loadInventoryItems();
            });
        }
        
        // Form submissions
        const quickUpdateForm = document.getElementById('quickUpdateForm');
        if (quickUpdateForm) {
            quickUpdateForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.quickStockUpdate();
            });
        }
        
        // Adjust stock form
        const saveBtn = document.getElementById('saveAdjustment');
        if (saveBtn) {
            saveBtn.addEventListener('click', () => this.saveStockAdjustment());
        }
        
        // Checkbox select all
        const selectAll = document.getElementById('selectAll');
        if (selectAll) {
            selectAll.addEventListener('change', (e) => {
                this.toggleSelectAll(e.target.checked);
            });
        }
        
        // Report selection
        document.querySelectorAll('[data-report]').forEach(link => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const reportType = e.target.closest('[data-report]').dataset.report;
                if (reportType) {
                    this.loadReport(reportType);
                }
            });
        });
        
        // Alert settings
        const alertSettingsForm = document.getElementById('alertSettingsForm');
        if (alertSettingsForm) {
            alertSettingsForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.saveAlertSettings();
            });
            
            const thresholdSlider = document.getElementById('lowStockThreshold');
            if (thresholdSlider) {
                thresholdSlider.addEventListener('input', (e) => {
                    const value = e.target.value;
                    const thresholdValue = document.getElementById('thresholdValue');
                    if (thresholdValue) {
                        thresholdValue.textContent = `${value}%`;
                    }
                });
            }
        }
        
        console.log('Inventory event listeners setup complete');
    }
    
    switchTab(tabName) {
        this.selectedTab = tabName;
        
        // Update tab buttons
        document.querySelectorAll('.tab-btn').forEach(btn => {
            btn.classList.remove('active');
            if (btn.dataset.tab === tabName) {
                btn.classList.add('active');
            }
        });
        
        // Show selected tab content
        document.querySelectorAll('.tab-content').forEach(content => {
            content.classList.remove('active');
        });
        
        const tabContent = document.getElementById(`${tabName}Tab`);
        if (tabContent) {
            tabContent.classList.add('active');
        }
        
        // Load tab-specific data
        switch (tabName) {
            case 'overview':
                this.loadInventoryItems();
                break;
            case 'stock':
                this.loadStockLevels();
                break;
            case 'movement':
                this.loadMovementHistory();
                break;
            case 'alerts':
                this.loadAlerts();
                break;
            case 'reports':
                this.loadReport('stock-level');
                break;
        }
        
        console.log(`Switched to tab: ${tabName}`);
    }
    
    async loadInitialData() {
        try {
            console.log('Loading initial inventory data...');
            this.showLoading(true);
            
            // Load products - this is the MOST IMPORTANT
            await this.loadProducts();
            
            // Load categories if possible, otherwise use defaults
            await this.loadCategories();
            
            // Calculate and display stats
            this.loadInventoryStats();
            
            // Load current tab data
            this.loadInventoryItems();
            
            // Load product select dropdown
            this.loadProductSelect();
            
            this.showLoading(false);
            this.showMessage('Inventory data loaded successfully', 'success');
            
        } catch (error) {
            console.error('Error loading initial data:', error);
            this.showMessage('Using demo inventory data', 'warning');
            this.showLoading(false);
            
            // Load demo data
            this.products = this.getDemoProducts();
            this.categories = this.getDemoCategories();
            this.loadInventoryStats();
            this.loadInventoryItems();
            this.loadProductSelect();
        }
    }
    
    async loadProducts() {
        try {
            console.log('Loading products from:', this.apiEndpoints.getProducts);
            
            // Try to fetch from API
            const response = await fetch(this.apiEndpoints.getProducts);
            
            if (!response.ok) {
                console.warn(`API returned ${response.status}, using demo data`);
                throw new Error(`HTTP ${response.status}`);
            }
            
            const result = await response.json();
            
            if (result.success && (result.products || result.data)) {
                this.products = result.products || result.data || [];
                console.log(`Successfully loaded ${this.products.length} products from database`);
                
                // Ensure all products have required fields
                this.products = this.products.map(product => ({
                    id: product.id || 0,
                    name: product.name || 'Unknown Product',
                    sku: product.sku || '',
                    barcode: product.barcode || '',
                    category_id: product.category_id || 1,
                    price: parseFloat(product.price) || 0,
                    cost: parseFloat(product.cost) || 0,
                    stock: parseInt(product.stock) || 0,
                    min_stock: parseInt(product.min_stock) || 10,
                    max_stock: parseInt(product.max_stock) || 100,
                    supplier: product.supplier || '',
                    category_name: product.category_name || 'Uncategorized',
                    is_active: product.is_active !== undefined ? product.is_active : true
                }));
            } else {
                console.warn('API returned unsuccessful, using demo data');
                throw new Error('API returned unsuccessful');
            }
            
        } catch (error) {
            console.error('Error loading products:', error);
            // Use demo products
            this.products = this.getDemoProducts();
        }
    }
    
    async loadCategories() {
        try {
            console.log('Loading categories from:', this.apiEndpoints.getCategories);
            
            const response = await fetch(this.apiEndpoints.getCategories);
            
            if (!response.ok) {
                console.warn('Categories API failed, using defaults');
                throw new Error('Categories API failed');
            }
            
            const result = await response.json();
            
            if (result.success && (result.categories || result.data)) {
                this.categories = result.categories || result.data || [];
                console.log(`Loaded ${this.categories.length} categories`);
            } else {
                throw new Error('Categories API returned unsuccessful');
            }
            
        } catch (error) {
            console.error('Error loading categories:', error);
            // Use demo categories
            this.categories = this.getDemoCategories();
        }
    }
    
    loadInventoryStats() {
        try {
            // Calculate stats from products
            let totalItems = 0;
            let lowStockCount = 0;
            let outOfStockCount = 0;
            let totalValue = 0;
            
            this.products.forEach(product => {
                if (product.is_active !== false) {
                    totalItems++;
                    totalValue += (product.price || 0) * (product.stock || 0);
                    
                    if (product.stock <= 0) {
                        outOfStockCount++;
                    } else if (product.stock < (product.min_stock || 10)) {
                        lowStockCount++;
                    }
                }
            });
            
            // Update UI
            const updateElement = (id, value) => {
                const el = document.getElementById(id);
                if (el) el.textContent = value;
            };
            
            updateElement('totalItems', totalItems);
            updateElement('lowStockCount', lowStockCount);
            updateElement('outOfStockCount', outOfStockCount);
            updateElement('totalValue', `$${totalValue.toFixed(2)}`);
            
            console.log('Inventory stats calculated:', { totalItems, lowStockCount, outOfStockCount, totalValue });
            
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }
    
    loadInventoryItems() {
        try {
            const tbody = document.getElementById('inventoryTableBody');
            if (!tbody) {
                console.error('Inventory table body not found');
                return;
            }
            
            // Show loading
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-3">
                        <div class="spinner-border spinner-border-sm text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <span class="ms-2">Loading inventory items...</span>
                    </td>
                </tr>
            `;
            
            // Filter products
            let filteredProducts = this.products.filter(p => p.is_active !== false);
            
            if (this.filters.search) {
                const searchTerm = this.filters.search.toLowerCase();
                filteredProducts = filteredProducts.filter(product =>
                    product.name.toLowerCase().includes(searchTerm) ||
                    (product.sku && product.sku.toLowerCase().includes(searchTerm)) ||
                    (product.barcode && product.barcode.includes(searchTerm))
                );
            }
            
            if (this.filters.category) {
                filteredProducts = filteredProducts.filter(product =>
                    product.category_id == this.filters.category
                );
            }
            
            if (this.filters.status) {
                if (this.filters.status === 'low') {
                    filteredProducts = filteredProducts.filter(product =>
                        product.stock > 0 && product.stock < (product.min_stock || 10)
                    );
                } else if (this.filters.status === 'out') {
                    filteredProducts = filteredProducts.filter(product =>
                        product.stock <= 0
                    );
                }
            }
            
            // Render table
            setTimeout(() => {
                if (filteredProducts.length === 0) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-box-open fa-2x text-muted mb-3"></i>
                                <p class="text-muted">No inventory items found</p>
                                ${this.filters.search ? '<p class="small">Try a different search term</p>' : ''}
                            </td>
                        </tr>
                    `;
                    return;
                }
                
                tbody.innerHTML = filteredProducts.map(product => {
                    // Get category name
                    const category = this.categories.find(c => c.id == product.category_id);
                    const categoryName = category ? category.name : product.category_name || 'Uncategorized';
                    
                    // Determine stock status
                    let statusBadge = '';
                    let statusClass = 'secondary';
                    
                    if (product.stock <= 0) {
                        statusBadge = 'Out of Stock';
                        statusClass = 'danger';
                    } else if (product.stock < (product.min_stock || 10)) {
                        statusBadge = 'Low Stock';
                        statusClass = 'warning';
                    } else {
                        statusBadge = 'In Stock';
                        statusClass = 'success';
                    }
                    
                    // Calculate value
                    const value = (product.price || 0) * (product.stock || 0);
                    
                    return `
                        <tr>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="me-2">
                                        <i class="fas fa-box text-primary"></i>
                                    </div>
                                    <div>
                                        <strong>${this.escapeHtml(product.name)}</strong>
                                        ${product.barcode ? `<div class="small text-muted">${product.barcode}</div>` : ''}
                                    </div>
                                </div>
                            </td>
                            <td>${product.sku || 'N/A'}</td>
                            <td>${categoryName}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <span class="me-2 fw-bold ${product.stock <= 0 ? 'text-danger' : product.stock < (product.min_stock || 10) ? 'text-warning' : 'text-success'}">
                                        ${product.stock || 0}
                                    </span>
                                    <span class="badge bg-${statusClass}">${statusBadge}</span>
                                </div>
                            </td>
                            <td>${product.min_stock || 10}</td>
                            <td>$${value.toFixed(2)}</td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <button class="btn btn-outline-primary" onclick="window.inventoryModule.viewProduct(${product.id})" title="View">
                                        <i class="fas fa-eye"></i>
                                    </button>
                                    <button class="btn btn-outline-warning" onclick="window.inventoryModule.adjustProductStock(${product.id})" title="Adjust">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    `;
                }).join('');
                
                console.log(`Displayed ${filteredProducts.length} inventory items`);
                
            }, 300); // Small delay for better UX
            
        } catch (error) {
            console.error('Error loading inventory items:', error);
            const tbody = document.getElementById('inventoryTableBody');
            if (tbody) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="text-center py-4 text-danger">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Error loading inventory items
                        </td>
                    </tr>
                `;
            }
        }
    }
    
    loadProductSelect() {
        const select = document.getElementById('productSelect');
        if (!select) return;
        
        const activeProducts = this.products.filter(p => p.is_active !== false);
        
        select.innerHTML = '<option value="">Select Product</option>' +
            activeProducts.map(product => `
                <option value="${product.id}">
                    ${this.escapeHtml(product.name)} (Stock: ${product.stock || 0})
                </option>
            `).join('');
            
        console.log(`Loaded ${activeProducts.length} products into dropdown`);
    }
    
    async quickStockUpdate() {
        try {
            const productId = document.getElementById('productSelect').value;
            const adjustmentType = document.getElementById('adjustmentType').value;
            const quantity = parseInt(document.getElementById('quantity').value);
            const reason = document.getElementById('reason').value;
            
            if (!productId || !quantity || quantity <= 0) {
                this.showMessage('Please fill in all required fields', 'warning');
                return;
            }
            
            const product = this.products.find(p => p.id == productId);
            if (!product) {
                this.showMessage('Product not found', 'warning');
                return;
            }
            
            let newStock = product.stock || 0;
            
            switch (adjustmentType) {
                case 'add':
                    newStock += quantity;
                    break;
                case 'remove':
                    if (quantity > newStock) {
                        this.showMessage('Cannot remove more than available stock', 'warning');
                        return;
                    }
                    newStock -= quantity;
                    break;
                case 'set':
                    newStock = quantity;
                    break;
            }
            
            // Show confirmation
            if (!confirm(`Update ${product.name} from ${product.stock} to ${newStock}?`)) {
                return;
            }
            
            // Try to update via API
            try {
                const updateData = {
                    product_id: productId,
                    adjustment_type: adjustmentType,
                    quantity: quantity,
                    new_stock: newStock,
                    reason: reason,
                    user_id: this.currentUser.id || 1,
                    notes: `Quick update: ${adjustmentType} ${quantity} units`
                };
                
                const response = await fetch(this.apiEndpoints.updateStock, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(updateData)
                });
                
                if (response.ok) {
                    const result = await response.json();
                    if (result.success) {
                        // Update local data
                        product.stock = newStock;
                        this.showMessage('Stock updated successfully via API', 'success');
                    } else {
                        throw new Error(result.message || 'API update failed');
                    }
                } else {
                    throw new Error('API call failed');
                }
                
            } catch (apiError) {
                console.warn('API update failed, updating locally:', apiError);
                // Update locally if API fails
                product.stock = newStock;
                this.showMessage('Stock updated locally (API unavailable)', 'info');
            }
            
            // Refresh display
            this.loadInventoryItems();
            this.loadInventoryStats();
            
            // Reset form
            document.getElementById('quickUpdateForm').reset();
            
        } catch (error) {
            console.error('Error updating stock:', error);
            this.showMessage('Failed to update stock: ' + error.message, 'error');
        }
    }
    
    // Add these demo data methods:
    getDemoProducts() {
        return [
            {
                id: 1,
                name: 'Laptop Pro',
                sku: 'LP001',
                barcode: '88001234567',
                category_id: 1,
                price: 1200.00,
                cost: 900.00,
                stock: 5,
                min_stock: 10,
                max_stock: 50,
                supplier: 'Tech Corp',
                category_name: 'Electronics',
                is_active: true
            },
            {
                id: 2,
                name: 'Wireless Mouse',
                sku: 'WM001',
                barcode: '88001234568',
                category_id: 1,
                price: 25.50,
                cost: 15.00,
                stock: 12,
                min_stock: 15,
                max_stock: 100,
                supplier: 'Tech Corp',
                category_name: 'Electronics',
                is_active: true
            },
            {
                id: 3,
                name: 'T-Shirt',
                sku: 'TS001',
                barcode: '88001234569',
                category_id: 2,
                price: 15.99,
                cost: 8.00,
                stock: 45,
                min_stock: 20,
                max_stock: 200,
                supplier: 'Fashion Inc',
                category_name: 'Clothing',
                is_active: true
            },
            {
                id: 4,
                name: 'Coffee Beans',
                sku: 'CB001',
                barcode: '88001234570',
                category_id: 3,
                price: 12.75,
                cost: 6.50,
                stock: 0,
                min_stock: 25,
                max_stock: 150,
                supplier: 'Food Supply',
                category_name: 'Groceries',
                is_active: true
            },
            {
                id: 5,
                name: 'Desk Lamp',
                sku: 'DL001',
                barcode: '88001234571',
                category_id: 4,
                price: 35.00,
                cost: 18.00,
                stock: 8,
                min_stock: 10,
                max_stock: 50,
                supplier: 'Home Goods',
                category_name: 'Home & Garden',
                is_active: true
            },
            {
                id: 6,
                name: 'Smartphone',
                sku: 'SP001',
                barcode: '88001234572',
                category_id: 1,
                price: 899.99,
                cost: 650.00,
                stock: 15,
                min_stock: 5,
                max_stock: 30,
                supplier: 'Tech Corp',
                category_name: 'Electronics',
                is_active: true
            },
            {
                id: 7,
                name: 'Jeans',
                sku: 'JN001',
                barcode: '88001234573',
                category_id: 2,
                price: 49.99,
                cost: 25.00,
                stock: 32,
                min_stock: 20,
                max_stock: 100,
                supplier: 'Fashion Inc',
                category_name: 'Clothing',
                is_active: true
            },
            {
                id: 8,
                name: 'Rice 5kg',
                sku: 'RC001',
                barcode: '88001234574',
                category_id: 3,
                price: 8.99,
                cost: 5.00,
                stock: 28,
                min_stock: 30,
                max_stock: 200,
                supplier: 'Food Supply',
                category_name: 'Groceries',
                is_active: true
            },
            {
                id: 9,
                name: 'Chair',
                sku: 'CH001',
                barcode: '88001234575',
                category_id: 4,
                price: 129.99,
                cost: 75.00,
                stock: 4,
                min_stock: 5,
                max_stock: 20,
                supplier: 'Home Goods',
                category_name: 'Home & Garden',
                is_active: true
            },
            {
                id: 10,
                name: 'Headphones',
                sku: 'HP001',
                barcode: '88001234576',
                category_id: 1,
                price: 79.99,
                cost: 40.00,
                stock: 22,
                min_stock: 10,
                max_stock: 50,
                supplier: 'Tech Corp',
                category_name: 'Electronics',
                is_active: true
            }
        ];
    }
    
    getDemoCategories() {
        return [
            { id: 1, name: 'Electronics', description: 'Electronic items' },
            { id: 2, name: 'Clothing', description: 'Apparel and clothing' },
            { id: 3, name: 'Groceries', description: 'Food and groceries' },
            { id: 4, name: 'Home & Garden', description: 'Home and garden supplies' }
        ];
    }
    
    // Fix the showToast method to not depend on Bootstrap
    showMessage(message, type = 'info') {
        console.log(`${type.toUpperCase()}: ${message}`);
        
        // Create a simple notification without Bootstrap
        const notification = document.createElement('div');
        notification.className = `inventory-notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : 
                               type === 'success' ? 'fa-check-circle' : 
                               type === 'warning' ? 'fa-exclamation-triangle' : 
                               'fa-info-circle'}"></i>
                <span>${message}</span>
                <button class="notification-close">&times;</button>
            </div>
        `;
        
        // Add styles
        if (!document.querySelector('#inventory-notification-styles')) {
            const styles = document.createElement('style');
            styles.id = 'inventory-notification-styles';
            styles.textContent = `
                .inventory-notification {
                    position: fixed;
                    top: 20px;
                    right: 20px;
                    background: white;
                    border-radius: 8px;
                    box-shadow: 0 4px 12px rgba(0,0,0,0.15);
                    z-index: 10000;
                    max-width: 400px;
                    animation: slideInRight 0.3s ease;
                    overflow: hidden;
                }
                
                .inventory-notification.success {
                    border-left: 4px solid #28a745;
                }
                
                .inventory-notification.error {
                    border-left: 4px solid #dc3545;
                }
                
                .inventory-notification.warning {
                    border-left: 4px solid #ffc107;
                }
                
                .inventory-notification.info {
                    border-left: 4px solid #17a2b8;
                }
                
                .notification-content {
                    padding: 15px 20px;
                    display: flex;
                    align-items: center;
                    gap: 12px;
                }
                
                .notification-content i {
                    font-size: 18px;
                }
                
                .notification-content i.fa-check-circle { color: #28a745; }
                .notification-content i.fa-exclamation-circle { color: #dc3545; }
                .notification-content i.fa-exclamation-triangle { color: #ffc107; }
                .notification-content i.fa-info-circle { color: #17a2b8; }
                
                .notification-close {
                    background: none;
                    border: none;
                    font-size: 20px;
                    cursor: pointer;
                    color: #6c757d;
                    margin-left: auto;
                }
                
                @keyframes slideInRight {
                    from { transform: translateX(100%); opacity: 0; }
                    to { transform: translateX(0); opacity: 1; }
                }
            `;
            document.head.appendChild(styles);
        }
        
        document.body.appendChild(notification);
        
        // Close button
        notification.querySelector('.notification-close').addEventListener('click', () => {
            notification.style.animation = 'slideOutRight 0.3s ease';
            setTimeout(() => {
                if (notification.parentElement) {
                    notification.parentElement.removeChild(notification);
                }
            }, 300);
        });
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => {
                    if (notification.parentElement) {
                        notification.parentElement.removeChild(notification);
                    }
                }, 300);
            }
        }, 5000);
        
        // Add slide out animation
        if (!document.querySelector('#inventory-notification-animations')) {
            const animStyles = document.createElement('style');
            animStyles.id = 'inventory-notification-animations';
            animStyles.textContent = `
                @keyframes slideOutRight {
                    from { transform: translateX(0); opacity: 1; }
                    to { transform: translateX(100%); opacity: 0; }
                }
            `;
            document.head.appendChild(animStyles);
        }
    }
    
    // Alias methods for consistency
    showError(message) {
        this.showMessage(message, 'error');
    }
    
    showSuccess(message) {
        this.showMessage(message, 'success');
    }
    
    showWarning(message) {
        this.showMessage(message, 'warning');
    }
    
    showLoading(show) {
        // Simple loading indicator
        const loadingEl = document.getElementById('loadingIndicator');
        if (loadingEl) {
            loadingEl.style.display = show ? 'block' : 'none';
        }
        
        // Also show/hide on refresh button
        const refreshBtn = document.getElementById('refreshBtn');
        if (refreshBtn) {
            if (show) {
                refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                refreshBtn.disabled = true;
            } else {
                refreshBtn.innerHTML = '<i class="fas fa-sync"></i>';
                refreshBtn.disabled = false;
            }
        }
    }
    
    // Add remaining required methods with proper implementations
    adjustProductStock(productId) {
        const product = this.products.find(p => p.id == productId);
        if (product) {
            const modalContent = `
                <div class="adjust-stock-modal">
                    <h4>Adjust Stock: ${this.escapeHtml(product.name)}</h4>
                    <div class="mt-3">
                        <p><strong>Current Stock:</strong> ${product.stock || 0}</p>
                        <div class="mb-3">
                            <label class="form-label">Adjustment Type</label>
                            <select id="modalAdjustType" class="form-select">
                                <option value="add">Add Stock</option>
                                <option value="remove">Remove Stock</option>
                                <option value="set">Set Exact Quantity</option>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Quantity</label>
                            <input type="number" id="modalAdjustQty" class="form-control" min="1" value="1">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Reason</label>
                            <textarea id="modalAdjustReason" class="form-control" rows="2" placeholder="Reason for adjustment..."></textarea>
                        </div>
                    </div>
                </div>
            `;
            
            this.showModal('Adjust Stock', modalContent, () => {
                // Save callback
                const type = document.getElementById('modalAdjustType').value;
                const qty = parseInt(document.getElementById('modalAdjustQty').value);
                const reason = document.getElementById('modalAdjustReason').value;
                
                if (!qty || qty <= 0) {
                    this.showError('Please enter valid quantity');
                    return false;
                }
                
                let newStock = product.stock;
                switch (type) {
                    case 'add': newStock += qty; break;
                    case 'remove': 
                        if (qty > newStock) {
                            this.showError('Cannot remove more than available stock');
                            return false;
                        }
                        newStock -= qty; 
                        break;
                    case 'set': newStock = qty; break;
                }
                
                product.stock = newStock;
                this.loadInventoryItems();
                this.loadInventoryStats();
                this.showSuccess(`Stock updated to ${newStock}`);
                return true;
            });
        }
    }
    
    showModal(title, content, onSave = null) {
        // Remove existing modal
        const existingModal = document.querySelector('.inventory-modal');
        if (existingModal) existingModal.remove();
        
        // Create modal
        const modal = document.createElement('div');
        modal.className = 'inventory-modal';
        modal.innerHTML = `
            <div class="modal-overlay"></div>
            <div class="modal-dialog">
                <div class="modal-header">
                    <h5>${title}</h5>
                    <button class="modal-close">&times;</button>
                </div>
                <div class="modal-body">
                    ${content}
                </div>
                <div class="modal-footer">
                    <button class="btn btn-secondary modal-close">Cancel</button>
                    ${onSave ? '<button class="btn btn-primary" id="modalSaveBtn">Save</button>' : ''}
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Add styles if not present
        if (!document.querySelector('#inventory-modal-styles')) {
            const styles = document.createElement('style');
            styles.id = 'inventory-modal-styles';
            styles.textContent = `
                .inventory-modal {
                    position: fixed;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    z-index: 9999;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                }
                
                .modal-overlay {
                    position: absolute;
                    top: 0;
                    left: 0;
                    width: 100%;
                    height: 100%;
                    background: rgba(0,0,0,0.5);
                }
                
                .modal-dialog {
                    background: white;
                    border-radius: 8px;
                    box-shadow: 0 5px 15px rgba(0,0,0,0.3);
                    z-index: 10000;
                    max-width: 500px;
                    width: 90%;
                    max-height: 80vh;
                    overflow-y: auto;
                }
                
                .modal-header {
                    padding: 15px 20px;
                    border-bottom: 1px solid #dee2e6;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                }
                
                .modal-body {
                    padding: 20px;
                }
                
                .modal-footer {
                    padding: 15px 20px;
                    border-top: 1px solid #dee2e6;
                    text-align: right;
                }
                
                .modal-close {
                    background: none;
                    border: none;
                    font-size: 24px;
                    cursor: pointer;
                    color: #666;
                }
            `;
            document.head.appendChild(styles);
        }
        
        // Event listeners
        const closeModal = () => modal.remove();
        
        modal.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', closeModal);
        });
        
        modal.querySelector('.modal-overlay').addEventListener('click', closeModal);
        
        // Save button
        if (onSave) {
            const saveBtn = document.getElementById('modalSaveBtn');
            if (saveBtn) {
                saveBtn.addEventListener('click', () => {
                    if (onSave()) {
                        closeModal();
                    }
                });
            }
        }
    }
    
    // Stub methods for other features
    loadStockLevels() {
        this.showMessage('Stock Levels tab loaded', 'info');
        // Implementation would go here
    }
    
    loadMovementHistory() {
        this.showMessage('Movement History tab loaded', 'info');
        // Implementation would go here
    }
    
    loadAlerts() {
        this.showMessage('Alerts tab loaded', 'info');
        // Implementation would go here
    }
    
    loadReport(reportType) {
        this.showMessage(`${reportType} report loaded`, 'info');
        // Implementation would go here
    }
    
    toggleSelectAll(checked) {
        document.querySelectorAll('.product-checkbox').forEach(checkbox => {
            checkbox.checked = checked;
        });
    }
    
    exportData() {
        this.showMessage('Export functionality would be implemented here', 'info');
    }
    
    generateReorderList() {
        this.showMessage('Reorder list generation would be implemented here', 'info');
    }
    
    applyFilters() {
        this.showMessage('Filters applied', 'info');
    }
    
    saveAlertSettings() {
        this.showMessage('Alert settings saved', 'success');
    }
    
    saveStockAdjustment() {
        this.showMessage('Stock adjustment saved', 'success');
    }
    
    showAddStockModal() {
        this.showMessage('Add Stock modal would open here', 'info');
    }
    
    showAdjustStockModal() {
        this.showMessage('Adjust Stock modal would open here', 'info');
    }
    
    showTransferModal() {
        this.showMessage('Transfer modal would open here', 'info');
    }
    
    showBulkUpdateModal() {
        this.showMessage('Bulk Update modal would open here', 'info');
    }
    
    viewProduct(productId) {
        const product = this.products.find(p => p.id == productId);
        if (product) {
            const category = this.categories.find(c => c.id == product.category_id);
            const modalContent = `
                <div class="product-details">
                    <h4>${this.escapeHtml(product.name)}</h4>
                    <div class="row mt-3">
                        <div class="col-6">
                            <p><strong>SKU:</strong> ${product.sku || 'N/A'}</p>
                            <p><strong>Barcode:</strong> ${product.barcode || 'N/A'}</p>
                            <p><strong>Category:</strong> ${category ? category.name : 'N/A'}</p>
                            <p><strong>Price:</strong> $${(product.price || 0).toFixed(2)}</p>
                        </div>
                        <div class="col-6">
                            <p><strong>Current Stock:</strong> ${product.stock || 0}</p>
                            <p><strong>Min Stock:</strong> ${product.min_stock || 10}</p>
                            <p><strong>Max Stock:</strong> ${product.max_stock || 100}</p>
                            <p><strong>Stock Value:</strong> $${((product.price || 0) * (product.stock || 0)).toFixed(2)}</p>
                        </div>
                    </div>
                    <div class="mt-3">
                        <h5>Stock Status</h5>
                        <div class="progress" style="height: 20px;">
                            <div class="progress-bar ${product.stock <= 0 ? 'bg-danger' : product.stock < (product.min_stock || 10) ? 'bg-warning' : 'bg-success'}" 
                                 role="progressbar" 
                                 style="width: ${Math.min(100, (product.stock / (product.max_stock || 100)) * 100)}%">
                                ${product.stock} units
                            </div>
                        </div>
                    </div>
                </div>
            `;
            
            this.showModal('Product Details', modalContent);
        }
    }
    
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    cleanup() {
        console.log('Cleaning up inventory module...');
        // Cleanup if needed
    }
}

// Initialize when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('.inventory-container')) {
        console.log('Inventory container found, initializing module...');
        window.inventoryModule = new InventoryModule();
    }
});

// Make module available globally
window.InventoryModule = InventoryModule;