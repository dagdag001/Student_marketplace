(function () {
    'use strict';

    function getErrorElement(field) {
        var id = field.id || field.name;

        if (id) {
            var existing = document.querySelector('.field-error[data-for="' + id + '"]');
            if (existing) return existing;
        }

        var next = field.nextElementSibling;
        if (next && next.classList.contains('field-error')) return next;

        var span = document.createElement('span');
        span.className = 'field-error';
        span.setAttribute('role', 'alert');
        if (id) span.setAttribute('data-for', id);
        field.parentNode.insertBefore(span, field.nextSibling);
        return span;
    }

    function showError(field, message) {
        var el = getErrorElement(field);
        el.textContent = message;
        el.style.display = 'block';
        field.setAttribute('aria-invalid', 'true');
        field.classList.add('input-error');
    }

    function clearError(field) {
        var el = getErrorElement(field);
        el.textContent = '';
        el.style.display = 'none';
        field.removeAttribute('aria-invalid');
        field.classList.remove('input-error');
    }

    function validateField(field) {
        var value = field.value.trim();
        var isRequired = field.getAttribute('data-required') === 'true'
                      || field.hasAttribute('required');
        var dataType = (field.getAttribute('data-type') || '').toLowerCase();

        if (isRequired && value === '') {
            var label = field.getAttribute('aria-label')
                     || field.getAttribute('placeholder')
                     || field.name
                     || 'This field';
            showError(field, label + ' is required.');
            return false;
        }

        if (value !== '') {
            if (dataType === 'email' || field.type === 'email') {
                if (!EMAIL_REGEX.test(value)) {
                    showError(field, 'Please enter a valid email address.');
                    return false;
                }
            }

            if (dataType === 'number') {
                if (!NUMBER_REGEX.test(value)) {
                    showError(field, 'This field must contain only numbers.');
                    return false;
                }
            }
        }

        clearError(field);
        return true;
    }

    function validateForm(form) {
        var fields = form.querySelectorAll(
            'input[data-required], input[data-type], ' +
            'input[required], ' +
            'textarea[data-required], textarea[required], ' +
            'select[data-required], select[required]'
        );

        var isValid = true;

        fields.forEach(function (field) {
            if (field.disabled || field.type === 'hidden') return;

            if (!validateField(field)) {
                isValid = false;
            }
        });

        return isValid;
    }

    function init() {
        var forms = document.querySelectorAll('form');

        forms.forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!validateForm(form)) {
                    event.preventDefault();
                    event.stopPropagation();

                    var firstInvalid = form.querySelector('.input-error');
                    if (firstInvalid) firstInvalid.focus();
                }
            });

            var fields = form.querySelectorAll(
                'input[data-required], input[data-type], ' +
                'input[required], ' +
                'textarea[data-required], textarea[required], ' +
                'select[data-required], select[required]'
            );

            fields.forEach(function (field) {
                field.addEventListener('blur', function () {
                    validateField(field);
                });
            });
        });
    }

    function injectStyles() {
        if (document.getElementById('validation-styles')) return;

        var style = document.createElement('style');
        style.id = 'validation-styles';
        style.textContent = [
            '.field-error {',
            '    display: none;',
            '    color: #d32f2f;',
            '    font-size: 0.82rem;',
            '    margin-top: 0.25rem;',
            '}',
            '.input-error {',
            '    border-color: #d32f2f !important;',
            '    box-shadow: 0 0 0 2px rgba(211,47,47,0.15) !important;',
            '}'
        ].join('\n');

        document.head.appendChild(style);
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            injectStyles();
            init();
        });
    } else {
        injectStyles();
        init();
    }
})();
