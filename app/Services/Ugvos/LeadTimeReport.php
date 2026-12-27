<?php

namespace App\Services\Ugvos;

use App\Models\AffiliateLead;
use App\Models\PrAdmissionMapping;
use App\Models\UgvosAdmissionRecord as Record;
use Illuminate\Support\Carbon;

/**
 * RICH kept its times in UTC until it went over to Bangladesh time, so a lead
 * saved before that reads six hours early. This shows such leads and what the
 * 12-hour rule makes of the admissions with the stored and with the expected
 * times. It only reads. References only: no names or phone numbers.
 */
class LeadTimeReport
{
    private const FORMAT = 'Y-m-d H:i:s';

    public function __construct(private AdmissionMatcher $matcher) {}

    /**
     * @param  ?Carbon  $before  when the server went over to Bangladesh time
     * @return array{leads: list<list<string>>, checked: int, admissions: list<list<string>>, linked: list<list<string>>}
     */
    public function make(?Carbon $before): array
    {
        $correct = function (AffiliateLead $lead) use ($before): void {
            if ($before) {
                $lead->created_at = $this->expected($lead, $before);
            }
        };

        $leads = $before === null ? [] : AffiliateLead::whereIn('programme', config('ugvos.programmes'))->orderBy('id')->get()
            ->filter(fn (AffiliateLead $lead) => ! $this->expected($lead, $before)->eq($lead->created_at));
        $links = PrAdmissionMapping::pluck('ugvos_application_id', 'affiliate_lead_id');

        $this->matcher->forgetLeads();
        $expected = $this->matcher->supposing($correct);
        $checked = 0;
        $admissions = [];
        foreach (Record::whereDoesntHave('mapping')->with('review')->lazyById() as $record) {
            $checked++;
            [$one, $other] = [$this->matcher->decide($record), $expected->decide($record)];
            if ($one['status'] === $record->match_status && $other['status'] === $record->match_status) {
                continue;
            }
            $admissions[] = [
                $record->ugvos_application_id, $record->submitted_at?->format(self::FORMAT) ?? 'not known', $this->status($record->match_status),
                $this->status($one['status']), $this->status($other['status']),
                $one['candidates']->concat($other['candidates'])->pluck('lead.reference')->unique()->implode(', '),
            ];
        }

        $linked = [];
        foreach (PrAdmissionMapping::with(['lead', 'record'])->lazyById() as $link) {
            if (! $link->lead || ! $link->record) {
                continue;
            }
            $stored = AdmissionMatcher::timing($link->record, $link->lead);
            $correct($lead = clone $link->lead);
            $real = AdmissionMatcher::timing($link->record, $lead);
            if (in_array('late', [$stored, $real], true)) {
                $say = fn (string $timing) => $timing === 'late' ? 'less than '.AffiliateLead::HOURS_BEFORE_APPLICATION.' hours' : AffiliateLead::HOURS_BEFORE_APPLICATION.' hours or more';
                $linked[] = [$link->ugvos_application_id, $link->record->submitted_at->format(self::FORMAT), $link->lead->reference, $say($stored), $say($real)];
            }
        }

        return [
            'leads' => collect($leads)->map(fn (AffiliateLead $lead) => [
                $lead->reference, $lead->created_at->format(self::FORMAT), $this->expected($lead, $before)->format(self::FORMAT),
                $lead->status, $links[$lead->id] ?? '',
            ])->values()->all(),
            'checked' => $checked,
            'admissions' => $admissions,
            'linked' => $linked,
        ];
    }

    /** The stored digits read as UTC, if the lead is from before the change. */
    private function expected(AffiliateLead $lead, Carbon $before): Carbon
    {
        $time = Carbon::parse($lead->getRawOriginal('created_at'), 'UTC')->setTimezone(config('app.timezone'));

        // Read that way, a lead from after the change would lie after it too.
        return $time->lt($before) ? $time : $lead->created_at->copy();
    }

    private function status(string $status): string
    {
        return Record::MATCH_STATUSES[$status] ?? $status;
    }
}
