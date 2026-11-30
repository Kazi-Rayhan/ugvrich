export default (studies, jobs) => ({
    step: 1,
    nextKey: 0,
    studies,
    jobs,

    init() {
        for (const group of ['studies', 'jobs']) {
            this[group] = this[group].map(row => ({
                key: ++this.nextKey,
                edit: !row?.title || !row?.organization || !row?.period,
                title: row?.title ?? '',
                organization: row?.organization ?? '',
                period: row?.period ?? '',
            }));
        }
    },

    go(step, target) {
        this.step = step;
        this.$nextTick(() => {
            if (target?.matches('input, select, textarea')) {
                target.focus();
                target.reportValidity();
            } else {
                (target ?? this.$refs['step' + step].querySelector('h2')).focus();
                if (!target) this.$el.closest('.expert-application').scrollIntoView({ block: 'start' });
            }
        });
    },

    issue(step) {
        const panel = this.$refs['step' + step];
        for (const group of panel.querySelectorAll('[data-required-options]')) {
            const error = group.querySelector('.expert-option-error');
            const missing = !group.querySelector('input:checked');
            error.hidden = !missing;
            if (missing) return group.querySelector('input');
        }
        return [...panel.querySelectorAll('input, select, textarea')].find(field => !field.validity.valid);
    },

    advance() {
        const field = this.issue(this.step);
        if (field) this.go(this.step, field);
        else this.go(this.step + 1);
    },

    send() {
        if (this.step < 5) {
            this.advance();
            return;
        }
        for (let step = 1; step <= 5; step++) {
            const field = this.issue(step);
            if (field) {
                this.go(step, field);
                return;
            }
        }
        this.$el.submit();
    },

    addRow(rows, button) {
        rows.push({ key: ++this.nextKey, edit: true, title: '', organization: '', period: '' });
        this.$nextTick(() => button.previousElementSibling?.querySelector('input')?.focus());
    },

    finishRow(row, button) {
        const field = [...button.closest('.expert-record').querySelectorAll('input')]
            .find(input => !input.validity.valid);
        if (field) field.reportValidity();
        else row.edit = false;
    },

    checkFiles(input, max, limit) {
        const files = [...input.files];
        const allowed = input.accept.split(',');
        const invalid = files.length > limit || files.some(file =>
            file.size > max * 1024 * 1024 || !allowed.some(extension => file.name.toLowerCase().endsWith(extension))
        );
        input.setCustomValidity(invalid ? 'Check the file type, file count and size (' + max + ' MB per file).' : '');
        if (invalid) input.reportValidity();
        return files.map(file => file.name).join(', ');
    },
});
