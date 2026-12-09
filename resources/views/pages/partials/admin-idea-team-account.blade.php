@if ($status = session('team_account_status'))
    <p class="mt-4 text-sm" role="status">{{ $status }}</p>
@endif

<details class="mt-5 border-t border-gray-300 pt-4" @if ($errors->has('account_*')) open @endif>
    <summary class="cursor-pointer text-sm font-semibold">Create a team account</summary>
    <div class="mt-4 grid gap-3 sm:grid-cols-2"
        x-data="{ role: @js(old('account_role', 'leader')), type: @js(old('account_member_type', 'student')) }">
        <label class="grid gap-1 text-sm font-semibold">
            Team role
            <select name="account_role" x-model="role" @change="if (role === 'supervisor') type = 'lecturer'" class="rounded-lg border border-gray-300 p-2">
                <option value="leader">Team leader</option>
                <option value="supervisor">Supervisor</option>
                <option value="member">Team member</option>
            </select>
        </label>
        <label class="grid gap-1 text-sm font-semibold">
            Member type
            <select name="account_member_type" x-model="type" class="rounded-lg border border-gray-300 p-2">
                <option value="student" :disabled="role === 'supervisor'">Student</option>
                <option value="lecturer">Faculty member</option>
                <option value="partner" :disabled="role === 'supervisor'">Partner Organization</option>
            </select>
        </label>
        @foreach ([
            'account_name' => ['Full name', 'text', 150],
            'account_email' => ['Email', 'email', 180],
            'account_phone' => ['Phone (optional)', 'tel', 40],
            'account_student_id' => ['Student ID', 'text', 60],
            'account_designation' => ['Designation', 'text', 150],
            'account_organization' => ['Organization name', 'text', 150],
        ] as $field => [$label, $inputType, $maxLength])
            <label class="grid gap-1 text-sm font-semibold"
                @if ($field === 'account_student_id') x-show="type === 'student'"
                @elseif ($field === 'account_designation') x-show="type === 'lecturer'" x-cloak
                @elseif ($field === 'account_organization') x-show="type === 'partner'" x-cloak
                @endif>
                {{ $label }}
                <input name="{{ $field }}" type="{{ $inputType }}" maxlength="{{ $maxLength }}" value="{{ old($field) }}" class="rounded-lg border border-gray-300 p-2">
            </label>
        @endforeach
        <label class="grid gap-1 text-sm font-semibold">
            Affiliation
            <select name="account_affiliation" class="rounded-lg border border-gray-300 p-2">
                <option value="ugv" @selected(old('account_affiliation') === 'ugv')>UGV</option>
                <option value="external" @selected(old('account_affiliation') === 'external')>External</option>
            </select>
        </label>
    </div>
    @if ($accountErrors = $errors->get('account_*'))
        <ul class="mt-3 text-sm text-red-700" role="alert">
            @foreach (\Illuminate\Support\Arr::flatten($accountErrors) as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    @endif
    <button type="submit" class="btn-ghost mt-4" formnovalidate
        formaction="{{ route('filament.admin.resources.idea-submissions.create.account') }}">
        Create account and send password setup email
    </button>
</details>
