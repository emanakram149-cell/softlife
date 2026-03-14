// ============================================
// SoftLife – Signup Page JavaScript
// ============================================

let selectedGender = '';

function setGender(gender) {
    selectedGender = gender;
    document.getElementById('genderInput').value = gender;

    const body = document.getElementById('bodyEl');
    const maleBtn = document.getElementById('maleBtn');
    const femaleBtn = document.getElementById('femaleBtn');

    // Remove all theme classes
    body.classList.remove('theme-male', 'theme-female', 'theme-default');

    if (gender === 'male') {
        body.classList.add('theme-male');
        maleBtn.classList.add('active');
        femaleBtn.classList.remove('active');
    } else {
        body.classList.add('theme-female');
        femaleBtn.classList.add('active');
        maleBtn.classList.remove('active');
    }

    // Animate the card
    const card = document.getElementById('formCard');
    card.style.transform = 'scale(0.98)';
    setTimeout(() => { card.style.transform = 'scale(1)'; }, 200);
}

function togglePw(fieldId, iconId) {
    const field = document.getElementById(fieldId);
    const icon = document.getElementById(iconId);
    if (field.type === 'password') {
        field.type = 'text';
        icon.textContent = '🙈';
    } else {
        field.type = 'password';
        icon.textContent = '👁';
    }
}

function showAlert(message, type) {
    const box = document.getElementById('alertBox');
    box.textContent = message;
    box.className = 'alert-box ' + type;
    box.style.display = 'block';
    box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    if (type === 'success') {
        setTimeout(() => { box.style.display = 'none'; }, 5000);
    }
}

// Custom checkbox interaction
document.addEventListener('DOMContentLoaded', function () {
    const checkboxWraps = document.querySelectorAll('.checkbox-wrap');
    checkboxWraps.forEach(wrap => {
        wrap.addEventListener('click', function () {
            const cb = this.querySelector('input[type="checkbox"]');
            const mark = this.querySelector('.checkmark');
            cb.checked = !cb.checked;
            if (cb.checked) {
                mark.style.background = 'var(--primary)';
                mark.style.borderColor = 'var(--primary)';
                mark.innerHTML = '<span style="color:#fff;font-size:0.75rem;font-weight:700;">✓</span>';
            } else {
                mark.style.background = 'var(--bg)';
                mark.style.borderColor = 'var(--border)';
                mark.innerHTML = '';
            }
        });
    });

    // Form submission
    const form = document.getElementById('signupForm');
    form.addEventListener('submit', async function (e) {
        e.preventDefault();

        const username = document.getElementById('username').value.trim();
        const email = document.getElementById('email').value.trim();
        const password = document.getElementById('password').value;
        const confirmPw = document.getElementById('confirm_password').value;
        const captcha = document.getElementById('captcha').value.trim();
        const terms = document.getElementById('terms').checked;
        const gender = document.getElementById('genderInput').value;

        // Validations
        if (!username) { showAlert('❌ Please enter your username.', 'error'); return; }
        if (!email || !/^[^@]+@[^@]+\.[^@]+$/.test(email)) { showAlert('❌ Please enter a valid email address.', 'error'); return; }
        if (!gender) { showAlert('❌ Please select your gender (Male / Female).', 'error'); return; }
        if (password.length < 6) { showAlert('❌ Password must be at least 6 characters long.', 'error'); return; }
        if (password !== confirmPw) { showAlert('❌ Passwords do not match.', 'error'); return; }
        if (!captcha) { showAlert('❌ Please solve the captcha.', 'error'); return; }
        if (!terms) { showAlert('❌ You must agree to the Terms of Service.', 'error'); return; }

        // Submit
        const btn = document.getElementById('submitBtn');
        btn.classList.add('loading');
        btn.querySelector('.btn-text').textContent = 'Creating Account...';

        try {
            const formData = new FormData(form);
            const res = await fetch('api/signup.php', { method: 'POST', body: formData });
            const data = await res.json();

            if (data.success) {
                showAlert('✅ Account created successfully! Redirecting...', 'success');
                setTimeout(() => { window.location.href = 'dashboard.php'; }, 1500);
            } else {
                showAlert('❌ ' + (data.message || 'Signup failed. Please try again.'), 'error');
                btn.classList.remove('loading');
                btn.querySelector('.btn-text').textContent = 'Create My Account';
                // Refresh captcha
                window.location.reload();
            }
        } catch (err) {
            showAlert('❌ Network error. Please check your connection.', 'error');
            btn.classList.remove('loading');
            btn.querySelector('.btn-text').textContent = 'Create My Account';
        }
    });
});
