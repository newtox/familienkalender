function urlBase64ToUint8Array(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from([...raw].map((char) => char.charCodeAt(0)));
}

export default ({ publicKey }) => ({
    supported: 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window,
    permission: 'Notification' in window ? Notification.permission : 'denied',
    subscribed: false,
    busy: false,
    standalone: window.matchMedia('(display-mode: standalone)').matches,

    async init() {
        if (!this.supported) return;
        const registration = await this.registration();
        const subscription = await registration.pushManager.getSubscription();
        this.subscribed = !!subscription;
        if (subscription) {
            await this.$wire.saveSubscription(subscription.toJSON(), navigator.userAgent).catch(() => {});
        }
    },

    async registration() {
        return (await navigator.serviceWorker.getRegistration('/')) ?? navigator.serviceWorker.register('/sw.js');
    },

    async enable() {
        this.busy = true;
        try {
            this.permission = await Notification.requestPermission();
            if (this.permission !== 'granted') return;
            const registration = await this.registration();
            await navigator.serviceWorker.ready;
            const subscription =
                (await registration.pushManager.getSubscription()) ??
                (await registration.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: urlBase64ToUint8Array(publicKey) }));
            await this.$wire.saveSubscription(subscription.toJSON(), navigator.userAgent);
            this.subscribed = true;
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
        } finally {
            this.busy = false;
        }
    },
});
