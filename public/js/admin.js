/* ==========================================================================
   FoodHub - administrator dashboard behaviour (charts, quick toggles, modals)
   Requires site.js (window.FoodHub) and Chart.js.
   ========================================================================== */
(() => {
    'use strict';

    const BRAND = '#e8590c';
    const STATUS_COLORS = { Pending: '#fab005', Confirmed: '#15aabf', Preparing: '#228be6', Ready: '#7048e8', Completed: '#2f9e44', Cancelled: '#e03131' };
    const currency = (value) => 'LKR ' + Number(value).toLocaleString('en-LK', { maximumFractionDigits: 0 });
    const readJson = (id) => JSON.parse(document.getElementById(id)?.textContent || 'null');

    // ---- Chart colours follow the light/dark theme ----------------------------------
    const charts = [];
    const isDark = () => document.documentElement.dataset.theme !== 'light';
    const chartColors = () => isDark()
        ? { text: '#a6afbc', grid: '#263341', border: '#101a26', bars: 'rgba(166, 175, 188, .28)' }
        : { text: '#5b6472', grid: '#f0f1f5', border: '#ffffff', bars: 'rgba(31, 36, 48, .12)' };
    const applyChartTheme = () => {
        const c = chartColors();
        charts.forEach((chart) => {
            const { scales, plugins } = chart.options;
            plugins.legend.labels.color = c.text;
            Object.values(scales || {}).forEach((scale) => {
                scale.ticks = { ...scale.ticks, color: c.text };
                if (scale.grid && scale.grid.display !== false) scale.grid.color = c.grid;
            });
            chart.data.datasets.forEach((dataset) => {
                if (dataset.type === 'bar') dataset.backgroundColor = c.bars;
                if (chart.config.type === 'doughnut') dataset.borderColor = c.border;
            });
            chart.update();
        });
    };
    new MutationObserver(applyChartTheme).observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    // ---- Sales chart (dashboard + reports) -------------------------------------
    const salesCanvas = document.getElementById('sales-chart');
    const dailySales = readJson('daily-sales-data');
    if (salesCanvas && dailySales && window.Chart) {
        const labels = dailySales.map((day) => new Date(day.date + 'T00:00:00').toLocaleDateString('en-GB', { day: '2-digit', month: 'short' }));
        const gradient = salesCanvas.getContext('2d').createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(232, 89, 12, .28)');
        gradient.addColorStop(1, 'rgba(232, 89, 12, 0)');

        charts.push(new Chart(salesCanvas, {
            data: {
                labels,
                datasets: [
                    { type: 'line', label: 'Sales (LKR)', data: dailySales.map((day) => day.sales), borderColor: BRAND, backgroundColor: gradient, fill: true, tension: .35, pointRadius: dailySales.length > 40 ? 0 : 3, pointBackgroundColor: BRAND, yAxisID: 'y' },
                    { type: 'bar', label: 'Orders', data: dailySales.map((day) => day.orderCount), backgroundColor: 'rgba(31, 36, 48, .12)', borderRadius: 6, maxBarThickness: 26, yAxisID: 'orders' },
                ],
            },
            options: {
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxHeight: 7 } },
                    tooltip: { callbacks: { label: (item) => item.dataset.yAxisID === 'y' ? ` ${currency(item.parsed.y)}` : ` ${item.parsed.y} order(s)` } },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: { beginAtZero: true, ticks: { callback: (value) => currency(value) }, grid: { color: '#f0f1f5' } },
                    orders: { beginAtZero: true, position: 'right', grid: { display: false }, ticks: { precision: 0 } },
                },
            },
        }));
    }

    // ---- Order status doughnut ----------------------------------------------------
    const statusCanvas = document.getElementById('status-chart');
    const statusSummary = readJson('status-summary-data');
    if (statusCanvas && statusSummary && window.Chart) {
        charts.push(new Chart(statusCanvas, {
            type: 'doughnut',
            data: {
                labels: statusSummary.map((row) => row.status),
                datasets: [{ data: statusSummary.map((row) => row.count), backgroundColor: statusSummary.map((row) => STATUS_COLORS[row.status]), borderWidth: 3, borderColor: '#fff' }],
            },
            options: { maintainAspectRatio: false, cutout: '62%', plugins: { legend: { position: 'bottom', labels: { usePointStyle: true, boxHeight: 7 } } } },
        }));
    }
    applyChartTheme();

    // ---- New-order notifications (bell in the top bar) -----------------------------------
    // Pending orders are the notifications: confirming (or cancelling) an order removes it.
    const notifRoot = document.getElementById('order-notifications');
    if (notifRoot) {
        const countEl = notifRoot.querySelector('[data-notif-count]');
        const summaryEl = notifRoot.querySelector('[data-notif-summary]');
        const listEl = notifRoot.querySelector('[data-notif-list]');
        const bell = notifRoot.querySelector('.notif-bell');
        const SEEN_KEY = 'foodhub-admin-seen-orders';
        let seenIds = [];
        try { seenIds = JSON.parse(localStorage.getItem(SEEN_KEY) || '[]'); } catch { seenIds = []; }
        const seen = new Set(seenIds);
        const escapeHtml = (text) => String(text).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const ago = (iso) => {
            const minutes = Math.max(0, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
            if (minutes < 1) return 'just now';
            if (minutes < 60) return `${minutes} min ago`;
            const hours = Math.round(minutes / 60);
            return hours < 24 ? `${hours} h ago` : `${Math.round(hours / 24)} d ago`;
        };
        const beep = () => {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.value = 880;
                gain.gain.setValueAtTime(.12, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(.0001, ctx.currentTime + .4);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + .4);
            } catch { /* sound is optional (browsers block it until the page is clicked) */ }
        };

        const render = (data) => {
            countEl.textContent = data.count > 99 ? '99+' : data.count;
            countEl.classList.toggle('d-none', data.count === 0);
            summaryEl.textContent = data.count === 0 ? 'All caught up' : `${data.count} waiting for confirmation`;
            listEl.innerHTML = data.orders.length === 0
                ? '<div class="notif-empty"><i class="bi bi-check2-circle"></i>No pending orders</div>'
                : data.orders.map((order) => `
                    <div class="notif-item" data-order="${order.id}">
                        <a href="${order.url}" class="notif-body">
                            <span class="notif-dot"><i class="bi bi-receipt"></i></span>
                            <span class="min-w-0">
                                <strong class="d-block text-truncate">${escapeHtml(order.orderNumber)}</strong>
                                <small class="d-block text-truncate">${escapeHtml(order.customerName)} · ${order.itemCount} item(s) · ${escapeHtml(order.total)}</small>
                                <small class="notif-time">${ago(order.orderDate)}</small>
                            </span>
                        </a>
                        <button type="button" class="btn btn-sm btn-brand" data-confirm-order="${order.statusUrl}">Confirm</button>
                    </div>`).join('');
        };

        const poll = async () => {
            if (document.hidden) return;
            try {
                const data = await FoodHub.request(notifRoot.dataset.url);
                const fresh = data.orders.filter((order) => !seen.has(order.id));
                render(data);
                if (fresh.length) {
                    fresh.forEach((order) => seen.add(order.id));
                    localStorage.setItem(SEEN_KEY, JSON.stringify([...seen].slice(-200)));
                    FoodHub.toast(fresh.length === 1
                        ? `New order ${fresh[0].orderNumber} from ${fresh[0].customerName} (${fresh[0].total})`
                        : `${fresh.length} new orders are waiting for confirmation`, 'info');
                    bell.classList.remove('ring');
                    void bell.offsetWidth;
                    bell.classList.add('ring');
                    beep();
                }
            } catch { /* keep the last list; try again on the next tick */ }
        };

        // Confirm straight from the bell: the order leaves the Pending list, so the notification disappears.
        listEl.addEventListener('click', async (event) => {
            const button = event.target.closest('[data-confirm-order]');
            if (!button) return;
            FoodHub.setLoading(button, true);
            try {
                const result = await FoodHub.request(button.dataset.confirmOrder, 'PATCH', { status: 'Confirmed' });
                FoodHub.toast(result.message);
                button.closest('.notif-item')?.remove();
                await poll();
                if (window.location.pathname.startsWith('/admin/orders')) setTimeout(() => window.location.reload(), 700);
            } catch (error) {
                FoodHub.setLoading(button, false);
                FoodHub.toast(error.message, 'danger');
            }
        });

        poll();
        setInterval(poll, 8000);
        document.addEventListener('visibilitychange', () => { if (!document.hidden) poll(); });
    }

    // ---- Food availability switch (no page reload) ---------------------------------
    document.querySelectorAll('[data-availability-url]').forEach((toggle) => {
        toggle.addEventListener('change', async () => {
            toggle.disabled = true;
            try {
                const data = await FoodHub.request(toggle.dataset.availabilityUrl, 'PATCH');
                toggle.checked = data.availability;
                const label = toggle.closest('.form-check').querySelector('.form-check-label');
                label.textContent = data.availability ? 'Available' : 'Unavailable';
                label.className = 'form-check-label small fw-semibold ' + (data.availability ? 'text-success' : 'text-muted');
                FoodHub.toast(data.message);
            } catch (error) {
                toggle.checked = !toggle.checked;
                FoodHub.toast(error.message, 'danger');
            } finally {
                toggle.disabled = false;
            }
        });
    });

    // ---- Category edit dialog ---------------------------------------------------------
    const categoryModal = document.getElementById('category-modal');
    categoryModal?.addEventListener('show.bs.modal', (event) => {
        const source = event.relatedTarget;
        categoryModal.querySelector('form').action = source.dataset.action;
        categoryModal.querySelector('[name="category_name"]').value = source.dataset.name;
        categoryModal.querySelector('[name="description"]').value = source.dataset.description;
    });

    // ---- Report quick ranges ------------------------------------------------------------
    document.querySelectorAll('[data-range-days]').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.closest('form');
            const to = new Date();
            const from = new Date();
            from.setDate(to.getDate() - (Number(button.dataset.rangeDays) - 1));
            const iso = (date) => new Date(date.getTime() - date.getTimezoneOffset() * 60000).toISOString().slice(0, 10);
            form.elements.date_from.value = iso(from);
            form.elements.date_to.value = iso(to);
            form.requestSubmit();
        });
    });
})();
