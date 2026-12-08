<?php

namespace App\Console\Commands;

use App\Models\ConsultancyApplication;
use App\Services\ConsultancyReview;
use Illuminate\Console\Command;

class SendConsultancyWelcomeEmails extends Command
{
    protected $signature = 'consultancy:send-welcome-emails
        {--dry-run : Count eligible accounts without sending}
        {--id=* : Filter by consultancy application IDs}';

    protected $description = 'Send welcome emails directly to existing approved consultancy expert accounts';

    public function handle(ConsultancyReview $review): int
    {
        $ids = $this->option('id');
        $applications = ConsultancyApplication::query()
            ->where('status', ConsultancyApplication::APPROVED)
            ->whereHas('user')
            ->whereNull('welcome_email_sent_at')
            ->when($ids, fn ($query) => $query->whereIn('id', $ids));

        if ($this->option('dry-run')) {
            $this->info("Eligible accounts: {$applications->count()}");

            return self::SUCCESS;
        }

        $failed = 0;
        foreach ($applications->lazyById(100) as $application) {
            if (! $review->sendWelcome($application)) {
                $this->error("Delivery failed for application #{$application->id}.");
                $failed++;
            }
        }

        $this->info("Welcome email run complete. Failed deliveries: {$failed}.");

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
