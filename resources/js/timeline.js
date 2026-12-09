/**
 * The Timeline tab of a match page. All events, pictures and positions are already in the page;
 * this only decides what is shown for the chosen minute and player.
 *
 * data.events: [{ m: minute, type, ids: [champions involved], spot: [x%, y%] | null }]
 * data.positions: per minute, per champion (id - 1): [x%, y%] | null
 */
export function registerTimeline(Alpine) {
    Alpine.data('matchTimeline', (data) => ({
        minute: 0,
        player: null,
        focus: null,
        hover: null,
        playing: false,
        timer: null,
        filters: { kill: true, tower: true, monster: true },
        last: data.last,

        destroy() {
            this.stop();
        },

        listed(i) {
            const event = data.events[i];

            return this.filters[event.type] && (this.player === null || event.ids.includes(this.player));
        },

        // Events drawn on the map: the clicked one, else this minute (a chosen player: one minute either side).
        onMap(i) {
            if (!this.listed(i)) {
                return false;
            }

            if (this.focus !== null) {
                return this.focus === i;
            }

            const distance = Math.abs(data.events[i].m - this.minute);

            return distance <= (this.player === null ? 0 : 1);
        },

        // Where a champion is drawn, or null when it is not shown.
        spot(id) {
            if (this.focus !== null) {
                return this.around(data.events[this.focus], id);
            }

            const shown = data.events.filter((event, i) => this.onMap(i));

            if (this.player !== null && id !== this.player && !shown.some((event) => event.ids.includes(id))) {
                return null;
            }

            const standing = data.positions[this.minute]?.[id - 1];

            if (standing) {
                return standing;
            }

            // No position stored for this minute: show the champion where something happened.
            for (const event of shown) {
                const spot = this.around(event, id);

                if (spot) {
                    return spot;
                }
            }

            return null;
        },

        // A small circle around the event, so the champions involved do not cover each other.
        around(event, id) {
            const index = event.ids.indexOf(id);

            if (index < 0) {
                return null;
            }

            const centre = event.spot ?? data.positions[event.m]?.[id - 1];

            if (!centre) {
                return null;
            }

            const angle = (index / event.ids.length) * 2 * Math.PI;
            // Objectives have a logo of their own, so whoever took it stands clear of it.
            const radius = event.type !== 'kill' ? 8 : event.ids.length > 1 ? 4.5 : 3;

            return [centre[0] + Math.cos(angle) * radius, centre[1] + Math.sin(angle) * radius];
        },

        // The route of the chosen player up to the current minute: [x%, y%] of every minute so far.
        route() {
            if (this.player === null) {
                return [];
            }

            const spots = [];

            for (let minute = 0; minute <= this.minute; minute++) {
                const spot = data.positions[minute]?.[this.player - 1];

                if (spot) {
                    spots.push(spot);
                }
            }

            return spots;
        },

        routeLine() {
            return this.route().map(([x, y]) => `${x},${y}`).join(' ');
        },

        // An object, not a string: a style string would replace the attribute and undo x-show.
        place(spot) {
            return spot ? { left: `${spot[0]}%`, top: `${spot[1]}%` } : {};
        },

        go(minute) {
            this.minute = Math.min(this.last, Math.max(0, Number(minute)));
            this.focus = null;
            this.scrollFeed();
        },

        pick(i) {
            this.stop();
            this.focus = this.focus === i ? null : i;
            this.minute = Math.min(this.last, data.events[i].m);
        },

        select(id) {
            this.player = this.player === id ? null : id;
            this.focus = null;

            if (this.player !== null) {
                // Jump to the action of this player that is closest to the current minute.
                const minutes = data.events.filter((event) => event.ids.includes(id)).map((event) => event.m);

                if (minutes.length) {
                    this.minute = minutes.reduce((best, m) => (Math.abs(m - this.minute) < Math.abs(best - this.minute) ? m : best));
                }
            }

            this.scrollFeed();
        },

        // Previous (-1) or next (1) event of the list.
        step(direction) {
            this.stop();

            const indexes = data.events.map((event, i) => i).filter((i) => this.listed(i));
            const next = direction > 0
                ? indexes.find((i) => (this.focus === null ? data.events[i].m >= this.minute : i > this.focus))
                : indexes.reverse().find((i) => (this.focus === null ? data.events[i].m <= this.minute : i < this.focus));

            if (next === undefined) {
                return;
            }

            this.focus = null;
            this.pick(next);
            this.scrollFeed(next);
        },

        // Keep the list at the current minute without moving the page itself.
        scrollFeed(index = null) {
            this.$nextTick(() => {
                const feed = this.$refs.feed;
                const target = index ?? data.events.findIndex((event, i) => event.m >= this.minute && this.listed(i));
                const row = feed?.querySelector(`[data-event="${target}"]`);

                if (row) {
                    feed.scrollTo({ top: row.offsetTop - feed.clientHeight / 3, behavior: 'smooth' });
                }
            });
        },

        play() {
            if (this.playing) {
                this.stop();

                return;
            }

            if (this.minute >= this.last) {
                this.go(0);
            }

            this.playing = true;
            this.timer = setInterval(() => {
                if (this.minute >= this.last) {
                    this.stop();
                } else {
                    this.go(this.minute + 1);
                }
            }, 1200);
        },

        stop() {
            this.playing = false;
            clearInterval(this.timer);
        },

        // The minute under the mouse on the gold chart.
        minuteAt(event) {
            const box = event.currentTarget.getBoundingClientRect();

            return Math.round(Math.min(1, Math.max(0, (event.clientX - box.left) / box.width)) * this.last);
        },

        goldText(minute) {
            const value = data.diff[Math.min(minute, data.diff.length - 1)];

            if (value === undefined) {
                return '';
            }

            if (value === 0) {
                return 'Gold seimbang';
            }

            return `${value > 0 ? 'Biru' : 'Merah'} unggul ${Math.abs(value).toLocaleString('id-ID')} gold`;
        },
    }));
}
