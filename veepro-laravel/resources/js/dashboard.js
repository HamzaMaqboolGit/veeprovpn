import Chart from 'chart.js/auto';

const bootDashboardCharts = () => {
    const dataNode = document.querySelector('[data-dashboard-data]');
    if (!dataNode) return;
    let data = {};
    try { data = JSON.parse(dataNode.textContent || '{}'); } catch { return; }
    const colors = { blue: '#2563EB', cyan: '#06B6D4', green: '#10B981' };
    const styles = getComputedStyle(document.querySelector('.admin-shell') || document.documentElement);
    const axis = styles.getPropertyValue('--vp-muted').trim() || '#64748B';
    const common = { responsive: true, maintainAspectRatio: false, animation: { duration: 650, easing: 'easeOutQuart' }, plugins: { legend: { display: false }, tooltip: { intersect: false, mode: 'index' } }, scales: { x: { grid: { display: false }, ticks: { color: axis, maxTicksLimit: 7 } }, y: { beginAtZero: true, grid: { color: 'rgba(148,163,184,.16)' }, ticks: { color: axis, precision: 0 } } } };
    const make = (name, labels, datasets) => { const canvas = document.querySelector(`[data-dashboard-chart="${name}"]`); if (!canvas || !labels.length) return; const pointRadius = labels.length === 1 ? 4 : 0; datasets.forEach((dataset) => { dataset.pointRadius = pointRadius; dataset.pointHoverRadius = 5; }); new Chart(canvas, { type: 'line', data: { labels, datasets }, options: common }); };
    const revenue = data.revenue || []; make('revenue', revenue.map(x => x.day), [{ label: 'Revenue', data: revenue.map(x => Number(x.amount || 0)), borderColor: colors.green, backgroundColor: 'rgba(16,185,129,.13)', fill: true, tension: .36 }]);
    const users = data.users || []; make('users', users.map(x => x.day), [{ label: 'Registrations', data: users.map(x => Number(x.count || 0)), borderColor: colors.blue, backgroundColor: 'rgba(37,99,235,.13)', fill: true, tension: .36 }]);
    const bandwidth = data.bandwidth || []; make('bandwidth', bandwidth.map(x => x.day), [{ label: 'Download', data: bandwidth.map(x => Number(x.download || 0)), borderColor: colors.blue, backgroundColor: 'rgba(37,99,235,.1)', fill: true, tension: .36 }, { label: 'Upload', data: bandwidth.map(x => Number(x.upload || 0)), borderColor: colors.cyan, backgroundColor: 'transparent', fill: false, tension: .36 }]);
};
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bootDashboardCharts); else bootDashboardCharts();
