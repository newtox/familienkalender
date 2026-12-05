function urlBase64ToUint8Array(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)));
}

function withTimeout(promise, ms) {
    return Promise.race([promise, new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), ms))]);
}

function activated(registration) {
    if (registration.active) return Promise.resolve(registration);
    const worker = registration.installing ?? registration.waiting;
    return new Promise((resolve, reject) => {
        if (!worker) return reject(new Error('no service worker'));
        worker.addEventListener('statechange', () => {
            if (worker.state === 'activated') resolve(registration);
            if (worker.state === 'redundant') reject(new Error('service worker failed to install'));
        });
    });
}

export default ({ publicKey, failedText }) => ({
    supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
    permission: 'Notification' in window ? Notification.permission : 'denied',
    subscribed: false,
    busy: false,
    standalone: window.matchMedia('(display-mode: standalone)').matches,

    async init() {
        if (!this.supported) return;
        const registration = await navigator.serviceWorker.getRegistration('/');
        if (!registration) return;
        const subscription = await registration.pushManager.getSubscription();
        this.subscribed = !!subscription;
        if (subscription) {
            await this.$wire.saveSubscription(subscription.toJSON(), navigator.userAgent).catch(() => {});
        }
    },

    async registration() {
        const registration = (await navigator.serviceWorker.getRegistration('/')) ?? (await navigator.serviceWorker.register('/sw.js'));
        return withTimeout(activated(registration), 15000);
    },

    fail(error) {
        console.error(error);
        const detail = error?.message || error?.name || String(error);
        window.dispatchEvent(new CustomEvent('toast', { detail: { message: failedText.replace(':error', detail), type: 'error' } }));
    },

    async enable() {
        this.busy = true;
        try {
            this.permission = await Notification.requestPermission();
            if (this.permission !== 'granted') return;
            const registration = await this.registration();
            const subscription =
                (await registration.pushManager.getSubscription()) ??
                (await withTimeout(
                    registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(publicKey) }),
                    20000,
                ));
            await this.$wire.saveSubscription(subscription.toJSON(), navigator.userAgent);
            this.subscribed = true;
        } catch (error) {
            this.fail(error);
        } finally {
            this.busy = false;
        }
    },

    async disable() {
        this.busy = true;
        try {
            const registration = await this.registration();
            const subscription = await registration.pushManager.getSubscription();
            if (subscription) {
                await this.$wire.removeSubscription(subscription.endpoint);
                await subscription.unsubscribe();
            }
            this.subscribed = false;
        } catch (error) {
            this.fail(error);
        } finally {
            this.busy = false;
        }
    },
});
