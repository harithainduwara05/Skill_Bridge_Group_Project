document.addEventListener('DOMContentLoaded', function () {
    function setFieldError(input, message) {
        const output = document.getElementById(input.id + '-error');
        input.setAttribute('aria-invalid', message ? 'true' : 'false');
        if (output) output.textContent = message;
    }

    function bindSubmitGuard(form, validate) {
        if (!form) return;
        form.addEventListener('submit', function (event) {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }
            if (validate && !validate()) {
                event.preventDefault();
                const invalid = form.querySelector('[aria-invalid="true"]');
                if (invalid) invalid.focus();
                return;
            }
            form.dataset.submitting = 'true';
            form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach(function (button) {
                button.disabled = true;
                button.setAttribute('aria-disabled', 'true');
            });
        });
    }

    function isValidWebsite(value) {
        const websiteValue = value.trim();
        if (!websiteValue) return true;
        if (websiteValue.length > 200) return false;

        const candidate = /^https?:\/\//i.test(websiteValue) ? websiteValue : 'https://' + websiteValue;
        try {
            const parsed = new URL(candidate);
            const authorityMatch = candidate.match(/^https?:\/\/([^/?#]+)/i);
            if (!authorityMatch || !authorityMatch[1] || authorityMatch[1].includes('@')
                || !['http:', 'https:'].includes(parsed.protocol)
                || !parsed.hostname
                || parsed.username
                || parsed.password) {
                return false;
            }

            const authority = authorityMatch[1];
            const rawHost = authority.startsWith('[')
                ? authority.slice(0, authority.indexOf(']') + 1)
                : authority.replace(/:\d+$/, '');
            const host = rawHost.replace(/^\[|\]$/g, '');
            const ipv4Parts = host.split('.');
            const validIpv4 = ipv4Parts.length === 4 && ipv4Parts.every(function (part) {
                return /^\d{1,3}$/.test(part) && Number(part) <= 255;
            });
            const validIpv6 = rawHost.startsWith('[') && rawHost.endsWith(']') && host.includes(':');
            const domain = parsed.hostname.replace(/\.$/, '');
            const validDomain = rawHost.includes('.') && /^(?=.{1,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+(?:[a-z]{2,63}|xn--[a-z0-9-]{2,59})$/i.test(domain);
            return validIpv4 || validIpv6 || validDomain;
        } catch (error) {
            return false;
        }
    }

    const profileForm = document.getElementById('companyProfileForm');
    bindSubmitGuard(profileForm, function () {
        let valid = true;
        const name = document.getElementById('company_name');
        const industry = document.getElementById('company_type');
        const contactPerson = document.getElementById('contact_person');
        const phone = document.getElementById('contact_number');
        const website = document.getElementById('website');
        const location = document.getElementById('location');

        [name, industry, contactPerson, phone, website, location].forEach(function (input) {
            setFieldError(input, '');
        });

        if (!name.value.trim()) {
            setFieldError(name, 'Company name is required.');
            valid = false;
        } else if (name.value.trim().length > 100) {
            setFieldError(name, 'Company name must be 100 characters or fewer.');
            valid = false;
        }

        if (!contactPerson.value.trim()) {
            setFieldError(contactPerson, 'Contact person is required.');
            valid = false;
        } else if (contactPerson.value.trim().length > 100) {
            setFieldError(contactPerson, 'Contact person must be 100 characters or fewer.');
            valid = false;
        }

        if (industry.value.trim().length > 100) {
            setFieldError(industry, 'Industry must be 100 characters or fewer.');
            valid = false;
        }

        const phoneValue = phone.value.trim();
        const phoneDigits = phoneValue.replace(/\D/g, '');
        if (phoneValue && (phoneValue.length > 17 || !/^\+?[0-9][0-9\s().-]*$/.test(phoneValue) || phoneDigits.length < 7 || phoneDigits.length > 15)) {
            setFieldError(phone, 'Enter a valid Sri Lankan or international phone number (7–15 digits).');
            valid = false;
        }

        const websiteValue = website.value.trim();
        if (!isValidWebsite(websiteValue)) {
            setFieldError(website, 'Enter a valid website address, such as www.example.com.');
            valid = false;
        }

        if (location.value.trim().length > 100) {
            setFieldError(location, 'Office location must be 100 characters or fewer.');
            valid = false;
        }
        return valid;
    });

    document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
        const label = button.getAttribute('aria-label') || 'password';
        button.addEventListener('click', function () {
            const input = document.getElementById(button.dataset.passwordToggle);
            if (!input) return;
            const showing = input.type === 'password';
            input.type = showing ? 'text' : 'password';
            button.setAttribute('aria-pressed', showing ? 'true' : 'false');
            button.setAttribute('aria-label', (showing ? 'Hide ' : 'Show ') + label.replace(/^(Show|Hide) /, ''));
            button.querySelector('.material-symbols-outlined').textContent = showing ? 'visibility_off' : 'visibility';
        });
    });

    const newPassword = document.getElementById('new_password');
    const confirmPassword = document.getElementById('confirm_password');
    const passwordMessage = document.getElementById('companyPassMatchMsg');
    const requirements = document.getElementById('companyPassRequirements');
    if (newPassword && confirmPassword) {
        const requirementRules = [
            ['compReqLength', function (value) { return value.length >= 8; }],
            ['compReqUpper', function (value) { return /[A-Z]/.test(value); }],
            ['compReqLower', function (value) { return /[a-z]/.test(value); }],
            ['compReqNum', function (value) { return /\d/.test(value); }]
        ];

        function updatePasswordRequirements() {
            requirementRules.forEach(function (rule) {
                const item = document.getElementById(rule[0]);
                const valid = rule[1](newPassword.value);
                if (!item) return;
                item.classList.toggle('valid', valid);
                const icon = item.querySelector('.req-icon');
                if (icon) icon.textContent = valid ? '✓' : '✕';
            });
        }

        function updatePasswordMatch() {
            if (!confirmPassword.value) {
                passwordMessage.style.display = 'none';
                setFieldError(confirmPassword, '');
                return;
            }
            const matches = newPassword.value === confirmPassword.value;
            passwordMessage.style.display = 'block';
            passwordMessage.style.color = matches ? '#10b981' : '#ef4444';
            passwordMessage.textContent = matches ? '✓ Passwords match' : '✗ Passwords do not match';
            setFieldError(confirmPassword, matches ? '' : 'The passwords do not match.');
        }

        newPassword.addEventListener('focus', function () {
            requirements.classList.add('show');
            updatePasswordRequirements();
        });
        newPassword.addEventListener('blur', function () {
            requirements.classList.remove('show');
        });
        newPassword.addEventListener('input', function () {
            updatePasswordRequirements();
            updatePasswordMatch();
            setFieldError(newPassword, '');
        });
        confirmPassword.addEventListener('input', updatePasswordMatch);

        bindSubmitGuard(document.getElementById('companyPasswordForm'), function () {
            let valid = true;
            const currentPassword = document.getElementById('current_password');
            [currentPassword, newPassword, confirmPassword].forEach(function (input) {
                setFieldError(input, '');
            });

            if (!currentPassword.value) {
                setFieldError(currentPassword, 'Enter your current password.');
                valid = false;
            }
            if (!/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/.test(newPassword.value)) {
                setFieldError(newPassword, 'Use at least 8 characters with uppercase, lowercase, and a number.');
                valid = false;
            }
            if (!confirmPassword.value) {
                setFieldError(confirmPassword, 'Confirm your new password.');
                valid = false;
            } else if (newPassword.value !== confirmPassword.value) {
                setFieldError(confirmPassword, 'The passwords do not match.');
                valid = false;
            }
            return valid;
        });
    }

    const avatar = document.querySelector('.company-avatar-container');
    const photoInput = document.getElementById('companyPhotoInput');
    const photoForm = document.getElementById('companyPhotoForm');
    const photoError = document.getElementById('companyPhotoUploadError');
    let photoSubmitting = false;

    function showPhotoError(message) {
        if (photoError) photoError.textContent = message;
    }

    if (avatar && photoInput) {
        avatar.addEventListener('click', function (event) {
            if (event.target !== photoInput) photoInput.click();
        });
        avatar.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                photoInput.click();
            }
        });
    }

    bindSubmitGuard(photoForm);
    if (photoInput && photoForm) {
        photoInput.addEventListener('change', function () {
            if (!photoInput.files || !photoInput.files[0] || photoSubmitting) return;
            const file = photoInput.files[0];
            const extension = file.name.split('.').pop().toLowerCase();
            const acceptedTypes = {
                jpg: ['image/jpeg', 'image/jpg', 'application/octet-stream'],
                jpeg: ['image/jpeg', 'image/jpg', 'application/octet-stream'],
                png: ['image/png', 'application/octet-stream'],
                webp: ['image/webp', 'application/octet-stream']
            };
            if (!acceptedTypes[extension] || (file.type && !acceptedTypes[extension].includes(file.type))) {
                showPhotoError('Choose a genuine JPG, PNG, or WEBP image.');
                photoInput.value = '';
                return;
            }
            if (file.size < 1 || file.size > 3 * 1024 * 1024) {
                showPhotoError('Image size must be greater than zero and not exceed 3MB.');
                photoInput.value = '';
                return;
            }

            showPhotoError('');
            photoSubmitting = true;
            const reader = new FileReader();
            reader.onerror = function () {
                photoSubmitting = false;
                photoInput.value = '';
                showPhotoError('The selected image could not be previewed. Please try another file.');
            };
            reader.onload = function (event) {
                const preview = document.getElementById('companyPhotoPreview');
                const initial = document.getElementById('companyAvatarInitial');
                if (preview) {
                    preview.src = event.target.result;
                    preview.style.display = 'block';
                }
                if (initial) initial.style.display = 'none';
                if (typeof photoForm.requestSubmit === 'function') {
                    photoForm.requestSubmit();
                } else {
                    photoForm.submit();
                }
            };
            reader.readAsDataURL(file);
        });
    }

    const removeButton = document.getElementById('companyPhotoRemoveButton');
    const removeForm = document.querySelector('.company-photo-remove-form');
    const confirmation = document.getElementById('companyPhotoConfirm');
    const cancelRemoval = document.getElementById('companyPhotoConfirmCancel');
    const confirmRemoval = document.getElementById('companyPhotoConfirmRemove');
    if (removeButton && removeForm && confirmation) {
        function closeConfirmation() {
            confirmation.hidden = true;
            removeButton.focus();
        }
        removeButton.addEventListener('click', function () {
            confirmation.hidden = false;
            cancelRemoval.focus();
        });
        cancelRemoval.addEventListener('click', closeConfirmation);
        confirmRemoval.addEventListener('click', function () {
            if (typeof removeForm.requestSubmit === 'function') {
                removeForm.requestSubmit();
            } else {
                removeForm.submit();
            }
        });
        confirmation.addEventListener('click', function (event) {
            if (event.target === confirmation) closeConfirmation();
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !confirmation.hidden) closeConfirmation();
        });
        bindSubmitGuard(removeForm);
    }

    const toast = document.getElementById('flashToast');
    if (toast) {
        const closeButton = toast.querySelector('.flash-close');
        function closeToast() {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            window.setTimeout(function () {
                toast.remove();
            }, 300);
        }
        if (closeButton) closeButton.addEventListener('click', closeToast);
        window.setTimeout(closeToast, 5000);
    }
});
