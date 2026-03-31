/**
 * Dashboard Module - Fixed and Working Version
 */
class DashboardModule {
    constructor() {
        this.baseUrl = window.posSystem?.basePath || '/mart-pos/';
        this.initialized = false;
        this.chartInstance = null;
        console.log("DashboardModule initialized with base URL:", this.baseUrl);
    }

    init() {
        if (this.initialized) return;
        
        console.log("Initializing Dashboard Module...");
        this.initialized = true;
        
        // Set logged in user
        this.setLoggedInUser();
        
        // Set up event listeners
        this.setupEventListeners();
        
        // Load initial data
        this.loadDashboardData();
        
        // Refresh data every 30 seconds
        this.refreshInterval = setInterval(() => {
            this.loadDashboardData(false);
        }, 30000);
    }

    cleanup() {
        console.log("Cleaning up Dashboard Module...");
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
        if (this.chartInstance) {
            this.chartInstance.destroy();
            this.chartInstance = null;
        }
        this.initialized = false;
    }

    setLoggedInUser() {
        const userElem = document.getElementById('loggedInUser');
        if (userElem) {
            // Try to get user from localStorage or session
            const storedUser = localStorage.getItem('pos_user');
            if (storedUser) {
                try {
                    const user = JSON.parse(storedUser);
                    const userName = user.full_name || user.username || 'Cashier';
                    userElem.textContent = userName;
                    userElem.style.fontWeight = '600';
                } catch (e) {
                    console.error("Error parsing user data:", e);
                    userElem.textContent = 'Cashier';
                }
            } else if (window.posSystem?.currentUser) {
                const userName = window.posSystem.currentUser.full_name || 
                                window.posSystem.currentUser.username || 
                                'Cashier';
                userElem.textContent = userName;
                userElem.style.fontWeight = '600';
            } else {
                userElem.textContent = 'Cashier';
            }
        }
    }

    setupEventListeners() {
        console.log("Setting up dashboard event listeners...");
        
        // Refresh button
        const refreshBtn = document.getElementById('refreshDashboard');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                this.loadDashboardData();
                refreshBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Refreshing...';
                setTimeout(() => {
                    refreshBtn.innerHTML = '<i class="fas fa-sync-alt"></i> Refresh';
                }, 1000);
            });
        }
        
        // Quick action buttons - FIXED: using correct selector
        document.querySelectorAll('.quick-action-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                e.preventDefault();
                e.stopPropagation();
                const action = btn.dataset.action;
                this.handleQuickAction(action);
            });
        });
    }

    async loadDashboardData(showLoading = true) {
        console.log("Loading dashboard data...");
        
        if (showLoading) {
            this.showLoadingState();
        }

        try {
            // First, let's check if we're getting a response
            console.log("Fetching from:", `${this.baseUrl}php/controllers/DashboardController.php?action=stats`);
            
            const response = await fetch(`${this.baseUrl}php/controllers/DashboardController.php?action=stats`, {
                headers: {
                    'Cache-Control': 'no-cache'
                }
            });
            
            if (!response.ok) {
                throw new Error(`HTTP ${response.status}: ${response.statusText}`);
            }
            
            const data = await response.json();
            console.log("Dashboard API Response:", data);

            if (data.success) {
                this.updateDashboard(data);
                
                if (showLoading) {
                    this.hideLoadingState();
                }
                
                // Update timestamp
                this.updateLastUpdated();
            } else {
                throw new Error(data.message || 'Failed to load dashboard data');
            }

        } catch (error) {
            console.error("Error loading dashboard data:", error);
            
            // Show fallback data for development
            if (error.message.includes('Failed to fetch')) {
                this.showFallbackData();
                this.showWarningMessage('Using demo data - Backend not reachable');
            } else {
                this.showErrorMessage(error.message);
            }
            
            this.hideLoadingState();
        }
    }

    showFallbackData() {
        console.log("Showing fallback demo data");
        
        const demoData = {
            today_sales: 5,
            today_revenue: 12500.50,
            weekly_sales: 32,
            total_products: 156,
            low_stock: 8,
            total_customers: 89,
            monthly_revenue: 87500.75,
            today_collected: 12000.00,
            total_revenue: 452300.25,
            chart_data: [
                { sale_date: '2023-12-01', sales_total: 8000, sales_count: 4 },
                { sale_date: '2023-12-02', sales_total: 12000, sales_count: 6 },
                { sale_date: '2023-12-03', sales_total: 9500, sales_count: 5 },
                { sale_date: '2023-12-04', sales_total: 11000, sales_count: 7 },
                { sale_date: '2023-12-05', sales_total: 13500, sales_count: 8 },
                { sale_date: '2023-12-06', sales_total: 10000, sales_count: 6 },
                { sale_date: '2023-12-07', sales_total: 12500, sales_count: 5 }
            ],
            top_products: [
                { name: 'Product A', category_name: 'Electronics', total_sold: 45, revenue: 45000 },
                { name: 'Product B', category_name: 'Clothing', total_sold: 38, revenue: 28500 },
                { name: 'Product C', category_name: 'Grocery', total_sold: 32, revenue: 6400 },
                { name: 'Product D', category_name: 'Books', total_sold: 28, revenue: 8400 },
                { name: 'Product E', category_name: 'Home', total_sold: 25, revenue: 12500 }
            ],
            recent_sales: [
                { invoice_no: 'INV-00123', customer_name: 'John Doe', total_amount: 2500.75, sale_date: '2023-12-07 14:30:00', payment_method: 'cash', payment_status: 'paid' },
                { invoice_no: 'INV-00122', customer_name: 'Jane Smith', total_amount: 4500.50, sale_date: '2023-12-07 12:15:00', payment_method: 'card', payment_status: 'paid' },
                { invoice_no: 'INV-00121', customer_name: 'Walk-in Customer', total_amount: 1200.00, sale_date: '2023-12-07 10:45:00', payment_method: 'cash', payment_status: 'paid' },
                { invoice_no: 'INV-00120', customer_name: 'Robert Johnson', total_amount: 5600.25, sale_date: '2023-12-06 16:20:00', payment_method: 'upi', payment_status: 'paid' },
                { invoice_no: 'INV-00119', customer_name: 'Walk-in Customer', total_amount: 850.00, sale_date: '2023-12-06 14:10:00', payment_method: 'cash', payment_status: 'paid' }
            ]
        };
        
        this.updateDashboard(demoData);
    }

    updateDashboard(stats) {
        console.log("Updating dashboard with stats:", stats);
        
        // Update all stats cards
        this.updateStatsCards(stats);
        
        // Update chart if chart data exists
        if (stats.chart_data && stats.chart_data.length > 0) {
            this.updateChart(stats.chart_data);
        } else {
            this.showNoChartData();
        }
        
        // Update top products
        this.updateTopProducts(stats.top_products || []);
        
        // Update recent sales
        this.updateRecentSales(stats.recent_sales || []);
        
        // Update quick stats
        this.updateQuickStats(stats);
    }

    updateStatsCards(stats) {
        // Today's Sales
        const todaySales = stats.today_sales || 0;
        const todayRevenue = stats.today_revenue || 0;
        const todayCollected = stats.today_collected || 0;
        
        // Weekly Sales
        const weeklySales = stats.weekly_sales || 0;
        
        // Monthly
        const monthlyRevenue = stats.monthly_revenue || 0;
        
        // Products & Customers
        const totalProducts = stats.total_products || 0;
        const lowStockCount = stats.low_stock || 0;
        const totalCustomers = stats.total_customers || 0;
        
        // Total Revenue
        const totalRevenue = stats.total_revenue || 0;
        
        // Update each card
        this.updateCard('todaySales', todaySales, true);
        this.updateCard('todayRevenue', todayRevenue, false, true);
        this.updateCard('todayCollected', todayCollected, false, true);
        this.updateCard('weeklySales', weeklySales, true);
        this.updateCard('monthlyRevenue', monthlyRevenue, false, true);
        this.updateCard('totalProducts', totalProducts, true);
        this.updateCard('lowStock', lowStockCount, true);
        this.updateCard('totalCustomers', totalCustomers, true);
        this.updateCard('totalRevenue', totalRevenue, false, true);
    }

    updateCard(elementId, value, isNumber = false, isCurrency = false) {
        const element = document.getElementById(elementId);
        if (!element) {
            console.warn(`Element #${elementId} not found`);
            return;
        }
        
        let displayValue;
        
        if (isCurrency) {
            displayValue = this.formatCurrency(value);
        } else if (isNumber) {
            displayValue = this.formatNumber(value);
        } else {
            displayValue = value;
        }
        
        element.textContent = displayValue;
        
        // Add animation
        element.style.animation = 'none';
        setTimeout(() => {
            element.style.animation = 'pulse 0.5s ease';
        }, 10);
    }

    updateChart(chartData) {
        const ctx = document.getElementById('salesChart');
        if (!ctx) {
            console.error("Chart canvas not found");
            return;
        }
        
        // Ensure Chart.js is loaded
        if (typeof Chart === 'undefined') {
            console.error("Chart.js is not loaded");
            this.showNoChartData();
            return;
        }
        
        // Destroy existing chart
        if (this.chartInstance) {
            this.chartInstance.destroy();
        }
        
        try {
            // Prepare data
            const labels = chartData.map(item => {
                const date = new Date(item.sale_date);
                return date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' });
            });
            
            const revenueData = chartData.map(item => parseFloat(item.sales_total) || 0);
            const salesCountData = chartData.map(item => parseInt(item.sales_count) || 0);
            
            // Create gradient for revenue line
            const gradient = ctx.getContext('2d').createLinearGradient(0, 0, 0, 400);
            gradient.addColorStop(0, 'rgba(67, 97, 238, 0.3)');
            gradient.addColorStop(1, 'rgba(67, 97, 238, 0.05)');
            
            // Create new chart
            this.chartInstance = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels,
                    datasets: [
                        {
                            label: 'Revenue (₹)',
                            data: revenueData,
                            borderColor: '#4361ee',
                            backgroundColor: gradient,
                            borderWidth: 3,
                            tension: 0.4,
                            fill: true,
                            yAxisID: 'y'
                        },
                        {
                            label: 'Number of Sales',
                            data: salesCountData,
                            borderColor: '#ff6b6b',
                            backgroundColor: 'rgba(255, 107, 107, 0.1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: false,
                            yAxisID: 'y1'
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    plugins: {
                        legend: {
                            position: 'top',
                            labels: {
                                font: {
                                    size: 12,
                                    family: "'Segoe UI', sans-serif"
                                },
                                padding: 20,
                                usePointStyle: true,
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0, 0, 0, 0.8)',
                            titleFont: { size: 12 },
                            bodyFont: { size: 12 },
                            padding: 12,
                            cornerRadius: 8,
                            callbacks: {
                                label: (context) => {
                                    let label = context.dataset.label || '';
                                    if (context.datasetIndex === 0) {
                                        label += ': ₹' + context.parsed.y.toLocaleString('en-IN');
                                    } else {
                                        label += ': ' + Math.round(context.parsed.y) + ' sales';
                                    }
                                    return label;
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                display: false,
                                drawBorder: false
                            },
                            ticks: {
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Revenue (₹)',
                                font: {
                                    size: 12,
                                    weight: 'bold'
                                }
                            },
                            grid: {
                                color: 'rgba(0, 0, 0, 0.05)',
                                drawBorder: false
                            },
                            ticks: {
                                callback: value => '₹' + value.toLocaleString('en-IN'),
                                font: {
                                    size: 11
                                }
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Number of Sales',
                                font: {
                                    size: 12,
                                    weight: 'bold'
                                }
                            },
                            grid: {
                                drawOnChartArea: false,
                                drawBorder: false
                            },
                            ticks: {
                                callback: value => Math.round(value),
                                font: {
                                    size: 11
                                }
                            }
                        }
                    }
                }
            });
            
            console.log("Chart created successfully");
        } catch (error) {
            console.error("Error creating chart:", error);
            this.showNoChartData();
        }
    }

    showNoChartData() {
        const chartContainer = document.querySelector('.chart-container');
        if (chartContainer) {
            chartContainer.innerHTML = `
                <div class="no-chart-data text-center py-5">
                    <i class="fas fa-chart-line fa-3x mb-3 text-muted"></i>
                    <h5 class="text-muted">No Sales Data Available</h5>
                    <p class="text-muted small">Sales data for the last 7 days will appear here</p>
                </div>
            `;
        }
    }

    updateTopProducts(products) {
        const container = document.getElementById('topProductsList');
        if (!container) return;
        
        if (!products || products.length === 0) {
            container.innerHTML = `
                <div class="no-data text-center py-4">
                    <i class="fas fa-box-open fa-2x mb-3 text-muted"></i>
                    <h6 class="text-muted">No Top Products</h6>
                    <p class="text-muted small">No sales data available for products</p>
                </div>
            `;
            return;
        }
        
        container.innerHTML = products.map((product, index) => `
            <div class="top-product-item" style="
                display: flex;
                align-items: center;
                padding: 12px;
                margin-bottom: 8px;
                background: #f8f9fa;
                border-radius: 8px;
                transition: transform 0.2s;
            ">
                <div class="product-rank" style="
                    width: 32px;
                    height: 32px;
                    background: #4361ee;
                    color: white;
                    border-radius: 50%;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-weight: bold;
                    margin-right: 12px;
                ">${index + 1}</div>
                <div class="product-info" style="flex: 1;">
                    <div class="product-name" style="font-weight: 600; color: #343a40;">${this.escapeHtml(product.name || 'Unknown Product')}</div>
                    <div class="product-meta">
                        <span class="product-category" style="font-size: 12px; color: #6c757d;">${this.escapeHtml(product.category_name || 'Uncategorized')}</span>
                    </div>
                </div>
                <div class="product-stats" style="text-align: right;">
                    <div class="sold-count" style="font-weight: 600; color: #28a745;">${product.total_sold || 0} sold</div>
                    <div class="revenue" style="font-size: 14px; color: #4361ee;">${this.formatCurrency(product.revenue || 0)}</div>
                </div>
            </div>
        `).join('');
    }

    updateRecentSales(sales) {
        const container = document.getElementById('recentSalesTable');
        if (!container) return;
        
        if (!sales || sales.length === 0) {
            container.innerHTML = `
                <tr>
                    <td colspan="6" class="text-center py-4">
                        <i class="fas fa-receipt fa-2x mb-3 text-muted"></i>
                        <h6 class="text-muted">No Recent Sales</h6>
                    </td>
                </tr>
            `;
            return;
        }
        
        container.innerHTML = sales.map(sale => `
            <tr style="animation: fadeInUp 0.3s ease;">
                <td><strong class="invoice-no">${sale.invoice_no || 'N/A'}</strong></td>
                <td>${this.escapeHtml(sale.customer_name || 'Walk-in Customer')}</td>
                <td><strong>${this.formatCurrency(sale.total_amount || 0)}</strong></td>
                <td>${new Date(sale.sale_date).toLocaleDateString()}</td>
                <td>
                    <span class="payment-method" style="
                        padding: 4px 12px;
                        border-radius: 20px;
                        font-size: 12px;
                        font-weight: 600;
                        background: ${sale.payment_method === 'card' ? '#e3f2fd' : 
                                     sale.payment_method === 'upi' ? '#e8f5e9' : '#fff3e0'};
                        color: ${sale.payment_method === 'card' ? '#1976d2' : 
                                sale.payment_method === 'upi' ? '#2e7d32' : '#f57c00'};
                    ">
                        ${(sale.payment_method || 'cash').toUpperCase()}
                    </span>
                </td>
                <td>
                    <span class="status-badge" style="
                        padding: 4px 12px;
                        border-radius: 20px;
                        font-size: 12px;
                        font-weight: 600;
                        background: ${sale.payment_status === 'paid' ? '#e8f5e9' : '#ffebee'};
                        color: ${sale.payment_status === 'paid' ? '#2e7d32' : '#c62828'};
                    ">
                        ${(sale.payment_status || 'paid').toUpperCase()}
                    </span>
                </td>
            </tr>
        `).join('');
    }

    updateQuickStats(stats) {
        // These are already updated in updateStatsCards
        // Additional quick stats can be updated here if needed
    }

    updateLastUpdated() {
        const lastUpdated = document.getElementById('lastUpdated');
        if (lastUpdated) {
            const now = new Date();
            const timeString = now.toLocaleTimeString([], { 
                hour: '2-digit', 
                minute: '2-digit',
                second: '2-digit'
            });
            lastUpdated.textContent = timeString;
            
            // Add animation
            lastUpdated.style.animation = 'none';
            setTimeout(() => {
                lastUpdated.style.animation = 'pulse 0.5s ease';
            }, 10);
        }
    }

    handleQuickAction(action) {
        console.log("Quick action triggered:", action);
        
        // Add click animation
        const btn = document.querySelector(`[data-action="${action}"]`);
        if (btn) {
            btn.style.transform = 'scale(0.95)';
            setTimeout(() => {
                btn.style.transform = 'scale(1)';
            }, 150);
        }
        
        switch (action) {
            case 'new_sale':
                if (window.posSystem?.loadPage) {
                    window.posSystem.loadPage('pos');
                } else {
                    window.location.hash = '#pos';
                }
                break;
            case 'add_product':
                if (window.posSystem?.loadPage) {
                    window.posSystem.loadPage('products');
                } else {
                    window.location.hash = '#products';
                }
                break;
            case 'add_customer':
                if (window.posSystem?.loadPage) {
                    window.posSystem.loadPage('customers');
                } else {
                    window.location.hash = '#customers';
                }
                break;
            case 'view_reports':
                if (window.posSystem?.loadPage) {
                    window.posSystem.loadPage('reports');
                } else {
                    window.location.hash = '#reports';
                }
                break;
            default:
                console.warn('Unknown quick action:', action);
        }
    }

    showLoadingState() {
        // Remove existing loader
        this.hideLoadingState();
        
        const dashboardContent = document.querySelector('.dashboard-content');
        if (dashboardContent) {
            const loader = document.createElement('div');
            loader.className = 'dashboard-loader';
            loader.innerHTML = `
                <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;" role="status">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <p class="mt-3" style="color: #4361ee; font-weight: 500;">Loading dashboard data...</p>
            `;
            loader.style.cssText = `
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: rgba(255, 255, 255, 0.9);
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                z-index: 1000;
                border-radius: 10px;
            `;
            dashboardContent.style.position = 'relative';
            dashboardContent.appendChild(loader);
        }
    }

    hideLoadingState() {
        const loader = document.querySelector('.dashboard-loader');
        if (loader) {
            loader.remove();
        }
    }

    showErrorMessage(message) {
        this.showNotification(message, 'danger');
    }

    showWarningMessage(message) {
        this.showNotification(message, 'warning');
    }

    showNotification(message, type = 'info') {
        // Remove existing notifications
        const existing = document.querySelectorAll('.dashboard-notification');
        existing.forEach(n => n.remove());
        
        const colors = {
            danger: { bg: '#f8d7da', text: '#721c24', border: '#f5c6cb' },
            warning: { bg: '#fff3cd', text: '#856404', border: '#ffeaa7' },
            info: { bg: '#d1ecf1', text: '#0c5460', border: '#bee5eb' },
            success: { bg: '#d4edda', text: '#155724', border: '#c3e6cb' }
        };
        
        const color = colors[type] || colors.info;
        
        const notification = document.createElement('div');
        notification.className = 'dashboard-notification';
        notification.innerHTML = `
            <div class="d-flex align-items-center justify-content-between">
                <div class="d-flex align-items-center">
                    <i class="fas ${type === 'danger' ? 'fa-exclamation-circle' : 
                                  type === 'warning' ? 'fa-exclamation-triangle' : 
                                  type === 'success' ? 'fa-check-circle' : 'fa-info-circle'} me-2"></i>
                    <span>${message}</span>
                </div>
                <button type="button" class="btn-close" onclick="this.parentElement.parentElement.remove()"></button>
            </div>
        `;
        notification.style.cssText = `
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 1060;
            min-width: 300px;
            padding: 15px;
            background: ${color.bg};
            color: ${color.text};
            border: 1px solid ${color.border};
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            animation: slideInRight 0.3s ease;
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    // Helper methods
    formatCurrency(amount) {
        const num = parseFloat(amount);
        if (isNaN(num)) return '₹0.00';
        return '₹' + num.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    formatNumber(num) {
        const number = parseInt(num);
        if (isNaN(number)) return '0';
        return number.toLocaleString('en-IN');
    }

    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
}

// Add CSS animations
const dashboardStyles = `
    @keyframes pulse {
        0% { transform: scale(1); }
        50% { transform: scale(1.05); }
        100% { transform: scale(1); }
    }
    
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    .quick-action-btn {
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .quick-action-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.1);
    }
    
    .stat-card {
        transition: transform 0.3s ease;
    }
    
    .stat-card:hover {
        transform: translateY(-5px);
    }
`;

// Add styles to document
if (!document.querySelector('#dashboard-animations')) {
    const style = document.createElement('style');
    style.id = 'dashboard-animations';
    style.textContent = dashboardStyles;
    document.head.appendChild(style);
}

// Initialize function that can be called from outside
function initDashboard() {
    console.log("Initializing dashboard...");
    
    // Check if we're on dashboard page
    const dashboardContent = document.querySelector('.dashboard-content');
    if (dashboardContent) {
        console.log("Dashboard detected, initializing module...");
        
        // Clean up previous module if exists
        if (window.currentPageModule && typeof window.currentPageModule.cleanup === 'function') {
            window.currentPageModule.cleanup();
        }
        
        // Initialize dashboard module
        window.currentPageModule = new DashboardModule();
        
        // Wait a bit for DOM to be fully ready
        setTimeout(() => {
            window.currentPageModule.init();
        }, 300);
    } else {
        console.log("Dashboard not detected on this page");
    }
}

// Auto-initialize when DOM is ready
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboard);
} else {
    initDashboard();
}

// Listen for SPA navigation
if (window.posSystem && window.posSystem.loadPage) {
    const originalLoadPage = window.posSystem.loadPage;
    window.posSystem.loadPage = function(page) {
        // Clean up current module before navigation
        if (window.currentPageModule && typeof window.currentPageModule.cleanup === 'function') {
            window.currentPageModule.cleanup();
            window.currentPageModule = null;
        }
        
        // Call original loadPage
        return originalLoadPage.call(this, page);
    };
}

// Make initDashboard available globally
window.initDashboard = initDashboard;