// "Add to home screen": the service worker and the state behind the install button.
export function registerInstall(Alpine) {
    const standalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent) || (/macintosh/i.test(navigator.userAgent) && navigator.maxTouchPoints > 1);

    Alpine.store('install', {
        installed: standalone,
        ios,
        prompt: null,
        help: false,

        // Android browsers hand over their own install dialog; elsewhere we explain the steps.
        async start() {
            if (!this.prompt) {
                this.help = true;

                return;
            }

            const prompt = this.prompt;
            this.prompt = null;
            await prompt.prompt();
        },
    });

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        Alpine.store('install').prompt = event;
    });

    window.addEventListener('appinstalled', () => {
        Alpine.store('install').installed = true;
    });

    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));
    }
}
