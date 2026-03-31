/**
 * Mart POS - Complete POS Module
 * Connects with PHP backend for real-time operations
 */

class POSModule {
    constructor() {
        this.cart = [];
        this.products = [];
        this.categories = [];
        this.taxRate = 13; // Default tax rate
        this.discount = 0;
        this.discountType = 'percentage';
        this.selectedCategory = 'all';
        
        // API endpoints - adjust these to match your actual paths
        this.baseUrl = window.posSystem?.basePath || '/mart-pos/';
        this.apiEndpoints = {
            getProducts: this.baseUrl + 'php/api/sales/get_products.php',
            getCategories: this.baseUrl + 'php/api/sales/get_categories.php',
            createSale: this.baseUrl + 'php/api/sales/create_sale.php',
            searchProducts: this.baseUrl + 'php/api/sales/search_products.php'
        };
        
        // DOM elements cache
        this.elements = {};
        
        // Initialize
        this.init();
    }

    /**
     * Initialize the POS module
     */
    async init() {
        console.log('POS Module Initializing...');
        
        // Cache DOM elements
        this.cacheElements();
        
        // Setup event listeners
        this.setupEventListeners();
        
        // Load initial data
        await this.loadCategories();
        await this.loadProducts();
        
        // Update cart display
        this.updateCartDisplay();
        
        console.log('POS Module Ready');
    }

    /**
     * Cache DOM elements for better performance
     */
    cacheElements() {
        this.elements = {
            productSearch: document.getElementById('productSearch'),
            productsGrid: document.querySelector('.products-grid'),
            cartItems: document.querySelector('.cart-items'),
            cartCount: document.getElementById('cartCount'),
            emptyCart: document.querySelector('.empty-cart'),
            subtotalAmount: document.querySelector('.subtotal-amount'),
            discountAmount: document.querySelector('.discount-amount'),
            taxAmount: document.querySelector('.tax-amount'),
            totalAmount: document.querySelector('.total-amount'),
            discountValue: document.getElementById('discountValue'),
            discountType: document.getElementById('discountType'),
            clearCartBtn: document.querySelector('.clear-cart'),
            checkoutBtn: document.querySelector('.checkout'),
            categoryBtns: document.querySelectorAll('.category-btn'),
            productCategories: document.querySelector('.product-categories'),
            paymentModal: document.querySelector('.payment-modal'),
            amountReceived: document.getElementById('amountReceived'),
            changeDue: document.getElementById('changeDue'),
            paymentTotal: document.getElementById('paymentTotal'),
            paymentMethods: document.querySelectorAll('.payment-method-btn'),
            confirmPaymentBtn: document.querySelector('.confirm-payment'),
            cancelPaymentBtn: document.querySelector('.cancel-payment'),
            closeModalBtns: document.querySelectorAll('.close-modal')
        };
    }

    /**
     * Setup all event listeners
     */
    setupEventListeners() {
        // Product search
        if (this.elements.productSearch) {
            this.elements.productSearch.addEventListener('input', (e) => {
                this.handleSearch(e.target.value);
            });
            
            // Add keyboard shortcuts
            this.elements.productSearch.addEventListener('keydown', (e) => {
                if (e.key === 'Escape') {
                    e.target.value = '';
                    this.handleSearch('');
                }
                if (e.key === 'F2') {
                    e.preventDefault();
                    this.showBarcodeScanner();
                }
            });
        }

        // Category selection
        if (this.elements.categoryBtns) {
            this.elements.categoryBtns.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    this.selectCategory(e.target.dataset.category);
                });
            });
        }

        // Discount handling
        if (this.elements.discountValue) {
            this.elements.discountValue.addEventListener('input', (e) => {
                this.discount = parseFloat(e.target.value) || 0;
                this.calculateTotals();
            });
        }

        if (this.elements.discountType) {
            this.elements.discountType.addEventListener('change', (e) => {
                this.discountType = e.target.value;
                this.calculateTotals();
            });
        }

        // Cart actions
        if (this.elements.clearCartBtn) {
            this.elements.clearCartBtn.addEventListener('click', () => this.clearCart());
        }

        if (this.elements.checkoutBtn) {
            this.elements.checkoutBtn.addEventListener('click', () => this.initiateCheckout());
        }

        // Payment modal
        if (this.elements.amountReceived) {
            this.elements.amountReceived.addEventListener('input', () => this.calculateChange());
        }

        if (this.elements.paymentMethods) {
            this.elements.paymentMethods.forEach(btn => {
                btn.addEventListener('click', (e) => {
                    this.selectPaymentMethod(e.target.closest('.payment-method-btn').dataset.method);
                });
            });
        }

        if (this.elements.confirmPaymentBtn) {
            this.elements.confirmPaymentBtn.addEventListener('click', () => this.completePayment());
        }

        if (this.elements.cancelPaymentBtn) {
            this.elements.cancelPaymentBtn.addEventListener('click', () => this.hidePaymentModal());
        }

        // Close modal buttons
        if (this.elements.closeModalBtns) {
            this.elements.closeModalBtns.forEach(btn => {
                btn.addEventListener('click', () => {
                    const modal = btn.closest('.modal');
                    if (modal) modal.classList.remove('active');
                });
            });
        }

        // Keyboard shortcuts
        document.addEventListener('keydown', (e) => {
            if (e.ctrlKey && e.key === 'q') {
                e.preventDefault();
                this.clearCart();
            }
            if (e.ctrlKey && e.key === 'Enter') {
                e.preventDefault();
                if (this.cart.length > 0) this.initiateCheckout();
            }
        });

        // Handle clicks outside modal
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('modal')) {
                e.target.classList.remove('active');
            }
        });
    }

    /**
     * Load product categories from backend
     */
    async loadCategories() {
        try {
            const response = await fetch(this.apiEndpoints.getCategories);
            if (!response.ok) throw new Error('Failed to fetch categories');
            
            const data = await response.json();
            if (data.success) {
                this.categories = data.categories || [];
                this.renderCategories();
            }
        } catch (error) {
            console.error('Error loading categories:', error);
            // Use default categories
            this.categories = [
                { id: 'all', name: 'All' },
                { id: 'electronics', name: 'Electronics' },
                { id: 'clothing', name: 'Clothing' },
                { id: 'groceries', name: 'Groceries' }
            ];
            this.renderCategories();
        }
    }

    /**
     * Load products from backend
     */
    async loadProducts() {
        try {
            this.showLoading(true);
            
            const url = new URL(this.apiEndpoints.getProducts);
            if (this.selectedCategory !== 'all') {
                url.searchParams.append('category_id', this.selectedCategory);
            }
            
            const response = await fetch(url);
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            
            const data = await response.json();
            
            if (data.success) {
                this.products = data.products || data.data || [];
                console.log(`Loaded ${this.products.length} products`);
                this.renderProducts();
            } else {
                throw new Error(data.message || 'Failed to load products');
            }
        } catch (error) {
            console.error('Error loading products:', error);
            this.showError('Failed to load products. Using demo data.');
            this.products = this.getDemoProducts();
            this.renderProducts();
        } finally {
            this.showLoading(false);
        }
    }

    /**
     * Get demo products for fallback
     */
    getDemoProducts() {
        return [
            { id: 1, name: 'Sample Product 1', price: 10.00, stock: 50, barcode: '1001', category_name: 'Electronics' },
            { id: 2, name: 'Sample Product 2', price: 25.50, stock: 30, barcode: '1002', category_name: 'Clothing' },
            { id: 3, name: 'Sample Product 3', price: 5.99, stock: 100, barcode: '1003', category_name: 'Groceries' },
            { id: 4, name: 'Sample Product 4', price: 15.75, stock: 20, barcode: '1004', category_name: 'Electronics' },
            { id: 5, name: 'Sample Product 5', price: 8.25, stock: 0, barcode: '1005', category_name: 'Groceries' }
        ];
    }

    /**
     * Render categories in UI
     */
    renderCategories() {
        if (!this.elements.productCategories) return;
        
        const categoriesHtml = this.categories.map(cat => `
            <button class="category-btn ${this.selectedCategory === cat.id ? 'active' : ''}" 
                    data-category="${cat.id}">
                ${cat.name}
            </button>
        `).join('');
        
        this.elements.productCategories.innerHTML = categoriesHtml;
        
        // Re-attach event listeners
        this.elements.productCategories.querySelectorAll('.category-btn').forEach(btn => {
            btn.addEventListener('click', (e) => {
                this.selectCategory(e.target.dataset.category);
            });
        });
    }

    /**
     * Select category and filter products
     */
    async selectCategory(categoryId) {
        this.selectedCategory = categoryId;
        
        // Update active state
        if (this.elements.productCategories) {
            this.elements.productCategories.querySelectorAll('.category-btn').forEach(btn => {
                btn.classList.toggle('active', btn.dataset.category === categoryId);
            });
        }
        
        // Reload products for selected category
        await this.loadProducts();
    }

    /**
     * Handle product search
     */
    async handleSearch(searchTerm) {
        if (searchTerm.trim() === '') {
            await this.loadProducts();
            return;
        }
        
        try {
            this.showLoading(true);
            
            const url = new URL(this.apiEndpoints.searchProducts || this.apiEndpoints.getProducts);
            url.searchParams.append('search', searchTerm);
            
            const response = await fetch(url);
            if (!response.ok) throw new Error('Search failed');
            
            const data = await response.json();
            if (data.success) {
                const searchResults = data.products || data.data || [];
                this.renderProducts(searchResults);
            }
        } catch (error) {
            console.error('Search error:', error);
            // Fallback to client-side search
            const filtered = this.products.filter(product => 
                product.name.toLowerCase().includes(searchTerm.toLowerCase()) ||
                (product.barcode && product.barcode.includes(searchTerm))
            );
            this.renderProducts(filtered);
        } finally {
            this.showLoading(false);
        }
    }

    /**
     * Render products in grid
     */
    renderProducts(products = this.products) {
        if (!this.elements.productsGrid) return;
        
        if (products.length === 0) {
            this.elements.productsGrid.innerHTML = `
                <div class="no-results">
                    <i class="fas fa-search fa-2x"></i>
                    <h4>No products found</h4>
                    <p>Try a different search term</p>
                </div>
            `;
            return;
        }
        
        const productsHtml = products.map(product => {
            const isOutOfStock = parseInt(product.stock) <= 0;
            const isLowStock = parseInt(product.stock) < 10 && !isOutOfStock;
            
            return `
                <div class="product-card ${isOutOfStock ? 'out-of-stock' : ''}" 
                     data-id="${product.id}"
                     onclick="window.posModule.addToCart(${product.id})">
                    <div class="product-image">
                        <i class="fas fa-shopping-bag"></i>
                        ${isLowStock ? '<span class="low-stock-badge">Low</span>' : ''}
                    </div>
                    <div class="product-info">
                        <h4 title="${this.escapeHtml(product.name)}">
                            ${this.truncateText(product.name, 30)}
                        </h4>
                        <div class="product-price">$${parseFloat(product.price).toFixed(2)}</div>
                        <div class="product-stock ${isLowStock ? 'low-stock' : ''}">
                            Stock: ${product.stock}
                        </div>
                        ${product.barcode ? `<div class="product-barcode">${product.barcode}</div>` : ''}
                    </div>
                </div>
            `;
        }).join('');
        
        this.elements.productsGrid.innerHTML = productsHtml;
    }

    /**
     * Add product to cart
     */
    addToCart(productId) {
        const product = this.products.find(p => p.id == productId);
        if (!product) {
            this.showError('Product not found');
            return;
        }
        
        if (parseInt(product.stock) <= 0) {
            this.showError('Item is out of stock!');
            return;
        }
        
        const existingItem = this.cart.find(item => item.id == productId);
        
        if (existingItem) {
            if (existingItem.quantity < product.stock) {
                existingItem.quantity++;
            } else {
                this.showError('Cannot exceed available stock!');
                return;
            }
        } else {
            this.cart.push({
                id: product.id,
                name: product.name,
                price: parseFloat(product.price),
                quantity: 1,
                maxStock: parseInt(product.stock)
            });
        }
        
        // Add animation effect
        this.showAddToCartAnimation(productId);
        
        // Update UI
        this.updateCartDisplay();
    }

    /**
     * Change item quantity in cart
     */
    changeQuantity(productId, delta) {
        const item = this.cart.find(i => i.id == productId);
        if (!item) return;
        
        const newQuantity = item.quantity + delta;
        
        if (newQuantity <= 0) {
            this.cart = this.cart.filter(i => i.id != productId);
        } else if (newQuantity <= item.maxStock) {
            item.quantity = newQuantity;
        } else {
            this.showError('Maximum stock reached');
            return;
        }
        
        this.updateCartDisplay();
    }

    /**
     * Remove item from cart
     */
    removeFromCart(productId) {
        this.cart = this.cart.filter(item => item.id != productId);
        this.updateCartDisplay();
    }

    /**
     * Clear entire cart
     */
    clearCart() {
        if (this.cart.length === 0) return;
        
        if (confirm('Are you sure you want to clear the cart?')) {
            this.cart = [];
            this.updateCartDisplay();
            this.showSuccess('Cart cleared');
        }
    }

    /**
     * Update cart display
     */
    updateCartDisplay() {
        if (!this.elements.cartItems || !this.elements.emptyCart) return;
        
        // Update cart counter
        if (this.elements.cartCount) {
            const totalItems = this.cart.reduce((sum, item) => sum + item.quantity, 0);
            this.elements.cartCount.textContent = `${totalItems} ${totalItems === 1 ? 'item' : 'items'}`;
        }
        
        if (this.cart.length === 0) {
            this.elements.cartItems.innerHTML = '';
            this.elements.emptyCart.style.display = 'block';
            this.calculateTotals();
            return;
        }
        
        this.elements.emptyCart.style.display = 'none';
        
        // Render cart items
        const cartHtml = this.cart.map(item => `
            <div class="cart-item">
                <div class="cart-item-details">
                    <span class="item-name">${this.escapeHtml(item.name)}</span>
                    <span class="item-price">$${(item.price * item.quantity).toFixed(2)}</span>
                </div>
                <div class="cart-item-controls">
                    <button class="qty-btn" onclick="window.posModule.changeQuantity(${item.id}, -1)">
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="qty-val">${item.quantity}</span>
                    <button class="qty-btn" onclick="window.posModule.changeQuantity(${item.id}, 1)">
                        <i class="fas fa-plus"></i>
                    </button>
                    <button class="remove-btn" onclick="window.posModule.removeFromCart(${item.id})" title="Remove">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `).join('');
        
        this.elements.cartItems.innerHTML = cartHtml;
        
        // Calculate totals
        this.calculateTotals();
    }

    /**
     * Calculate and update totals
     */
    calculateTotals() {
        const subtotal = this.cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        
        let discountAmount = 0;
        if (this.discountType === 'percentage') {
            discountAmount = subtotal * (this.discount / 100);
        } else {
            discountAmount = Math.min(this.discount, subtotal);
        }
        
        const taxableAmount = Math.max(0, subtotal - discountAmount);
        const taxAmount = taxableAmount * (this.taxRate / 100);
        const total = taxableAmount + taxAmount;
        
        // Update UI
        this.updateSummaryDisplay(subtotal, discountAmount, taxAmount, total);
    }

    /**
     * Update summary display
     */
    updateSummaryDisplay(subtotal, discount, tax, total) {
        const formatCurrency = (amount) => `$${amount.toFixed(2)}`;
        
        if (this.elements.subtotalAmount) {
            this.elements.subtotalAmount.textContent = formatCurrency(subtotal);
        }
        if (this.elements.discountAmount) {
            this.elements.discountAmount.textContent = formatCurrency(discount);
        }
        if (this.elements.taxAmount) {
            this.elements.taxAmount.textContent = formatCurrency(tax);
        }
        if (this.elements.totalAmount) {
            this.elements.totalAmount.textContent = formatCurrency(total);
        }
    }

    /**
     * Initiate checkout process
     */
    initiateCheckout() {
        if (this.cart.length === 0) {
            this.showError('Cart is empty');
            return;
        }
        
        // Calculate final total
        const totalText = this.elements.totalAmount?.textContent || '$0.00';
        const total = parseFloat(totalText.replace('$', ''));
        
        // Show payment modal
        this.showPaymentModal(total);
    }

    /**
     * Show payment modal
     */
    showPaymentModal(total) {
        if (!this.elements.paymentModal) return;
        
        // Set total amount
        if (this.elements.paymentTotal) {
            this.elements.paymentTotal.textContent = `$${total.toFixed(2)}`;
        }
        
        // Reset payment fields
        if (this.elements.amountReceived) {
            this.elements.amountReceived.value = '';
        }
        if (this.elements.changeDue) {
            this.elements.changeDue.textContent = '$0.00';
        }
        
        // Set default payment method
        this.selectedPaymentMethod = 'cash';
        this.updatePaymentMethodSelection();
        
        // Show modal
        this.elements.paymentModal.classList.add('active');
        
        // Focus on amount received input
        setTimeout(() => {
            if (this.elements.amountReceived) {
                this.elements.amountReceived.focus();
            }
        }, 100);
    }

    /**
     * Hide payment modal
     */
    hidePaymentModal() {
        if (this.elements.paymentModal) {
            this.elements.paymentModal.classList.remove('active');
        }
    }

    /**
     * Select payment method
     */
    selectPaymentMethod(method) {
        this.selectedPaymentMethod = method;
        this.updatePaymentMethodSelection();
    }

    /**
     * Update payment method selection UI
     */
    updatePaymentMethodSelection() {
        if (!this.elements.paymentMethods) return;
        
        this.elements.paymentMethods.forEach(btn => {
            const isActive = btn.dataset.method === this.selectedPaymentMethod;
            btn.classList.toggle('active', isActive);
        });
        
        // Auto-fill amount received for cash payments
        if (this.selectedPaymentMethod === 'cash' && this.elements.paymentTotal) {
            const total = parseFloat(this.elements.paymentTotal.textContent.replace('$', ''));
            if (this.elements.amountReceived) {
                this.elements.amountReceived.value = total.toFixed(2);
                this.calculateChange();
            }
        } else if (this.elements.amountReceived) {
            this.elements.amountReceived.value = '';
            this.calculateChange();
        }
    }

    /**
     * Calculate change due
     */
    calculateChange() {
        if (!this.elements.amountReceived || !this.elements.changeDue || !this.elements.paymentTotal) return;
        
        const amountReceived = parseFloat(this.elements.amountReceived.value) || 0;
        const total = parseFloat(this.elements.paymentTotal.textContent.replace('$', ''));
        const change = Math.max(0, amountReceived - total);
        
        this.elements.changeDue.textContent = `$${change.toFixed(2)}`;
        
        // Update change color
        if (change > 0) {
            this.elements.changeDue.style.color = '#28a745';
        } else {
            this.elements.changeDue.style.color = '#dc3545';
        }
    }

    /**
     * Complete payment and create sale
     */
    async completePayment() {
        if (this.cart.length === 0) {
            this.showError('Cart is empty');
            return;
        }
        
        const totalText = this.elements.totalAmount?.textContent || '$0.00';
        const total = parseFloat(totalText.replace('$', ''));
        
        const amountReceived = parseFloat(this.elements.amountReceived?.value) || 0;
        
        if (this.selectedPaymentMethod === 'cash' && amountReceived < total) {
            this.showError('Amount received is less than total');
            return;
        }
        
        if (!confirm('Complete this sale?')) {
            return;
        }
        
        try {
            this.showLoading(true);
            
            // Prepare sale data
            const saleData = {
                items: this.cart,
                subtotal: parseFloat(this.elements.subtotalAmount?.textContent.replace('$', '') || 0),
                discount: parseFloat(this.elements.discountAmount?.textContent.replace('$', '') || 0),
                tax: parseFloat(this.elements.taxAmount?.textContent.replace('$', '') || 0),
                total: total,
                payment_method: this.selectedPaymentMethod,
                amount_paid: amountReceived,
                change: amountReceived - total
            };
            
            // Send to backend
            const response = await fetch(this.apiEndpoints.createSale, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(saleData)
            });
            
            const result = await response.json();
            
            if (result.success) {
                // Show success message
                this.showSuccess(`Sale completed! Invoice: ${result.invoice || result.data?.invoice_no}`);
                
                // Print receipt
                this.printReceipt(result.invoice || result.data?.invoice_no, saleData);
                
                // Clear cart
                this.cart = [];
                this.updateCartDisplay();
                
                // Reload products to update stock
                await this.loadProducts();
                
                // Hide payment modal
                this.hidePaymentModal();
            } else {
                throw new Error(result.message || 'Checkout failed');
            }
        } catch (error) {
            console.error('Checkout error:', error);
            this.showError('Checkout failed: ' + error.message);
        } finally {
            this.showLoading(false);
        }
    }

    /**
     * Print receipt
     */
    printReceipt(invoiceNumber, saleData) {
        try {
            // Get receipt template
            const receiptTemplate = document.getElementById('receiptTemplate');
            if (!receiptTemplate) {
                console.warn('Receipt template not found');
                return;
            }
            
            // Clone the template
            const receipt = receiptTemplate.cloneNode(true);
            receipt.style.display = 'block';
            receipt.id = 'printReceipt';
            
            // Populate receipt data
            const receiptDate = receipt.querySelector('#receiptDate');
            const receiptInvoice = receipt.querySelector('#receiptInvoice');
            const receiptItems = receipt.querySelector('#receiptItems');
            const receiptSubtotal = receipt.querySelector('#receiptSubtotal');
            const receiptTax = receipt.querySelector('#receiptTax');
            const receiptDiscount = receipt.querySelector('#receiptDiscount');
            const receiptTotal = receipt.querySelector('#receiptTotal');
            const receiptPayment = receipt.querySelector('#receiptPayment');
            const receiptChange = receipt.querySelector('#receiptChange');
            
            if (receiptDate) {
                receiptDate.textContent = new Date().toLocaleString();
            }
            
            if (receiptInvoice) {
                receiptInvoice.textContent = invoiceNumber;
            }
            
            if (receiptItems) {
                receiptItems.innerHTML = this.cart.map(item => `
                    <tr>
                        <td>${this.escapeHtml(item.name)}</td>
                        <td>${item.quantity}</td>
                        <td>$${item.price.toFixed(2)}</td>
                        <td>$${(item.price * item.quantity).toFixed(2)}</td>
                    </tr>
                `).join('');
            }
            
            if (receiptSubtotal) receiptSubtotal.textContent = `$${saleData.subtotal.toFixed(2)}`;
            if (receiptTax) receiptTax.textContent = `$${saleData.tax.toFixed(2)}`;
            if (receiptDiscount) receiptDiscount.textContent = `$${saleData.discount.toFixed(2)}`;
            if (receiptTotal) receiptTotal.textContent = `$${saleData.total.toFixed(2)}`;
            if (receiptPayment) receiptPayment.textContent = saleData.payment_method.toUpperCase();
            if (receiptChange) receiptChange.textContent = `$${Math.max(0, saleData.change).toFixed(2)}`;
            
            // Add to document
            document.body.appendChild(receipt);
            
            // Print receipt
            const printWindow = window.open('', '_blank');
            printWindow.document.write(`
                <html>
                    <head>
                        <title>Receipt - ${invoiceNumber}</title>
                        <style>
                            body { font-family: monospace; margin: 0; padding: 20px; }
                            .receipt { max-width: 300px; margin: 0 auto; }
                            h2 { text-align: center; margin-bottom: 10px; }
                            table { width: 100%; border-collapse: collapse; margin: 10px 0; }
                            th, td { padding: 5px; border-bottom: 1px dashed #ccc; }
                            .total { font-weight: bold; font-size: 1.2em; }
                            .footer { text-align: center; margin-top: 20px; }
                            @media print { 
                                body { padding: 0; }
                                .no-print { display: none; }
                            }
                        </style>
                    </head>
                    <body>
                        ${receipt.innerHTML}
                        <div class="footer no-print">
                            <button onclick="window.print()">Print Receipt</button>
                            <button onclick="window.close()">Close</button>
                        </div>
                    </body>
                </html>
            `);
            printWindow.document.close();
            
            // Auto-print
            setTimeout(() => {
                printWindow.print();
                printWindow.close();
            }, 500);
            
            // Remove receipt from DOM
            document.body.removeChild(receipt);
            
        } catch (error) {
            console.error('Print receipt error:', error);
        }
    }

    /**
     * Show barcode scanner
     */
    showBarcodeScanner() {
        // This would integrate with a barcode scanner library
        // For now, just focus on search with barcode hint
        if (this.elements.productSearch) {
            this.elements.productSearch.value = '';
            this.elements.productSearch.focus();
            this.elements.productSearch.placeholder = 'Scan barcode or enter code...';
        }
    }

    /**
     * Show loading state
     */
    showLoading(isLoading) {
        const loadingOverlay = document.getElementById('loadingOverlay') || this.createLoadingOverlay();
        loadingOverlay.style.display = isLoading ? 'flex' : 'none';
    }

    /**
     * Create loading overlay
     */
    createLoadingOverlay() {
        const overlay = document.createElement('div');
        overlay.id = 'loadingOverlay';
        overlay.style.cssText = `
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(255,255,255,0.9);
            display: none;
            align-items: center;
            justify-content: center;
            z-index: 9999;
            flex-direction: column;
        `;
        overlay.innerHTML = `
            <div class="spinner-border text-primary" style="width: 3rem; height: 3rem;"></div>
            <p class="mt-3">Processing...</p>
        `;
        document.body.appendChild(overlay);
        return overlay;
    }

    /**
     * Show error message
     */
    showError(message) {
        this.showNotification(message, 'error');
    }

    /**
     * Show success message
     */
    showSuccess(message) {
        this.showNotification(message, 'success');
    }

    /**
     * Show notification
     */
    showNotification(message, type = 'info') {
        // Remove existing notifications
        document.querySelectorAll('.pos-notification').forEach(n => n.remove());
        
        const notification = document.createElement('div');
        notification.className = `pos-notification ${type}`;
        notification.innerHTML = `
            <div class="notification-content">
                <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : 
                               type === 'success' ? 'fa-check-circle' : 
                               'fa-info-circle'}"></i>
                <span>${message}</span>
                <button class="close-notification">&times;</button>
            </div>
        `;
        
        // Add styles
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'error' ? '#dc3545' : 
                        type === 'success' ? '#28a745' : 
                        '#17a2b8'};
            color: white;
            padding: 15px 20px;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 10000;
            animation: slideInRight 0.3s ease;
            max-width: 400px;
        `;
        
        document.body.appendChild(notification);
        
        // Close button
        notification.querySelector('.close-notification').addEventListener('click', () => {
            notification.remove();
        });
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.remove();
            }
        }, 5000);
    }

    /**
     * Show add to cart animation
     */
    showAddToCartAnimation(productId) {
        const productCard = document.querySelector(`.product-card[data-id="${productId}"]`);
        if (!productCard) return;
        
        const clone = productCard.cloneNode(true);
        clone.style.position = 'fixed';
        clone.style.zIndex = '1000';
        clone.style.transition = 'all 0.5s ease';
        clone.style.transform = 'scale(1)';
        clone.style.opacity = '1';
        
        const rect = productCard.getBoundingClientRect();
        clone.style.left = `${rect.left}px`;
        clone.style.top = `${rect.top}px`;
        clone.style.width = `${rect.width}px`;
        clone.style.height = `${rect.height}px`;
        
        document.body.appendChild(clone);
        
        // Animate to cart
        const cartRect = this.elements.cartCount?.getBoundingClientRect() || { left: window.innerWidth - 100, top: 100 };
        
        setTimeout(() => {
            clone.style.transform = 'scale(0.5)';
            clone.style.left = `${cartRect.left}px`;
            clone.style.top = `${cartRect.top}px`;
            clone.style.opacity = '0';
        }, 10);
        
        // Remove after animation
        setTimeout(() => {
            if (clone.parentElement) {
                clone.parentElement.removeChild(clone);
            }
        }, 600);
    }

    /**
     * Utility: Escape HTML
     */
    escapeHtml(text) {
        if (!text) return '';
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Utility: Truncate text
     */
    truncateText(text, maxLength) {
        if (text.length <= maxLength) return text;
        return text.substring(0, maxLength - 3) + '...';
    }
}

// Add CSS animations
const posStyles = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    
    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }
    
    .product-card {
        animation: fadeIn 0.3s ease;
    }
    
    .cart-item {
        animation: fadeIn 0.3s ease;
    }
    
    .low-stock-badge {
        position: absolute;
        top: 5px;
        right: 5px;
        background: #ffc107;
        color: #856404;
        padding: 2px 6px;
        border-radius: 4px;
        font-size: 0.7rem;
        font-weight: bold;
    }
    
    .remove-btn {
        background: #dc3545;
        color: white;
        border: none;
        width: 30px;
        height: 30px;
        border-radius: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s;
    }
    
    .remove-btn:hover {
        background: #c82333;
        transform: scale(1.1);
    }
    
    .spinner-border {
        display: inline-block;
        width: 2rem;
        height: 2rem;
        vertical-align: text-bottom;
        border: 0.25em solid currentColor;
        border-right-color: transparent;
        border-radius: 50%;
        animation: spinner-border .75s linear infinite;
    }
    
    @keyframes spinner-border {
        to { transform: rotate(360deg); }
    }
`;

// Add styles to document
if (!document.querySelector('#pos-animations')) {
    const style = document.createElement('style');
    style.id = 'pos-animations';
    style.textContent = posStyles;
    document.head.appendChild(style);
}

// Initialize POS module when DOM is ready
document.addEventListener('DOMContentLoaded', () => {
    if (document.querySelector('.pos-container')) {
        window.posModule = new POSModule();
    }
});

// Make module available globally
window.POSModule = POSModule;