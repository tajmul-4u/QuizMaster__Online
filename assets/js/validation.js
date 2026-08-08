/* ============================================================
   assets/js/validation.js
   Lightweight client-side form validation helpers.
   The server always validates too; this just gives quick feedback.
   ============================================================ */

document.addEventListener('DOMContentLoaded', function () {
    // Find every form marked with data-validate="true".
    var forms = document.querySelectorAll('form[data-validate="true"]');

    forms.forEach(function (form) {
        form.addEventListener('submit', function (e) {
            var valid = true;

            // Clear previous errors.
            form.querySelectorAll('.form-error').forEach(function (el) {
                el.textContent = '';
            });

            // Required fields.
            form.querySelectorAll('[data-required="true"]').forEach(function (field) {
                if (!field.value.trim()) {
                    showFieldError(field, 'This field is required.');
                    valid = false;
                }
            });

            // Email fields.
            form.querySelectorAll('[data-type="email"]').forEach(function (field) {
                if (field.value.trim() && field.value.indexOf('@') === -1) {
                    showFieldError(field, 'Please enter a valid email address.');
                    valid = false;
                }
            });

            // Password length.
            form.querySelectorAll('[data-min-length]').forEach(function (field) {
                var min = parseInt(field.getAttribute('data-min-length'), 10);
                if (field.value && field.value.length < min) {
                    showFieldError(field, 'Must be at least ' + min + ' characters.');
                    valid = false;
                }
            });

            // Password confirmation.
            form.querySelectorAll('[data-match]').forEach(function (field) {
                var otherName = field.getAttribute('data-match');
                var other = form.querySelector('[name="' + otherName + '"]');
                if (other && field.value !== other.value) {
                    showFieldError(field, 'Values do not match.');
                    valid = false;
                }
            });

            if (!valid) {
                e.preventDefault();
            }
        });
    });

    function showFieldError(field, message) {
        var group = field.closest('.form-group');
        if (!group) {
            return;
        }
        var errorEl = group.querySelector('.form-error');
        if (errorEl) {
            errorEl.textContent = message;
        }
        field.style.borderColor = 'var(--error)';
    }
});
