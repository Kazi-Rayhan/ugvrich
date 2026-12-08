<?php

namespace App\Console\Commands;

use App\Models\ConsultancyApplication;
use App\Models\User;
use App\Support\InnovatorConsultancyPortraits;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class BackfillConsultancyExpertPhotos extends Command
{
    protected $signature = 'consultancy:backfill-expert-photos
        {--dry-run : Check which photos can be copied without writing}
        {--id=* : Limit to specific consultancy application IDs}
        {--name= : Limit to a full consultancy application name}
        {--innovators-only : Match registered innovators to consultancy applications before checking photo eligibility}';

    protected $description = 'Copy existing application portraits to visible signed experts with no profile photo';

    public function handle(): int
    {
        $ids = $this->option('id');
        $name = Str::lower(trim((string) $this->option('name')));
        $applications = ConsultancyApplication::query()
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->when($name !== '', fn ($query) => $query->whereRaw('LOWER(TRIM(name)) = ?', [$name]));
        if ($this->option('innovators-only')) {
            $innovators = User::query()->whereHas('innovatorMembership')->get(['id', 'email']);
            $applicationIds = InnovatorConsultancyPortraits::matchApplications(
                $innovators,
                ConsultancyApplication::query()->get(['id', 'user_id', 'email']),
            )->pluck('id')->unique()->values();
            $applications->whereIntegerInRaw('id', $applicationIds);
            $this->info('Matched consultancy applications: '.$applications->count().'.');
            $this->info('Matched signed consultancy applications: '.(clone $applications)->whereNotNull('signed_at')->count().'.');
        }
        $applications->whereNotNull('signed_at')->whereNotNull('profile_photo_path')
            ->whereHas('expert', fn ($query) => $query->active()->where('type', 'expert')
                ->where(fn ($query) => $query->whereNull('photo')->orWhere('photo', '')));
        $public = Storage::disk('public');
        $private = Storage::disk('local');
        $copied = $failed = 0;
        $dryRun = $this->option('dry-run');

        foreach ($applications->lazyById(100) as $record) {
            $destination = null;

            try {
                $updated = DB::transaction(function () use ($record, $dryRun, $public, $private, &$destination): bool {
                    $application = ConsultancyApplication::query()->lockForUpdate()->find($record->id);
                    if (! $application?->signed_at || blank($application->profile_photo_path)) {
                        return false;
                    }

                    $expert = $application->expert()->active()->where('type', 'expert')->lockForUpdate()->first();
                    if ($expert === null || filled($expert->photo)) {
                        return false;
                    }

                    if (! Str::startsWith($application->profile_photo_path, 'consultancy-profile-photos/')) {
                        throw new RuntimeException('The portrait path is outside the application photo directory.');
                    }

                    $contents = $private->get($application->profile_photo_path);
                    $extension = match ($contents === null ? null : (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents)) {
                        'image/jpeg' => 'jpg',
                        'image/png' => 'png',
                        'image/webp' => 'webp',
                        default => throw new RuntimeException('The application portrait is missing or unsupported.'),
                    };

                    if ($dryRun) {
                        $this->line("Would copy photo for application #{$record->id}.");

                        return true;
                    }

                    $destination = "experts/backfilled/{$expert->id}/".Str::uuid().'.'.$extension;
                    if (! $public->put($destination, $contents)) {
                        throw new RuntimeException('Could not save the public photo.');
                    }

                    $expert->update(['photo' => $destination]);

                    return true;
                });
                $copied += (int) $updated;
            } catch (Throwable $exception) {
                if ($destination !== null) {
                    $public->delete($destination);
                }

                report($exception);
                $this->error("Could not copy the photo for application #{$record->id}.");
                $failed++;
            }
        }

        $label = $dryRun ? 'Photos eligible to copy' : 'Photos copied';
        $this->info("{$label}: {$copied}. Failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
