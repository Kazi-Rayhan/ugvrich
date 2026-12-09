export default (initial, roles, areas, hasErrors, profileFields, userId) => ({
    step: 1,
    draft: initial,
    saved: false,
    files: [],
    fileError: '',
    editingLetter: false,
    letterEditor: '',
    signedLetterName: '',
    signedLetterError: '',
    storageKey: 'ugvrich.idea-draft.' + userId,

    init() {
        if (!hasErrors) {
            try {
                let stored = JSON.parse(sessionStorage.getItem(this.storageKey));
                if (!stored && typeof userId === 'number') {
                    const previous = JSON.parse(sessionStorage.getItem('ugvrich.idea-draft'));
                    if (previous?.email === profileFields.email) {
                        stored = previous;
                        sessionStorage.setItem(this.storageKey, JSON.stringify(previous));
                        sessionStorage.removeItem('ugvrich.idea-draft');
                    }
                }
                if (stored) {
                    this.draft = { ...initial, ...stored, ...profileFields };
                    this.saved = true;
                }
            } catch {
                // The form still works when browser storage is unavailable.
            }
        }
        this.draft.letter_text ??= null;
        for (const field of ['name', 'email', 'phone', 'department', 'student_id', 'designation', 'team_name', 'title', 'area', 'problem', 'solution', 'beneficiaries', 'novelty', 'progress', 'video_url', 'build_time']) {
            this.draft[field] ??= '';
        }
        this.draft.help = Object.values(this.draft.help ?? []);
        if (this.draft.expected_amount == null && this.draft.items) {
            const oldItems = Object.values(this.draft.items).filter(item => item.name);
            const paisa = oldItems.reduce((sum, item) => sum + Number(item.quantity) * Math.round(Number(item.price) * 100), 0);
            if (oldItems.length && Number.isFinite(paisa)) this.draft.expected_amount = (paisa / 100).toFixed(2);
        }
        this.draft.expected_amount ??= '';
        delete this.draft.items;
        for (const field of ['own_idea', 'contact', 'profit_share']) {
            this.draft[field] = Boolean(this.draft[field]);
        }
    },

    save() {
        this.$nextTick(() => {
            try {
                sessionStorage.setItem(this.storageKey, JSON.stringify(this.draft));
                this.saved = true;
            } catch {
                this.saved = false;
            }
        });
    },

    go(step, field) {
        this.step = step;
        this.$nextTick(() => {
            const heading = this.$refs['step' + step].querySelector('h2');
            if (field) {
                field.focus();
                field.reportValidity();
            } else {
                heading.focus({ preventScroll: true });
                this.$el.closest('[data-idea-wizard]').scrollIntoView({ block: 'start' });
            }
        });
    },

    invalid(step) {
        return [...this.$refs['step' + step].querySelectorAll('input, select, textarea')]
            .find(field => !field.validity.valid);
    },

    advance() {
        const field = this.invalid(this.step);
        if (field) {
            field.reportValidity();
            return;
        }
        this.save();
        this.go(this.step + 1);
    },

    send() {
        if (this.step < 4) {
            this.advance();
            return;
        }
        for (let step = 1; step <= 4; step++) {
            const field = this.invalid(step);
            if (field) {
                if (this.$refs.proposal.open) this.$refs.proposal.close();
                this.go(step, field);
                return;
            }
        }
        try {
            sessionStorage.removeItem(this.storageKey);
        } catch {
            // Browser storage is optional.
        }
        this.$el.submit();
    },

    pickFiles(selection) {
        const selected = [...selection];
        this.fileError = '';
        if (selected.length > 5 || selected.some(file => !/\.(jpe?g|png|pdf)$/i.test(file.name) || file.size > 10 * 1024 * 1024)) {
            this.fileError = 'Choose up to 5 JPG, PNG or PDF files, each 10 MB or smaller.';
        } else {
            this.files = selected;
        }
        this.syncFiles();
    },

    removeFile(index) {
        this.files.splice(index, 1);
        this.fileError = '';
        this.syncFiles();
    },

    syncFiles() {
        const transfer = new DataTransfer();
        this.files.forEach(file => transfer.items.add(file));
        this.$refs.files.files = transfer.files;
    },

    get budgetEstimate() {
        const amount = this.draft.expected_amount;
        if (amount === '') return '';
        const formatted = new Intl.NumberFormat('en-BD', { maximumFractionDigits: 2 }).format(Number(amount));
        return 'Estimated budget: Tk ' + formatted + '.';
    },

    get proposalDate() {
        return new Intl.DateTimeFormat('en-GB', {
            dateStyle: 'long',
            timeZone: 'Asia/Dhaka',
        }).format(new Date());
    },

    get proposalSubject() {
        return 'Subject: Proposal for support to build “' + this.draft.title + '”';
    },

    get proposalIntroduction() {
        const data = this.draft;
        const designation = data.role === 'staff' && data.designation;
        const identity = [roles[data.role], designation, data.department && 'Department of ' + data.department].filter(Boolean).join(', ');
        const identifier = data.role === 'student' && data.student_id ? ' (ID: ' + data.student_id + ')' : '';
        const team = data.team_name ? ', on behalf of ' + data.team_name : '';
        const area = areas[data.area] ? ' in the area of ' + areas[data.area] : '';
        return 'I, ' + data.name + (identity ? ' (' + identity + ')' : '') + identifier + team
            + ', submit this idea to the Innovation Wing' + area + '.';
    },

    get proposalSupport() {
        const { build_time, help } = this.draft;
        return [
            build_time && 'Time needed: ' + build_time + '.',
            help.length && 'Help needed: ' + help.join(', ') + '.',
        ].filter(Boolean).join(' ');
    },

    get generatedLetterText() {
        const data = this.draft;
        return [
            'To\nThe Deputy Director, Innovation Wing\nUGV Research, Innovation & Consultation Hub (RICH)\nUniversity of Global Village, Barishal',
            this.proposalSubject,
            'Dear Sir/Madam,',
            this.proposalIntroduction,
            'Problem: ' + data.problem,
            'Our solution: ' + data.solution,
            data.beneficiaries && 'Who will use it: ' + data.beneficiaries,
            data.progress && 'Current stage: ' + data.progress,
            data.novelty && 'What is new: ' + data.novelty,
            this.budgetEstimate,
        ].filter(Boolean).join('\n\n');
    },

    editProposal() {
        this.editingLetter = !this.editingLetter;
        if (this.editingLetter) {
            this.letterEditor = this.draft.letter_text ?? this.generatedLetterText;
            this.$nextTick(() => this.$refs.letterEditor.focus());
        }
    },

    pickSignedLetter() {
        const file = this.$refs.signedLetter.files[0];
        this.signedLetterError = '';
        this.signedLetterName = '';
        if (!file) return;
        if (!/\.(pdf|jpe?g|png)$/i.test(file.name) || file.size > 10 * 1024 * 1024) {
            this.$refs.signedLetter.value = '';
            this.signedLetterError = 'Choose a PDF, JPG or PNG file up to 10 MB.';
            return;
        }
        this.signedLetterName = file.name;
    },
});
