import Chart from 'chart.js/auto';

const bootAnalyticsCharts = () => {
    const node = document.querySelector('[data-analytics-data]');
    if (!node) return;
    let data = {}; try { data = JSON.parse(node.textContent || '{}'); } catch { return; }
    const base = { responsive:true, maintainAspectRatio:false, animation:{duration:650,easing:'easeOutQuart'}, plugins:{legend:{display:false},tooltip:{intersect:false,mode:'index'}}, scales:{x:{grid:{display:false},ticks:{color:'#64748B',maxTicksLimit:7}},y:{beginAtZero:true,grid:{color:'rgba(148,163,184,.16)'},ticks:{color:'#64748B'}}} };
    const line = (name, labels, datasets) => { const canvas=document.querySelector(`[data-analytics-chart="${name}"]`); if(!canvas)return; new Chart(canvas,{type:'line',data:{labels,datasets},options:base}); };
    const revenue=data.revenue||[]; line('revenue',revenue.map(x=>x.day),[{label:'Revenue',data:revenue.map(x=>Number(x.download||x.amount||0)),borderColor:'#2563EB',backgroundColor:'rgba(37,99,235,.13)',fill:true,tension:.36,pointRadius:0}]);
    const traffic=data.traffic||[]; line('traffic',traffic.map(x=>x.day),[{label:'Download',data:traffic.map(x=>Number(x.download||0)),borderColor:'#2563EB',backgroundColor:'rgba(37,99,235,.12)',fill:true,tension:.36,pointRadius:0},{label:'Upload',data:traffic.map(x=>Number(x.upload||0)),borderColor:'#06B6D4',backgroundColor:'transparent',fill:false,tension:.36,pointRadius:0}]);
    const subscriptions=data.subscriptions||[]; line('subscriptions',subscriptions.map(x=>x.day),[{label:'New subscriptions',data:subscriptions.map(x=>Number(x.newSubscriptions||0)),borderColor:'#10B981',backgroundColor:'rgba(16,185,129,.12)',fill:true,tension:.36,pointRadius:0}]);
    const audience=data.audience||[]; line('audience',audience.map(x=>x.day),[{label:'Registrations',data:audience.map(x=>Number(x.registrations||0)),borderColor:'#2563EB',backgroundColor:'rgba(37,99,235,.12)',fill:true,tension:.36,pointRadius:0}]);
};
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',bootAnalyticsCharts);else bootAnalyticsCharts();
