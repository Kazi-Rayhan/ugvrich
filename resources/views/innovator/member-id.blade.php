@php($qrCode = (new \chillerlan\QRCode\QRCode)->render($membership->member_code))

<div x-data="{ copied: false }" class="flex min-w-0 max-w-full flex-wrap items-center gap-3">
    <img src="{{ $qrCode }}" alt="{{ __('innovator.membership.id_qr') }}" width="192" height="192" class="h-auto max-w-full rounded-lg border border-ink-200 bg-white">
    <div class="min-w-0 max-w-full">
        <label for="innovator-member-code" class="block text-xs font-semibold text-ink-600">{{ __('innovator.membership.unique_id') }}</label>
        <input id="innovator-member-code" x-ref="code" readonly value="{{ $membership->member_code }}" @focus="$el.select()"
               class="mt-1 w-64 max-w-full rounded-lg border border-brand-200 bg-brand-50 px-2 py-1.5 font-mono text-xs font-semibold text-brand-800">
        <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-sm font-semibold text-brand-700">
            <button type="button" class="underline"
                    @click="$refs.code.focus(); if (navigator.clipboard) { navigator.clipboard.writeText($refs.code.value).then(() => copied = true).catch(() => $refs.code.select()); } else { copied = document.execCommand('copy'); }"
                    x-text="copied ? @js(__('innovator.membership.copied')) : @js(__('innovator.membership.copy_id'))">{{ __('innovator.membership.copy_id') }}</button>
            <button type="button" class="underline" x-show="navigator.share" x-cloak
                    @click="navigator.share({ text: $refs.code.value }).catch(() => {})">{{ __('innovator.membership.share_id') }}</button>
            <a href="{{ $qrCode }}" download="{{ $membership->member_code }}.svg" class="underline">{{ __('innovator.membership.download_qr') }}</a>
        </div>
    </div>
</div>
