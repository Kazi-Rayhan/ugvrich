<?php

namespace App\Console\Commands;

use App\Models\ConsultancyApplication;
use App\Models\InnovatorMembership;
use App\Models\User;
use App\Support\InnovatorConsultancyPortraits;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
        {--innovators-only : Copy matched application portraits to private innovator storage regardless of agreement status}
        {--link-paths : Save application photo paths on innovator memberships without copying files}
        {--source-root= : Alternate directory containing consultancy-profile-photos for an innovator copy}';

    protected $description = 'Copy existing application portraits to public expert or private innovator storage';

    public function handle(): int
    {
        if ($this->option('link-paths') && (! $this->option('innovators-only') || $this->option('source-root') !== null)) {
            $this->error('Use --link-paths with --innovators-only and without --source-root.');

            return self::INVALID;
        }

        $ids = $this->option('id');
        $name = Str::lower(trim((string) $this->option('name')));
        $applications = ConsultancyApplication::query()
            ->when($ids, fn ($query) => $query->whereIn('id', $ids))
            ->when($name !== '', fn ($query) => $query->whereRaw('LOWER(TRIM(name)) = ?', [$name]));
        if ($this->option('innovators-only')) {
            return $this->storeInnovatorPhotos($applications);
        }
        if ($this->option('source-root') !== null) {
            $this->error('Use --source-root with --innovators-only.');

            return self::INVALID;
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

                    [$contents, $extension] = $this->readPortrait($private, $application->profile_photo_path);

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

    private function storeInnovatorPhotos(Builder $applications): int
    {
        $backup = null;
        if ($this->option('source-root') !== null) {
            $root = realpath((string) $this->option('source-root'));
            if ($root === false || ! is_dir($root.DIRECTORY_SEPARATOR.'consultancy-profile-photos')
                || ! is_readable($root.DIRECTORY_SEPARATOR.'consultancy-profile-photos')) {
                $this->error('The alternate directory must contain a readable consultancy-profile-photos folder.');

                return self::INVALID;
            }

            $backup = Storage::build(['driver' => 'local', 'root' => $root]);
        }

        $matches = InnovatorConsultancyPortraits::matchApplications(
            User::query()->whereHas('innovatorMembership')->get(['id', 'email']),
            ConsultancyApplication::query()->get(['id', 'user_id', 'email', 'profile_photo_path']),
        );
        $applicationIds = $applications->whereIntegerInRaw('id', $matches->pluck('id')->unique())->pluck('id')->flip();
        $matches = $matches->filter(fn (ConsultancyApplication $application) => $applicationIds->has($application->id));
        $this->info('Matched consultancy applications: '.$applicationIds->count().'.');
        if ($this->option('link-paths')) {
            return $this->linkInnovatorPaths($matches);
        }

        $private = Storage::disk('local');
        $dryRun = $this->option('dry-run');
        $copied = $missing = $existing = $failed = 0;

        foreach ($matches as $userId => $application) {
            try {
                $result = DB::transaction(function () use ($private, $backup, $dryRun, $userId, $application): string {
                    User::query()->lockForUpdate()->findOrFail($userId);
                    $directory = "innovator-portraits/{$userId}";
                    if ($private->files($directory) !== []) {
                        return 'existing';
                    }

                    $source = $application->profile_photo_path;
                    if (blank($source)) {
                        return 'missing';
                    }
                    $this->validatePortraitPath($source);
                    $sourceDisk = $private->exists($source) ? $private : $backup;
                    if (! $sourceDisk?->exists($source)) {
                        return 'missing';
                    }

                    [$contents, $extension] = $this->readPortrait($sourceDisk, $source);
                    if (! $dryRun && ! $private->put("{$directory}/portrait.{$extension}", $contents)) {
                        throw new RuntimeException('Could not save the private innovator portrait.');
                    }

                    return 'copied';
                });
                match ($result) {
                    'copied' => $copied++,
                    'missing' => $missing++,
                    'existing' => $existing++,
                };
            } catch (Throwable $exception) {
                report($exception);
                $this->error("Could not copy the portrait for application #{$application->id}.");
                $failed++;
            }
        }

        $label = $dryRun ? 'Photos eligible to copy' : 'Photos copied';
        $this->info("{$label}: {$copied}. Missing source: {$missing}. Already stored: {$existing}. Failed: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function linkInnovatorPaths(Collection $matches): int
    {
        $dryRun = $this->option('dry-run');
        $linked = $missing = $existing = 0;
        foreach ($matches as $userId => $application) {
            $path = $application->profile_photo_path;
            if (blank($path)) {
                $missing++;

                continue;
            }

            $membership = InnovatorMembership::query()->where('user_id', $userId)->whereNull('consultancy_portrait_path');
            $updated = $dryRun ? (int) $membership->exists() : $membership->update(['consultancy_portrait_path' => $path]);
            $linked += $updated;
            $existing += 1 - $updated;
        }

        $label = $dryRun ? 'Paths eligible to link' : 'Paths linked';
        $this->info("{$label}: {$linked}. No stored path: {$missing}. Skipped: {$existing}.");

        return self::SUCCESS;
    }

    private function validatePortraitPath(string $path): void
    {
        if (! preg_match('~\Aconsultancy-profile-photos/[\w.-]+\.(?:jpe?g|png|webp)\z~i', $path)) {
            throw new RuntimeException('The portrait path is outside the application photo directory.');
        }
    }

    private function readPortrait(Filesystem $disk, string $path): array
    {
        $this->validatePortraitPath($path);
        $contents = $disk->get($path);
        $extension = match ($contents === null ? null : (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents)) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new RuntimeException('The application portrait is missing or unsupported.'),
        };

        return [$contents, $extension];
    }
}
