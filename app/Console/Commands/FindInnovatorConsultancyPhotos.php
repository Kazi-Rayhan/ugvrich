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
        {--name= : Filter the report by the innovator’s full name}
        {--email= : Filter the report by the innovator’s account email}
        {--show-path : Show the stored and resolved application photo paths}';

    protected $description = 'Find registered innovators with portraits in consultancy applications, regardless of agreement status';

    public function handle(): int
    {
        $innovators = User::query()->whereHas('innovatorMembership')->orderBy('name')->orderBy('id')->get(['id', 'name', 'email']);
        $applications = ConsultancyApplication::query()->with('expert:id,type,is_active,photo')->get([
            'id', 'email', 'user_id', 'expert_id', 'signed_at', 'profile_photo_path',
        ]);
        $matches = InnovatorConsultancyPortraits::matchApplications($innovators, $applications);
        $name = Str::lower(Str::squish((string) $this->option('name')));
        $email = Str::lower(trim((string) $this->option('email')));
        $disk = Storage::disk('local');
        $showPath = $this->option('show-path');
        $headers = ['Innovator', 'Application ID', 'Application photo', 'Directory status'];
        if ($showPath) {
            $headers = [...$headers, 'Stored photo path', 'Resolved disk path'];
        }
        $rows = [];

        foreach ($innovators as $innovator) {
            if (($name !== '' && Str::lower(Str::squish($innovator->name)) !== $name)
                || ($email !== '' && Str::lower(trim($innovator->email)) !== $email)) {
                continue;
            }

            $application = $matches->get($innovator->id);
            $photo = $application?->profile_photo_path;
            $expert = $application?->expert;
            $row = [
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
            if ($showPath) {
                $row = [...$row, $photo ?? '—', filled($photo) ? $disk->path($photo) : '—'];
            }
            $rows[] = $row;
        }

        $this->table($headers, $rows);

        return self::SUCCESS;
    }
}
