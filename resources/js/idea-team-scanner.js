export default () => ({
    scanning: false,
    message: '',
    scanSession: 0,
    frame: null,
    photoField: '',
    photoAvailable: false,

    async start(field) {
        if (this.scanning) return;
        this.photoField = field;
        if (!navigator.mediaDevices?.getUserMedia) {
            this.message = this.$el.dataset.cameraUnavailable;
            this.photoAvailable = true;
            this.$refs.photo.click();
            return;
        }

        const session = ++this.scanSession;
        const video = this.$refs.video;
        this.scanning = true;
        this.message = '';
        this.photoAvailable = false;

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
                this.photoAvailable = true;
            }
        }
    },

    async readPhoto(input) {
        const [file] = input.files;
        if (!file) return;
        const field = this.photoField;
        const session = ++this.scanSession;
        const url = URL.createObjectURL(file);
        input.value = '';

        try {
            const { default: decodeQr } = await import('jsqr');
            const image = new Image();
            image.src = url;
            await image.decode();
            if (session !== this.scanSession) return;

            const canvas = document.createElement('canvas');
            const scale = Math.min(1, 1200 / Math.max(image.naturalWidth, image.naturalHeight));
            canvas.width = Math.max(1, Math.round(image.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(image.naturalHeight * scale));
            const context = canvas.getContext('2d');
            context.drawImage(image, 0, 0, canvas.width, canvas.height);
            const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
            const result = decodeQr(pixels.data, pixels.width, pixels.height);
            if (!result) {
                this.message = this.$el.dataset.invalidQr;
                return;
            }
            if (this.addCode(field, result.data)) this.photoAvailable = false;
        } catch {
            if (session === this.scanSession) this.message = this.$el.dataset.invalidQr;
        } finally {
            URL.revokeObjectURL(url);
        }
    },

    scan(field, decodeQr) {
        const video = this.$refs.video;
        const canvas = document.createElement('canvas');
        const context = canvas.getContext('2d', { willReadFrequently: true });
        const scale = Math.min(1, 640 / Math.max(video.videoWidth, video.videoHeight));
        canvas.width = Math.max(1, Math.round(video.videoWidth * scale));
        canvas.height = Math.max(1, Math.round(video.videoHeight * scale));
        let lastRead = -Infinity;

        const readFrame = time => {
            if (time - lastRead >= 150 && video.readyState >= 2) {
                lastRead = time;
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
        if (!existing.toUpperCase().split(/[\s,]+/).includes(code)) {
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
