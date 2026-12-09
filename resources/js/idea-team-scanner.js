export default () => ({
    scanning: false,
    message: '',
    scanSession: 0,
    frame: null,

    async start(field) {
        if (this.scanning) return;
        if (!navigator.mediaDevices?.getUserMedia) {
            this.message = this.$el.dataset.cameraUnavailable;
            return;
        }

        const session = ++this.scanSession;
        const video = this.$refs.video;
        this.scanning = true;
        this.message = this.$el.dataset.cameraPrompt;

        try {
            const { default: decodeQr } = await import('jsqr');
            if (session !== this.scanSession) return;
            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            if (session !== this.scanSession) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }

            video.srcObject = stream;
            await video.play();
            if (session === this.scanSession) this.scan(field, decodeQr);
        } catch {
            if (session === this.scanSession) {
                this.stop();
                this.message = this.$el.dataset.cameraError;
            }
        }
    },

    scan(field, decodeQr) {
        const video = this.$refs.video;
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { willReadFrequently: true });
        if (!context) {
            this.stop();
            this.message = this.$el.dataset.cameraError;
            return;
        }

        let lastRead = -Infinity;

        const readFrame = time => {
            if (time - lastRead >= 150 && video.readyState >= 2 && video.videoWidth && video.videoHeight) {
                lastRead = time;
                const scale = Math.min(1, 640 / Math.max(video.videoWidth, video.videoHeight));
                const width = Math.max(1, Math.round(video.videoWidth * scale));
                const height = Math.max(1, Math.round(video.videoHeight * scale));
                if (canvas.width !== width || canvas.height !== height) {
                    canvas.width = width;
                    canvas.height = height;
                }
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
                const result = decodeQr(pixels.data, pixels.width, pixels.height);
                if (result && this.addCode(field, result.data)) return;
            }
            this.frame = requestAnimationFrame(readFrame);
        };

        this.frame = requestAnimationFrame(readFrame);
    },

    addCode(field, value) {
        const code = value.trim().toUpperCase();
        if (!/^INV-[0-7][0-9A-HJKMNP-TV-Z]{25}$/.test(code)) {
            this.message = this.$el.dataset.invalidQr;
            return false;
        }

        const input = this.$el.elements.namedItem(field);
        const existing = input.value.trim();
        if (field === 'leader_code') {
            input.value = code;
        } else if (!existing.toUpperCase().split(/[\s,]+/).includes(code)) {
            input.value = existing ? existing + '\n' + code : code;
        }

        this.stop();
        this.message = this.$el.dataset.idScanned;
        input.focus();
        return true;
    },

    stop() {
        ++this.scanSession;
        cancelAnimationFrame(this.frame);
        const video = this.$refs.video;
        if (video?.srcObject) {
            video.srcObject.getTracks().forEach(track => track.stop());
            video.srcObject = null;
        }
        this.scanning = false;
    },

    destroy() {
        this.stop();
    },
});
