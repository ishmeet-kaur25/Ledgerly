// ===== DARK MODE FUNCTIONS (MUST BE FIRST) =====
function initDarkMode() {
    const savedTheme = localStorage.getItem('ledgerly_theme');
    if (savedTheme === 'dark') {
        document.body.classList.add('dark-mode');
        const toggleBtn = document.getElementById('themeToggle');
        if (toggleBtn) toggleBtn.textContent = '☀️';
    }
}

function toggleDarkMode() {
    document.body.classList.toggle('dark-mode');
    const isDark = document.body.classList.contains('dark-mode');
    const toggleBtn = document.getElementById('themeToggle');
    
    if (isDark) {
        localStorage.setItem('ledgerly_theme', 'dark');
        if (toggleBtn) toggleBtn.textContent = '☀️';
    } else {
        localStorage.setItem('ledgerly_theme', 'light');
        if (toggleBtn) toggleBtn.textContent = '🌙';
    }
}

// ===== HAMBURGER MENU & PAGE LOAD =====
document.addEventListener('DOMContentLoaded', function () {

    // Initialize Dark Mode FIRST
    initDarkMode();

    const hamburger = document.getElementById('hamburger');
    const navLinks = document.getElementById('navLinks');

    if (hamburger && navLinks) {
        hamburger.addEventListener('click', function () {
            navLinks.classList.toggle('open');
        });
        document.addEventListener('click', function (e) {
            if (!hamburger.contains(e.target) && !navLinks.contains(e.target)) {
                navLinks.classList.remove('open');
            }
        });
    }

    // Auto-hide alerts after 4 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
        setTimeout(function () {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(function () { alert.remove(); }, 500);
        }, 4000);
    });

    // Active nav link highlight
    const currentPage = window.location.pathname.split('/').pop();
    document.querySelectorAll('.navbar-links a').forEach(function (link) {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });

    // Active sidebar link highlight
    document.querySelectorAll('.sidebar-menu a').forEach(function (link) {
        if (link.getAttribute('href') === currentPage) {
            link.classList.add('active');
        }
    });

    // Add Dark Mode toggle event listener
    const toggleBtn = document.getElementById('themeToggle');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function(e) {
            e.preventDefault();
            toggleDarkMode();
        });
    }

});

// ===== REGISTER FORM VALIDATION =====
function validateRegister() {
    clearErrors();
    let valid = true;

    const name = document.getElementById('reg_name');
    const email = document.getElementById('reg_email');
    const password = document.getElementById('reg_password');
    const confirm = document.getElementById('reg_confirm');

    if (name && name.value.trim().length < 2) {
        showError(name, 'Name must be at least 2 characters.');
        valid = false;
    }
    if (email && !email.value.includes('@')) {
        showError(email, 'Enter a valid email address.');
        valid = false;
    }
    if (password && password.value.length < 6) {
        showError(password, 'Password must be at least 6 characters.');
        valid = false;
    }
    if (confirm && password && confirm.value !== password.value) {
        showError(confirm, 'Passwords do not match.');
        valid = false;
    }
    return valid;
}

// ===== LOGIN FORM VALIDATION =====
function validateLogin() {
    clearErrors();
    let valid = true;

    const email = document.getElementById('log_email');
    const password = document.getElementById('log_password');

    if (email && !email.value.includes('@')) {
        showError(email, 'Enter a valid email address.');
        valid = false;
    }
    if (password && password.value.trim() === '') {
        showError(password, 'Password cannot be empty.');
        valid = false;
    }
    return valid;
}

// ===== PRODUCT FORM VALIDATION =====
function validateProduct() {
    clearErrors();
    let valid = true;

    const name = document.getElementById('prod_name');
    const price = document.getElementById('prod_price');
    const quantity = document.getElementById('prod_quantity');

    if (name && name.value.trim() === '') {
        showError(name, 'Product name is required.');
        valid = false;
    }
    if (price && (isNaN(price.value) || parseFloat(price.value) < 0)) {
        showError(price, 'Enter a valid price.');
        valid = false;
    }
    if (quantity && (isNaN(quantity.value) || parseInt(quantity.value) < 0)) {
        showError(quantity, 'Enter a valid quantity.');
        valid = false;
    }
    return valid;
}

// ===== BILL CALCULATOR =====
function calculateBillTotal() {
    const rows = document.querySelectorAll('.bill-row');
    let total = 0;

    rows.forEach(function(row) {
        const qty = parseFloat(row.querySelector('.bill-qty')?.value) || 0;
        const price = parseFloat(row.querySelector('.bill-price')?.value) || 0;
        const sub = qty * price;
        const subEl = row.querySelector('.bill-sub');
        if (subEl) subEl.textContent = '₹' + sub.toFixed(2);
        total += sub;
    });

    const totalEl = document.getElementById('billTotal');
    if (totalEl) totalEl.textContent = '₹' + total.toFixed(2);
}

// ===== ADD BILL ROW =====
function addBillRow() {
    const container = document.getElementById('billRows');
    if (!container) return;

    const row = document.createElement('div');
    row.className = 'bill-row form-row';
    row.style.marginBottom = '10px';
    row.innerHTML = `
        <div class="form-group">
            <input type="text" name="item_name[]" placeholder="Item name" required>
        </div>
        <div class="form-group">
            <input type="number" name="item_qty[]" placeholder="Qty" class="bill-qty" min="1" value="1" oninput="calculateBillTotal()">
        </div>
        <div class="form-group">
            <input type="number" name="item_price[]" placeholder="Price ₹" class="bill-price" min="0" value="0" oninput="calculateBillTotal()">
        </div>
        <div class="form-group" style="display:flex;align-items:flex-end;padding-bottom:2px;">
            <span class="bill-sub" style="font-weight:600;color:var(--primary);min-width:80px;">₹0.00</span>
            <button type="button" onclick="removeBillRow(this)" class="btn btn-danger btn-sm" style="margin-left:8px;">✕</button>
        </div>
    `;
    container.appendChild(row);
}

function removeBillRow(btn) {
    const rows = document.querySelectorAll('.bill-row');
    if (rows.length > 1) {
        btn.closest('.bill-row').remove();
        calculateBillTotal();
    }
}

// ===== SEARCH FILTER =====
function filterTable(inputId, tableId) {
    const filter = document.getElementById(inputId).value.toLowerCase();
    document.querySelectorAll('#' + tableId + ' tbody tr').forEach(function(row) {
        row.style.display = row.textContent.toLowerCase().includes(filter) ? '' : 'none';
    });
}

// ===== CONFIRM DELETE =====
function confirmDelete(msg) {
    return confirm(msg || 'Are you sure you want to delete this?');
}

// ===== SHOW / CLEAR ERRORS =====
function showError(field, msg) {
    field.style.borderColor = 'var(--danger)';
    const err = document.createElement('small');
    err.className = 'field-error';
    err.style.cssText = 'color:var(--danger);font-size:0.78rem;display:block;margin-top:4px;';
    err.textContent = msg;
    field.parentNode.appendChild(err);
}

function clearErrors() {
    document.querySelectorAll('.field-error').forEach(e => e.remove());
    document.querySelectorAll('input, select, textarea').forEach(function(f) {
        f.style.borderColor = '';
    });
}

// ===== TOGGLE PASSWORD =====
function togglePassword(inputId, iconEl) {
    const input = document.getElementById(inputId);
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        if (iconEl) iconEl.textContent = '🙈';
    } else {
        input.type = 'password';
        if (iconEl) iconEl.textContent = '👁️';
    }
}