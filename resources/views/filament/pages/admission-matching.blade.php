<x-filament-panels::page>
    <p class="max-w-3xl text-sm text-gray-600 dark:text-gray-400">
        When a student's admission is final (UGV: approved in UGVOS; other universities: admission fee and first instalment paid), search for their mobile number or lead ID.
        If a PR registered them before the admission, confirm it here with the admission date. RICH then verifies the lead within
        {{ \App\Models\AffiliateLead::VERIFY_DAYS }} days and the PR's points are added.
    </p>

    {{ $this->table }}
</x-filament-panels::page>
