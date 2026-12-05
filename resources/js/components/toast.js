export default (initial = null) => ({
    message: null,
    type: 'success',
    timer: null,

    init() {
        if (initial?.message) this.show(initial);
    },

    show({ message, type = 'success' }) {
        if (!message) return;
        this.message = message;
        this.type = type;
        clearTimeout(this.timer);
        this.timer = setTimeout(() => (this.message = null), 3500);
    },
});
