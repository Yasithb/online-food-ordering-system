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
