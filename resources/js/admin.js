import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import productData from './product-data';
import { chatAlert, chatInbox, chatVisitors } from './admin-chat';

Alpine.plugin(collapse);
Alpine.store('chatAlert', chatAlert);
Alpine.data('productData', productData);
Alpine.data('chatInbox', chatInbox);
Alpine.data('chatVisitors', chatVisitors);

const taka = (amount) => '৳' + Number(amount).toLocaleString('en-US');
const compact = (amount) => '৳' + Intl.NumberFormat('en-US', { notation: 'compact', maximumFractionDigits: 1 }).format(amount);

Alpine.store('theme', {
    dark: document.documentElement.classList.contains('dark'),
    toggle() {
        this.dark = !this.dark;
        document.documentElement.classList.toggle('dark', this.dark);

        try {
            localStorage.setItem('admin-theme', this.dark ? 'dark' : 'light');
        } catch {
            /* The choice simply is not remembered when storage is blocked. */
        }

        window.dispatchEvent(new CustomEvent('theme-changed'));
    },
});

Alpine.data('shell', () => ({
    sidebar: false,
    collapsed: false,
    init() {
        try {
            this.collapsed = localStorage.getItem('admin-collapsed') === '1';
        } catch {
            this.collapsed = false;
        }
    },
    toggle() {
        if (window.innerWidth < 1280) {
            this.sidebar = !this.sidebar;

            return;
        }

        this.collapsed = !this.collapsed;

        try {
            localStorage.setItem('admin-collapsed', this.collapsed ? '1' : '0');
        } catch {
            /* Same as above. */
        }
    },
}));


/** Purchase form: find variations and list them with quantity and cost. */
Alpine.data('purchaseForm', (rows, findUrl) => ({
    rows: rows.map((row) => ({ ...row })),
    query: '',
    results: [],
    taka,
    get total() {
        return this.rows.reduce((sum, row) => sum + (row.quantity || 0) * (row.unit_cost || 0), 0);
    },
    async find() {
        const query = this.query.trim();

        if (query.length < 2) {
            this.results = [];

            return;
        }

        const response = await fetch(`${findUrl}?q=${encodeURIComponent(query)}`, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } }).catch(() => null);
        const results = response?.ok ? await response.json() : [];

        if (query === this.query.trim()) {
            this.results = results.filter((result) => !this.rows.some((row) => row.variant_id === result.id));
        }
    },
    add(result) {
        this.rows.push({ variant_id: result.id, name: result.name, sku: result.sku, quantity: 1, unit_cost: result.cost ?? 0 });
        this.query = '';
        this.results = [];
    },
}));

/** Header menu: reorder by dragging, or with the arrow buttons. */
Alpine.data('menuTree', (baseUrl) => ({
    dragging: null,
    over: null,
    zone: null,
    start(event, id) {
        this.dragging = id;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', String(id));
    },
    stop() {
        this.dragging = null;
        this.over = null;
    },
    hover(event, id, canHold) {
        if (this.dragging === null || this.dragging === id) {
            return;
        }

        const box = event.currentTarget.getBoundingClientRect();
        const share = (event.clientY - box.top) / box.height;
        this.over = id;
        this.zone = canHold && share > 0.3 && share < 0.7 ? 'inside' : share < 0.5 ? 'before' : 'after';
    },
    drop(id) {
        if (this.dragging !== null && this.dragging !== id && this.over === id) {
            this.move(this.dragging, id, this.zone);
        }
    },
    move(id, target, position) {
        const form = this.$refs.place;
        form.action = `${baseUrl}/${id}/place`;
        this.$refs.target.value = target;
        this.$refs.position.value = position;
        form.submit();
    },
}));

function themeOf() {
    const isDark = document.documentElement.classList.contains('dark');

    return { isDark, grid: isDark ? '#1f2937' : '#f3f4f6', text: isDark ? '#9ca3af' : '#6b7280', track: isDark ? '#374151' : '#ede9fe' };
}

async function drawCharts() {
    const holders = document.querySelectorAll('[data-chart]');

    if (holders.length === 0) {
        return;
    }

    const { default: ApexCharts } = await import('apexcharts');
    const charts = [];

    const optionsFor = (holder) => {
        const data = JSON.parse(holder.dataset.series);
        const theme = themeOf();
        const base = {
            chart: { fontFamily: 'Outfit, sans-serif', toolbar: { show: false }, zoom: { enabled: false }, background: 'transparent', animations: { speed: 400 } },
            theme: { mode: theme.isDark ? 'dark' : 'light' },
            grid: { borderColor: theme.grid },
            dataLabels: { enabled: false },
            legend: { show: false },
        };
        const axis = { labels: { style: { colors: theme.text, fontSize: '12px' } }, axisBorder: { show: false }, axisTicks: { show: false } };

        if (holder.dataset.chart === 'monthly') {
            return {
                ...base,
                chart: { ...base.chart, type: 'bar', height: 220 },
                colors: ['#6c3ce9'],
                series: [{ name: 'Sales', data: data.values }],
                plotOptions: { bar: { columnWidth: '38%', borderRadius: 5, borderRadiusApplication: 'end' } },
                xaxis: { ...axis, categories: data.labels },
                yaxis: { labels: { formatter: compact, style: { colors: theme.text } } },
                tooltip: { theme: theme.isDark ? 'dark' : 'light', y: { formatter: taka } },
            };
        }

        if (holder.dataset.chart === 'target') {
            return {
                ...base,
                chart: { ...base.chart, type: 'radialBar', height: 330, sparkline: { enabled: true } },
                colors: ['#6c3ce9'],
                series: [data.value],
                labels: ['Reached'],
                plotOptions: {
                    radialBar: {
                        startAngle: -90,
                        endAngle: 90,
                        hollow: { size: '78%' },
                        track: { background: theme.track, margin: 5 },
                        dataLabels: { name: { show: false }, value: { offsetY: -36, fontSize: '36px', fontWeight: 600, color: theme.isDark ? '#fff' : '#1f2937', formatter: (value) => `${value}%` } },
                    },
                },
                stroke: { lineCap: 'round' },
            };
        }

        const isMoney = holder.dataset.metric !== 'orders';

        return {
            ...base,
            chart: { ...base.chart, type: 'area', height: 310 },
            colors: ['#6c3ce9'],
            series: [{ name: isMoney ? 'Revenue' : 'Orders', data: isMoney ? data.revenue : data.orders }],
            stroke: { curve: 'straight', width: 2 },
            fill: { type: 'gradient', gradient: { opacityFrom: 0.4, opacityTo: 0.02 } },
            markers: { size: 0, hover: { size: 5 } },
            xaxis: { ...axis, categories: data.labels, tickAmount: holder.clientWidth < 480 ? 4 : 10, labels: { ...axis.labels, rotate: 0, hideOverlappingLabels: true }, tooltip: { enabled: false } },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: isMoney ? compact : (value) => Math.round(value), style: { colors: theme.text } } },
            tooltip: { theme: theme.isDark ? 'dark' : 'light', y: { formatter: isMoney ? taka : (value) => value } },
        };
    };

    const draw = () => {
        charts.splice(0).forEach((chart) => chart.destroy());
        holders.forEach((holder) => {
            const chart = new ApexCharts(holder, optionsFor(holder));
            chart.render();
            charts.push(chart);
        });
    };

    draw();
    window.addEventListener('theme-changed', draw);
    document.querySelectorAll('[data-metric-switch]').forEach((button) =>
        button.addEventListener('click', () => {
            document.querySelector('[data-chart="statistics"]').dataset.metric = button.dataset.metricSwitch;
            draw();
        }),
    );
}

document.querySelectorAll('.table').forEach((table) => {
    const names = [...table.querySelectorAll('thead th')].map((cell) => (cell.querySelector('.sr-only') ? '' : cell.textContent.trim()));

    table.querySelectorAll('tbody tr').forEach((row) => [...row.cells].forEach((cell, index) => (cell.dataset.label = names[index] ?? '')));
});

window.Alpine = Alpine;
Alpine.start();
drawCharts();
