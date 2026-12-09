/**
 * The heat maps: on the player page (one player, with filters) and on the compare page (one map per
 * player). The points (x%, y%) come from /players/{id}/heatmap; they are drawn as soft spots on a canvas
 * over the map picture, and the strength of a spot becomes a colour.
 */

// Runs the callback once the element is (nearly) on screen, so a page does not fetch what nobody sees.
function whenVisible(element, callback) {
    if (!('IntersectionObserver' in window)) {
        callback();

        return;
    }

    const watcher = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            watcher.disconnect();
            callback();
        }
    }, { rootMargin: '200px' });
    watcher.observe(element);
}

// Draws the points on the canvas as a heat map. Intensity is relative to the hottest spot.
function paintHeat(canvas, points) {
    if (!canvas) {
        return;
    }

    const size = canvas.clientWidth || 400;
    canvas.width = size;
    canvas.height = size;

    const context = canvas.getContext('2d');
    context.clearRect(0, 0, size, size);

    if (points.length === 0) {
        return;
    }

    // 1. Soft grey spots: the more they overlap, the more opaque the pixel.
    const radius = size * 0.06;
    const alpha = document.createElement('canvas');
    alpha.width = size;
    alpha.height = size;
    const paint = alpha.getContext('2d');

    for (const [x, y] of points) {
        const cx = (x / 100) * size;
        const cy = (y / 100) * size;
        const spot = paint.createRadialGradient(cx, cy, 0, cx, cy, radius);
        spot.addColorStop(0, 'rgba(0,0,0,0.35)');
        spot.addColorStop(1, 'rgba(0,0,0,0)');
        paint.fillStyle = spot;
        paint.fillRect(cx - radius, cy - radius, radius * 2, radius * 2);
    }

    // 2. Colour ramp, transparent -> blue -> green -> yellow -> red.
    const ramp = document.createElement('canvas');
    ramp.width = 256;
    ramp.height = 1;
    const rampContext = ramp.getContext('2d');
    const line = rampContext.createLinearGradient(0, 0, 256, 0);
    [[0.0, 'rgba(59,130,246,0)'], [0.2, 'rgba(59,130,246,0.55)'], [0.45, 'rgba(34,197,94,0.75)'], [0.7, 'rgba(250,204,21,0.85)'], [1, 'rgba(239,68,68,0.95)']]
        .forEach(([stop, colour]) => line.addColorStop(stop, colour));
    rampContext.fillStyle = line;
    rampContext.fillRect(0, 0, 256, 1);
    const colours = rampContext.getImageData(0, 0, 256, 1).data;

    // 3. Swap every pixel's strength for its colour, relative to the hottest spot, so a map of
    // 3 games and one of 100 both use the whole colour range.
    const image = paint.getImageData(0, 0, size, size);
    const pixels = image.data;
    let hottest = 1;

    for (let i = 3; i < pixels.length; i += 4) {
        hottest = Math.max(hottest, pixels[i]);
    }

    for (let i = 0; i < pixels.length; i += 4) {
        const strength = Math.min(255, Math.round((pixels[i + 3] / hottest) * 255));

        if (strength > 0) {
            pixels[i] = colours[strength * 4];
            pixels[i + 1] = colours[strength * 4 + 1];
            pixels[i + 2] = colours[strength * 4 + 2];
            pixels[i + 3] = colours[strength * 4 + 3];
        }
    }

    context.putImageData(image, 0, 0);
}

export function registerHeatmap(Alpine) {
    Alpine.data('playerHeatmap', (url, queue) => ({
        mode: 'early',
        role: '',
        champion: '',
        loaded: false,
        loading: false,
        failed: false,
        games: 0,
        count: 0,
        roles: {},
        champions: {},
        points: [],
        zones: [],
        insights: [],
        // The choices come with the first answer and stay, so they do not vanish once a filter hides every game.
        chosen: false,

        // Fetch only once the section is on screen, so the page itself stays light.
        init() {
            whenVisible(this.$el, () => this.load());
        },

        async load() {
            this.loading = true;
            this.failed = false;

            const params = new URLSearchParams({ mode: this.mode, queue });

            if (this.role) {
                params.set('role', this.role);
            }

            if (this.champion) {
                params.set('champion', this.champion);
            }

            try {
                const response = await fetch(`${url}?${params}`, { headers: { Accept: 'application/json' } });

                if (!response.ok) {
                    throw new Error(response.status);
                }

                const data = await response.json();

                if (!this.chosen) {
                    this.roles = data.roles;
                    this.champions = data.champions;
                    this.chosen = true;
                }

                this.games = data.games;
                this.points = data.points;
                this.zones = data.zones ?? [];
                this.insights = data.insights ?? [];
                this.count = data.points.length;
                this.loaded = true;
            } catch (error) {
                this.failed = true;
            } finally {
                this.loading = false;
                this.$nextTick(() => this.draw());
            }
        },

        pick(mode) {
            this.mode = mode;
            this.load();
        },

        draw() {
            paintHeat(this.$refs.canvas, this.points);
        },
    }));

    // One map per player side by side; `players` is [{ name, url }] and the mode is shared.
    Alpine.data('compareHeatmap', (players, queue) => ({
        mode: 'early',
        loading: false,
        failed: false,
        loaded: false,
        results: players.map(() => ({ games: 0, count: 0, insight: '', points: [] })),

        init() {
            whenVisible(this.$el, () => this.load());
        },

        async load() {
            this.loading = true;
            this.failed = false;

            try {
                const answers = await Promise.all(players.map(async (player) => {
                    const response = await fetch(`${player.url}?${new URLSearchParams({ mode: this.mode, queue })}`, { headers: { Accept: 'application/json' } });

                    if (!response.ok) {
                        throw new Error(response.status);
                    }

                    return response.json();
                }));

                this.results = answers.map((data) => ({ games: data.games, count: data.points.length, insight: (data.insights ?? [])[0] ?? '', points: data.points }));
                this.loaded = true;
            } catch (error) {
                this.failed = true;
            } finally {
                this.loading = false;
                this.$nextTick(() => this.draw());
            }
        },

        pick(mode) {
            this.mode = mode;
            this.load();
        },

        draw() {
            this.results.forEach((result, index) => paintHeat(this.$refs[`map${index}`], result.points));
        },
    }));
}