/* =================================================================
   TechStore - Frontend JavaScript (vanilla, progressive enhancement)
   -----------------------------------------------------------------
   The website still works if JavaScript is disabled:
   PHP handles all important operations.
   ================================================================= */
(function () {
    'use strict';

    /* -----------------------------------------------------------
       1. Mobile navigation toggle
       ----------------------------------------------------------- */
    var navToggle = document.getElementById('navToggle');
    var mainNav = document.getElementById('mainNav');
    var siteHeader = document.getElementById('siteHeader');

    if (navToggle && mainNav) {
        navToggle.addEventListener('click', function () {
            var isOpen = mainNav.classList.toggle('open');
            navToggle.classList.toggle('open', isOpen);
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
            if (siteHeader) siteHeader.classList.toggle('menu-open', isOpen);
        });

        // Close the menu when a link inside it is clicked
        mainNav.addEventListener('click', function (event) {
            if (event.target.closest('a')) {
                mainNav.classList.remove('open');
                navToggle.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
                if (siteHeader) siteHeader.classList.remove('menu-open');
            }
        });
    }

    /* -----------------------------------------------------------
       2. Header shadow after scrolling
       ----------------------------------------------------------- */
    if (siteHeader) {
        var onScroll = function () {
            siteHeader.classList.toggle('scrolled', window.scrollY > 8);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    /* -----------------------------------------------------------
       3. Flash notifications - auto hide after a few seconds
       ----------------------------------------------------------- */
    var toastStack = document.getElementById('toastStack');
    if (toastStack) {
        Array.prototype.forEach.call(toastStack.querySelectorAll('.toast'), function (toast) {
            var close = function () {
                toast.classList.add('hide');
                setTimeout(function () { toast.remove(); }, 320);
            };
            var btn = toast.querySelector('.toast-close');
            if (btn) btn.addEventListener('click', close);
            setTimeout(close, 4500);
        });
    }

    /* -----------------------------------------------------------
       4. Confirmation dialogs (delete / remove buttons)
       Usage: <button data-confirm="Delete this product?">
       ----------------------------------------------------------- */
    document.addEventListener('submit', function (event) {
        var form = event.target;
        var message = form.getAttribute('data-confirm');
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    document.addEventListener('click', function (event) {
        var el = event.target.closest('[data-confirm-click]');
        if (el && !window.confirm(el.getAttribute('data-confirm-click'))) {
            event.preventDefault();
        }
    });

    /* -----------------------------------------------------------
       5. Cart quantity controls (+ / -) and live total update
       ----------------------------------------------------------- */
    document.addEventListener('click', function (event) {
        var btn = event.target.closest('[data-qty-step]');
        if (!btn) return;

        var wrap = btn.closest('.qty-control');
        if (!wrap) return;

        var input = wrap.querySelector('input[type="number"]');
        if (!input) return;

        var step = parseInt(btn.getAttribute('data-qty-step'), 10) || 1;
        var min = parseInt(input.min, 10) || 1;
        var max = parseInt(input.max, 10) || 9999;

        var next = parseInt(input.value, 10) || min;
        next = Math.min(max, Math.max(min, next + step));
        input.value = next;

        // Auto-submit the cart line form (cart page)
        var form = input.closest('form[data-autosubmit]');
        if (form && form.hasAttribute('data-live-update')) {
            clearTimeout(form._timer);
            form._timer = setTimeout(function () { form.submit(); }, 450);
        }

        updateLineTotal(input);
    });

    // Recalculate the displayed line total while typing
    document.addEventListener('input', function (event) {
        if (event.target.matches('.cart-qty input')) {
            updateLineTotal(event.target);
        }
    });

    function updateLineTotal(input) {
        var form = input.closest('form');
        if (!form) return;
        var price = parseFloat(form.getAttribute('data-price') || '0');
        var qty = parseInt(input.value, 10) || 0;
        var target = form.closest('tr') ? form.closest('tr').querySelector('[data-line-total]') : null;
        if (target && price) {
            target.textContent = 'KSh ' + formatNumber(price * qty);
        }
        recalcGrandTotal();
    }

    function recalcGrandTotal() {
        var totalEl = document.getElementById('cartSubtotal');
        if (!totalEl) return;
        var sum = 0;
        Array.prototype.forEach.call(document.querySelectorAll('[data-line-total]'), function (el) {
            sum += parseFloat(el.getAttribute('data-value') || '0');
        });
        // Line totals are re-rendered by PHP on submit; this keeps the UI honest.
        if (sum > 0) {
            totalEl.textContent = 'KSh ' + formatNumber(sum);
        }
    }

    function formatNumber(value) {
        return Math.round(value).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ',');
    }

    /* -----------------------------------------------------------
       6. Simple client side form validation (checkout / contact)
       ----------------------------------------------------------- */
    Array.prototype.forEach.call(document.querySelectorAll('form[data-validate]'), function (form) {
        form.addEventListener('submit', function (event) {
            var ok = true;

            Array.prototype.forEach.call(form.querySelectorAll('[required]'), function (field) {
                field.classList.remove('invalid');
                var errorBox = field.parentNode.querySelector('.field-error');
                if (errorBox) errorBox.textContent = '';

                var value = (field.value || '').trim();
                var message = '';

                if (!value) {
                    message = 'This field is required.';
                } else if (field.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)) {
                    message = 'Please enter a valid email address.';
                } else if (field.type === 'tel' && !/^[0-9+\-\s()]{7,20}$/.test(value)) {
                    message = 'Please enter a valid phone number.';
                }

                if (message) {
                    ok = false;
                    field.classList.add('invalid');
                    if (!errorBox) {
                        errorBox = document.createElement('small');
                        errorBox.className = 'field-error';
                        field.parentNode.appendChild(errorBox);
                    }
                    errorBox.textContent = message;
                }
            });

            if (!ok) {
                event.preventDefault();
                var firstBad = form.querySelector('.invalid');
                if (firstBad) firstBad.focus();
            }
        });
    });

    /* -----------------------------------------------------------
       7. Product search: submit when pressing "/" (quick focus)
       ----------------------------------------------------------- */
    document.addEventListener('keydown', function (event) {
        if (event.key === '/' && !/input|textarea|select/i.test(document.activeElement.tagName)) {
            var box = document.querySelector('input[name="search"]');
            if (box) {
                event.preventDefault();
                box.focus();
                box.select();
            }
        }
    });

    /* -----------------------------------------------------------
       8. Image preview (admin add / edit product forms)
       ----------------------------------------------------------- */
    var imageInput = document.getElementById('imageInput');
    var imagePreview = document.getElementById('imagePreview');
    if (imageInput && imagePreview) {
        imageInput.addEventListener('change', function () {
            var file = this.files && this.files[0];
            if (!file) return;

            if (!/^image\/(png|jpe?g|gif|webp)$/.test(file.type)) {
                window.alert('Please choose a valid image file (JPG, PNG, GIF or WEBP).');
                this.value = '';
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                window.alert('Image must be smaller than 2 MB.');
                this.value = '';
                return;
            }

            var reader = new FileReader();
            reader.onload = function (e) { imagePreview.src = e.target.result; };
            reader.readAsDataURL(file);
        });
    }
})();
