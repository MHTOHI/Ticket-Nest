/**
 * TicketNest - Vanilla JavaScript UI & Interactions
 * Features:
 *  - Mobile navigation drawer toggle
 *  - Profile icon & 3-dot dropdowns
 *  - Quantity stepper (+ / -) with live ticket price & attendee fields generator
 *  - Form validation with dynamic accessible error messages
 *  - 1-Click Demo account login autofill
 *  - Action confirmation dialogues
 */

(function () {
    'use strict';

    // 1. Mobile Navigation Toggle
    var menuBtn = document.getElementById('mobileMenuToggle');
    var mobileMenu = document.getElementById('mobileMenu');
    if (menuBtn && mobileMenu) {
        menuBtn.addEventListener('click', function () {
            mobileMenu.classList.toggle('hidden');
        });
    }

    // 1b. Profile Icon & 3-Dot (Kebab) Dropdowns
    function setupDropdown(triggerId, menuId) {
        var trigger = document.getElementById(triggerId);
        var menu = document.getElementById(menuId);
        if (!trigger || !menu) return;

        function openMenu() {
            menu.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
        }
        function closeMenu() {
            menu.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
        }

        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            var isHidden = menu.classList.contains('hidden');
            // Close any other open dropdowns first
            document.querySelectorAll('[data-dropdown-menu]').forEach(function (m) {
                if (m !== menu) m.classList.add('hidden');
            });
            document.querySelectorAll('#userProfileBtn, #kebabMenuBtn').forEach(function (b) {
                if (b !== trigger) b.setAttribute('aria-expanded', 'false');
            });
            if (isHidden) {
                openMenu();
            } else {
                closeMenu();
            }
        });

        document.addEventListener('click', function (e) {
            if (!menu.contains(e.target) && !trigger.contains(e.target)) {
                closeMenu();
            }
        });

        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' || e.key === 'Esc') {
                closeMenu();
            }
        });
    }

    setupDropdown('userProfileBtn', 'userProfileMenu');
    setupDropdown('kebabMenuBtn', 'kebabMenu');

    // 2. Destructive Action Confirmation
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                e.preventDefault();
            }
        });
    });

    // 3. Auto-Submit Filter Selects
    document.querySelectorAll('select[data-autosubmit]').forEach(function (select) {
        select.addEventListener('change', function () { 
            select.form.submit(); 
        });
    });

    // 4. Form Client-Side Validation & Feedback
    function escapeText(str) {
        var d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function messageFor(input) {
        var v = input.validity;
        var name = (input.name || '').toLowerCase();
        
        if (v.customError) {
            return input.validationMessage;
        }
        if (v.valueMissing) {
            if (name === 'name') return 'Please enter your full name.';
            if (name === 'email') return 'Please enter your email address.';
            if (name === 'password') return 'Password is required.';
            if (name === 'password_confirm') return 'Please confirm your password.';
            if (name === 'current_password') return 'Current password is required.';
            if (name === 'new_password') return 'New password is required.';
            if (name === 'new_password_confirm') return 'Please confirm your new password.';
            if (name === 'title') return 'Please enter an event title.';
            return 'This field is required.';
        }
        if (v.typeMismatch && input.type === 'email') {
            return 'Please enter a valid email address (e.g. name@example.com).';
        }
        if (v.tooShort) {
            var min = input.minLength;
            if (name.indexOf('password') !== -1) {
                return 'Password must be at least ' + min + ' characters (currently ' + input.value.length + ').';
            }
            if (name === 'name') {
                return 'Full name must be at least ' + min + ' characters.';
            }
            return 'Minimum ' + min + ' characters required (currently ' + input.value.length + ').';
        }
        if (v.tooLong) {
            return 'Maximum ' + input.maxLength + ' characters allowed.';
        }
        if (v.rangeUnderflow) {
            return 'Must be at least ' + input.min + '.';
        }
        if (v.rangeOverflow) {
            return 'Cannot exceed ' + input.max + '.';
        }
        if (v.patternMismatch) {
            if (name === 'phone') {
                return 'Please enter a valid phone number (7-20 digits).';
            }
            if (name === 'expiry') {
                return 'Expiry format must be MM/YY (e.g. 12/28).';
            }
            return 'Please match the required format.';
        }
        return input.validationMessage || 'Invalid input.';
    }

    function getFieldContainer(input) {
        var parent = input.parentElement;
        if (!parent) return null;
        if (parent.classList.contains('relative') && parent.parentElement) {
            return parent.parentElement;
        }
        return input.closest('.field') || parent;
    }

    function checkField(input) {
        // Password confirmation matching
        var match = input.getAttribute('data-match');
        if (match && input.form) {
            var other = input.form.querySelector('[name="' + match + '"]');
            if (other) {
                if (input.value !== '' && other.value !== input.value) {
                    input.setCustomValidity('Passwords do not match.');
                } else {
                    input.setCustomValidity('');
                }
            }
        } else if ((input.name === 'password' || input.name === 'new_password') && input.form) {
            // If primary password field changes, re-check confirm password field if present
            var confirmInput = input.form.querySelector('[data-match="' + input.name + '"]');
            if (confirmInput && confirmInput.value !== '') {
                if (confirmInput.value !== input.value) {
                    confirmInput.setCustomValidity('Passwords do not match.');
                } else {
                    confirmInput.setCustomValidity('');
                }
                checkField(confirmInput);
            }
        }

        // Password complexity (must have at least one letter and at least one number)
        if ((input.name === 'password' || input.name === 'new_password') && input.value !== '') {
            var minLen = input.minLength > 0 ? input.minLength : 8;
            if (input.value.length >= minLen) {
                if (!/[A-Za-z]/.test(input.value) || !/\d/.test(input.value)) {
                    input.setCustomValidity('Password must contain at least one letter and one number.');
                } else {
                    input.setCustomValidity('');
                }
            }
        }

        var field = getFieldContainer(input);
        var error = field ? field.querySelector('.field-error, .error, p.text-rose-600') : null;
        var ok = input.checkValidity();

        if (!ok) {
            var msg = messageFor(input);
            if (!error && field) {
                error = document.createElement('p');
                error.className = 'field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5';
                field.appendChild(error);
            }
            if (error) {
                error.className = 'field-error mt-1.5 text-xs text-rose-600 font-medium flex items-center gap-1.5';
                error.innerHTML = '<svg class="h-3.5 w-3.5 shrink-0 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg><span>' + escapeText(msg) + '</span>';
                error.style.display = 'flex';
            }
            input.classList.add('border-rose-500', 'bg-rose-50/30', 'text-rose-900', 'focus:border-rose-500', 'focus:ring-rose-500');
            input.classList.remove('border-slate-300', 'focus:border-blue-500', 'focus:ring-blue-500');
        } else {
            if (error) {
                error.innerHTML = '';
                error.style.display = 'none';
            }
            input.classList.remove('border-rose-500', 'bg-rose-50/30', 'text-rose-900', 'focus:border-rose-500', 'focus:ring-rose-500');
            input.classList.add('border-slate-300');
        }
        return ok;
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        var inputs = form.querySelectorAll('input:not([type=hidden]), select, textarea');
        
        inputs.forEach(function (input) {
            input.addEventListener('blur', function () { 
                checkField(input); 
            });
            input.addEventListener('input', function () {
                checkField(input);
                var hasInvalid = form.querySelector('.field-error[style*="display: flex"], input.border-rose-500');
                if (!hasInvalid) {
                    var banner = form.querySelector('.form-error-banner');
                    if (banner) banner.style.display = 'none';
                }
            });
        });

        form.addEventListener('submit', function (e) {
            var firstBad = null;
            var invalidInputs = [];
            inputs.forEach(function (input) {
                if (!checkField(input)) {
                    invalidInputs.push(input);
                    if (!firstBad) firstBad = input;
                }
            });

            if (firstBad) {
                e.preventDefault();
                e.stopImmediatePropagation();

                var banner = form.querySelector('.form-error-banner');
                if (!banner) {
                    banner = document.createElement('div');
                    banner.className = 'form-error-banner mb-6 rounded-2xl bg-rose-50 p-4 text-xs font-semibold text-rose-800 border border-rose-200 flex items-center gap-2.5';
                    form.insertBefore(banner, form.firstChild);
                }
                var count = invalidInputs.length;
                banner.innerHTML = '<svg class="h-4 w-4 text-rose-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg><span>Please correct the ' + (count > 1 ? count + ' highlighted fields' : 'highlighted field') + ' below to continue.</span>';
                banner.style.display = 'flex';

                firstBad.focus();
                firstBad.scrollIntoView({ behavior: 'smooth', block: 'center' });
            } else {
                var banner = form.querySelector('.form-error-banner');
                if (banner) banner.style.display = 'none';
            }
        });
    });

    // 5. Booking Form: Quantity Limits, Stepper (+/-), Attendee Names & Live Total
    var bookingForm = document.querySelector('[data-booking-form]');
    if (bookingForm) {
        var qtyInput = bookingForm.querySelector('[data-quantity]');
        var attendeesBox = bookingForm.querySelector('[data-attendees]');
        var totalEl = bookingForm.querySelector('[data-total]');
        var limitNote = document.getElementById('quantityLimitNote');
        var btnMinus = document.getElementById('btnQtyMinus');
        var btnPlus = document.getElementById('btnQtyPlus');

        var defaultName = attendeesBox ? (attendeesBox.getAttribute('data-default-name') || '') : '';
        var oldNames = [];
        try { 
            oldNames = JSON.parse(attendeesBox.getAttribute('data-old') || '[]'); 
        } catch (err) { 
            oldNames = []; 
        }

        var getSelectedRadio = function () { 
            return bookingForm.querySelector('input[name="ticket_type_id"]:checked'); 
        };

        var renderBooking = function () {
            var radio = getSelectedRadio();
            var maxAllowed = radio ? parseInt(radio.getAttribute('data-max'), 10) : 10;
            if (isNaN(maxAllowed) || maxAllowed < 1) maxAllowed = 1;
            qtyInput.max = maxAllowed;

            if (limitNote) {
                limitNote.textContent = 'Max ' + maxAllowed + ' per order';
            }

            var currentVal = parseInt(qtyInput.value, 10) || 1;
            if (currentVal > maxAllowed) currentVal = maxAllowed;
            if (currentVal < 1) currentVal = 1;
            qtyInput.value = currentVal;

            // Preserve any attendee names already typed by user
            var existingInputs = attendeesBox.querySelectorAll('input');
            var preserved = [];
            existingInputs.forEach(function (inp) {
                preserved.push(inp.value);
            });

            attendeesBox.innerHTML = '';
            for (var i = 0; i < currentVal; i++) {
                var wrapper = document.createElement('div');
                wrapper.className = 'space-y-1';

                var label = document.createElement('label');
                label.className = 'block text-[11px] font-semibold text-slate-600';
                label.textContent = 'Attendee ' + (i + 1) + ' Full Name';

                var input = document.createElement('input');
                input.type = 'text';
                input.name = 'attendees[]';
                input.maxLength = 100;
                input.required = true;
                input.className = 'w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500';
                input.placeholder = 'e.g. Full name as on ID';

                if (preserved[i] !== undefined) {
                    input.value = preserved[i];
                } else if (oldNames[i]) {
                    input.value = oldNames[i];
                } else if (i === 0 && defaultName) {
                    input.value = defaultName;
                }

                wrapper.appendChild(label);
                wrapper.appendChild(input);
                attendeesBox.appendChild(wrapper);
            }

            // Calculate live estimated total
            var unitPrice = radio ? parseFloat(radio.getAttribute('data-price')) : 0;
            var subtotal = unitPrice * currentVal;
            if (totalEl) {
                totalEl.textContent = subtotal === 0 
                    ? 'Free' 
                    : 'BDT ' + subtotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }
        };

        bookingForm.addEventListener('change', function (e) {
            if (e.target.name === 'ticket_type_id') {
                // Update visual styles on radio containers
                bookingForm.querySelectorAll('input[name="ticket_type_id"]').forEach(function (r) {
                    var container = r.closest('label');
                    if (container && !r.disabled) {
                        if (r.checked) {
                            container.className = 'relative flex items-center justify-between rounded-xl border p-3.5 cursor-pointer transition border-indigo-600 bg-indigo-50/50 ring-2 ring-indigo-500/20';
                        } else {
                            container.className = 'relative flex items-center justify-between rounded-xl border p-3.5 cursor-pointer transition border-slate-200 hover:border-slate-300 bg-white';
                        }
                    }
                });
                renderBooking();
            }
        });

        if (btnMinus) {
            btnMinus.addEventListener('click', function () {
                var cur = parseInt(qtyInput.value, 10) || 1;
                if (cur > 1) {
                    qtyInput.value = cur - 1;
                    renderBooking();
                }
            });
        }

        if (btnPlus) {
            btnPlus.addEventListener('click', function () {
                var cur = parseInt(qtyInput.value, 10) || 1;
                var max = parseInt(qtyInput.max, 10) || 10;
                if (cur < max) {
                    qtyInput.value = cur + 1;
                    renderBooking();
                }
            });
        }

        qtyInput.addEventListener('input', renderBooking);
        renderBooking();
    }

    // 6. 1-Click Demo Login Autofill & Submit
    document.querySelectorAll('.btn-demo-login').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var emailInp = document.getElementById('email');
            var passInp = document.getElementById('password');
            if (emailInp && passInp) {
                emailInp.value = btn.getAttribute('data-email');
                passInp.value = btn.getAttribute('data-pass');
                btn.closest('form, div').querySelector('form')?.submit();
            }
        });
    });

    // 8. Seat-Hold Countdown Timer
    document.querySelectorAll('[data-countdown]').forEach(function (el) {
        var secondsLeft = parseInt(el.getAttribute('data-countdown'), 10);
        var updateTimer = function () {
            if (secondsLeft <= 0) {
                el.textContent = '00:00 (Expired)';
                el.classList.add('text-rose-600');
                setTimeout(function () { 
                    window.location.reload(); 
                }, 2000);
                return;
            }
            var mins = Math.floor(secondsLeft / 60);
            var secs = secondsLeft % 60;
            el.textContent = String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0');
            secondsLeft--;
            setTimeout(updateTimer, 1000);
        };
        updateTimer();
    });

})();
