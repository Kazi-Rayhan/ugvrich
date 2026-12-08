<?php

namespace App\Models;

use App\Services\ConsultancyEngagement;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ConsultancyApplication extends Model
{
    use SoftDeletes;

    public const WING = 'wing_review';
    public const DIRECTOR = 'director_review';
    public const APPROVED = 'approved';
    public const DECLINED = 'declined';

    public const AFFILIATIONS = ['internal', 'external'];

    public const REVIEW_STAGES = [
        self::WING => 'Consultancy Wing',
        self::DIRECTOR => 'Director',
    ];

    public const CONTRACTS = [
        'long_term' => 'Long-term contract',
        'freelancer' => 'Freelancer (short-term contract)',
    ];

    public function canWorkOnOrders(): bool
    {
        return $this->signed_at !== null || $this->orderAssignments()->exists();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopeAssignableToOrders(Builder $query): Builder
    {
        return $query->where('status', self::APPROVED)
            ->where(fn (Builder $query) => $query->whereNull('contract_type')->orWhereNotNull('signed_at'));
    }

    protected static function booted(): void
    {
        static::deleted(function (self $application): void {
            $application->expert()->update(['is_active' => false]);
        });
    }

    public static function contractLabel(string $contract, ?string $locale = null): string
    {
        return __('consultancy_engagement.contracts.'.$contract, locale: $locale);
    }

    public static function contractOptions(): array
    {
        return array_map(self::contractLabel(...), array_combine(array_keys(self::CONTRACTS), array_keys(self::CONTRACTS)));
    }

    public static function localizedTerm(array $content, string $key): ?string
    {
        $english = $content[$key] ?? null;
        $bangla = $content[$key.'_bn'] ?? null;

        return app()->isLocale('bn') ? ($bangla ?: $english) : ($english ?: $bangla);
    }

    private static function isEngagementTermSection(array $section): bool
    {
        return preg_match('/^\s*(?:12|১২)(?=\D|$)|term,\s*renewal,?\s*and\s*termination/iu', $section['title'] ?? '')
            || preg_match('/^\s*(?:12|১২)(?=\D|$)/u', $section['title_bn'] ?? '');
    }

    public static function fillEngagementTerm(string $description, array $section, int $years): string
    {
        if (self::isEngagementTermSection($section)) {
            $duration = $years.' '.(preg_match('/\p{Bengali}/u', $description) ? 'বছর' : str('year')->plural($years));
            $description = preg_replace_callback(
                '/_{2,}\h*\(\h*_{2,}\h*\)(?:\h+(years?\b|বছর))?|(?:\(\h*_{2,}\h*\)|_{2,}|:term_years\b)\h+(years?\b|বছর)/iu',
                fn (array $match) => ($match[2] ?? $match[1] ?? null) === 'বছর' ? $years.' বছর' : $duration,
                $description,
            );
        }

        return str_replace(':term_years', (string) $years, $description);
    }

    public function agreementPolicy(): array
    {
        $policy = $this->engagement_policy ?? [];
        if ($this->signed_at || $this->engagement_percentage === null) {
            return $policy;
        }

        $sections = $policy['sections'] ?? [];
        $secondPartyShare = Money::toMinor($this->engagement_percentage);
        foreach ($sections as &$section) {
            foreach (['description', 'description_bn'] as $field) {
                if (filled($section[$field] ?? null)) {
                    $section[$field] = ConsultancyEngagement::fillSharingRates($section[$field], $secondPartyShare, repair: true);
                }
            }
        }
        unset($section);

        if ($sections !== ($policy['sections'] ?? [])) {
            $policy['sections'] = $sections;
            $policy['version'] = hash('sha256', serialize($policy));
        }

        return $policy;
    }

    public function engagementReviewItems(?string $agreementDate = null): array
    {
        $policy = $this->agreementPolicy();
        $items = [];

        if ($this->engagement_percentage !== null) {
            $items['percentage'] = [
                'title' => __('consultancy_engagement.percentage'),
                'description' => $this->engagement_percentage.'%',
            ];
        }

        foreach (array_values($policy['sections'] ?? []) as $index => $section) {
            $description = self::localizedTerm($section, 'description');
            if ($description !== null && $this->engagement_term_years !== null) {
                $description = self::fillEngagementTerm($description, $section, $this->engagement_term_years);
            }
            if ($description !== null && $agreementDate !== null && self::isEngagementTermSection($section)) {
                $description = preg_replace_callback(
                    '/\bits effective date\b|কার্যকর হও(?:য়ার|য়ার) তারিখ/u',
                    fn (array $match) => $match[0].' ('.$agreementDate.')',
                    $description,
                    1,
                );
            }
            $items['section_'.$index] = [
                'title' => self::localizedTerm($section, 'title'),
                'description' => $description,
            ];
        }

        foreach (['privacy_notice' => 'privacy', 'participation_policy' => 'participation'] as $key => $label) {
            if ($description = self::localizedTerm($policy, $key)) {
                $items[$label] = ['title' => __('consultancy_engagement.'.$label), 'description' => $description];
            }
        }

        return $items;
    }

    public const STATUSES = [
        self::WING => 'Pending Consultancy Wing review',
        self::DIRECTOR => 'Pending Director review',
        self::APPROVED => 'Approved',
        self::DECLINED => 'Declined',
    ];

    protected $guarded = [];

    protected $hidden = ['wallet_destinations'];

    protected $casts = [
        'education' => 'array',
        'occupations' => 'array',
        'experience' => 'array',
        'skills' => 'array',
        'decisions' => 'array',
        'engagement_policy' => 'array',
        'engagement_assigned_at' => 'datetime',
        'engagement_percentage' => 'decimal:2',
        'engagement_term_years' => 'integer',
        'signed_at' => 'datetime',
        'wallet_destinations' => 'encrypted:array',
    ];

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function expert()
    {
        return $this->belongsTo(Expert::class);
    }

    public function createExpertProfile(?string $photo = null): Expert
    {
        return Expert::create([
            'name' => $this->name,
            'slug' => (Str::slug($this->name) ?: 'expert').'-consultancy-'.Str::lower(Str::random(10)),
            'designation' => $this->current_designation ?? $this->occupation,
            'affiliation_type' => $this->affiliation_type,
            'current_job' => $this->current_job,
            'photo' => $photo,
            'service_category_id' => $this->service_category_id,
            'expertise' => array_column($this->skills, 'name'),
            'professional_skills' => array_column($this->skills, 'name'),
            'bio' => $this->bio,
            'is_active' => true,
        ]);
    }

    public function expertiseServices()
    {
        return $this->belongsToMany(Service::class, 'consultancy_application_expertise')->orderBy('services.name');
    }

    public function portfolios()
    {
        return $this->hasMany(ExpertPortfolio::class);
    }

    public function walletEntries()
    {
        return $this->hasMany(ExpertWalletEntry::class);
    }

    public function orderAssignments()
    {
        return $this->hasMany(OrderExpertAssignment::class);
    }

    public function engagementAssigner()
    {
        return $this->belongsTo(User::class, 'engagement_assigned_by');
    }

    public function approvalStage(): string
    {
        if ($this->status !== self::DECLINED) {
            return $this->status;
        }

        $decision = collect($this->decisions)->last(fn (array $decision): bool => ($decision['decision'] ?? null) === 'Declined');

        return ($decision['stage'] ?? null) === self::DIRECTOR ? self::DIRECTOR : self::WING;
    }

    public function canReview(User $user, bool $approve = false): bool
    {
        return match ($approve ? $this->approvalStage() : $this->status) {
            self::WING => $user->consultancyReviewStages()->where('key', self::WING)->exists(),
            self::DIRECTOR => $this->wingApproverId() !== $user->id
                && $user->consultancyReviewStages()->where('key', self::DIRECTOR)->exists(),
            default => false,
        };
    }

    private function wingApproverId(): int
    {
        $approval = collect($this->decisions)->last(fn (array $decision): bool => ($decision['stage'] ?? null) === self::WING
            && ($decision['decision'] ?? null) === 'Approved');

        return (int) ($approval['user_id'] ?? data_get($this->decisions, '0.user_id'));
    }
}
