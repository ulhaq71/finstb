import './bootstrap';
import Alpine from 'alpinejs';
import { Chart, registerables } from 'chart.js';

Chart.register(...registerables);
window.Alpine = Alpine;

// ---------- Format rupiah ----------
const fmt = new Intl.NumberFormat('id-ID');
const rp = (v) => 'Rp ' + fmt.format(Math.round(v || 0));
const rpShort = (v) => {
    const a = Math.abs(v);
    if (a >= 1e9) return 'Rp ' + (v / 1e9).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' M';
    if (a >= 1e6) return 'Rp ' + (v / 1e6).toLocaleString('id-ID', { maximumFractionDigits: 1 }) + ' jt';
    if (a >= 1e3) return 'Rp ' + (v / 1e3).toLocaleString('id-ID', { maximumFractionDigits: 0 }) + ' rb';
    return rp(v);
};

// ---------- Grafik (Chart.js) ----------
// <canvas data-chart='{"type":"line","labels":[...],"datasets":[{"label":"..","data":[..],"series":1}],"money":true}'>
const css = (n) => getComputedStyle(document.documentElement).getPropertyValue(n).trim();
const charts = [];

function buildChart(el) {
    const cfg = JSON.parse(el.dataset.chart);
    const money = cfg.money !== false;
    const horizontal = !!cfg.horizontal;
    const datasets = cfg.datasets.map((d) => {
        const color = css(d.color ? `--${d.color}` : `--series-${d.series || 1}`);
        const base = { label: d.label, data: d.data };
        if (cfg.type === 'line') {
            return { ...base, borderColor: color, backgroundColor: color + '22', borderWidth: 2, pointRadius: 0,
                pointHoverRadius: 5, pointHoverBackgroundColor: color, pointHoverBorderColor: css('--surface-1'), pointHoverBorderWidth: 2,
                fill: d.fill ?? cfg.datasets.length === 1, cubicInterpolationMode: 'monotone', borderDash: d.dashed ? [5, 4] : [] };
        }
        return { ...base, backgroundColor: color, borderRadius: 4, borderSkipped: 'start', borderWidth: 0,
            maxBarThickness: 28, categoryPercentage: 0.7, barPercentage: 0.9 };
    });
    const valueAxis = {
        beginAtZero: true, grid: { color: css('--grid') }, border: { display: false },
        ticks: { color: css('--text-secondary'), font: { size: 11 }, callback: (v) => (money ? rpShort(v) : fmt.format(v) + (cfg.suffix || '')) },
        max: cfg.max,
    };
    const catAxis = { grid: { display: false }, border: { color: css('--axis') }, ticks: { color: css('--text-secondary'), font: { size: 11 } } };
    return new Chart(el, {
        type: cfg.type === 'line' ? 'line' : 'bar',
        data: { labels: cfg.labels, datasets },
        options: {
            responsive: true, maintainAspectRatio: false, indexAxis: horizontal ? 'y' : 'x',
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: datasets.length > 1, position: 'top', align: 'end',
                    labels: { color: css('--text-secondary'), usePointStyle: true, pointStyle: 'rectRounded', boxWidth: 10, font: { size: 12 } } },
                tooltip: {
                    backgroundColor: css('--surface-1'), titleColor: css('--text-primary'), bodyColor: css('--text-primary'),
                    borderColor: css('--grid'), borderWidth: 1, padding: 10, boxPadding: 4, usePointStyle: true,
                    callbacks: { label: (c) => ` ${c.dataset.label}: ${money ? rp(c.parsed[horizontal ? 'x' : 'y']) : fmt.format(c.parsed[horizontal ? 'x' : 'y']) + (cfg.suffix || '')}` },
                },
            },
            scales: horizontal ? { x: valueAxis, y: catAxis } : { x: catAxis, y: valueAxis },
        },
    });
}

function renderCharts() {
    charts.splice(0).forEach((c) => c.destroy());
    document.querySelectorAll('canvas[data-chart]').forEach((el) => charts.push(buildChart(el)));
}

// ---------- Tema gelap/terang ----------
window.setTheme = (mode) => {
    document.documentElement.classList.toggle('dark', mode === 'dark');
    localStorage.setItem('finstb-theme', mode);
    renderCharts();
};

document.addEventListener('DOMContentLoaded', () => {
    renderCharts();

    // Input rupiah: tampilkan pemisah ribuan saat mengetik.
    document.querySelectorAll('input[data-rupiah]').forEach((el) => {
        const f = () => { const d = el.value.replace(/\D/g, ''); el.value = d ? fmt.format(parseInt(d, 10)) : ''; };
        el.addEventListener('input', f); f();
    });

    // Konfirmasi sebelum kirim formulir penting.
    document.querySelectorAll('form[data-confirm]').forEach((f) => {
        f.addEventListener('submit', (e) => { if (!confirm(f.dataset.confirm)) e.preventDefault(); });
    });

    document.querySelectorAll('[data-print]').forEach((b) => b.addEventListener('click', () => window.print()));
});

Alpine.start();
