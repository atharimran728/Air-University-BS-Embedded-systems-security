/**
 * PARFUMANTO client-side form validation.
 * Handles inline field errors, Pakistani mobile numbers, password toggles,
 * payment-card formatting, and conditional checkout fields.
 */

document.addEventListener('DOMContentLoaded', function () {
    function setFieldError(input, message) {
        var group = input.closest('.form-group') || input.parentElement;
        if (!group) return;

        var oldError = group.querySelector('.field-error');
        if (oldError) oldError.remove();

        if (message) {
            input.style.borderColor = '#8f1d2c';

            var error = document.createElement('div');
            error.className = 'field-error';
            error.textContent = message;
            group.appendChild(error);
        } else {
            input.style.borderColor = '';
        }
    }

    function isValidEmail(email) {
        return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
    }

    // Show or hide password fields.
    document.addEventListener('click', function (event) {
        var button = event.target.closest('.password-toggle-btn');
        if (!button) return;

        var wrapper = button.closest('.password-field-wrap');
        if (!wrapper) return;

        var input = wrapper.querySelector('input');
        if (!input) return;

        var willShow = input.type === 'password';
        input.type = willShow ? 'text' : 'password';
        button.setAttribute('aria-pressed', willShow ? 'true' : 'false');
        button.setAttribute(
            'aria-label',
            willShow ? 'Hide password' : 'Show password'
        );

        var eye = button.querySelector('.icon-eye');
        var eyeOff = button.querySelector('.icon-eye-off');

        if (eye && eyeOff) {
            eye.style.display = willShow ? 'none' : 'block';
            eyeOff.style.display = willShow ? 'block' : 'none';
        } else {
            button.textContent = willShow ? 'Hide' : 'Show';
        }
    });

    // While typing, keep only digits and an optional leading plus sign.
    // The exact Pakistani mobile format is checked when the form is submitted.
    document.addEventListener('input', function (event) {
        var phone = event.target.closest('[data-phone="true"]');

        if (phone) {
            var value = phone.value;
            var hasLeadingPlus = value.charAt(0) === '+';
            var digits = value.replace(/\D/g, '');

            if (phone.hasAttribute('data-pk-mobile')) {
                phone.value = hasLeadingPlus
                    ? '+' + digits.slice(0, 12)
                    : digits.slice(0, 11);
            } else {
                phone.value = hasLeadingPlus
                    ? '+' + digits.slice(0, 15)
                    : digits.slice(0, 15);
            }
            return;
        }

        var cardNumber = event.target.closest('[data-card-number="true"]');
        if (cardNumber) {
            var cardDigits = cardNumber.value.replace(/\D/g, '').slice(0, 16);
            cardNumber.value = cardDigits.replace(/(.{4})/g, '$1 ').trim();
            return;
        }

        var cardExpiry = event.target.closest('[data-card-expiry="true"]');
        if (cardExpiry) {
            var expiryDigits = cardExpiry.value.replace(/\D/g, '').slice(0, 4);
            cardExpiry.value = expiryDigits.length > 2
                ? expiryDigits.slice(0, 2) + '/' + expiryDigits.slice(2)
                : expiryDigits;
            return;
        }

        var cardCvv = event.target.closest('[data-card-cvv="true"]');
        if (cardCvv) {
            cardCvv.value = cardCvv.value.replace(/\D/g, '').slice(0, 4);
        }
    });

    document.querySelectorAll('form[data-validate="true"]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var valid = true;
            var firstInvalid = null;

            form.querySelectorAll('[data-required="true"]').forEach(function (field) {
                if (field.offsetParent === null) {
                    setFieldError(field, '');
                    return;
                }

                var value = field.value.trim();
                var label = field.getAttribute('data-label') || 'This field';

                if (value === '') {
                    setFieldError(field, label + ' is required.');
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                    return;
                }

                if (field.type === 'email' && !isValidEmail(value)) {
                    setFieldError(field, 'Please enter a valid email address.');
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                    return;
                }

                var minimumLength = parseInt(
                    field.getAttribute('data-minlength') || '0',
                    10
                );

                if (minimumLength > 0 && value.length < minimumLength) {
                    setFieldError(
                        field,
                        label + ' must be at least ' + minimumLength + ' characters.'
                    );
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                    return;
                }

                setFieldError(field, '');
            });

            form.querySelectorAll('[data-phone="true"]').forEach(function (phone) {
                if (phone.offsetParent === null) return;

                var value = phone.value.trim();

                if (phone.hasAttribute('data-pk-mobile')) {
                    var pakistanMobilePattern = /^(?:\+923[0-9]{9}|03[0-9]{9})$/;

                    if (value === '') {
                        setFieldError(
                            phone,
                            'Phone number is required. Enter 03123456789 or +923123456789.'
                        );
                        valid = false;
                        if (!firstInvalid) firstInvalid = phone;
                    } else if (!pakistanMobilePattern.test(value)) {
                        setFieldError(
                            phone,
                            'Enter exactly 03123456789 or +923123456789.'
                        );
                        valid = false;
                        if (!firstInvalid) firstInvalid = phone;
                    } else {
                        setFieldError(phone, '');
                    }

                    return;
                }

                if (value !== '' && !/^\+?[0-9]{7,15}$/.test(value)) {
                    setFieldError(phone, 'Enter a valid phone number.');
                    valid = false;
                    if (!firstInvalid) firstInvalid = phone;
                } else {
                    setFieldError(phone, '');
                }
            });

            form.querySelectorAll('[data-card-number="true"]').forEach(function (field) {
                if (field.offsetParent === null) return;

                var digits = field.value.replace(/\D/g, '');
                if (digits.length < 13 || digits.length > 16) {
                    setFieldError(field, 'Enter a valid 13–16 digit card number.');
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                } else {
                    setFieldError(field, '');
                }
            });

            form.querySelectorAll('[data-card-expiry="true"]').forEach(function (field) {
                if (field.offsetParent === null) return;

                if (!/^(0[1-9]|1[0-2])\/[0-9]{2}$/.test(field.value.trim())) {
                    setFieldError(field, 'Enter expiry date as MM/YY (for example, 09/28).');
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                } else {
                    setFieldError(field, '');
                }
            });

            form.querySelectorAll('[data-card-cvv="true"]').forEach(function (field) {
                if (field.offsetParent === null) return;

                if (!/^[0-9]{3,4}$/.test(field.value.trim())) {
                    setFieldError(field, 'CVC / CVV must be 3 or 4 digits.');
                    valid = false;
                    if (!firstInvalid) firstInvalid = field;
                } else {
                    setFieldError(field, '');
                }
            });

            var password = form.querySelector('input[name="password"]');
            var confirmation = form.querySelector('input[name="confirm_password"]');

            if (
                password &&
                confirmation &&
                password.value !== confirmation.value
            ) {
                setFieldError(confirmation, 'Passwords do not match.');
                valid = false;
                if (!firstInvalid) firstInvalid = confirmation;
            }

            if (!valid) {
                event.preventDefault();
                if (firstInvalid) firstInvalid.focus();
                return;
            }

            var submitButton = form.querySelector('[data-loading-text]');
            if (submitButton) {
                submitButton.disabled = true;
                submitButton.innerHTML =
                    '<span class="spinner"></span> ' +
                    submitButton.getAttribute('data-loading-text');
            }
        });
    });

    // Keep the selected payment option visually in sync with its radio input.
    var paymentRadios = document.querySelectorAll('input[name="payment_method"]');

    if (paymentRadios.length > 0) {
        function syncPaymentCards() {
            document.querySelectorAll('.payment-option-card').forEach(function (card) {
                var radio = card.querySelector('input[type="radio"]');
                card.classList.toggle('is-selected', !!(radio && radio.checked));
            });
        }

        paymentRadios.forEach(function (radio) {
            radio.addEventListener('change', syncPaymentCards);
        });

        syncPaymentCards();
    }
});
