<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\InnovatorWelcome;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SendInnovatorWelcomeEmail extends Command
{
    protected $signature = 'innovator:send-welcome-email {email : Email address of a registered innovator}';

    protected $description = 'Send the registration welcome email to one registered innovator';

    public function handle(): int
    {
        $email = Str::lower(trim($this->argument('email')));
        $user = User::query()->whereRaw('LOWER(email) = ?', [$email])->whereHas('innovatorMembership')->first();

        if (! $user) {
            $this->error('No registered innovator was found for that email address.');

            return self::FAILURE;
        }

        $user->notify(new InnovatorWelcome);
        $this->info('Innovator welcome email processed by the configured mailer.');

        return self::SUCCESS;
    }
}
