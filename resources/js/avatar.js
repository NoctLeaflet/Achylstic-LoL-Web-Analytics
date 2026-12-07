// Profile picture picker of the member pop-up: lists come from the server as JSON (Data Dragon data).
export function registerAvatar(Alpine) {
    Alpine.data('avatarPicker', (urls) => ({
        tab: 'icon',
        query: '',
        items: [],
        more: false,
        loading: false,
        skins: [],
        champion: null,
        chosen: null, // { type, ref, url, label }
        timer: null,

        init() {
            this.load(true);
        },

        switchTab(tab) {
            this.tab = tab;
            this.query = '';
            this.champion = null;
            this.skins = [];
            this.load(true);
        },

        search() {
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.load(true), 250);
        },

        async fetchJson(url) {
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });

            return response.ok ? response.json() : { items: [], more: false };
        },

        async load(reset) {
            this.loading = true;
            const params = new URLSearchParams({ q: this.query });

            if (this.tab === 'icon') {
                params.set('offset', reset ? 0 : this.items.length);
                const data = await this.fetchJson(`${urls.icons}?${params}`);
                this.items = reset ? data.items : this.items.concat(data.items);
                this.more = data.more;
            } else {
                const data = await this.fetchJson(`${urls.champions}?${params}`);
                this.items = data.items;
                this.more = false;
            }

            this.loading = false;
        },

        pickIcon(item) {
            this.chosen = { type: 'icon', ref: item.ref, url: item.url, label: `Ikon #${item.ref}` };
        },

        async pickChampion(champion) {
            this.champion = champion;
            this.skins = [];
            this.skins = (await this.fetchJson(`${urls.skins}/${encodeURIComponent(champion.file)}`)).items;
            this.pickSkin(this.skins[0]);
        },

        pickSkin(skin) {
            if (skin) {
                this.chosen = { type: 'champion', ref: `${this.champion.file}:${skin.num}`, url: skin.url, label: `${this.champion.name} · ${skin.name}` };
            }
        },
    }));
}
