/**
 * Pet Adoption System - Main JavaScript File
 */

// DOM Content Loaded Event
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Initialize popovers
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    var popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });

    // Auto-hide alerts after 5 seconds
    setTimeout(function() {
        var alerts = document.querySelectorAll('.alert:not(.alert-permanent)');
        alerts.forEach(function(alert) {
            var bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        });
    }, 5000);

    // Smooth scrolling for anchor links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) {
                target.scrollIntoView({
                    behavior: 'smooth',
                    block: 'start'
                });
            }
        });
    });

    // Form validation enhancement
    const forms = document.querySelectorAll('.needs-validation');
    forms.forEach(form => {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        });
    });

    // Image preview for file uploads
    const imageInputs = document.querySelectorAll('input[type="file"][accept*="image"]');
    imageInputs.forEach(input => {
        input.addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const preview = document.getElementById(input.id + '_preview');
                    if (preview) {
                        preview.src = e.target.result;
                        preview.style.display = 'block';
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    });

    // Confirmation dialogs for delete actions
    const deleteButtons = document.querySelectorAll('.btn-delete, .delete-btn');
    deleteButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            const message = this.getAttribute('data-confirm') || 'Are you sure you want to delete this item?';
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });

    // Loading spinner for form submissions (excluding adoption forms)
    const submitButtons = document.querySelectorAll('button[type="submit"]:not(#adoptSubmitBtn)');
    submitButtons.forEach(button => {
        const originalText = button.innerHTML;

        button.addEventListener('click', function(e) {
            const form = this.closest('form');

            // Check form validity first
            if (form && !form.checkValidity()) {
                // Form is invalid, don't show loading
                return;
            }

            // Show loading state
            this.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';
            this.disabled = true;

            // Reset button after 10 seconds as fallback
            setTimeout(() => {
                this.innerHTML = originalText;
                this.disabled = false;
            }, 10000);
        });

        // Reset button on form errors (if page reloads with errors)
        window.addEventListener('load', function() {
            if (document.querySelector('.alert-danger')) {
                button.innerHTML = originalText;
                button.disabled = false;
            }
        });
    });
});

// Utility Functions

/**
 * Show loading spinner
 */
function showLoading(element) {
    if (element) {
        element.innerHTML = '<div class="spinner"></div>';
    }
}

/**
 * Hide loading spinner
 */
function hideLoading(element, originalContent) {
    if (element) {
        element.innerHTML = originalContent || '';
    }
}

/**
 * Show toast notification
 */
function showToast(message, type = 'info') {
    const toastContainer = document.getElementById('toast-container') || createToastContainer();
    
    const toast = document.createElement('div');
    toast.className = `toast align-items-center text-white bg-${type} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${message}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button>
        </div>
    `;
    
    toastContainer.appendChild(toast);
    
    const bsToast = new bootstrap.Toast(toast);
    bsToast.show();
    
    // Remove toast element after it's hidden
    toast.addEventListener('hidden.bs.toast', function() {
        toast.remove();
    });
}

/**
 * Create toast container if it doesn't exist
 */
function createToastContainer() {
    const container = document.createElement('div');
    container.id = 'toast-container';
    container.className = 'toast-container position-fixed top-0 end-0 p-3';
    container.style.zIndex = '1055';
    document.body.appendChild(container);
    return container;
}

/**
 * Format currency
 */
function formatCurrency(amount) {
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD'
    }).format(amount);
}

/**
 * Format date
 */
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

/**
 * Debounce function for search inputs
 */
function debounce(func, wait) {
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

/**
 * AJAX helper function
 */
function ajaxRequest(url, options = {}) {
    const defaultOptions = {
        method: 'GET',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    const config = { ...defaultOptions, ...options };
    
    return fetch(url, config)
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            return response.json();
        })
        .catch(error => {
            console.error('AJAX request failed:', error);
            showToast('An error occurred. Please try again.', 'danger');
            throw error;
        });
}

/**
 * Pet filtering functionality
 */
function initPetFilters() {
    const filterForm = document.getElementById('pet-filter-form');
    if (!filterForm) return;
    
    const filterInputs = filterForm.querySelectorAll('input, select');
    const petCards = document.querySelectorAll('.pet-card');
    
    const debouncedFilter = debounce(function() {
        const filters = {
            species: filterForm.querySelector('#species')?.value || '',
            size: filterForm.querySelector('#size')?.value || '',
            age: filterForm.querySelector('#age')?.value || '',
            search: filterForm.querySelector('#search')?.value.toLowerCase() || ''
        };
        
        petCards.forEach(card => {
            const petData = {
                species: card.getAttribute('data-species') || '',
                size: card.getAttribute('data-size') || '',
                age: parseInt(card.getAttribute('data-age')) || 0,
                name: card.getAttribute('data-name')?.toLowerCase() || '',
                breed: card.getAttribute('data-breed')?.toLowerCase() || ''
            };
            
            let show = true;
            
            // Species filter
            if (filters.species && petData.species !== filters.species) {
                show = false;
            }
            
            // Size filter
            if (filters.size && petData.size !== filters.size) {
                show = false;
            }
            
            // Age filter
            if (filters.age) {
                const ageRange = filters.age.split('-');
                const minAge = parseInt(ageRange[0]);
                const maxAge = parseInt(ageRange[1]) || Infinity;
                
                if (petData.age < minAge || petData.age > maxAge) {
                    show = false;
                }
            }
            
            // Search filter
            if (filters.search && 
                !petData.name.includes(filters.search) && 
                !petData.breed.includes(filters.search)) {
                show = false;
            }
            
            card.style.display = show ? 'block' : 'none';
        });
        
        // Update results count
        const visibleCards = document.querySelectorAll('.pet-card[style*="block"], .pet-card:not([style*="none"])');
        const resultsCount = document.getElementById('results-count');
        if (resultsCount) {
            resultsCount.textContent = `${visibleCards.length} pet(s) found`;
        }
    }, 300);
    
    filterInputs.forEach(input => {
        input.addEventListener('input', debouncedFilter);
        input.addEventListener('change', debouncedFilter);
    });
}

// Initialize pet filters when DOM is loaded
document.addEventListener('DOMContentLoaded', initPetFilters);
