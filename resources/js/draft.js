// Tim Building: following a choice swaps the board in place, so the page does not jump to the top.
// The server does all the work; without JavaScript the same links simply load the page.
export function registerDraft(Alpine) {
    Alpine.data('draftBoard', () => ({
        loading: false,
        picker: null,
        search: '',

        follow(event) {
            const link = event.target.closest('a[data-draft]');

            if (!link || event.ctrlKey || event.metaKey || event.shiftKey) {
                return;
            }

            event.preventDefault();
            this.load(link.href);
        },

        async load(url) {
            if (this.loading) {
                return;
            }

            this.loading = true;

            try {
                const response = await fetch(url);
                const next = new DOMParser().parseFromString(await response.text(), 'text/html').getElementById('draft');

                if (!response.ok || !next) {
                    throw new Error('no draft');
                }

                document.getElementById('draft').innerHTML = next.innerHTML;
                window.history.replaceState(null, '', url);
                this.loading = false;
            } catch {
                window.location.href = url;
            }
        },

        // owner = player id, or the lane of someone outside the group
        open(owner, title) {
            this.picker = { owner, title };
            this.search = '';
            this.$nextTick(() => this.$refs.search.focus());
        },

        matches(name) {
            const plain = (text) => text.toLowerCase().replace(/[^a-z0-9]/g, '');

            return plain(name).includes(plain(this.search));
        },

        pick(champion) {
            const url = new URL(window.location.href);
            const picks = (url.searchParams.get('picks') ?? '')
                .split(',')
                .filter(Boolean)
                .map((item) => item.split('.'))
                .filter(([owner, id]) => owner !== this.picker.owner && Number(id) !== champion);

            picks.push([this.picker.owner, champion]);
            url.searchParams.set('picks', picks.map((item) => item.join('.')).join(','));
            this.picker = null;
            this.load(url.toString().replaceAll('%2C', ','));
        },
    }));
}
