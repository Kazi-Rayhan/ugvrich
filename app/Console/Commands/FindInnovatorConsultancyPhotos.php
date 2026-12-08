<?php

namespace App\Console\Commands;

use App\Models\ConsultancyApplication;
use App\Models\User;
use App\Support\InnovatorConsultancyPortraits;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FindInnovatorConsultancyPhotos extends Command
{
    protected $signature = 'consultancy:find-innovator-photos
        {--name= : Filter the report by the innovator’s full name}';

    protected $description = 'Find registered innovators with portraits in consultancy applications, regardless of agreement status';

    public function handle(): int
    {
        $innovators = User::query()->whereHas('innovatorMembership')->orderBy('name')->orderBy('id')->get(['id', 'name']);
        $applications = ConsultancyApplication::query()->with('expert:id,type,is_active,photo')->get([
            'id', 'name', 'user_id', 'expert_id', 'signed_at', 'profile_photo_path',
        ]);
        $matches = InnovatorConsultancyPortraits::matchApplications($innovators, $applications);
        $name = Str::lower(Str::squish((string) $this->option('name')));
        $disk = Storage::disk('local');
        $rows = [];

        foreach ($innovators as $innovator) {
            if ($name !== '' && Str::lower(Str::squish($innovator->name)) !== $name) {
                continue;
            }

            $application = $matches->get($innovator->id);
            $photo = $application?->profile_photo_path;
            $expert = $application?->expert;
            $rows[] = [
                $innovator->name,
                $application?->id ?? 'No unique match',
                match (true) {
                    $application === null => '—',
                    blank($photo) => 'No upload',
                    $disk->exists($photo) => 'Found',
                    default => 'File missing',
                },
                match (true) {
                    $application === null => 'No match',
                    $application->signed_at === null => 'Unsigned',
                    $expert === null => 'Expert profile missing',
                    $expert->type !== 'expert' || ! $expert->is_active => 'Expert profile not public',
                    filled($expert->photo) => 'Public photo already set',
                    default => 'Visible signed profile',
                },
            ];
        }

        $this->table(['Innovator', 'Application ID', 'Application photo', 'Directory status'], $rows);

        return self::SUCCESS;
    }
}
