/* ==========================================================================
   FoodHub - front-end behaviour shared by the customer site and admin panel.
   Everything is progressive enhancement: forms still work without JavaScript.
   ========================================================================== */
(() => {
    'use strict';

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    const loginUrl = document.body.dataset.loginUrl;

    // ---- Toast notifications ------------------------------------------------
    const ICONS = { success: 'bi-check-circle-fill', danger: 'bi-exclamation-octagon-fill', info: 'bi-info-circle-fill', warning: 'bi-exclamation-triangle-fill' };

    function toast(message, type = 'success') {
        const container = document.getElementById('toast-container');
        if (!container || !message) return;

        const element = document.createElement('div');
        element.className = `toast align-items-center text-bg-${type}`;
        element.setAttribute('role', 'alert');
        element.innerHTML = `<div class="d-flex"><div class="toast-body d-flex gap-2 align-items-center">
            <i class="bi ${ICONS[type] ?? ICONS.info} fs-5"></i><span></span></div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button></div>`;
        element.querySelector('span').textContent = message;
        container.appendChild(element);
        element.addEventListener('hidden.bs.toast', () => element.remove());
        new bootstrap.Toast(element, { delay: type === 'danger' ? 6000 : 3500 }).show();
    }

    // Flash messages rendered by the server
    document.querySelectorAll('#flash-messages [data-message]').forEach((flash) => toast(flash.dataset.message, flash.dataset.type));

    // ---- JSON requests --------------------------------------------------------
    async function request(url, method = 'GET', body = null) {
        const response = await fetch(url, {
            method,
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: body ? JSON.stringify(body) : null,
            credentials: 'same-origin',
        });

        if (response.status === 401) {
            toast('Please sign in to continue.', 'info');
            setTimeout(() => { window.location.href = loginUrl; }, 900);
            throw new Error('unauthenticated');
        }

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
            const firstError = data.errors ? Object.values(data.errors)[0][0] : null;
            throw new Error(firstError || data.message || 'Something went wrong. Please try again.');
        }

        return data;
    }

    function setLoading(button, loading) {
        if (!button) return;
        if (loading) {
            button.dataset.originalHtml = button.innerHTML;
            button.disabled = true;
            button.innerHTML = '<span class="spinner-border" aria-hidden="true"></span>';
        } else if (button.dataset.originalHtml) {
            button.innerHTML = button.dataset.originalHtml;
            button.disabled = false;
        }
    }

    function updateCartCount(count) {
        document.querySelectorAll('[data-cart-count]').forEach((badge) => {
            badge.textContent = count;
            badge.classList.toggle('d-none', count < 1);
            const button = badge.closest('.cart-button');
            if (button) {
                button.classList.remove('bump');
                void button.offsetWidth;   // restart the animation
                button.classList.add('bump');
            }
        });
    }

    // ---- Quantity steppers ------------------------------------------------------
    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-qty-step]');
        if (!button) return;

        const input = button.closest('.qty').querySelector('input');
        const min = Number(input.min || 1);
        const max = Number(input.max || 50);
        const next = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + Number(button.dataset.qtyStep)));

        if (next !== Number(input.value)) {
            input.value = next;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        }
    });

    // ---- Add to cart without leaving the page -----------------------------------
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-add-to-cart]');
        if (!form) return;
        event.preventDefault();

        const button = form.querySelector('[type="submit"]');
        setLoading(button, true);

        try {
            const data = await request(form.action, 'POST', {
                food_id: form.elements.food_id.value,
                quantity: form.elements.quantity?.value ?? 1,
            });
            updateCartCount(data.cartCount);
            toast(data.message);
        } catch (error) {
            if (error.message !== 'unauthenticated') toast(error.message, 'danger');
        } finally {
            setLoading(button, false);
        }
    });

    // ---- Cart page: live quantity updates and removal ----------------------------
    const cartTable = document.querySelector('[data-cart]');
    if (cartTable) {
        const applyCart = (data) => {
            updateCartCount(data.cartCount);
            document.querySelectorAll('[data-cart-total]').forEach((el) => { el.textContent = data.total; });
            document.querySelectorAll('[data-cart-items]').forEach((el) => { el.textContent = data.cartCount; });
            data.items.forEach((item) => {
                const row = cartTable.querySelector(`[data-food-id="${item.foodId}"]`);
                if (!row) return;
                row.querySelectorAll('[data-subtotal]').forEach((el) => { el.textContent = item.subtotal; });
                row.querySelector('.qty input').value = item.quantity;
                row.querySelector('.qty input').dataset.previous = item.quantity;
            });
            if (data.cartCount === 0) window.location.reload();
        };

        cartTable.addEventListener('change', async (event) => {
            const input = event.target.closest('.qty input');
            if (!input) return;

            const row = input.closest('[data-food-id]');
            const quantity = Math.min(50, Math.max(1, parseInt(input.value, 10) || 1));
            input.value = quantity;
            row.classList.add('updating');

            try {
                applyCart(await request(row.dataset.updateUrl, 'PATCH', { quantity }));
            } catch (error) {
                input.value = input.dataset.previous;
                toast(error.message, 'danger');
            } finally {
                row.classList.remove('updating');
            }
        });

        cartTable.addEventListener('submit', async (event) => {
            const form = event.target.closest('form[data-remove-item]');
            if (!form) return;
            event.preventDefault();

            const row = form.closest('[data-food-id]');
            row.classList.add('updating');

            try {
                const data = await request(form.action, 'DELETE');
                row.classList.add('removing');
                setTimeout(() => { row.remove(); applyCart(data); }, 250);
                toast(data.message);
            } catch (error) {
                row.classList.remove('updating');
                toast(error.message, 'danger');
            }
        });
    }

    // ---- Confirmation dialog for destructive actions ------------------------------
    const confirmModalElement = document.getElementById('confirm-modal');
    if (confirmModalElement) {
        const confirmModal = new bootstrap.Modal(confirmModalElement);
        let pendingForm = null;

        document.addEventListener('submit', (event) => {
            const form = event.target.closest('form[data-confirm]');
            if (!form || form.dataset.confirmed) return;
            event.preventDefault();
            event.stopImmediatePropagation();

            pendingForm = form;
            confirmModalElement.querySelector('[data-confirm-message]').textContent = form.dataset.confirm;
            confirmModalElement.querySelector('[data-confirm-accept]').textContent = form.dataset.confirmButton || 'Yes, continue';
            confirmModal.show();
        }, true);

        confirmModalElement.querySelector('[data-confirm-accept]').addEventListener('click', () => {
            if (!pendingForm) return;
            pendingForm.dataset.confirmed = '1';
            confirmModal.hide();
            pendingForm.requestSubmit();
        });
    }

    // ---- Loading state on normal form submits --------------------------------------
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (event.defaultPrevented || !form.matches('form[data-loading]')) return;
        const button = form.querySelector('[type="submit"]');
        if (button) {
            button.disabled = true;
            button.insertAdjacentHTML('afterbegin', '<span class="spinner-border me-2" aria-hidden="true"></span>');
        }
    });

    // ---- Live search suggestions ---------------------------------------------------
    document.querySelectorAll('.search-box[data-suggest-url]').forEach((box) => {
        const input = box.querySelector('input[name="q"]');
        const panel = box.querySelector('.search-suggestions');
        let timer = null;
        let latest = 0;

        const hide = () => panel.classList.remove('show');

        input.addEventListener('input', () => {
            clearTimeout(timer);
            const keyword = input.value.trim();
            if (keyword.length < 2) return hide();

            timer = setTimeout(async () => {
                const ticket = ++latest;
                try {
                    const foods = await request(`${box.dataset.suggestUrl}?q=${encodeURIComponent(keyword)}`);
                    if (ticket !== latest) return;   // a newer search is already running

                    panel.replaceChildren();
                    if (!foods.length) {
                        const empty = document.createElement('div');
                        empty.className = 'empty';
                        empty.textContent = `No food found for "${keyword}"`;
                        panel.appendChild(empty);
                    }
                    foods.forEach((food) => {
                        const link = document.createElement('a');
                        link.href = food.url;
                        const thumb = food.image ? Object.assign(document.createElement('img'), { src: food.image, alt: '' }) : Object.assign(document.createElement('span'), { textContent: food.emoji });
                        thumb.className = 'thumb';
                        const text = document.createElement('div');
                        text.className = 'flex-grow-1 min-w-0';
                        text.innerHTML = '<div class="fw-semibold text-truncate"></div><small class="text-muted"></small>';
                        text.firstChild.textContent = food.name;
                        text.lastChild.textContent = food.available ? food.category ?? '' : 'Currently unavailable';
                        const price = document.createElement('span');
                        price.className = 'price small';
                        price.textContent = food.price;
                        link.append(thumb, text, price);
                        panel.appendChild(link);
                    });
                    panel.classList.add('show');
                } catch { hide(); }
            }, 250);
        });

        input.addEventListener('keydown', (event) => { if (event.key === 'Escape') hide(); });
        document.addEventListener('click', (event) => { if (!box.contains(event.target)) hide(); });
    });

    // ---- Auto-submit filters (sort select, admin filters) ---------------------------
    document.querySelectorAll('[data-auto-submit]').forEach((field) => {
        field.addEventListener('change', () => field.form.requestSubmit());
    });

    // ---- Live order tracking ----------------------------------------------------------
    const tracker = document.querySelector('[data-order-status-url]');
    if (tracker && !['Completed', 'Cancelled'].includes(tracker.dataset.orderStatus)) {
        const poll = setInterval(async () => {
            if (document.hidden) return;
            try {
                const data = await request(tracker.dataset.orderStatusUrl);
                if (data.orderStatus !== tracker.dataset.orderStatus) {
                    clearInterval(poll);
                    toast(`Your order is now ${data.orderStatus}.`, data.orderStatus === 'Cancelled' ? 'warning' : 'success');
                    setTimeout(() => window.location.reload(), 1500);
                }
            } catch { /* keep polling quietly */ }
        }, 10000);
    }

    // ---- Small helpers -----------------------------------------------------------------
    document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
        const updateThemeButton = () => {
            const light = document.documentElement.dataset.theme === 'light';
            button.innerHTML = `<i class="bi ${light ? 'bi-moon-stars-fill' : 'bi-sun-fill'}" aria-hidden="true"></i><span class="visually-hidden">Switch to ${light ? 'dark' : 'light'} mode</span>`;
            button.setAttribute('aria-label', `Switch to ${light ? 'dark' : 'light'} mode`);
            button.title = `Switch to ${light ? 'dark' : 'light'} mode`;
        };
        updateThemeButton();
        button.addEventListener('click', () => {
            const theme = document.documentElement.dataset.theme === 'light' ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;
            document.body.dataset.theme = theme;
            try { localStorage.setItem('foodhub-theme', theme); } catch { /* theme still changes for this page */ }
            updateThemeButton();
        });
    });

    document.querySelectorAll('[data-toggle-password]').forEach((button) => {
        button.addEventListener('click', () => {
            const input = document.querySelector(button.dataset.togglePassword);
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.querySelector('i').className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    });

    document.querySelectorAll('[data-fill-login]').forEach((button) => {
        button.addEventListener('click', () => {
            document.querySelector('#email').value = button.dataset.email;
            document.querySelector('#password').value = button.dataset.password;
        });
    });

    // ---- Today's deal countdown (resets at local midnight) ----------------------
    const countdown = document.querySelector('[data-deal-countdown]');
    if (countdown) {
        const hours = countdown.querySelector('[data-countdown-hours]');
        const minutes = countdown.querySelector('[data-countdown-minutes]');
        const seconds = countdown.querySelector('[data-countdown-seconds]');

        const updateCountdown = () => {
            const now = new Date();
            const midnight = new Date(now);
            midnight.setHours(24, 0, 0, 0);
            const remaining = Math.max(0, midnight.getTime() - now.getTime());
            const totalSeconds = Math.floor(remaining / 1000);
            hours.textContent = String(Math.floor(totalSeconds / 3600)).padStart(2, '0');
            minutes.textContent = String(Math.floor((totalSeconds % 3600) / 60)).padStart(2, '0');
            seconds.textContent = String(totalSeconds % 60).padStart(2, '0');
        };

        updateCountdown();
        setInterval(updateCountdown, 1000);
    }

    document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
        input.addEventListener('change', () => {
            const file = input.files[0];
            const target = document.querySelector(input.dataset.preview);
            if (!file || !target) return;
            if (file.size > 2 * 1024 * 1024) {
                toast('The image may not be larger than 2 MB.', 'danger');
                input.value = '';
                return;
            }
            target.innerHTML = '';
            target.appendChild(Object.assign(document.createElement('img'), { src: URL.createObjectURL(file), alt: 'Preview' }));
        });
    });

    // XML syntax colouring for the SOAP inspector / console
    function highlightXml(xml) {
        const escaped = xml.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        return escaped
            .replace(/(&lt;\?.*?\?&gt;)/g, '<span class="x-decl">$1</span>')
            .replace(/(&lt;\/?)([\w:-]+)((?:\s+[\w:-]+="[^"]*")*)(\s*\/?&gt;)/g, (match, open, name, attrs, close) =>
                `<span class="x-tag">${open}${name}</span>${attrs.replace(/([\w:-]+)="([^"]*)"/g, '<span class="x-attr">$1</span>="<span class="x-val">$2</span>"')}<span class="x-tag">${close}</span>`);
    }
    document.querySelectorAll('pre.xml-view[data-highlight]').forEach((block) => { block.innerHTML = highlightXml(block.textContent); });

    window.FoodHub = { toast, request, setLoading, highlightXml };
})();
