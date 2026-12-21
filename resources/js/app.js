import '@fontsource-variable/inter/index.css';
import Alpine from 'alpinejs';
import {
    createIcons, Layers, LayoutDashboard, Package, Tags, Truck, Users, ShoppingCart,
    Receipt, ArrowLeftRight, ChartColumn, UserCog, Settings, PanelLeft, ChevronDown,
    IndianRupee, TriangleAlert, ChartLine, LogOut, X,
} from 'lucide';

createIcons({ icons: {
    Layers, LayoutDashboard, Package, Tags, Truck, Users, ShoppingCart,
    Receipt, ArrowLeftRight, ChartColumn, UserCog, Settings, PanelLeft, ChevronDown,
    IndianRupee, TriangleAlert, ChartLine, LogOut, X,
}, attrs: { 'aria-hidden': 'true' } });
Alpine.data('documentForm', (stock, previous, prices) => ({
    stock,
    prices,
    busy: false,
    nextId: 0,
    rows: [],
    init() {
        if (Array.isArray(previous)) {
            previous.slice(0, 100).forEach(row => this.add(row));
        }
        if (!this.rows.length) this.add();
    },
    add(row = {}) {
        this.rows.push({
            id: this.nextId++,
            product: row?.product_id ?? '',
            quantity: row?.quantity ?? 1,
            cost: row?.unit_cost ?? '',
        });
    },
    shortage(row) {
        return this.prices && row.product && Number(row.quantity) > this.stock[row.product];
    },
    amount(row) {
        const price = this.prices ? this.prices[row.product] : row.cost;
        if (!/^\d{1,10}(?:\.\d{1,2})?$/.test(price) || !/^\d{1,7}$/.test(row.quantity)) return null;
        const [whole, fraction = ''] = String(price).split('.');
        return BigInt(whole + fraction.padEnd(2, '0')) * BigInt(row.quantity);
    },
    get total() {
        const amounts = this.rows.map(row => this.amount(row));
        return amounts.includes(null) ? null : amounts.reduce((sum, value) => sum + value, 0n);
    },
    money(paise) {
        if (paise === null) return '—';
        return '₹' + (paise / 100n).toLocaleString('en-IN') + '.' + String(paise % 100n).padStart(2, '0');
    },
    post(event) {
        const type = this.prices ? 'sale' : 'purchase';
        const change = this.prices ? 'decrease' : 'increase';
        if (this.busy || this.total === null || this.rows.some(row => this.shortage(row)) ||
            !confirm(`Post this ${type} for ${this.money(this.total)}? Stock will ${change} immediately. Posted receipts cannot be changed.`)) {
            event.preventDefault();
            return;
        }
        this.busy = true;
    },
}));

Alpine.start();

const charts = document.querySelectorAll('canvas[data-series]');
if (charts.length) {
    import('chart.js/auto').then(({ default: Chart }) => {
        const palette = ['#4F46E5', '#16A34A', '#D97706', '#64748B', '#DC2626', '#0F172A'];
        for (const canvas of charts) {
            const series = Object.entries(JSON.parse(canvas.dataset.series));
            const kind = canvas.dataset.kind;
            const pie = kind === 'doughnut';
            const horizontal = kind === 'horizontal';
            new Chart(canvas, {
                type: horizontal ? 'bar' : kind,
                data: {
                    labels: Object.keys(series[0][1]),
                    datasets: series.map(([label, values], index) => ({
                        label,
                        data: Object.values(values).map(Number),
                        backgroundColor: pie ? palette : palette[index],
                        borderColor: pie ? '#FFFFFF' : palette[index],
                        pointRadius: 2,
                        tension: 0.2,
                    })),
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    animation: false,
                    indexAxis: horizontal ? 'y' : 'x',
                    plugins: { legend: { display: pie || series.length > 1, position: 'bottom' } },
                    scales: pie ? {} : {
                        x: { beginAtZero: horizontal, ticks: { maxTicksLimit: 7 } },
                        y: { beginAtZero: true },
                    },
                },
            });
        }
    });
}
