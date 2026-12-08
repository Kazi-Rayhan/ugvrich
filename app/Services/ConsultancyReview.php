<?php

namespace App\Services;

use App\Filament\Resources\ConsultancyApplications\ConsultancyApplicationResource;
use App\Models\ConsultancyApplication as Application;
use App\Models\ConsultancyReviewStage;
use App\Models\User;
use App\Notifications\ConsultancyUpdate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class ConsultancyReview
{
    public static function reviewers(string $stage)
    {
        return ConsultancyReviewStage::where('key', $stage)->sole()->users()->orderBy('name')->get();
    }

    public function submitted(Application $application): bool
    {
        $this->notifyStaff($application, Application::WING, 'New consultancy expert application', 'The application is ready for Consultancy Wing review.');
        $this->notifyStaff($application, Application::DIRECTOR, 'New consultancy expert application', 'The application is with the Consultancy Wing. You will receive a separate notification when it is ready for your decision.');
        return $this->sendWelcome($application);
    }

    public function sendWelcome(Application $application): bool
    {
        return DB::transaction(function () use ($application): bool {
            $application = Application::query()->lockForUpdate()->findOrFail($application->id);
            if ($application->welcome_email_sent_at !== null) {
                return true;
            }

            $sent = $this->sendApplicantMail($application, $this->welcomeNotification($application));

            if ($sent) {
                $application->update(['welcome_email_sent_at' => now()]);
            }

            return $sent;
        });
    }

    public function welcomeNotification(Application $application): ConsultancyUpdate
    {
        $hasAccount = $application->status === Application::APPROVED && $application->user_id !== null;

        return new ConsultancyUpdate(
            'Congratulations and welcome to UGV RICH',
            $hasAccount
                ? 'Congratulations! Your UGV RICH Consultancy Expert account is ready. Sign in to review your profile and view your next steps.'
                : "Congratulations on completing your UGV RICH Consultancy Expert registration! We received your application (#{$application->id}). The Consultancy Wing will review it and email you when a decision is made.",
            $hasAccount ? route('expert.dashboard') : null,
            $hasAccount ? 'Open the Expert Dashboard' : null,
            salutation: 'The UGV RICH Consultancy Wing',
            greeting: "Dear {$application->name},",
        );
    }

    public function decide(Application $record, User $reviewer, bool $approve, ?string $note): void
    {
        DB::transaction(function () use ($record, $reviewer, $approve, $note) {
            $application = Application::query()->lockForUpdate()->findOrFail($record->id);

            if ($application->status !== $record->status || ! $reviewer->can($approve ? 'approve' : 'review', $application)) {
                throw ValidationException::withMessages(['note' => 'This application has already moved on or is assigned to another approval stage.']);
            }

            $stage = $approve ? $application->approvalStage() : $application->status;
            $application->decisions = [...($application->decisions ?? []), [
                'stage' => $stage,
                'user_id' => $reviewer->id,
                'reviewer' => $reviewer->name,
                'decision' => $approve ? 'Approved' : 'Declined',
                'note' => $note,
                'at' => now()->toDateTimeString(),
            ]];

            if (! $approve) {
                $application->update(['status' => Application::DECLINED]);
                $this->notifyApplicant($application, 'Consultancy application declined', 'Your application was declined.'.($note ? ' '.$note : ''));

                return;
            }

            if ($stage === Application::WING) {
                $application->update(['status' => Application::DIRECTOR]);
                $this->notifyStaff($application, Application::DIRECTOR, 'Consultancy application ready for Director review', 'The Consultancy Wing approved this application. Please review it and record your decision.');
                $this->notifyApplicant(
                    $application,
                    'Congratulations! The Consultancy Wing approved your application',
                    'Congratulations! Your consultancy expert application has passed the Consultancy Wing review. We have forwarded it to the Director for a final decision and will email you when the review is complete.',
                );

                return;
            }

            $user = $application->user
                ?? User::whereRaw('LOWER(email) = ?', [Str::lower($application->email)])->first()
                ?? User::firstOrCreate(['email' => Str::lower($application->email)], [
                    'name' => $application->name,
                    'password' => Str::random(64),
                    'role' => User::EXPERT,
                ]);

            $application->update([
                'status' => Application::APPROVED,
                'user_id' => $user->id,
            ]);

            $approval = new ConsultancyUpdate(
                'Consultancy application approved',
                <<<'MAIL'
                Thank you for applying as an expert to the Consultancy Wing of the UGV Research Innovation Consultancy Hub (UGV-RICH).

                We are pleased to inform you that you have successfully completed the preliminary stage of your application.

                The Consultancy Wing authority will verify the work experience you have submitted through the portal. Upon approval, and as and when required, the Memorandum of Understanding (MoU) letter will be sent to your portal, and you will be notified via an official email.

                You can now access your Consultancy Expert account, set your password, and update your profile information, including your professional experience.

                Kindly await further communication from us.
                MAIL,
                salutation: "Sincerely,  \nMd. Mutassim Fuad  \nDeputy Director, Consultancy Wing  \nUGV Research Innovation Consultancy Hub (UGV-RICH)  \nUniversity of Global Village (UGV), Barishal",
                greeting: "Dear {$application->name},",
            );

            $passwordSetup = $user->wasRecentlyCreated ? new ConsultancyUpdate(
                'Set your UGV RICH account password',
                'Use the link below to set a password for your UGV RICH account. If the link expires, request a new one from the sign-in page.',
                route('password.reset', ['token' => Password::broker()->createToken($user), 'email' => $user->email]),
                'Set your password',
            ) : null;

            DB::afterCommit(function () use ($application, $approval, $passwordSetup): void {
                $this->sendApplicantMail($application, $approval);

                if ($passwordSetup) {
                    $this->sendApplicantMail($application, $passwordSetup);
                }
            });
        });
    }

    private function notifyStaff(Application $application, string $stage, string $title, string $message): void
    {
        $notification = new ConsultancyUpdate(
            $title,
            'Application #'.$application->id.'. '.$message,
            ConsultancyApplicationResource::getUrl('view', ['record' => $application], panel: 'admin'),
            'Open application',
            staff: true,
        );

        DB::afterCommit(function () use ($stage, $notification): void {
            foreach (self::reviewers($stage) as $reviewer) {
                try {
                    $reviewer->notifyNow($notification);
                } catch (TransportExceptionInterface $exception) {
                    report($exception);
                }
            }
        });
    }

    private function notifyApplicant(Application $application, string $title, string $message): void
    {
        $notification = new ConsultancyUpdate($title, $message, route('login'), 'Visit UGV RICH');

        DB::afterCommit(fn () => $this->sendApplicantMail($application, $notification));
    }

    private function sendApplicantMail(Application $application, ConsultancyUpdate $notification): bool
    {
        try {
            Notification::route('mail', $application->email)->notifyNow($notification);
        } catch (TransportExceptionInterface $exception) {
            report($exception);

            return false;
        }

        return true;
    }
}
