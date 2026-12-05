export default (initiallyOpen = false) => ({
    open: initiallyOpen,

    init() {
        this.$watch('open', (value) => {
            document.documentElement.style.overflow = value ? 'hidden' : '';
        });
    },

    show() {
        this.open = true;
    },

    close() {
        this.open = false;
    },

    destroy() {
        document.documentElement.style.overflow = '';
    },
});
