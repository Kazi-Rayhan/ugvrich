<x-filament-panels::page>
    <x-filament::section>
        <x-slot name="heading">Assigned ideas</x-slot>
        @if ($assignedIdeas->isEmpty())
            <p>No ideas have expert assignments yet.</p>
        @else
            <div style="overflow-x:auto">
                <table style="width:100%; text-align:start">
                    <thead>
                        <tr>
                            <th scope="col" style="padding:0.75rem; text-align:start">Idea</th>
                            <th scope="col" style="padding:0.75rem; text-align:start">Assigned experts</th>
                            <th scope="col" style="padding:0.75rem; text-align:start">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($assignedIdeas as $idea)
                            <tr wire:key="expert-assignment-{{ $idea->id }}" style="border-top:1px solid color-mix(in srgb,currentColor 14%,transparent)">
                                <td style="padding:0.75rem; vertical-align:top">
                                    <strong>{{ $idea->title }}</strong>
                                    <p style="font-size:0.8125rem; opacity:0.75">{{ $idea->reference }} · {{ $idea->stage_label }}</p>
                                </td>
                                <td style="padding:0.75rem; vertical-align:top">
                                    <ul style="display:grid; gap:0.35rem">
                                        @foreach ($idea->innovationExperts as $expert)
                                            <li>
                                                {{ $expert->name }}
                                                <span style="font-size:0.8125rem; opacity:0.75">· {{ $expert->email }}</span>
                                                @if ($expert->status !== 'approved')
                                                    <span style="font-size:0.8125rem">({{ str($expert->status)->replace('_', ' ')->title() }})</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td style="padding:0.75rem; vertical-align:top">
                                    <x-filament::button tag="a" size="sm" color="gray"
                                        :href="\App\Filament\Pages\EditInnovationExpertAssignment::getUrl(['idea' => $idea->id])">
                                        Edit
                                    </x-filament::button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <x-filament::pagination :paginator="$assignedIdeas" />
        @endif
    </x-filament::section>
</x-filament-panels::page>
