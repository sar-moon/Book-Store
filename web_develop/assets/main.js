// Form validation
document.addEventListener('DOMContentLoaded', function() {
    // Registration form validation for password fields
    const passwordField = document.getElementById('password');
    const confirmPasswordField = document.getElementById('confirm_password');
    
    if (passwordField && confirmPasswordField) {
        const validatePasswordFields = () => {
            // Password length validation
            if (passwordField.value.length > 0 && passwordField.value.length < 6) {
                passwordField.setCustomValidity('Password must be at least 6 characters long.');
            } else {
                passwordField.setCustomValidity('');
            }

            // Password match validation
            if (passwordField.value !== confirmPasswordField.value) {
                confirmPasswordField.setCustomValidity('Passwords do not match.');
            } else {
                confirmPasswordField.setCustomValidity('');
            }
        };

        passwordField.addEventListener('input', validatePasswordFields);
        confirmPasswordField.addEventListener('input', validatePasswordFields);
    }
    
    // Price input validation
    const priceInputs = document.querySelectorAll('input[type="number"][step="0.01"]');
    priceInputs.forEach(input => {
        input.addEventListener('change', function() {
            if (this.value < 0) {
                this.value = 0;
            }
        });
    });
    
    // Add to cart animation
    const addToCartButtons = document.querySelectorAll('.btn:not([disabled])');
    addToCartButtons.forEach(button => {
        if (button.textContent.includes('Add to Cart')) {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const originalText = this.textContent;
                this.textContent = 'Added! ✓';
                this.style.background = '#27ae60';
                
                setTimeout(() => {
                    this.textContent = originalText;
                    this.style.background = '';
                    window.location.href = this.href;
                }, 1000);
            });
        }
    });

    // Dropdown toggle logic
    const dropdowns = document.querySelectorAll('.dropdown');
    dropdowns.forEach(dropdown => {
        const dropbtn = dropdown.querySelector('a'); // Linkii menu sanaa
        if (dropbtn) {
            dropbtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                // Dropdown biroo cufuuf
                dropdowns.forEach(d => {
                    if (d !== dropdown) d.classList.remove('active');
                });
                
                // Kan ammaa kana togglee (banuu/cufuu) gochuuf
                dropdown.classList.toggle('active');
            });
        }
    });
    
    // Search form validation
    const searchForm = document.querySelector('.search-bar form');
    if (searchForm) {
        searchForm.addEventListener('submit', function(e) {
            const searchInput = this.querySelector('input[name="search"]');
            if (searchInput.value.trim() === '') {
                e.preventDefault();
                alert('Please enter a search term');
            }
        });
    }

    // Checkout payment method toggling
    const paymentMethodRadios = document.querySelectorAll('form[data-validate] input[name="payment_method"]');
    if (paymentMethodRadios.length > 0) {
        const togglePaymentInfo = () => {
            const selectedValue = document.querySelector('form[data-validate] input[name="payment_method"]:checked').value;
            const telebirrInfo = document.getElementById('telebirr-info');
            const cbeInfo = document.getElementById('cbe-info');

            if (selectedValue === 'telebirr') {
                if(telebirrInfo) telebirrInfo.style.display = 'block';
                if(cbeInfo) cbeInfo.style.display = 'none';
            } else if (selectedValue === 'cbe' || selectedValue === 'cbe_birr') {
                if(telebirrInfo) telebirrInfo.style.display = 'none';
                if(cbeInfo) cbeInfo.style.display = 'block';
            }
        };

        paymentMethodRadios.forEach(radio => {
            radio.addEventListener('change', togglePaymentInfo);
        });

        togglePaymentInfo(); // Initial call to show info for default checked radio
    }

    // Bakka biraa gaafa xuqnu dropdown akka cufamuuf
    window.addEventListener('click', function() {
        dropdowns.forEach(d => d.classList.remove('active'));
    });
});

// Cart functionality (simplified - can be enhanced with AJAX)
function updateCartQuantity(bookId, action) {
    // This would typically make an AJAX call
    console.log(`Updating book ${bookId}: ${action}`);
}

// Image preview for file upload
function previewImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        
        reader.onload = function(e) {
            const preview = document.getElementById('image-preview');
            if (preview) {
                preview.src = e.target.result;
                preview.style.display = 'block';
            }
        }
        
        reader.readAsDataURL(input.files[0]);
    }
}

// Add to any file input
const fileInputs = document.querySelectorAll('input[type="file"]');
fileInputs.forEach(input => {
    input.addEventListener('change', function() {
        previewImage(this);
    });
});

// Smooth scroll to sections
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

/* --- Global Modal Functions --- */

let deleteBookUrl = '';
window.showDeleteModal = function(url) {
    deleteBookUrl = url;
    const modal = document.getElementById('deleteModal');
    if (modal) modal.style.display = 'flex';
};

window.closeDeleteModal = function() {
    const modal = document.getElementById('deleteModal');
    if (modal) modal.style.display = 'none';
};

window.confirmDeleteAction = function() {
    if (deleteBookUrl) window.location.href = deleteBookUrl;
};

let paymentOrderUrl = '';
window.showPaymentModal = function(url) {
    paymentOrderUrl = url;
    const modal = document.getElementById('paymentModal');
    if (modal) modal.style.display = 'flex';
};

window.closePaymentModal = function() {
    const modal = document.getElementById('paymentModal');
    if (modal) modal.style.display = 'none';
};

window.confirmPaymentAction = function() {
    if (paymentOrderUrl) {
        const btn = document.querySelector('#paymentModal .btn-payment-yes');
        if (btn) {
            // Animation spinner itti dabaluuf
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';
            btn.style.pointerEvents = 'none'; // Click lammataa dhorkuuf
            btn.style.opacity = '0.8';
        }
        window.location.href = paymentOrderUrl;
    }
};