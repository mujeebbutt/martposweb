/**
 * Products Management System
 * Complete working system with backend integration
 */

class ProductsManager {
    constructor() {
        this.allProducts = [];
        this.currentPage = 1;
        this.productsPerPage = 25;
        this.totalPages = 1;
        this.selectedProducts = new Set();
        this.categories = [];
        this.initialized = false;
        
        // Initialize when class is instantiated
        this.init();
    }

    async init() {
        if (this.initialized) return;
        
        try {
            console.log('Initializing Products Manager...');
            
            // Load categories and products
            await Promise.all([
                this.loadCategories(),
                this.loadProducts()
            ]);
            
            // Setup all event listeners
            this.setupEventListeners();
            this.setupImageUpload();
            
            this.initialized = true;
            console.log('Products Manager initialized successfully');
            
        } catch (error) {
            console.error('Failed to initialize products manager:', error);
            this.showError('Failed to initialize products system. Please refresh the page.');
        }
    }

    async loadCategories() {
        try {
            console.log('Loading categories...');
            
            // Try to get categories from API first
            const response = await fetch('php/api/products/get_categories.php');
            const data = await response.json();
            
            if (data.success) {
                this.categories = data.categories || [];
                console.log('Categories loaded from API:', this.categories);
            } else {
                // Fallback: Extract categories from existing products or use defaults
                this.categories = await this.extractCategoriesFromProducts();
                console.log('Categories extracted from products:', this.categories);
            }
            
            this.populateCategoryFilters();
            
        } catch (error) {
            console.error('Error loading categories:', error);
            // Use default categories as fallback
            this.categories = [
                { id: 'grocery', name: 'Grocery' },
                { id: 'beverages', name: 'Beverages' },
                { id: 'snacks', name: 'Snacks' },
                { id: 'dairy', name: 'Dairy' },
                { id: 'frozen', name: 'Frozen' },
                { id: 'household', name: 'Household' },
                { id: 'personal-care', name: 'Personal Care' }
            ];
            this.populateCategoryFilters();
        }
    }

    async extractCategoriesFromProducts() {
        if (this.allProducts.length === 0) {
            return this.categories; // Return existing categories or empty
        }
        
        // Extract unique categories from products
        const categoriesSet = new Set();
        this.allProducts.forEach(product => {
            if (product.category) {
                categoriesSet.add(product.category);
            }
        });
        
        // Convert to array of objects
        return Array.from(categoriesSet).map(cat => ({
            id: cat.toLowerCase().replace(/\s+/g, '-'),
            name: cat
        }));
    }

    populateCategoryFilters() {
        const categoryFilter = document.getElementById('categoryFilter');
        const categorySelect = document.getElementById('categorySelect');
        
        if (categoryFilter) {
            categoryFilter.innerHTML = '<option value="">All Categories</option>';
            this.categories.forEach(cat => {
                const option = document.createElement('option');
                option.value = cat.id;
                option.textContent = cat.name;
                categoryFilter.appendChild(option);
            });
        }
        
        if (categorySelect) {
            categorySelect.innerHTML = '<option value="">Select Category</option>';
            this.categories.forEach(cat => {
                const option = document.createElement('option');
                option.value = cat.id;
                option.textContent = cat.name;
                categorySelect.appendChild(option);
            });
        }
    }

    async loadProducts() {
        try {
            this.showLoading();
            console.log('Loading products from API...');
            
            const response = await fetch('php/api/products/get_product.php');
            const data = await response.json();

            if (data.success) {
                this.allProducts = data.products || [];
                console.log(`Loaded ${this.allProducts.length} products`);
                this.renderTable();
                this.updatePagination();
            } else {
                console.error('API Error:', data.message);
                this.showError(data.message || 'Failed to load products');
            }
        } catch (error) {
            console.error('Fetch error:', error);
            this.showError('Connection failed. Please check your internet connection.');
        }
    }

    showLoading() {
        const tbody = document.getElementById('productsTableBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center">
                        <div class="loading-spinner">
                            <i class="fas fa-spinner fa-spin"></i> Loading products...
                        </div>
                    </td>
                </tr>`;
        }
    }

    showError(message) {
        const tbody = document.getElementById('productsTableBody');
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center text-danger">
                        <i class="fas fa-exclamation-triangle"></i> ${message}
                        <button class="btn btn-sm btn-outline-primary mt-2" onclick="productsManager.loadProducts()">
                            <i class="fas fa-redo"></i> Retry
                        </button>
                    </td>
                </tr>`;
        }
    }

    renderTable() {
        const tbody = document.getElementById('productsTableBody');
        if (!tbody) {
            console.error('Table body not found!');
            return;
        }

        const filteredProducts = this.getFilteredProducts();
        const startIndex = (this.currentPage - 1) * this.productsPerPage;
        const endIndex = startIndex + this.productsPerPage;
        const pageProducts = filteredProducts.slice(startIndex, endIndex);

        if (pageProducts.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="10" class="text-center">
                        No products found. Try changing your search or filters.
                    </td>
                </tr>`;
            return;
        }

        let html = '';
        pageProducts.forEach(product => {
            const isSelected = this.selectedProducts.has(product.id);
            const statusClass = this.getStatusClass(product.stock);
            const statusText = this.getStatusText(product.stock);
            
            // Fix image URL - ensure it's absolute
            let imageUrl = product.image_url;
            if (imageUrl && !imageUrl.startsWith('http')) {
                if (imageUrl.startsWith('uploads/')) {
                    imageUrl = window.location.origin + '/mart-pos/' + imageUrl;
                } else if (!imageUrl.startsWith('/')) {
                    imageUrl = window.location.origin + '/mart-pos/uploads/products/' + imageUrl;
                }
            }
            
            html += `
                <tr data-product-id="${product.id}" class="${isSelected ? 'selected' : ''}">
                    <td>
                        <input type="checkbox" class="product-checkbox" 
                               value="${product.id}" ${isSelected ? 'checked' : ''}>
                    </td>
                    <td>${product.id}</td>
                    <td>
                        <div class="product-info">
                            ${imageUrl ? 
                                `<img src="${imageUrl}" alt="${product.name}" class="product-thumb" onerror="this.style.display='none'">` : 
                                `<div class="product-thumb-placeholder">
                                    <i class="fas fa-box"></i>
                                </div>`}
                            <div>
                                <strong>${product.name}</strong>
                                ${product.description ? 
                                    `<small>${product.description.substring(0, 50)}${product.description.length > 50 ? '...' : ''}</small>` : ''}
                            </div>
                        </div>
                    </td>
                    <td>${product.barcode || 'N/A'}</td>
                    <td><span class="category-tag">${product.category || 'General'}</span></td>
                    <td>₹${parseFloat(product.cost_price || 0).toFixed(2)}</td>
                    <td>₹${parseFloat(product.price || 0).toFixed(2)}</td>
                    <td>
                        <div class="stock-info">
                            <span class="stock-value">${product.stock}</span>
                            ${product.min_stock && product.stock <= product.min_stock ? 
                                '<span class="low-stock-indicator" title="Below minimum stock"></span>' : ''}
                        </div>
                    </td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>
                        <div class="table-actions">
                            <button class="btn-icon edit-btn" onclick="productsManager.editProduct(${product.id})" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>
                            <button class="btn-icon delete-btn" onclick="productsManager.deleteProduct(${product.id})" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>
                            <button class="btn-icon view-btn" onclick="productsManager.viewProduct(${product.id})" title="View">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;
        });

        tbody.innerHTML = html;
        this.updatePaginationInfo(filteredProducts.length);
        this.setupCheckboxListeners();
    }

    getFilteredProducts() {
        const searchTerm = document.getElementById('productSearch')?.value.toLowerCase() || '';
        const category = document.getElementById('categoryFilter')?.value || '';
        const stockStatus = document.getElementById('stockFilter')?.value || '';

        return this.allProducts.filter(product => {
            // Search filter
            const matchesSearch = 
                product.name.toLowerCase().includes(searchTerm) || 
                (product.barcode && product.barcode.toLowerCase().includes(searchTerm)) ||
                (product.description && product.description.toLowerCase().includes(searchTerm));

            // Category filter
            const matchesCategory = !category || 
                (product.category && product.category.toLowerCase() === category.toLowerCase());

            // Stock status filter
            let matchesStock = true;
            if (stockStatus === 'in-stock') matchesStock = product.stock > 10;
            if (stockStatus === 'low-stock') matchesStock = product.stock > 0 && product.stock <= 10;
            if (stockStatus === 'out-of-stock') matchesStock = product.stock <= 0;

            return matchesSearch && matchesCategory && matchesStock;
        });
    }

    getStatusClass(stock) {
        if (stock <= 0) return 'status-out-of-stock';
        if (stock <= 10) return 'status-low-stock';
        return 'status-in-stock';
    }

    getStatusText(stock) {
        if (stock <= 0) return 'Out of Stock';
        if (stock <= 10) return 'Low Stock';
        return 'In Stock';
    }

    setupCheckboxListeners() {
        const checkboxes = document.querySelectorAll('.product-checkbox');
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        
        // Individual checkboxes
        checkboxes.forEach(cb => {
            cb.addEventListener('change', (e) => {
                const productId = parseInt(e.target.value);
                if (e.target.checked) {
                    this.selectedProducts.add(productId);
                } else {
                    this.selectedProducts.delete(productId);
                }
                this.updateBulkActions();
                this.updateSelectAllState();
            });
        });

        // Select all checkbox
        if (selectAllCheckbox) {
            selectAllCheckbox.addEventListener('change', (e) => {
                const isChecked = e.target.checked;
                checkboxes.forEach(cb => {
                    cb.checked = isChecked;
                    const productId = parseInt(cb.value);
                    if (isChecked) {
                        this.selectedProducts.add(productId);
                    } else {
                        this.selectedProducts.delete(productId);
                    }
                });
                this.updateBulkActions();
            });
        }
    }

    updateSelectAllState() {
        const selectAllCheckbox = document.getElementById('selectAllCheckbox');
        if (!selectAllCheckbox) return;

        const checkboxes = document.querySelectorAll('.product-checkbox');
        const checkedCount = Array.from(checkboxes).filter(cb => cb.checked).length;
        
        selectAllCheckbox.checked = checkedCount > 0 && checkedCount === checkboxes.length;
        selectAllCheckbox.indeterminate = checkedCount > 0 && checkedCount < checkboxes.length;
    }

    updateBulkActions() {
        const bulkActions = document.getElementById('bulkActions');
        const selectedCount = document.getElementById('selectedCount');
        
        if (bulkActions && selectedCount) {
            if (this.selectedProducts.size > 0) {
                bulkActions.style.display = 'flex';
                selectedCount.textContent = `${this.selectedProducts.size} product${this.selectedProducts.size > 1 ? 's' : ''} selected`;
            } else {
                bulkActions.style.display = 'none';
            }
        }
    }

    updatePaginationInfo(totalFiltered) {
        const showingFrom = document.getElementById('showingFrom');
        const showingTo = document.getElementById('showingTo');
        const totalItems = document.getElementById('totalItems');
        
        const start = (this.currentPage - 1) * this.productsPerPage + 1;
        const end = Math.min(start + this.productsPerPage - 1, totalFiltered);
        
        if (showingFrom) showingFrom.textContent = start;
        if (showingTo) showingTo.textContent = end;
        if (totalItems) totalItems.textContent = totalFiltered;
    }

    updatePagination() {
        const filteredProducts = this.getFilteredProducts();
        this.totalPages = Math.ceil(filteredProducts.length / this.productsPerPage);
        
        const prevBtn = document.getElementById('prevPageBtn');
        const nextBtn = document.getElementById('nextPageBtn');
        const pageNumbers = document.getElementById('pageNumbers');
        
        if (prevBtn) prevBtn.disabled = this.currentPage === 1;
        if (nextBtn) nextBtn.disabled = this.currentPage === this.totalPages || this.totalPages === 0;
        
        if (pageNumbers) {
            pageNumbers.innerHTML = '';
            const maxVisiblePages = 5;
            let startPage = Math.max(1, this.currentPage - Math.floor(maxVisiblePages / 2));
            let endPage = Math.min(this.totalPages, startPage + maxVisiblePages - 1);
            
            if (endPage - startPage + 1 < maxVisiblePages) {
                startPage = Math.max(1, endPage - maxVisiblePages + 1);
            }
            
            for (let i = startPage; i <= endPage; i++) {
                const pageBtn = document.createElement('button');
                pageBtn.className = `page-number ${i === this.currentPage ? 'active' : ''}`;
                pageBtn.textContent = i;
                pageBtn.addEventListener('click', () => {
                    this.currentPage = i;
                    this.renderTable();
                });
                pageNumbers.appendChild(pageBtn);
            }
        }
    }

    setupEventListeners() {
        console.log('Setting up event listeners...');
        
        // Add Product Button
        const addProductBtn = document.getElementById('addProductBtn');
        if (addProductBtn) {
            addProductBtn.addEventListener('click', () => this.openModal());
            console.log('Add product button listener added');
        } else {
            console.error('Add product button not found!');
        }
        
        // Refresh Button
        const refreshBtn = document.getElementById('refreshProductsBtn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.loadProducts());
        }
        
        // Search Input
        const searchInput = document.getElementById('productSearch');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                this.currentPage = 1;
                this.renderTable();
            });
        }
        
        // Filter Selects
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            categoryFilter.addEventListener('change', () => {
                this.currentPage = 1;
                this.renderTable();
            });
        }
        
        const stockFilter = document.getElementById('stockFilter');
        if (stockFilter) {
            stockFilter.addEventListener('change', () => {
                this.currentPage = 1;
                this.renderTable();
            });
        }
        
        // Clear buttons
        const clearSearchBtn = document.getElementById('clearSearchBtn');
        if (clearSearchBtn) {
            clearSearchBtn.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                this.currentPage = 1;
                this.renderTable();
            });
        }
        
        const clearFiltersBtn = document.getElementById('clearFiltersBtn');
        if (clearFiltersBtn) {
            clearFiltersBtn.addEventListener('click', () => {
                if (searchInput) searchInput.value = '';
                if (categoryFilter) categoryFilter.value = '';
                if (stockFilter) stockFilter.value = '';
                this.currentPage = 1;
                this.renderTable();
            });
        }
        
        // Clear selection
        const clearSelectionBtn = document.getElementById('clearSelectionBtn');
        if (clearSelectionBtn) {
            clearSelectionBtn.addEventListener('click', () => {
                this.selectedProducts.clear();
                document.querySelectorAll('.product-checkbox').forEach(cb => cb.checked = false);
                this.updateBulkActions();
                this.updateSelectAllState();
            });
        }
        
        // Bulk delete
        const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
        if (bulkDeleteBtn) {
            bulkDeleteBtn.addEventListener('click', () => this.bulkDeleteProducts());
        }
        
        // Export
        const exportBtn = document.getElementById('exportProductsBtn');
        if (exportBtn) {
            exportBtn.addEventListener('click', () => this.exportProducts());
        }
        
        // Import
        const importBtn = document.getElementById('importProductsBtn');
        if (importBtn) {
            importBtn.addEventListener('click', () => this.openImportModal());
        }
        
        // Modal controls
        const closeModalBtn = document.getElementById('closeModalBtn');
        if (closeModalBtn) {
            closeModalBtn.addEventListener('click', () => this.closeModal());
        }
        
        const cancelBtn = document.getElementById('cancelBtn');
        if (cancelBtn) {
            cancelBtn.addEventListener('click', () => this.closeModal());
        }
        
        // Save product
        const saveProductBtn = document.getElementById('saveProductBtn');
        if (saveProductBtn) {
            saveProductBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.saveProduct();
            });
        }
        
        // Generate barcode
        const generateBarcodeBtn = document.getElementById('generateBarcodeBtn');
        if (generateBarcodeBtn) {
            generateBarcodeBtn.addEventListener('click', () => this.generateBarcode());
        }
        
        // Pagination
        const prevPageBtn = document.getElementById('prevPageBtn');
        if (prevPageBtn) {
            prevPageBtn.addEventListener('click', () => this.changePage(-1));
        }
        
        const nextPageBtn = document.getElementById('nextPageBtn');
        if (nextPageBtn) {
            nextPageBtn.addEventListener('click', () => this.changePage(1));
        }
        
        const pageSizeSelect = document.getElementById('pageSizeSelect');
        if (pageSizeSelect) {
            pageSizeSelect.addEventListener('change', (e) => {
                this.productsPerPage = parseInt(e.target.value);
                this.currentPage = 1;
                this.renderTable();
            });
        }
        
        // Close modal on outside click
        window.addEventListener('click', (e) => {
            const modal = document.getElementById('productModal');
            if (e.target === modal) {
                this.closeModal();
            }
        });
        
        // Enter key in search
        if (searchInput) {
            searchInput.addEventListener('keypress', (e) => {
                if (e.key === 'Enter') {
                    this.currentPage = 1;
                    this.renderTable();
                }
            });
        }
        
        console.log('All event listeners added successfully');
    }

    changePage(direction) {
        const newPage = this.currentPage + direction;
        if (newPage >= 1 && newPage <= this.totalPages) {
            this.currentPage = newPage;
            this.renderTable();
        }
    }

    setupImageUpload() {
        const uploadArea = document.getElementById('imageUploadArea');
        const fileInput = document.getElementById('productImage');
        const uploadPlaceholder = document.getElementById('uploadPlaceholder');
        const imagePreview = document.getElementById('imagePreview');
        const previewImage = document.getElementById('previewImage');
        const removeImageBtn = document.getElementById('removeImageBtn');

        if (!uploadArea || !fileInput) {
            console.warn('Image upload elements not found');
            return;
        }

        uploadArea.addEventListener('click', () => fileInput.click());
        
        fileInput.addEventListener('change', (e) => {
            const file = e.target.files[0];
            if (file && file.type.startsWith('image/')) {
                if (file.size > 2 * 1024 * 1024) { // 2MB limit
                    this.showNotification('Image size should be less than 2MB', 'error');
                    return;
                }
                
                const reader = new FileReader();
                reader.onload = (e) => {
                    previewImage.src = e.target.result;
                    uploadPlaceholder.style.display = 'none';
                    imagePreview.style.display = 'block';
                };
                reader.readAsDataURL(file);
            } else {
                this.showNotification('Please select a valid image file', 'error');
            }
        });

        if (removeImageBtn) {
            removeImageBtn.addEventListener('click', (e) => {
                e.stopPropagation();
                fileInput.value = '';
                previewImage.src = '';
                imagePreview.style.display = 'none';
                uploadPlaceholder.style.display = 'flex';
            });
        }
    }

    generateBarcode() {
        const barcodeInput = document.getElementById('barcode');
        if (!barcodeInput) return;
        
        // Generate EAN-13 barcode (13 digits)
        let barcode = '89'; // India country code
        for (let i = 0; i < 10; i++) {
            barcode += Math.floor(Math.random() * 10);
        }
        
        // Calculate check digit
        let sum = 0;
        for (let i = 0; i < 12; i++) {
            const digit = parseInt(barcode[i]);
            sum += (i % 2 === 0) ? digit : digit * 3;
        }
        const checkDigit = (10 - (sum % 10)) % 10;
        
        barcodeInput.value = barcode + checkDigit;
        this.showNotification('Barcode generated!', 'success');
    }

    openModal(product = null) {
        const modal = document.getElementById('productModal');
        const modalTitle = document.getElementById('modalTitle');
        const productId = document.getElementById('productId');
        
        if (!modal || !modalTitle) {
            console.error('Modal elements not found');
            return;
        }
        
        if (product) {
            modalTitle.textContent = 'Edit Product';
            productId.value = product.id;
            
            // Fill form with product data
            document.getElementById('productName').value = product.name || '';
            document.getElementById('barcode').value = product.barcode || '';
            document.getElementById('categorySelect').value = product.category || '';
            document.getElementById('costPrice').value = product.cost_price || 0;
            document.getElementById('salePrice').value = product.price || 0;
            document.getElementById('stock').value = product.stock || 0;
            document.getElementById('minStock').value = product.min_stock || 10;
            document.getElementById('supplier').value = product.supplier || '';
            document.getElementById('description').value = product.description || '';
            
            // Handle image preview
            const previewImage = document.getElementById('previewImage');
            const uploadPlaceholder = document.getElementById('uploadPlaceholder');
            const imagePreview = document.getElementById('imagePreview');
            
            if (product.image_url) {
                previewImage.src = product.image_url;
                uploadPlaceholder.style.display = 'none';
                imagePreview.style.display = 'block';
            } else {
                uploadPlaceholder.style.display = 'flex';
                imagePreview.style.display = 'none';
            }
        } else {
            modalTitle.textContent = 'Add New Product';
            productId.value = '';
            
            // Reset form
            const form = document.getElementById('productForm');
            if (form) form.reset();
            
            // Reset image upload
            const uploadPlaceholder = document.getElementById('uploadPlaceholder');
            const imagePreview = document.getElementById('imagePreview');
            const fileInput = document.getElementById('productImage');
            
            if (uploadPlaceholder) uploadPlaceholder.style.display = 'flex';
            if (imagePreview) imagePreview.style.display = 'none';
            if (fileInput) fileInput.value = '';
            
            // Auto-generate barcode for new product
            this.generateBarcode();
        }
        
        modal.style.display = 'block';
        document.getElementById('productName')?.focus();
    }

    closeModal() {
        const modal = document.getElementById('productModal');
        if (modal) {
            modal.style.display = 'none';
        }
        
        // Reset form
        const form = document.getElementById('productForm');
        if (form) {
            form.reset();
        }
    }

    async saveProduct() {
        if (!this.validateForm()) return;
        
        const formData = new FormData();
        const productId = document.getElementById('productId').value;
        const isEdit = !!productId;
        
        // Add form data to FormData
        formData.append('id', productId);
        formData.append('productName', document.getElementById('productName').value.trim());
        formData.append('barcode', document.getElementById('barcode').value.trim());
        formData.append('category', document.getElementById('categorySelect').value);
        formData.append('costPrice', document.getElementById('costPrice').value);
        formData.append('salePrice', document.getElementById('salePrice').value);
        formData.append('stock', document.getElementById('stock').value);
        formData.append('minStock', document.getElementById('minStock').value || 10);
        formData.append('supplier', document.getElementById('supplier').value.trim());
        formData.append('description', document.getElementById('description').value.trim());
        
        // Add image file if selected
        const imageInput = document.getElementById('productImage');
        if (imageInput.files[0]) {
            formData.append('productImage', imageInput.files[0]);
        }
        
        const endpoint = isEdit ? 
            'php/api/products/update_product.php' : 
            'php/api/products/add_product.php';
        
        const saveBtn = document.getElementById('saveProductBtn');
        const originalText = saveBtn.innerHTML;
        
        try {
            saveBtn.disabled = true;
            saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
            
            console.log('Saving product to:', endpoint);
            
            const response = await fetch(endpoint, {
                method: 'POST',
                body: formData
                // Don't set Content-Type header - let browser set it for FormData
            });
            
            console.log('Response received:', response.status);
            const result = await response.json();
            console.log('Result:', result);
            
            if (result.success) {
                this.showNotification(
                    isEdit ? 'Product updated successfully!' : 'Product added successfully!', 
                    'success'
                );
                this.closeModal();
                await this.loadProducts();
                
                if (!isEdit && result.productId) {
                    // Optionally open edit mode for the new product
                    // this.editProduct(result.productId);
                }
            } else {
                this.showNotification(result.message || 'Failed to save product', 'error');
            }
        } catch (error) {
            console.error('Save error:', error);
            this.showNotification('Network error. Please check your connection and try again.', 'error');
        } finally {
            saveBtn.disabled = false;
            saveBtn.innerHTML = originalText;
        }
    }

    validateForm() {
        const name = document.getElementById('productName')?.value.trim();
        const barcode = document.getElementById('barcode')?.value.trim();
        const category = document.getElementById('categorySelect')?.value;
        const costPrice = parseFloat(document.getElementById('costPrice')?.value);
        const salePrice = parseFloat(document.getElementById('salePrice')?.value);
        const stock = parseInt(document.getElementById('stock')?.value);
        
        if (!name) {
            this.showNotification('Product name is required', 'error');
            return false;
        }
        
        if (!barcode) {
            this.showNotification('Barcode/SKU is required', 'error');
            return false;
        }
        
        if (!category) {
            this.showNotification('Please select a category', 'error');
            return false;
        }
        
        if (isNaN(costPrice) || costPrice < 0) {
            this.showNotification('Please enter a valid cost price', 'error');
            return false;
        }
        
        if (isNaN(salePrice) || salePrice < 0) {
            this.showNotification('Please enter a valid sale price', 'error');
            return false;
        }
        
        if (salePrice < costPrice) {
            this.showNotification('Sale price cannot be less than cost price', 'warning');
            return false;
        }
        
        if (isNaN(stock) || stock < 0) {
            this.showNotification('Please enter a valid stock quantity', 'error');
            return false;
        }
        
        return true;
    }

    async editProduct(id) {
        try {
            console.log('Editing product ID:', id);
            const response = await fetch(`php/api/products/get_product.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.product) {
                this.openModal(data.product);
            } else {
                this.showNotification(data.message || 'Product not found', 'error');
            }
        } catch (error) {
            console.error('Edit error:', error);
            this.showNotification('Failed to load product', 'error');
        }
    }

    async deleteProduct(id) {
        if (!confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
            return;
        }
        
        try {
            const response = await fetch(`php/api/products/delete_product.php?id=${id}`);
            const result = await response.json();
            
            if (result.success) {
                this.showNotification('Product deleted successfully!', 'success');
                await this.loadProducts();
            } else {
                this.showNotification(result.message || 'Failed to delete product', 'error');
            }
        } catch (error) {
            console.error('Delete error:', error);
            this.showNotification('Network error. Please try again.', 'error');
        }
    }

    async bulkDeleteProducts() {
        if (this.selectedProducts.size === 0) return;
        
        if (!confirm(`Are you sure you want to delete ${this.selectedProducts.size} product(s)? This action cannot be undone.`)) {
            return;
        }
        
        try {
            // Since we don't have bulk delete endpoint, delete one by one
            let successCount = 0;
            let failCount = 0;
            
            for (const productId of this.selectedProducts) {
                try {
                    const response = await fetch(`php/api/products/delete_product.php?id=${productId}`);
                    const result = await response.json();
                    
                    if (result.success) {
                        successCount++;
                    } else {
                        failCount++;
                    }
                } catch (error) {
                    failCount++;
                }
            }
            
            this.showNotification(
                `Deleted ${successCount} product(s) successfully. Failed: ${failCount}`,
                successCount > 0 ? 'success' : 'error'
            );
            
            this.selectedProducts.clear();
            this.updateBulkActions();
            await this.loadProducts();
            
        } catch (error) {
            console.error('Bulk delete error:', error);
            this.showNotification('Network error during bulk delete', 'error');
        }
    }

    async viewProduct(id) {
        try {
            const response = await fetch(`php/api/products/get_product.php?id=${id}`);
            const data = await response.json();
            
            if (data.success && data.product) {
                const product = data.product;
                
                // Create and show view modal
                const modalContent = `
                    <div class="product-detail-view">
                        <div class="product-header">
                            ${product.image_url ? 
                                `<img src="${product.image_url}" alt="${product.name}" class="product-detail-image" onerror="this.style.display='none'">` : 
                                `<div class="product-detail-image placeholder">
                                    <i class="fas fa-box"></i>
                                </div>`}
                            <div>
                                <h3>${product.name}</h3>
                                <p class="text-muted">${product.description || 'No description available'}</p>
                            </div>
                        </div>
                        <div class="product-details-grid">
                            <div class="detail-item">
                                <span class="detail-label">ID:</span>
                                <span class="detail-value">${product.id}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Barcode:</span>
                                <span class="detail-value">${product.barcode || 'N/A'}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Category:</span>
                                <span class="detail-value">${product.category || 'General'}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Cost Price:</span>
                                <span class="detail-value">₹${parseFloat(product.cost_price || 0).toFixed(2)}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Sale Price:</span>
                                <span class="detail-value">₹${parseFloat(product.price || 0).toFixed(2)}</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Stock:</span>
                                <span class="detail-value">${product.stock} units</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Min Stock:</span>
                                <span class="detail-value">${product.min_stock || 10} units</span>
                            </div>
                            <div class="detail-item">
                                <span class="detail-label">Supplier:</span>
                                <span class="detail-value">${product.supplier || 'N/A'}</span>
                            </div>
                        </div>
                    </div>
                `;
                
                const modal = document.createElement('div');
                modal.className = 'modal';
                modal.innerHTML = `
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3>Product Details</h3>
                            <button class="modal-close" onclick="this.closest('.modal').remove()">&times;</button>
                        </div>
                        ${modalContent}
                        <div class="modal-footer">
                            <button class="btn btn-primary" onclick="productsManager.editProduct(${id}); this.closest('.modal').remove()">
                                <i class="fas fa-edit"></i> Edit
                            </button>
                            <button class="btn" onclick="this.closest('.modal').remove()">Close</button>
                        </div>
                    </div>
                `;
                
                document.body.appendChild(modal);
                modal.style.display = 'block';
            }
        } catch (error) {
            console.error('View error:', error);
            this.showNotification('Failed to load product details', 'error');
        }
    }

    exportProducts() {
        try {
            if (this.allProducts.length === 0) {
                this.showNotification('No products to export', 'warning');
                return;
            }
            
            const headers = ['ID', 'Name', 'Barcode', 'Category', 'Cost Price', 'Sale Price', 'Stock', 'Min Stock', 'Supplier', 'Description'];
            const csvRows = [headers.join(',')];
            
            this.allProducts.forEach(product => {
                const row = [
                    product.id,
                    `"${(product.name || '').replace(/"/g, '""')}"`,
                    product.barcode || '',
                    product.category || '',
                    product.cost_price || 0,
                    product.price || 0,
                    product.stock || 0,
                    product.min_stock || 10,
                    `"${(product.supplier || '').replace(/"/g, '""')}"`,
                    `"${(product.description || '').replace(/"/g, '""')}"`
                ];
                csvRows.push(row.join(','));
            });
            
            const csvContent = csvRows.join('\n');
            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `products_${new Date().toISOString().split('T')[0]}.csv`;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
            
            this.showNotification('Products exported successfully!', 'success');
        } catch (error) {
            console.error('Export error:', error);
            this.showNotification('Failed to export products', 'error');
        }
    }

    openImportModal() {
        this.showNotification('Import feature coming soon!', 'info');
        // You can implement the import modal here
    }

    showNotification(message, type = 'info') {
        // Check if notification system exists
        if (typeof showNotification === 'function') {
            showNotification(message, type);
            return;
        }
        
        // Fallback notification
        alert(`${type.toUpperCase()}: ${message}`);
    }
}

// Global initialization
window.productsManager = null;

// Function to initialize products page
function initProductsPage() {
    if (!window.productsManager) {
        window.productsManager = new ProductsManager();
        console.log('Products Manager initialized globally');
    }
    return window.productsManager;
}

// Auto-initialize if DOM is already loaded
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        // Only initialize if we're on the products page
        if (document.getElementById('productsTableBody')) {
            initProductsPage();
        }
    });
} else {
    // DOM already loaded
    if (document.getElementById('productsTableBody')) {
        initProductsPage();
    }
}

// Make functions globally available
window.initProductsPage = initProductsPage;