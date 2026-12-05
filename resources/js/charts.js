// Chart.js components for Alpine. All numbers (LP scores, normalised radar values,
// axis ticks, colours) are prepared by the backend and handed over as JSON; this
// file only draws them.

import {
    BarController,
    BarElement,
    CategoryScale,
    Chart,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    RadarController,
    RadialLinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(
    BarController,
    BarElement,
    CategoryScale,
    Filler,
    Legend,
    LinearScale,
    LineController,
    LineElement,
    PointElement,
    RadarController,
    RadialLinearScale,
    Tooltip,
);

const TEXT = '#94a3b8'; // slate-400
const TEXT_STRONG = '#cbd5e1'; // slate-300
const GRID = 'rgba(148, 163, 184, 0.15)';

Chart.defaults.color = TEXT;
Chart.defaults.borderColor = GRID;
Chart.defaults.font.family = "'Instrument Sans', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.maintainAspectRatio = false;
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.tooltip.backgroundColor = '#0f172a';
Chart.defaults.plugins.tooltip.borderColor = '#334155';
Chart.defaults.plugins.tooltip.borderWidth = 1;
Chart.defaults.plugins.tooltip.titleColor = TEXT_STRONG;
Chart.defaults.plugins.tooltip.bodyColor = TEXT_STRONG;

const DAY_MS = 24 * 60 * 60 * 1000;

const formatDate = (ms) => new Date(ms).toLocaleDateString(undefined, { day: 'numeric', month: 'short' });

const formatDateTime = (ms) =>
    new Date(ms).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' });

// X-axis ticks at local midnight, spaced by a whole number of days that suits the visible range.
function dayTicks(min, max) {
    const days = (max - min) / DAY_MS;
    const step = days <= 7 ? 1 : days <= 14 ? 2 : days <= 31 ? 5 : 10;

    const tick = new Date(min);
    tick.setHours(24, 0, 0, 0);

    const ticks = [];

    while (tick.getTime() <= max) {
        ticks.push({ value: tick.getTime() });
        tick.setDate(tick.getDate() + step);
    }

    return ticks;
}

// Scriptable fill: the line colour at the top of the plot fading to nothing at the bottom.
const fadeDown = (color) => ({ chart }) => {
    if (!chart.chartArea) {
        return 'transparent';
    }

    const gradient = chart.ctx.createLinearGradient(0, chart.chartArea.top, 0, chart.chartArea.bottom);
    gradient.addColorStop(0, `${color}73`);
    gradient.addColorStop(1, `${color}00`);

    return gradient;
};

export function registerCharts(Alpine) {
    // LP over time. data = { datasets: [{ label, color, points: [{ x, y, label }] }], ticks: [{ value, label }] }
    Alpine.data('lpChart', (data) => ({
        chart: null,

        init() {
            const tickLabels = Object.fromEntries(data.ticks.map((tick) => [tick.value, tick.label]));
            const xs = data.datasets.flatMap((dataset) => dataset.points.map((point) => point.x));
            const firstX = Math.min(...xs);
            const lastX = Math.max(...xs);
            // Fit the axis to the data with a little air; a single moment gets half a day on each side.
            const padding = lastX > firstX ? (lastX - firstX) * 0.03 : DAY_MS / 2;

            this.chart = new Chart(this.$refs.canvas, {
                type: 'line',
                data: {
                    datasets: data.datasets.map((dataset) => ({
                        label: dataset.label,
                        data: dataset.points,
                        borderColor: dataset.color,
                        // A single player's line gets a soft fill below it; several lines stay clean.
                        fill: data.datasets.length === 1 ? 'start' : false,
                        backgroundColor: data.datasets.length === 1 ? fadeDown(dataset.color) : dataset.color,
                        pointBackgroundColor: dataset.color,
                        borderWidth: 2,
                        tension: 0,
                        pointRadius: dataset.points.length > 40 ? 0 : 3,
                        pointHoverRadius: 5,
                    })),
                },
                options: {
                    interaction: { mode: 'nearest', intersect: false },
                    scales: {
                        x: {
                            type: 'linear',
                            min: xs.length > 0 ? firstX - padding : undefined,
                            max: xs.length > 0 ? lastX + padding : undefined,
                            grid: { display: false },
                            afterBuildTicks: (scale) => {
                                scale.ticks = dayTicks(scale.min, scale.max);
                            },
                            ticks: { callback: (value) => formatDate(value) },
                        },
                        y: {
                            min: data.ticks[0]?.value,
                            max: data.ticks[data.ticks.length - 1]?.value,
                            afterBuildTicks: (scale) => {
                                scale.ticks = data.ticks.map((tick) => ({ value: tick.value }));
                            },
                            ticks: { callback: (value) => tickLabels[value] ?? '' },
                        },
                    },
                    plugins: {
                        legend: { display: data.datasets.length > 1 },
                        tooltip: {
                            callbacks: {
                                title: (items) => formatDateTime(items[0].parsed.x),
                                label: (item) => `${item.dataset.label}: ${item.raw.label}`,
                            },
                        },
                    },
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));

    // Radar. data = { labels, datasets: [{ label, color, values (0-100), raw }] }
    // options.legend = false hides Chart.js' own legend (the lane pop-up draws its own, beside the chart).
    Alpine.data('radarChart', (data, options = {}) => ({
        chart: null,

        init() {
            this.chart = new Chart(this.$refs.canvas, {
                type: 'radar',
                data: {
                    labels: data.labels,
                    datasets: data.datasets.map((dataset) => ({
                        label: dataset.label,
                        data: dataset.values,
                        borderColor: dataset.color,
                        backgroundColor: `${dataset.color}33`,
                        pointBackgroundColor: dataset.color,
                        pointRadius: 3,
                        borderWidth: 2,
                    })),
                },
                options: {
                    scales: {
                        r: {
                            min: 0,
                            max: 100,
                            ticks: { display: false, stepSize: 25 },
                            grid: { color: GRID },
                            angleLines: { color: GRID },
                            pointLabels: { color: TEXT_STRONG, font: { size: 12 } },
                        },
                    },
                    plugins: {
                        legend: { display: options.legend !== false },
                        tooltip: {
                            callbacks: {
                                label: (item) => `${item.dataset.label}: ${data.datasets[item.datasetIndex].raw[item.dataIndex]}`,
                            },
                        },
                    },
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));

    // Gold difference between a player and their lane opponent after every minute.
    // data = { minutes: [0, 1, ...], diff: [0, 120, -40, ...], name, opponent }. Above zero = the player leads.
    Alpine.data('goldDiffChart', (data) => {
        let chart = null;
        const compact = (value) => (Math.abs(value) >= 1000 ? `${(value / 1000).toFixed(1)}k` : value);

        return {
            init() {
                chart = new Chart(this.$refs.canvas, {
                    type: 'line',
                    data: {
                        labels: data.minutes.map((minute) => `${minute}m`),
                        datasets: [
                            {
                                label: 'Gold diff',
                                data: data.diff,
                                borderWidth: 2,
                                tension: 0.25,
                                pointRadius: 0,
                                pointHoverRadius: 4,
                                fill: { target: 'origin', above: 'rgba(56, 189, 248, 0.25)', below: 'rgba(251, 113, 133, 0.25)' },
                                borderColor: '#a78bfa',
                                segment: {
                                    borderColor: (ctx) => ((ctx.p0.parsed.y + ctx.p1.parsed.y) / 2 >= 0 ? '#38bdf8' : '#fb7185'),
                                },
                            },
                        ],
                    },
                    options: {
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { grid: { display: false }, ticks: { maxTicksLimit: 8, maxRotation: 0 } },
                            y: { ticks: { callback: compact } },
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    title: (items) => items[0].label,
                                    label: (item) => {
                                        const value = Number(item.raw);
                                        const leader = value >= 0 ? data.name : data.opponent;

                                        return `${leader} +${Math.abs(value).toLocaleString('en-US')} gold`;
                                    },
                                },
                            },
                        },
                    },
                });
            },

            destroy() {
                chart?.destroy();
            },
        };
    });

    // Per-minute metrics of all players of one match.
    // data = { minutes: [0, 1, ...], metrics: { gold: 'Gold', ... }, players: [{ id, name, champion_name, color, series: { gold: [...], ... } }] }
    Alpine.data('metricsChart', (data) => {
        // Kept out of Alpine's reactive data: Chart.js objects must not be proxied.
        let chart = null;

        return {

        metric: Object.keys(data.metrics)[0],
        metrics: data.metrics,
        hidden: [],

        init() {
            const compact = (value) => (value >= 1000 ? `${(value / 1000).toFixed(value % 1000 === 0 ? 0 : 1)}k` : value);
            // Experience at which a level is reached, for the level axis next to the Exp chart.
            const shownLevels = [3, 6, 9, 11, 13, 16, 18, 20];

            chart = new Chart(this.$refs.canvas, {
                type: 'line',
                data: {
                    labels: data.minutes.map((minute) => `${minute} min`),
                    datasets: data.players.map((player) => ({
                        label: `${player.name} (${player.champion_name})`,
                        playerId: player.id,
                        data: player.series[this.metric],
                        borderColor: player.color,
                        backgroundColor: player.color,
                        borderWidth: 2,
                        tension: 0.25,
                        pointRadius: 0,
                        pointHoverRadius: 5,
                    })),
                },
                options: {
                    interaction: { mode: 'nearest', axis: 'x', intersect: false },
                    scales: {
                        x: { grid: { display: false }, ticks: { maxTicksLimit: 12, maxRotation: 0 } },
                        y: { beginAtZero: true, ticks: { callback: compact } },
                        level: {
                            display: false,
                            position: 'right',
                            min: 0,
                            grid: { display: false },
                            afterBuildTicks: (axis) => {
                                axis.ticks = shownLevels.map((level) => ({ value: data.levelXp[level] })).filter((tick) => tick.value <= axis.max);
                            },
                            ticks: { autoSkip: false, callback: (value) => `Lv ${shownLevels.find((level) => data.levelXp[level] === value)}` },
                        },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                label: (item) => {
                                    const level = this.metric === 'xp' ? ` · Lv ${data.players[item.datasetIndex].levels[item.dataIndex]}` : '';

                                    return `${item.dataset.label}: ${Number(item.raw).toLocaleString('en-US')}${level}`;
                                },
                            },
                        },
                    },
                },
            });
            this.refresh();
        },

        select(key) {
            this.metric = key;
            chart.data.datasets.forEach((dataset, index) => {
                dataset.data = data.players[index].series[key];
            });
            this.refresh();
        },

        toggle(playerId) {
            this.hidden = this.hidden.includes(playerId) ? this.hidden.filter((id) => id !== playerId) : [...this.hidden, playerId];
            chart.data.datasets.forEach((dataset, index) => {
                chart.setDatasetVisibility(index, ! this.hidden.includes(dataset.playerId));
            });
            this.refresh();
        },

        // The Exp chart gets a second axis in levels; both axes must share the same top.
        refresh() {
            const exp = this.metric === 'xp';
            const highest = Math.max(0, ...data.players.filter((player) => ! this.hidden.includes(player.id)).flatMap((player) => player.series.xp));
            const top = exp && highest > 0 ? Math.ceil(highest / 2500) * 2500 : undefined;

            chart.options.scales.level.display = exp && highest > 0;
            chart.options.scales.level.max = top;
            chart.options.scales.y.max = top;
            chart.update();
        },

        destroy() {
            chart?.destroy();
        },
        };
    });

    // One bar chart for one metric. bar = { label, labels, values, colors }
    Alpine.data('barChart', (bar) => ({
        chart: null,

        init() {
            this.chart = new Chart(this.$refs.canvas, {
                type: 'bar',
                data: {
                    labels: bar.labels,
                    datasets: [
                        {
                            label: bar.label,
                            data: bar.values,
                            backgroundColor: bar.colors,
                            borderRadius: 4,
                        },
                    ],
                },
                options: {
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true },
                    },
                    plugins: { legend: { display: false } },
                },
            });
        },

        destroy() {
            this.chart?.destroy();
        },
    }));
}
