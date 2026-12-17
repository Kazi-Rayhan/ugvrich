/*
 * Asks before a form is sent: any <form data-confirm-title="..."> opens a
 * SweetAlert dialog first, and only "yes" submits it. The dialog library is
 * fetched the first time it is needed. Without script the form submits as
 * it always did.
 *
 *   data-confirm-title   the question
 *   data-confirm-text    one sentence of consequence (optional)
 *   data-confirm-yes     the confirming button's label
 *   data-confirm-no      the cancelling button's label
 */
const confirmed = new WeakSet();

document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.confirmTitle) return;
    if (confirmed.has(form)) {
        confirmed.delete(form);
        return;
    }

    event.preventDefault();
    const submitter = event.submitter;
    const { default: Swal } = await import('sweetalert2');
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const result = await Swal.fire({
        icon: 'question',
        iconColor: '#e3ab2e',
        title: form.dataset.confirmTitle,
        text: form.dataset.confirmText || undefined,
        showCancelButton: true,
        confirmButtonText: form.dataset.confirmYes || 'OK',
        cancelButtonText: form.dataset.confirmNo || 'Cancel',
        reverseButtons: true,
        focusCancel: false,
        buttonsStyling: false,
        showClass: reduceMotion ? { popup: '' } : undefined,
        hideClass: reduceMotion ? { popup: '' } : undefined,
        customClass: {
            popup: 'rounded-2xl! px-2! pb-6! font-sans!',
            title: 'font-display! text-[22px]! text-ink-950!',
            htmlContainer: 'text-[15px]! text-ink-600!',
            actions: 'gap-3!',
            confirmButton: 'min-h-11 cursor-pointer rounded-lg bg-navy-800 px-5 text-[15px] font-bold text-white hover:bg-navy-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
            cancelButton: 'min-h-11 cursor-pointer rounded-lg border border-ink-300 bg-white px-5 text-[15px] font-semibold text-ink-700 hover:bg-ink-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600',
        },
    });

    if (result.isConfirmed) {
        confirmed.add(form);
        form.requestSubmit(submitter);
    }
});
