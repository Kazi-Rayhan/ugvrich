export default (initial, roles, areas, hasErrors, signedIn) => ({
    step: 1,
    draft: initial,
    saved: false,
    files: [],
    fileError: '',
    editingLetter: false,
    letterEditor: '',
    signedLetterName: '',
    signedLetterError: '',
    storageKey: 'ugvrich.idea-draft',

    init() {
        if (!hasErrors) {
            try {
                const stored = JSON.parse(sessionStorage.getItem(this.storageKey));
                if (stored) {
                    this.draft = { ...initial, ...stored };
                    this.saved = true;
                }
            } catch {
                // The form still works when browser storage is unavailable.
            }
        }
        if (signedIn) this.draft.email = initial.email;
        this.draft.letter_text ??= null;
        for (const field of ['name', 'email', 'phone', 'department', 'student_id', 'team_name', 'title', 'area', 'problem', 'solution', 'beneficiaries', 'novelty', 'progress', 'video_url', 'build_time']) {
            this.draft[field] ??= '';
        }
        for (const field of ['members', 'items', 'help']) {
            this.draft[field] = Object.values(this.draft[field] ?? []);
        }
        this.draft.members = this.draft.members.map(member => typeof member === 'string'
            ? { name: member, identifier: '' }
            : { name: member?.name ?? '', identifier: member?.identifier ?? '' });
        for (const item of this.draft.items) {
            item.name ??= '';
            item.quantity ??= '';
            item.price ??= '';
        }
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
                this.$el.closest('.idea-wizard').scrollIntoView({ block: 'start' });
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

    addMember() {
        this.draft.members.push({ name: '', identifier: '' });
        this.save();
        this.$nextTick(() => this.$refs.step1.querySelector('.idea-member:last-of-type input')?.focus());
    },

    addItem() {
        this.draft.items.push({ name: '', quantity: '', price: '' });
        this.save();
        this.$nextTick(() => this.$refs.step3.querySelectorAll('tbody tr input')[
            (this.draft.items.length - 1) * 3
        ]?.focus());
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

    itemTotal(item) {
        return Number(item.quantity) * Math.round(Number(item.price) * 100);
    },

    get total() {
        return this.draft.items.reduce((sum, item) => sum + this.itemTotal(item), 0);
    },

    formatMoney(paisa) {
        return new Intl.NumberFormat('en-BD', { maximumFractionDigits: 2 }).format(paisa / 100);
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
        const identity = [roles[data.role], data.department && 'Department of ' + data.department].filter(Boolean).join(', ');
        const identifier = data.student_id ? ' (ID: ' + data.student_id + ')' : '';
        const team = data.team_name ? ', on behalf of ' + data.team_name : '';
        const area = areas[data.area] ? ' in the area of ' + areas[data.area] : '';
        return 'I, ' + data.name + (identity ? ' (' + identity + ')' : '') + identifier + team
            + ', submit this idea to the Innovation Wing' + area + '.';
    },

    get proposalItems() {
        return this.draft.items.filter(item => item.name);
    },

    get proposalSupport() {
        const { build_time, help } = this.draft;
        return [
            build_time && 'Time needed: ' + build_time + '.',
            help.length && 'Help needed: ' + help.join(', ') + '.',
        ].filter(Boolean).join(' ');
    },

    get proposalTeam() {
        return this.draft.members.filter(member => member.name)
            .map(member => member.name + ' (' + member.identifier + ')').join(', ');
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
