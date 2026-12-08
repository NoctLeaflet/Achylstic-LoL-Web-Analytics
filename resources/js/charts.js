// Chart.js components for Alpine. All numbers (LP scores, normalised radar values,
// axis ticks, colours) are prepared by the backend and handed over as JSON; this
// file only draws them.

import {
    BarController,
    BarElement,
    BubbleController,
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
    BubbleController,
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

const GOOD = '#34d399';
const BAD = '#fb7185';
const EVEN = '#94a3b8';

// "Champion vs own level": one bubble per champion with its portrait. The backend sends every
// number (winrate on the champion, winrate on the others, the gap); this only filters by mode and
// minimum games and draws. data = { modes: { key: { label, games, champions: [{ id, name, icon, games, wins, winrate, other, delta }] } }, minimums: [3, 5, 10] }
function champLevelColor(delta) {
    return delta >= 3 ? GOOD : delta <= -3 ? BAD : EVEN;
}

export function registerChampLevel(Alpine) {
    Alpine.data('champLevel', (data) => ({
        mode: Object.keys(data.modes)[0],
        min: data.minimums.includes(5) ? 5 : data.minimums[0],
        minimums: data.minimums,
        modes: data.modes,
        chart: null,
        images: {},

        init() {
            this.$watch('mode', () => this.draw());
            this.$watch('min', () => this.draw());
            // The chart needs a visible canvas, so it is drawn when the pop-up opens.
            this.$watch('panel', (panel) => panel === 'champlevel' && this.$nextTick(() => this.draw()));

            if (this.panel === 'champlevel') {
                this.$nextTick(() => this.draw());
            }
        },

        get current() {
            return this.modes[this.mode];
        },

        get shown() {
            return this.current.champions.filter((champion) => champion.games >= this.min);
        },

        get ranked() {
            return [...this.shown].sort((a, b) => b.delta - a.delta);
        },

        get best() {
            return this.ranked.filter((champion) => champion.delta > 0).slice(0, 3);
        },

        get worst() {
            return this.ranked
                .filter((champion) => champion.delta < 0)
                .slice(-3)
                .reverse();
        },

        sign(delta) {
            return `${delta >= 0 ? '+' : '−'}${Math.abs(Math.round(delta))}`;
        },

        image(champion) {
            if (!champion.icon) {
                return null;
            }

            if (!this.images[champion.id]) {
                const image = new Image();
                image.onload = () => this.chart?.draw();
                image.src = champion.icon;
                this.images[champion.id] = image;
            }

            return this.images[champion.id];
        },

        draw() {
            const canvas = this.$refs.canvas;

            if (!canvas) {
                return;
            }

            this.chart?.destroy();
            this.chart = null;

            const champions = this.shown;

            if (champions.length === 0) {
                return;
            }

            // X is the number of games and Y the winrate, so champions spread out; the dashed line is the winrate
            // over all games of the mode ("the player's level"). Portraits stay the same size.
            const winrates = [...champions.map((champion) => champion.winrate), this.current.winrate];
            const low = Math.max(0, Math.floor((Math.min(...winrates) - 6) / 10) * 10);
            const high = Math.min(100, Math.ceil((Math.max(...winrates) + 6) / 10) * 10);
            const gameCounts = champions.map((champion) => champion.games);
            const xMin = Math.max(0, Math.min(...gameCounts) - 2);
            const xMax = Math.max(...gameCounts) + 2;
            const radius = 17;
            const baseline = this.current.winrate;
            const component = this;
            let labels = [];

            const portraits = {
                id: 'champPortraits',

                // Bubbles that would sit on top of each other (same games and winrate, or close) are pushed apart,
                // and the elements are moved too so the tooltips follow what is drawn.
                afterUpdate(chart) {
                    const { chartArea } = chart;
                    const points = chart.getDatasetMeta(0).data;
                    const gap = radius * 2 + 3;

                    for (let round = 0; round < 80; round++) {
                        let moved = false;

                        for (let i = 0; i < points.length; i++) {
                            for (let j = i + 1; j < points.length; j++) {
                                let dx = points[j].x - points[i].x;
                                let dy = points[j].y - points[i].y;
                                let distance = Math.hypot(dx, dy);

                                if (distance >= gap) {
                                    continue;
                                }

                                if (distance < 0.01) {
                                    const angle = (i * 2.4 + j) % (Math.PI * 2);
                                    dx = Math.cos(angle);
                                    dy = Math.sin(angle);
                                    distance = 1;
                                }

                                const push = (gap - distance) / 2;
                                points[i].x -= (dx / distance) * push;
                                points[i].y -= (dy / distance) * push;
                                points[j].x += (dx / distance) * push;
                                points[j].y += (dy / distance) * push;
                                moved = true;
                            }
                        }

                        points.forEach((point) => {
                            point.x = Math.min(Math.max(point.x, chartArea.left + radius), chartArea.right - radius);
                            point.y = Math.min(Math.max(point.y, chartArea.top + radius), chartArea.bottom - radius);
                        });

                        if (!moved) {
                            break;
                        }
                    }

                    // Name tags: to the right of the bubble (left near the edge), moved down until they touch no other tag.
                    const ctx = chart.ctx;
                    ctx.save();
                    ctx.font = '700 12px sans-serif';
                    const placed = [];
                    labels = [...points.keys()]
                        .sort((a, b) => points[a].y - points[b].y)
                        .map((index) => {
                            const point = points[index];
                            const width = ctx.measureText(champions[index].name).width + 14;
                            const toRight = point.x + radius + 6 + width < chartArea.right;
                            const x = toRight ? point.x + radius + 6 : point.x - radius - 6 - width;
                            let y = point.y - 11;

                            while (placed.some((box) => x < box.x + box.w + 2 && box.x < x + width + 2 && y < box.y + 22 + 2 && box.y < y + 22 + 2)) {
                                y += 24;
                            }

                            placed.push({ x, y, w: width });

                            return { index, x, y, width };
                        });
                    ctx.restore();
                },

                afterDatasetsDraw(chart) {
                    const { ctx, chartArea, scales } = chart;
                    const points = chart.getDatasetMeta(0).data;

                    // The player's own level: the winrate over all games of the mode.
                    const lineY = scales.y.getPixelForValue(baseline);
                    ctx.save();
                    ctx.setLineDash([6, 5]);
                    ctx.strokeStyle = 'rgba(167, 139, 250, 0.7)';
                    ctx.beginPath();
                    ctx.moveTo(chartArea.left, lineY);
                    ctx.lineTo(chartArea.right, lineY);
                    ctx.stroke();
                    ctx.setLineDash([]);
                    ctx.fillStyle = '#c4b5fd';
                    ctx.font = '600 11px sans-serif';
                    ctx.textAlign = 'right';
                    ctx.textBaseline = 'bottom';
                    ctx.fillText(`level sendiri ${baseline}%`, chartArea.right - 4, lineY - 4);
                    ctx.restore();

                    points.forEach((point, index) => {
                        const champion = champions[index];
                        const color = champLevelColor(champion.delta);
                        const image = component.image(champion);

                        ctx.save();
                        ctx.beginPath();
                        ctx.arc(point.x, point.y, radius, 0, Math.PI * 2);
                        ctx.fillStyle = '#0b1224';
                        ctx.fill();
                        ctx.clip();

                        if (image && image.complete && image.naturalWidth > 0) {
                            ctx.drawImage(image, point.x - radius, point.y - radius, radius * 2, radius * 2);
                        } else {
                            ctx.fillStyle = '#fff';
                            ctx.font = '700 12px sans-serif';
                            ctx.textAlign = 'center';
                            ctx.textBaseline = 'middle';
                            ctx.fillText(champion.name[0], point.x, point.y);
                        }

                        ctx.restore();

                        ctx.save();
                        ctx.lineWidth = 3;
                        ctx.strokeStyle = color;
                        ctx.beginPath();
                        ctx.arc(point.x, point.y, radius, 0, Math.PI * 2);
                        ctx.stroke();
                        ctx.restore();
                    });

                    labels.forEach(({ index, x, y, width }) => {
                        const champion = champions[index];

                        ctx.save();
                        ctx.font = '700 12px sans-serif';
                        ctx.fillStyle = '#0b1224';
                        ctx.strokeStyle = champLevelColor(champion.delta);
                        ctx.lineWidth = 1;
                        ctx.beginPath();
                        ctx.roundRect(x, y, width, 22, 5);
                        ctx.fill();
                        ctx.stroke();
                        ctx.fillStyle = '#f1f5f9';
                        ctx.textAlign = 'left';
                        ctx.textBaseline = 'middle';
                        ctx.fillText(champion.name, x + 7, y + 12);
                        ctx.restore();
                    });
                },
            };

            this.chart = new Chart(canvas, {
                type: 'bubble',
                data: {
                    datasets: [
                        {
                            // The bubbles are drawn by the plugin; the dataset only provides positions and tooltips.
                            data: champions.map((champion) => ({ x: champion.games, y: champion.winrate, r: radius })),
                            backgroundColor: 'transparent',
                            borderColor: 'transparent',
                        },
                    ],
                },
                options: {
                    // No animation: it would move the bubbles back to their plain positions after they were pushed apart.
                    animation: false,
                    layout: { padding: { right: 8, top: 8 } },
                    scales: {
                        x: {
                            min: xMin,
                            max: xMax,
                            title: { display: true, text: 'jumlah game dengan champion ini', color: TEXT_STRONG, font: { weight: 'bold' } },
                            ticks: { precision: 0 },
                        },
                        y: {
                            min: low,
                            max: high,
                            title: { display: true, text: 'winrate di champion ini', color: TEXT_STRONG, font: { weight: 'bold' } },
                            ticks: { callback: (value) => `${value}%` },
                        },
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            callbacks: {
                                title: (items) => champions[items[0].dataIndex].name,
                                label: (item) => {
                                    const champion = champions[item.dataIndex];

                                    return [
                                        `${champion.winrate}% di sini (${champion.games} game)`,
                                        `${champion.other}% di champion lainnya`,
                                        `Selisih ${component.sign(champion.delta)} poin`,
                                    ];
                                },
                            },
                        },
                    },
                },
                plugins: [portraits],
            });
        },
    }));
}

export function registerCharts(Alpine) {
    registerChampLevel(Alpine);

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

        const moments = data.moments ?? [];
        // How each kind of moment is drawn on the line; the first kind present in a minute wins.
        const marks = { death: ['#f43f5e', 'crossRot'], objective: ['#fbbf24', 'rectRot'], kill: ['#34d399', 'circle'], assist: ['#a78bfa', 'triangle'] };
        const shown = { kill: true, death: true, assist: true, objective: true };
        const at = (index) => moments.filter((moment) => Math.min(moment.minute, data.minutes.length - 1) === index && shown[moment.type]);
        const kindAt = (index) => Object.keys(marks).find((kind) => at(index).some((moment) => moment.type === kind));
        const markers = () => data.minutes.map((minute, index) => (kindAt(index) ? data.diff[index] : null));

        return {
            show: { ...shown },

            toggle(type) {
                shown[type] = !shown[type];
                this.show[type] = shown[type];
                chart.data.datasets[1].data = markers();
                chart.update('none');
            },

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
                            {
                                label: 'Aksi',
                                data: markers(),
                                showLine: false,
                                pointRadius: 6,
                                pointHoverRadius: 8,
                                pointBorderWidth: 2,
                                pointStyle: (ctx) => marks[kindAt(ctx.dataIndex)]?.[1] ?? 'circle',
                                pointBackgroundColor: (ctx) => marks[kindAt(ctx.dataIndex)]?.[0] ?? 'transparent',
                                pointBorderColor: (ctx) => marks[kindAt(ctx.dataIndex)]?.[0] ?? 'transparent',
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
                                    afterBody: (items) => at(items[0].dataIndex).map((moment) => moment.text),
                                    label: (item) => {
                                        if (item.datasetIndex !== 0) {
                                            return null;
                                        }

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
        group: 'all',

        // Show only a team or the two players of one lane.
        only(group) {
            this.group = group;
            this.hidden = data.players.filter((player) => group !== 'all' && player.team !== group && player.position !== group).map((player) => player.id);
            this.visibility();
        },

        // The line of the champion under the mouse stands out, the others fade.
        highlight(playerId) {
            chart.data.datasets.forEach((dataset, index) => {
                const color = data.players[index].color;
                const faded = playerId !== null && dataset.playerId !== playerId;

                dataset.borderColor = faded ? `${color}26` : color;
                dataset.borderWidth = playerId === dataset.playerId ? 4 : 2;
            });
            chart.update('none');
        },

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
                            itemSort: (a, b) => b.raw - a.raw,
                            usePointStyle: true,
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
            this.group = null;
            this.visibility();
        },

        visibility() {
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
