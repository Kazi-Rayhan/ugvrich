export default (count) => ({
    current: 0,
    paused: false,
    hovered: false,
    focused: false,
    inView: false,
    timer: null,

    init() {
        this.paused = matchMedia('(prefers-reduced-motion: reduce)').matches;
        if (count > 1) this.schedule();
    },

    schedule() {
        clearInterval(this.timer);
        this.timer = setInterval(() => {
            if (this.inView && !this.paused && !this.hovered && !this.focused && !document.hidden) {
                this.move(1);
            }
        }, 5500);
    },

    move(step) {
        this.go((this.current + step + count) % count);
    },

    go(index) {
        const track = this.$refs.track;
        this.current = index;
        track.scrollTo({
            left: track.children[index].offsetLeft,
            behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
        });
        this.schedule();
    },

    sync() {
        const track = this.$refs.track;
        this.current = Math.min(count - 1, Math.round(track.scrollLeft / track.clientWidth));
    },

    togglePlayback() {
        this.paused = !this.paused;
        this.schedule();
    },

    destroy() {
        clearInterval(this.timer);
    },
});
