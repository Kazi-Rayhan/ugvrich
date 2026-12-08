<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\InnovatorWelcome;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class SendInnovatorWelcomeEmail extends Command
{
    protected $signature = 'innovator:send-welcome-email
        {email? : Email address of a registered innovator}
        {--all : Send to every registered innovator}
        {--dry-run : List recipient names and email addresses without sending}';

    protected $description = 'Send the registration welcome email to one or all registered innovators';

    public function handle(): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));
        if (($email !== '') === (bool) $this->option('all')) {
            $this->error('Provide an email address or use --all.');

            return self::FAILURE;
        }

        $recipients = User::query()->whereHas('innovatorMembership')
            ->when($email !== '', fn ($query) => $query->whereRaw('LOWER(email) = ?', [$email]));

        if ($email !== '' && ! $recipients->exists()) {
            $this->error('No registered innovator was found for that email address.');

            return self::FAILURE;
        }

        if ($this->option('dry-run')) {
            $count = 0;
            foreach ($recipients->lazyById(100) as $user) {
                $this->output->writeln("{$user->name} <{$user->email}>", OutputInterface::OUTPUT_RAW);
                $count++;
            }
            $this->info("Eligible recipients: {$count}");

            return self::SUCCESS;
        }

        $processed = $failed = 0;
        foreach ($recipients->lazyById(100) as $user) {
            try {
                $user->notify(new InnovatorWelcome);
                $processed++;
            } catch (TransportExceptionInterface $exception) {
                report($exception);
                $this->error("Delivery failed for user #{$user->id}.");
                $failed++;
            }
        }

        $this->info("Processed by the configured mailer: {$processed}. Failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
