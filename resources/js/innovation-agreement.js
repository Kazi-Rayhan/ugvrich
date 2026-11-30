export default (checked, count) => ({
    checked,
    count,
    pointer: null,
    drawn: false,
    missing: false,
    sending: false,

    get ready() {
        return this.checked.length === this.count;
    },

    position(event) {
        const canvas = this.$refs.canvas;
        const box = canvas.getBoundingClientRect();
        return [
            (event.clientX - box.left) * canvas.width / box.width,
            (event.clientY - box.top) * canvas.height / box.height,
        ];
    },

    start(event) {
        if (this.pointer !== null || event.button !== 0) return;
        const canvas = this.$refs.canvas;
        const context = canvas.getContext('2d');
        this.pointer = event.pointerId;
        canvas.setPointerCapture(this.pointer);
        context.lineWidth = 4;
        context.lineCap = 'round';
        context.lineJoin = 'round';
        context.strokeStyle = '#14233c';
        context.beginPath();
        context.moveTo(...this.position(event));
    },

    move(event) {
        if (event.pointerId !== this.pointer) return;
        const context = this.$refs.canvas.getContext('2d');
        context.lineTo(...this.position(event));
        context.stroke();
        this.drawn = true;
        this.missing = false;
    },

    clear() {
        const canvas = this.$refs.canvas;
        canvas.getContext('2d').clearRect(0, 0, canvas.width, canvas.height);
        this.drawn = false;
    },

    submit(event) {
        if (!this.ready || !this.drawn || this.sending) {
            event.preventDefault();
            this.missing = this.ready && !this.drawn;
            return;
        }
        this.$refs.signature.value = this.$refs.canvas.toDataURL('image/png');
        this.sending = true;
    },
});
